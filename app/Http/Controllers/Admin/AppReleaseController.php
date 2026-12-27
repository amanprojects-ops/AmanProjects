<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppRelease;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AppReleaseController extends Controller
{
    private const MAX_APK_BYTES = 104857600; // 100 MB

    public function index(): View
    {
        $releases = AppRelease::with('uploader')
            ->where('platform', 'android')
            ->orderByDesc('is_active')
            ->orderByDesc('version_code')
            ->orderByDesc('id')
            ->get();

        $activeRelease = $releases->firstWhere('is_active', true);

        $serverLimits = [
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
        ];

        $nextVersionCode = ((int) ($releases->max('version_code') ?? 0)) + 1;

        return view('admin.app-releases.index', compact(
            'releases',
            'activeRelease',
            'serverLimits',
            'nextVersionCode'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        // Surface exact PHP upload error instead of Laravel's generic "failed to upload" message.
        $rawFile = $request->file('apk_file');
        if ($rawFile instanceof UploadedFile && !$rawFile->isValid()) {
            return back()->withInput()->withErrors([
                'apk_file' => $this->describePhpUploadError($rawFile->getError()),
            ]);
        }

        $validated = $request->validate([
            'version_name' => [
                'required',
                'string',
                'max:50',
                'regex:/^[0-9A-Za-z][0-9A-Za-z._\-+]*$/',
            ],
            'version_code' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'release_notes' => ['nullable', 'string', 'max:2000'],
            'set_active' => ['nullable', 'boolean'],
            'apk_file' => [
                'required',
                'file',
                'max:102400',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (!$value instanceof UploadedFile) {
                        $fail('Please select a valid APK file.');
                        return;
                    }

                    $ext = strtolower($value->getClientOriginalExtension());
                    if ($ext !== 'apk') {
                        $fail('Only .apk release files are allowed.');
                        return;
                    }

                    if (!$this->hasZipMagicHeader($value->getRealPath())) {
                        $fail('The uploaded file is not a valid Android APK package.');
                    }
                },
            ],
        ], [
            'version_name.regex' => 'Version name may only contain letters, numbers, dots, dashes, underscores, or plus signs (e.g. 1.0.0).',
            'apk_file.max' => 'APK file must not exceed 100 MB (and must fit within your server upload_max_filesize).',
        ]);

        $file = $request->file('apk_file');
        $versionName = trim($validated['version_name']);
        $safeVersion = preg_replace('/[^a-zA-Z0-9._-]/', '', $versionName) ?: 'release';
        $storedName = sprintf('android-crm-v%s-%s-%s.apk', $safeVersion, now()->format('YmdHis'), Str::lower(Str::random(6)));
        $filePath = Storage::disk('local')->putFileAs('app-releases', $file, $storedName);

        if (!$filePath) {
            return back()->withInput()->withErrors(['apk_file' => 'Failed to save the APK file. Please check storage permissions.']);
        }

        $absolutePath = Storage::disk('local')->path($filePath);
        $setActive = $request->boolean('set_active', true);

        $this->persistRelease(
            versionName: $versionName,
            versionCode: (int) $validated['version_code'],
            filePath: $filePath,
            originalFilename: $file->getClientOriginalName(),
            absolutePath: $absolutePath,
            releaseNotes: $validated['release_notes'] ?? null,
            setActive: $setActive
        );

        return redirect()
            ->route('admin.app-releases.index')
            ->with('success', "Release APK v{$versionName} uploaded successfully" . ($setActive ? ' and set as active download.' : '.'));
    }

    /**
     * Chunked APK upload endpoint (bypasses low shared-hosting upload_max_filesize limits such as 2M).
     */
    public function uploadChunk(Request $request): JsonResponse
    {
        $rawChunk = $request->file('chunk');
        if ($rawChunk instanceof UploadedFile && !$rawChunk->isValid()) {
            return response()->json([
                'success' => false,
                'message' => $this->describePhpUploadError($rawChunk->getError()),
            ], 422);
        }

        $validated = $request->validate([
            'upload_id' => ['required', 'string', 'regex:/^[a-zA-Z0-9\-_]{16,64}$/'],
            'chunk_index' => ['required', 'integer', 'min:0'],
            'total_chunks' => ['required', 'integer', 'min:1', 'max:500'],
            'original_filename' => ['required', 'string', 'max:255'],
            'version_name' => [
                'required',
                'string',
                'max:50',
                'regex:/^[0-9A-Za-z][0-9A-Za-z._\-+]*$/',
            ],
            'version_code' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'release_notes' => ['nullable', 'string', 'max:2000'],
            'set_active' => ['nullable', 'boolean'],
            'chunk' => ['required', 'file'],
        ], [
            'version_name.regex' => 'Version name may only contain letters, numbers, dots, dashes, underscores, or plus signs (e.g. 1.0.0).',
        ]);

        $originalFilename = basename(trim($validated['original_filename']));
        if (strtolower(pathinfo($originalFilename, PATHINFO_EXTENSION)) !== 'apk') {
            return response()->json([
                'success' => false,
                'message' => 'Only .apk release files are allowed.',
            ], 422);
        }

        $uploadId = $validated['upload_id'];
        $chunkIndex = (int) $validated['chunk_index'];
        $totalChunks = (int) $validated['total_chunks'];

        if ($chunkIndex >= $totalChunks) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid chunk index received.',
            ], 422);
        }

        $chunkDir = Storage::disk('local')->path("app-releases/chunks/{$uploadId}");
        $releasesDir = Storage::disk('local')->path('app-releases');

        try {
            File::ensureDirectoryExists($chunkDir, 0755, true);
            File::ensureDirectoryExists($releasesDir, 0755, true);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Storage directory is not writable: ' . $e->getMessage(),
            ], 500);
        }

        $partPath = "{$chunkDir}/part_{$chunkIndex}";
        $chunkFile = $request->file('chunk');
        $moved = @copy($chunkFile->getRealPath(), $partPath);

        if (!$moved || !is_file($partPath)) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to save uploaded chunk on server. Check storage permissions.',
            ], 500);
        }

        if ($chunkIndex < $totalChunks - 1) {
            return response()->json([
                'success' => true,
                'completed' => false,
                'chunk_index' => $chunkIndex,
                'total_chunks' => $totalChunks,
            ]);
        }

        // Assemble final APK from ordered chunks
        $versionName = trim($validated['version_name']);
        $safeVersion = preg_replace('/[^a-zA-Z0-9._-]/', '', $versionName) ?: 'release';
        $storedName = sprintf('android-crm-v%s-%s-%s.apk', $safeVersion, now()->format('YmdHis'), Str::lower(Str::random(6)));
        $filePath = "app-releases/{$storedName}";
        $absolutePath = Storage::disk('local')->path($filePath);

        $out = @fopen($absolutePath, 'wb');
        if (!$out) {
            File::deleteDirectory($chunkDir);
            return response()->json([
                'success' => false,
                'message' => 'Could not create final APK file in storage. Check folder permissions.',
            ], 500);
        }

        $totalBytes = 0;
        for ($i = 0; $i < $totalChunks; $i++) {
            $piecePath = "{$chunkDir}/part_{$i}";
            if (!is_file($piecePath)) {
                fclose($out);
                @unlink($absolutePath);
                File::deleteDirectory($chunkDir);
                return response()->json([
                    'success' => false,
                    'message' => "Missing upload chunk #{$i}. Please try uploading again.",
                ], 422);
            }

            $in = @fopen($piecePath, 'rb');
            if (!$in) {
                fclose($out);
                @unlink($absolutePath);
                File::deleteDirectory($chunkDir);
                return response()->json([
                    'success' => false,
                    'message' => "Failed to read upload chunk #{$i}.",
                ], 500);
            }

            $copied = stream_copy_to_stream($in, $out);
            fclose($in);

            if ($copied === false) {
                fclose($out);
                @unlink($absolutePath);
                File::deleteDirectory($chunkDir);
                return response()->json([
                    'success' => false,
                    'message' => 'Failed while assembling APK chunks.',
                ], 500);
            }

            $totalBytes += $copied;
            if ($totalBytes > self::MAX_APK_BYTES) {
                fclose($out);
                @unlink($absolutePath);
                File::deleteDirectory($chunkDir);
                return response()->json([
                    'success' => false,
                    'message' => 'APK file exceeds the maximum allowed size of 100 MB.',
                ], 422);
            }
        }

        fclose($out);
        File::deleteDirectory($chunkDir);

        if (!$this->hasZipMagicHeader($absolutePath)) {
            @unlink($absolutePath);
            return response()->json([
                'success' => false,
                'message' => 'The assembled file is not a valid Android APK package.',
            ], 422);
        }

        $setActive = $request->boolean('set_active', true);

        $this->persistRelease(
            versionName: $versionName,
            versionCode: (int) $validated['version_code'],
            filePath: $filePath,
            originalFilename: $originalFilename,
            absolutePath: $absolutePath,
            releaseNotes: $validated['release_notes'] ?? null,
            setActive: $setActive
        );

        $message = "Release APK v{$versionName} uploaded successfully" . ($setActive ? ' and set as active download.' : '.');
        session()->flash('success', $message);

        return response()->json([
            'success' => true,
            'completed' => true,
            'message' => $message,
            'redirect' => route('admin.app-releases.index'),
        ]);
    }

    public function activate(AppRelease $appRelease): RedirectResponse
    {
        if (!$appRelease->fileExists()) {
            return back()->withErrors(['apk' => 'Cannot activate this release because the APK file is missing on disk.']);
        }

        DB::transaction(function () use ($appRelease) {
            AppRelease::where('platform', $appRelease->platform)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $appRelease->update(['is_active' => true]);
        });

        return redirect()
            ->route('admin.app-releases.index')
            ->with('success', "Version v{$appRelease->version_name} is now the active APK download.");
    }

    public function download(AppRelease $appRelease): BinaryFileResponse|RedirectResponse
    {
        if (!$appRelease->fileExists()) {
            return back()->withErrors(['apk' => 'APK file not found on server.']);
        }

        return response()->download($appRelease->absolutePath(), $appRelease->download_filename, [
            'Content-Type' => 'application/vnd.android.package-archive',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function destroy(AppRelease $appRelease): RedirectResponse
    {
        $version = $appRelease->version_name;
        $wasActive = $appRelease->is_active;
        $path = $appRelease->file_path;

        $appRelease->delete();

        if (!empty($path) && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }

        // If the active release was deleted, promote the latest remaining release automatically.
        if ($wasActive) {
            $next = AppRelease::where('platform', 'android')
                ->orderByDesc('version_code')
                ->orderByDesc('id')
                ->first();
            if ($next) {
                $next->update(['is_active' => true]);
            }
        }

        return redirect()
            ->route('admin.app-releases.index')
            ->with('success', "Release APK v{$version} deleted successfully.");
    }

    private function persistRelease(
        string $versionName,
        int $versionCode,
        string $filePath,
        string $originalFilename,
        string $absolutePath,
        ?string $releaseNotes,
        bool $setActive
    ): AppRelease {
        $fileSize = (int) @filesize($absolutePath);
        $checksum = @hash_file('sha256', $absolutePath) ?: null;

        return DB::transaction(function () use ($versionName, $versionCode, $filePath, $originalFilename, $fileSize, $checksum, $releaseNotes, $setActive) {
            if ($setActive) {
                AppRelease::where('platform', 'android')
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }

            return AppRelease::create([
                'platform' => 'android',
                'version_name' => $versionName,
                'version_code' => $versionCode,
                'file_path' => $filePath,
                'original_filename' => $originalFilename,
                'file_size' => $fileSize,
                'sha256_checksum' => $checksum,
                'release_notes' => $releaseNotes,
                'is_active' => $setActive,
                'uploaded_by' => auth()->id(),
            ]);
        });
    }

    private function hasZipMagicHeader(string|false $path): bool
    {
        if (!$path || !is_file($path)) {
            return false;
        }
        $handle = @fopen($path, 'rb');
        $header = $handle ? fread($handle, 4) : '';
        if ($handle) {
            fclose($handle);
        }
        return $header === "PK\x03\x04";
    }

    private function describePhpUploadError(int $errorCode): string
    {
        $maxUpload = ini_get('upload_max_filesize');
        $maxPost = ini_get('post_max_size');

        return match ($errorCode) {
            UPLOAD_ERR_INI_SIZE => "APK file exceeds PHP upload_max_filesize ({$maxUpload}, post_max_size={$maxPost}). Please refresh and upload with chunked uploader enabled.",
            UPLOAD_ERR_FORM_SIZE => 'APK file exceeds the maximum form size limit.',
            UPLOAD_ERR_PARTIAL => 'The APK upload was interrupted before finishing. Please try again.',
            UPLOAD_ERR_NO_FILE => 'No APK file was selected.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server error: PHP temporary upload directory (upload_tmp_dir) is missing.',
            UPLOAD_ERR_CANT_WRITE => 'Server error: PHP failed to write the uploaded file to disk (check tmp/storage permissions or disk space).',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the APK upload.',
            default => "The APK file failed to upload (PHP error code {$errorCode}).",
        };
    }
}
