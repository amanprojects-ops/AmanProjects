<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppRelease;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AppReleaseController extends Controller
{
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
                    if (!$value instanceof \Illuminate\Http\UploadedFile) {
                        $fail('Please select a valid APK file.');
                        return;
                    }

                    $ext = strtolower($value->getClientOriginalExtension());
                    if ($ext !== 'apk') {
                        $fail('Only .apk release files are allowed.');
                        return;
                    }

                    // Verify ZIP magic bytes (PK\x03\x04) since every valid APK is a ZIP archive.
                    $handle = @fopen($value->getRealPath(), 'rb');
                    $header = $handle ? fread($handle, 4) : '';
                    if ($handle) {
                        fclose($handle);
                    }
                    if ($header !== "PK\x03\x04") {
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
        $fileSize = (int) @filesize($absolutePath);
        $checksum = @hash_file('sha256', $absolutePath) ?: null;
        $setActive = $request->boolean('set_active', true);

        DB::transaction(function () use ($versionName, $validated, $file, $filePath, $fileSize, $checksum, $setActive) {
            if ($setActive) {
                AppRelease::where('platform', 'android')
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }

            AppRelease::create([
                'platform' => 'android',
                'version_name' => $versionName,
                'version_code' => (int) $validated['version_code'],
                'file_path' => $filePath,
                'original_filename' => $file->getClientOriginalName(),
                'file_size' => $fileSize,
                'sha256_checksum' => $checksum,
                'release_notes' => $validated['release_notes'] ?? null,
                'is_active' => $setActive,
                'uploaded_by' => auth()->id(),
            ]);
        });

        return redirect()
            ->route('admin.app-releases.index')
            ->with('success', "Release APK v{$versionName} uploaded successfully" . ($setActive ? ' and set as active download.' : '.'));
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
}
