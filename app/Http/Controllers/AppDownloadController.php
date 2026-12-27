<?php

namespace App\Http\Controllers;

use App\Models\AppRelease;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AppDownloadController extends Controller
{
    /**
     * Download the latest active Android release APK.
     */
    public function android(): BinaryFileResponse|RedirectResponse
    {
        $release = AppRelease::latestActive('android');

        if (!$release || !$release->fileExists()) {
            return redirect()->route('login')
                ->withErrors(['apk' => 'No release APK is currently available for download.']);
        }

        $path = $release->absolutePath();
        $release->increment('download_count');

        return response()->download($path, $release->download_filename, [
            'Content-Type' => 'application/vnd.android.package-archive',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
