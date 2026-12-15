<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\Setting;
use App\Models\Video;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class LagcyIntegrationSeeder extends Seeder
{
    /**
     * Safely integrate _lagcy settings, service metadata, and video library entries
     * without overwriting existing AmanProjects records.
     */
    public function run(): void
    {
        // 1. Ensure _lagcy-compatible settings keys exist without overwriting customized values
        $lagcyDefaults = [
            'site_tagline'       => 'Custom Software, SaaS & Tech Solutions',
            'about_text'         => 'AmanProjects builds custom software, SaaS platforms, cybersecurity audits, and practical technical tutorials in simple Hindi & English.',
            'hero_cta_text'      => 'Explore Services',
            'hero_cta_url'       => '#services',
            'youtube_channel'    => 'https://youtube.com/@SafeBanda',
            'facebook_url'       => '',
            'instagram_url'      => '',
            'twitter_url'        => '',
            'maps_embed_url'     => 'https://maps.google.com/maps?q=Saharsa,Bihar,India&output=embed',
            'subscriber_count'   => '100K+',
            'video_count'        => '500+',
            'views_count'        => '1 Cr+',
            'videos_enabled'     => '1',
            'primary_color'      => '#ff6600',
            'secondary_color'    => '#0d1b2a',
        ];

        foreach ($lagcyDefaults as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }

        // 2. Safely enrich existing services with _lagcy icon/accent_color/Hindi metadata if empty
        $serviceEnhancements = [
            'website-developer-in-saharsa' => [
                'title_hi'     => 'वेब डेवलपमेंट',
                'icon'         => 'code',
                'accent_color' => '#1a73e8',
            ],
            'app-developer-in-saharsa' => [
                'title_hi'     => 'मोबाइल ऐप डेवलपमेंट',
                'icon'         => 'mobile-screen-button',
                'accent_color' => '#6f42c1',
            ],
            'saas-development-in-saharsa' => [
                'title_hi'     => 'SaaS प्लेटफॉर्म डेवलपमेंट',
                'icon'         => 'cloud',
                'accent_color' => '#ff6600',
            ],
            'cybersecurity-services-in-saharsa' => [
                'title_hi'     => 'साइबर सिक्योरिटी और ऑडिट',
                'icon'         => 'shield-halved',
                'accent_color' => '#ff0000',
            ],
            'api-development-in-saharsa' => [
                'title_hi'     => 'API डेवलपमेंट और इंटीग्रेशन',
                'icon'         => 'terminal',
                'accent_color' => '#28a745',
            ],
            'software-developer-in-saharsa' => [
                'title_hi'     => 'कस्टम सॉफ्टवेयर सॉल्यूशंस',
                'icon'         => 'screwdriver-wrench',
                'accent_color' => '#fd7e14',
            ],
        ];

        foreach ($serviceEnhancements as $slug => $fields) {
            $service = Service::where('slug', $slug)->first();
            if ($service) {
                $updates = [];
                if (empty($service->title_hi)) {
                    $updates['title_hi'] = $fields['title_hi'];
                }
                if (empty($service->icon) || $service->icon === 'fa-solid fa-layer-group') {
                    $updates['icon'] = $fields['icon'];
                }
                if (empty($service->accent_color) || $service->accent_color === '#ff6600') {
                    $updates['accent_color'] = $fields['accent_color'];
                }
                if (!empty($updates)) {
                    $service->update($updates);
                }
            }
        }

        // 3. Seed videos only if the videos table is currently empty
        if (Video::count() === 0) {
            $firstServiceId = Service::orderBy('sort_order')->value('id');
            $servicesBySlug = Service::pluck('id', 'slug');

            $videos = [
                [
                    'service_id'       => $servicesBySlug['website-developer-in-saharsa'] ?? $firstServiceId,
                    'title'            => 'Modern Full-Stack Web Architecture with Laravel & Blade',
                    'description'      => 'Learn how we engineer high-speed, SEO-first web portals and scalable backends in Hindi & English.',
                    'youtube_id'       => 'dQw4w9WgXcQ',
                    'duration'         => '15:30',
                    'is_featured'      => true,
                    'is_active'        => true,
                    'sort_order'       => 1,
                    'meta_description' => 'Step-by-step walkthrough of modern Laravel web application architecture, performance optimization, and clean SEO markup.',
                ],
                [
                    'service_id'       => $servicesBySlug['cybersecurity-services-in-saharsa'] ?? $firstServiceId,
                    'title'            => 'OWASP Top 10 Web Security Checklist for Production Apps',
                    'description'      => 'Practical cybersecurity audit steps covering CSRF, XSS prevention, SQL injection defense, and rate limiting.',
                    'youtube_id'       => 'dQw4w9WgXcQ',
                    'duration'         => '12:45',
                    'is_featured'      => true,
                    'is_active'        => true,
                    'sort_order'       => 2,
                    'meta_description' => 'Essential OWASP Top 10 cybersecurity audit checklist for Laravel and modern web applications.',
                ],
                [
                    'service_id'       => $servicesBySlug['saas-development-in-saharsa'] ?? $firstServiceId,
                    'title'            => 'Multi-Tenant SaaS Platform Architecture Explained',
                    'description'      => 'How to design tenant isolation, subscription billing, and Redis caching for fast B2B SaaS products.',
                    'youtube_id'       => 'dQw4w9WgXcQ',
                    'duration'         => '18:20',
                    'is_featured'      => true,
                    'is_active'        => true,
                    'sort_order'       => 3,
                    'meta_description' => 'Complete guide to multi-tenant SaaS database design, subscription billing, and cloud scaling.',
                ],
                [
                    'service_id'       => $servicesBySlug['api-development-in-saharsa'] ?? $firstServiceId,
                    'title'            => 'RESTful API & Payment Gateway Integration Best Practices',
                    'description'      => 'Build secure, idempotent REST APIs with Sanctum token authentication and webhook verification.',
                    'youtube_id'       => 'dQw4w9WgXcQ',
                    'duration'         => '10:15',
                    'is_featured'      => false,
                    'is_active'        => true,
                    'sort_order'       => 4,
                    'meta_description' => 'REST API design and Razorpay/WhatsApp webhook integration best practices for web and mobile apps.',
                ],
            ];

            foreach ($videos as $idx => $item) {
                $item['slug'] = Str::slug($item['title']);
                $item['published_at'] = now()->subDays(4 - $idx);
                Video::firstOrCreate(['slug' => $item['slug']], $item);
            }
        }

        Setting::clearCache();
        Cache::forget('ap_services');
        Cache::forget('ap_videos');
        Cache::forget('ap_featured_videos');
    }
}
