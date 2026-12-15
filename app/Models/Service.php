<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Service extends Model
{
    protected $fillable = [
        'title',
        'title_hi',
        'slug',
        'tagline',
        'badge',
        'desc',
        'description_hi',
        'content',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'features',
        'pricing_tiers',
        'process_steps',
        'faqs',
        'color',
        'accent_color',
        'bg',
        'icon_path',
        'icon',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'features'      => 'array',
        'pricing_tiers' => 'array',
        'process_steps' => 'array',
        'faqs'          => 'array',
        'is_active'     => 'boolean',
        'sort_order'    => 'integer',
    ];

    /**
     * Scope for active services ordered by sort order
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Videos associated with this service/category.
     */
    public function videos(): HasMany
    {
        return $this->hasMany(Video::class);
    }

    /**
     * Resolve hex accent color for _lagcy styling, mapping legacy Tailwind gradients safely.
     */
    public function getResolvedAccentColorAttribute(): string
    {
        if (!empty($this->accent_color) && str_starts_with($this->accent_color, '#')) {
            return $this->accent_color;
        }

        if (!empty($this->color) && str_starts_with($this->color, '#')) {
            return $this->color;
        }

        $haystack = strtolower(($this->color ?? '') . ' ' . ($this->bg ?? ''));

        return match (true) {
            str_contains($haystack, 'red')     => '#ff0000',
            str_contains($haystack, 'blue'),
            str_contains($haystack, 'cyan')    => '#1a73e8',
            str_contains($haystack, 'emerald'),
            str_contains($haystack, 'green')   => '#28a745',
            str_contains($haystack, 'purple'),
            str_contains($haystack, 'indigo'),
            str_contains($haystack, 'pink')    => '#6f42c1',
            str_contains($haystack, 'amber'),
            str_contains($haystack, 'yellow'),
            str_contains($haystack, 'orange')  => '#ff6600',
            default                            => '#ff6600',
        };
    }

    /**
     * Resolve a Font Awesome 6 icon class from legacy _lagcy icon names or stored FA classes.
     */
    public function getIconClassAttribute(): string
    {
        $icon = trim((string) ($this->icon ?? ''));

        if ($icon === '') {
            $slug = strtolower((string) ($this->slug ?? $this->title ?? ''));
            return match (true) {
                str_contains($slug, 'web')     => 'fa-solid fa-code',
                str_contains($slug, 'app'),
                str_contains($slug, 'mobile')  => 'fa-solid fa-mobile-screen-button',
                str_contains($slug, 'saas'),
                str_contains($slug, 'cloud')   => 'fa-solid fa-cloud',
                str_contains($slug, 'cyber'),
                str_contains($slug, 'hack'),
                str_contains($slug, 'secur')   => 'fa-solid fa-shield-halved',
                str_contains($slug, 'api')     => 'fa-solid fa-terminal',
                str_contains($slug, 'youtube'),
                str_contains($slug, 'video')   => 'fa-brands fa-youtube',
                default                        => 'fa-solid fa-layer-group',
            };
        }

        if (str_contains($icon, 'fa-solid ') || str_contains($icon, 'fa-brands ') || str_contains($icon, 'fa-regular ')) {
            return $icon;
        }

        $clean = trim((string) preg_replace('/^(fa[sbrl]?\s+)?(fa-)?/', '', $icon));
        $aliases = [
            'mobile-alt' => 'mobile-screen-button',
            'tools'      => 'screwdriver-wrench',
        ];
        $clean = $aliases[$clean] ?? $clean;

        $brands = [
            'youtube', 'facebook', 'facebook-f', 'instagram', 'twitter', 'x-twitter',
            'github', 'linkedin', 'whatsapp', 'telegram', 'google', 'apple', 'android',
            'windows', 'tiktok', 'discord',
        ];
        $prefix = in_array(strtolower($clean), $brands, true) ? 'fa-brands' : 'fa-solid';

        return "{$prefix} fa-{$clean}";
    }

    /**
     * Dynamic URL attribute for canonical link
     */
    public function getUrlAttribute(): string
    {
        if (!empty($this->slug)) {
            return url('/' . ltrim($this->slug, '/'));
        }

        return match ($this->id) {
            1       => url('/website-developer-in-saharsa'),
            2       => url('/saas-development-in-saharsa'),
            3       => url('/cybersecurity-services-in-saharsa'),
            4       => url('/api-development-in-saharsa'),
            5       => url('/software-developer-in-saharsa'),
            default => url('/services/' . $this->id),
        };
    }

    /**
     * Auto-generate slug if not provided on save
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($service) {
            if (empty($service->slug) && !empty($service->title)) {
                $service->slug = Str::slug($service->title);
            }
        });
    }
}
