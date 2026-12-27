<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class AppRelease extends Model
{
    use HasFactory;

    protected $fillable = [
        'platform',
        'version_name',
        'version_code',
        'file_path',
        'original_filename',
        'file_size',
        'sha256_checksum',
        'release_notes',
        'is_active',
        'download_count',
        'uploaded_by',
    ];

    protected $casts = [
        'version_code' => 'integer',
        'file_size' => 'integer',
        'is_active' => 'boolean',
        'download_count' => 'integer',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public static function latestActive(string $platform = 'android'): ?self
    {
        try {
            if (!Schema::hasTable('app_releases')) {
                return null;
            }

            return static::where('platform', $platform)
                ->where('is_active', true)
                ->orderByDesc('version_code')
                ->orderByDesc('id')
                ->first();
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = max(0, (int) $this->file_size);
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }

    public function getDownloadFilenameAttribute(): string
    {
        $safeVersion = preg_replace('/[^a-zA-Z0-9._-]/', '', $this->version_name) ?: 'latest';
        return "AmanProjects-CRM-v{$safeVersion}.apk";
    }

    public function fileExists(): bool
    {
        return !empty($this->file_path) && Storage::disk('local')->exists($this->file_path);
    }

    public function absolutePath(): ?string
    {
        if (!$this->fileExists()) {
            return null;
        }
        return Storage::disk('local')->path($this->file_path);
    }
}
