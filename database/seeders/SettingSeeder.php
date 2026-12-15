<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'site_name' => 'AmanProjects',
            'site_title' => 'AmanProjects | Home',
            'meta_description' => 'Personal portfolio website',
            'meta_keywords' => 'portfolio, developer, web development',
            'favicon' => '',
            'logo' => '',
            'maintenance_mode' => '0',
            'primary_color' => '#ff6600',
            'secondary_color' => '#0d1b2a',
            'about_enabled' => '1',
            'skills_enabled' => '1',
            'projects_enabled' => '1',
            'how_we_work_enabled' => '1',
            'blog_enabled' => '1',
            'contact_enabled' => '1',
            'stats_enabled' => '1',
            'services_enabled' => '1',
            'videos_enabled' => '1',
            'pricing_enabled' => '1',
            'testimonials_enabled' => '1',
            'why_us_enabled' => '1',
            'site_tagline' => 'Custom Software, SaaS & Tech Solutions',
            'hero_cta_text' => 'Explore Services',
            'hero_cta_url' => '#services',
            'youtube_channel' => 'https://youtube.com/@SafeBanda',
            'subscriber_count' => '100K+',
            'video_count' => '500+',
            'views_count' => '1 Cr+',
            'maps_embed_url' => 'https://maps.google.com/maps?q=Saharsa,Bihar,India&output=embed',
        ];

        foreach ($settings as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
