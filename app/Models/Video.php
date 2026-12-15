<?php

namespace App\Models;

use App\Helpers\FileUrlHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Video extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_id',
        'title',
        'slug',
        'description',
        'youtube_id',
        'thumbnail',
        'duration',
        'is_featured',
        'is_active',
        'sort_order',
        'views',
        'meta_title',
        'meta_description',
        'published_at',
    ];

    protected $casts = [
        'is_featured'  => 'boolean',
        'is_active'    => 'boolean',
        'sort_order'   => 'integer',
        'views'        => 'integer',
        'published_at' => 'datetime',
    ];

    /**
     * Auto-generate unique slug and published_at timestamp on save.
     */
    protected static function booted(): void
    {
        static::saving(function (Video $video) {
            if (!empty($video->youtube_id)) {
                $video->youtube_id = static::extractYoutubeId($video->youtube_id);
            }

            if (empty($video->slug) && !empty($video->title)) {
                $baseSlug = Str::slug($video->title) ?: 'video';
                $slug = $baseSlug;
                $counter = 1;

                while (static::where('slug', $slug)
                    ->when($video->exists, fn ($q) => $q->where('id', '!=', $video->id))
                    ->exists()) {
                    $slug = $baseSlug . '-' . $counter++;
                }

                $video->slug = $slug;
            }

            if (empty($video->published_at)) {
                $video->published_at = now();
            }
        });
    }

    /**
     * Extract a clean YouTube video ID from either a full URL or raw ID.
     */
    public static function extractYoutubeId(string $input): string
    {
        $input = trim($input);
        if ($input === '') {
            return '';
        }

        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/|live/)|youtu\.be/)([a-zA-Z0-9_-]{11})~i', $input, $matches)) {
            return $matches[1];
        }

        return preg_replace('/[^a-zA-Z0-9_-]/', '', $input) ?: '';
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderByDesc('id');
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true)->where('is_active', true)->orderBy('sort_order')->orderByDesc('id');
    }

    public function getThumbnailUrlAttribute(): string
    {
        if (!empty($this->thumbnail)) {
            return FileUrlHelper::get($this->thumbnail);
        }

        return "https://img.youtube.com/vi/{$this->youtube_id}/hqdefault.jpg";
    }

    public function getEmbedUrlAttribute(): string
    {
        return "https://www.youtube.com/embed/{$this->youtube_id}";
    }

    public function getWatchUrlAttribute(): string
    {
        return "https://www.youtube.com/watch?v={$this->youtube_id}";
    }

    /**
     * Convert human duration (e.g. "15:30" or "2:30:00") into ISO-8601 duration for Schema.org VideoObject.
     */
    public function getIsoDurationAttribute(): ?string
    {
        if (empty($this->duration)) {
            return null;
        }

        $parts = array_map('intval', explode(':', trim($this->duration)));
        if (count($parts) === 2) {
            return sprintf('PT%dM%dS', $parts[0], $parts[1]);
        }
        if (count($parts) === 3) {
            return sprintf('PT%dH%dM%dS', $parts[0], $parts[1], $parts[2]);
        }

        return null;
    }
}
