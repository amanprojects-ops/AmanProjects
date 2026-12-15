<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Video;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class LlmsController extends Controller
{
    /**
     * Serve /llms.txt per the llms.txt specification for AI Search Engines (ChatGPT, Perplexity, Claude, Gemini).
     */
    public function index(): Response
    {
        $content = Cache::remember('ap_llms_txt', now()->addMinutes(30), function () {
            $settings = Setting::getMany([
                'site_name'              => 'AmanProjects',
                'site_tagline'           => 'Custom Software, SaaS & Tech Solutions',
                'meta_description'       => 'AmanProjects builds custom software, SaaS platforms, web applications and mobile applications from Saharsa, Bihar, India.',
                'local_business_address' => 'Saharsa, Bihar, India',
                'local_business_email'   => 'contact@amanprojects.com',
                'local_business_phone'   => '+91 7061029304',
                'youtube_channel'        => 'https://youtube.com/@safebanda',
            ]);

            $services = Service::active()->get();
            $projects = Project::published()->orderByDesc('featured')->latest()->take(10)->get();
            $videos   = Video::active()->take(10)->get();
            $posts    = Post::where('status', 'published')->latest('published_at')->take(10)->get();

            $lines = [];
            $lines[] = '# ' . $settings['site_name'];
            $lines[] = '';
            $lines[] = '> ' . $settings['meta_description'];
            $lines[] = '';
            $lines[] = '- Website: ' . url('/');
            $lines[] = '- Tagline: ' . $settings['site_tagline'];
            $lines[] = '- Location: ' . $settings['local_business_address'];
            if (!empty($settings['local_business_email'])) {
                $lines[] = '- Contact Email: ' . $settings['local_business_email'];
            }
            if (!empty($settings['local_business_phone'])) {
                $lines[] = '- Phone / WhatsApp: ' . $settings['local_business_phone'];
            }
            if (!empty($settings['youtube_channel'])) {
                $lines[] = '- YouTube Channel: ' . $settings['youtube_channel'];
            }
            $lines[] = '- Full AI Index: ' . url('/llms-full.txt');
            $lines[] = '- XML Sitemap: ' . url('/sitemap.xml');
            $lines[] = '';

            $lines[] = '## Core Pages';
            $lines[] = '- [Home](' . url('/') . '): Overview of services, featured videos, projects, pricing, and contact.';
            $lines[] = '- [Services & Video Library](' . route('services.index') . '): Complete catalog of services and video tutorials.';
            $lines[] = '- [Videos](' . route('videos.index') . '): Bilingual Hindi & English tech tutorials and product demos.';
            $lines[] = '- [Projects Portfolio](' . route('projects') . '): Case studies, SaaS products, and web applications.';
            $lines[] = '- [Blog & Engineering Insights](' . route('blog') . '): Technical tutorials, security guides, and software articles.';
            $lines[] = '- [About Us](' . route('about') . '): Leadership bio, engineering mission, and FAQs.';
            $lines[] = '- [Contact Us](' . route('contact') . '): Direct inquiry form, WhatsApp, phone, and office location.';
            $lines[] = '';

            if ($services->isNotEmpty()) {
                $lines[] = '## Services';
                foreach ($services as $svc) {
                    $lines[] = '- [' . $svc->title . '](' . $svc->url . '): ' . Str::limit(strip_tags((string) ($svc->desc ?? '')), 180);
                }
                $lines[] = '';
            }

            if ($projects->isNotEmpty()) {
                $lines[] = '## Featured Projects';
                foreach ($projects as $proj) {
                    $lines[] = '- [' . $proj->title . '](' . route('project.show', $proj->slug) . '): ' . Str::limit(strip_tags((string) ($proj->description ?? '')), 160);
                }
                $lines[] = '';
            }

            if ($videos->isNotEmpty()) {
                $lines[] = '## Tutorials & Videos';
                foreach ($videos as $vid) {
                    $lines[] = '- [' . $vid->title . '](' . route('videos.show', $vid->slug) . '): ' . Str::limit(strip_tags((string) ($vid->description ?? '')), 140);
                }
                $lines[] = '';
            }

            if ($posts->isNotEmpty()) {
                $lines[] = '## Recent Blog Articles';
                foreach ($posts as $post) {
                    $lines[] = '- [' . $post->title . '](' . route('blog.show', $post->slug) . '): ' . Str::limit(strip_tags((string) ($post->meta_description ?: $post->content)), 150);
                }
                $lines[] = '';
            }

            return implode("\n", $lines);
        });

        return response($content, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    /**
     * Serve /llms-full.txt with detailed structured answers, pricing tiers, FAQs, and catalog details for AI retrieval.
     */
    public function full(): Response
    {
        $content = Cache::remember('ap_llms_full_txt', now()->addMinutes(30), function () {
            $settings = Setting::getMany([
                'site_name'              => 'AmanProjects',
                'site_title'             => 'AmanProjects | Custom Software & Web Development',
                'meta_description'       => 'AmanProjects builds custom software, SaaS platforms, web applications, and cybersecurity solutions from Saharsa, Bihar, India.',
                'about_text'             => '',
                'local_business_address' => 'Saharsa, Bihar, India',
                'local_business_email'   => 'contact@amanprojects.com',
                'local_business_phone'   => '+91 7061029304',
            ]);

            $services = Service::active()->get();
            $projects = Project::published()->get();
            $videos   = Video::with('service')->active()->get();
            $posts    = Post::with('categories')->where('status', 'published')->latest('published_at')->get();

            $lines = [];
            $lines[] = '# ' . $settings['site_title'] . ' — Full Knowledge Base';
            $lines[] = '';
            $lines[] = $settings['meta_description'];
            if (!empty($settings['about_text'])) {
                $lines[] = '';
                $lines[] = $settings['about_text'];
            }
            $lines[] = '';
            $lines[] = 'Location: ' . $settings['local_business_address'];
            $lines[] = 'Contact: ' . $settings['local_business_email'] . ' | ' . $settings['local_business_phone'];
            $lines[] = '';

            foreach ($services as $svc) {
                $lines[] = '## Service: ' . $svc->title . ($svc->title_hi ? " ({$svc->title_hi})" : '');
                $lines[] = 'URL: ' . $svc->url;
                if (!empty($svc->tagline)) {
                    $lines[] = 'Tagline: ' . $svc->tagline;
                }
                if (!empty($svc->desc)) {
                    $lines[] = 'Summary: ' . strip_tags($svc->desc);
                }
                if (!empty($svc->features) && is_array($svc->features)) {
                    $lines[] = 'Key Features:';
                    foreach ($svc->features as $feat) {
                        $lines[] = '- ' . $feat;
                    }
                }
                if (!empty($svc->pricing_tiers) && is_array($svc->pricing_tiers)) {
                    $lines[] = 'Pricing Tiers:';
                    foreach ($svc->pricing_tiers as $tier) {
                        $lines[] = '- ' . ($tier['name'] ?? 'Plan') . ': ' . ($tier['price'] ?? '') . (!empty($tier['period']) ? ' (' . $tier['period'] . ')' : '');
                    }
                }
                if (!empty($svc->faqs) && is_array($svc->faqs)) {
                    $lines[] = 'FAQs:';
                    foreach ($svc->faqs as $faq) {
                        $lines[] = '- Q: ' . ($faq['question'] ?? '');
                        $lines[] = '  A: ' . ($faq['answer'] ?? '');
                    }
                }
                $lines[] = '';
            }

            if ($projects->isNotEmpty()) {
                $lines[] = '## Software Projects & Case Studies';
                foreach ($projects as $proj) {
                    $lines[] = '### ' . $proj->title;
                    $lines[] = 'URL: ' . route('project.show', $proj->slug);
                    if (!empty($proj->tech_stack_tags)) {
                        $lines[] = 'Tech Stack: ' . $proj->tech_stack_tags;
                    }
                    $lines[] = Str::limit(strip_tags((string) $proj->description), 400);
                    $lines[] = '';
                }
            }

            if ($videos->isNotEmpty()) {
                $lines[] = '## Video Tutorials & Demos';
                foreach ($videos as $vid) {
                    $lines[] = '- ' . $vid->title . ' (' . ($vid->duration ?: 'Video') . ') — ' . route('videos.show', $vid->slug) . ' | YouTube: ' . $vid->watch_url;
                    if (!empty($vid->description)) {
                        $lines[] = '  ' . Str::limit(strip_tags($vid->description), 220);
                    }
                }
                $lines[] = '';
            }

            if ($posts->isNotEmpty()) {
                $lines[] = '## Published Articles';
                foreach ($posts as $post) {
                    $lines[] = '### ' . $post->title;
                    $lines[] = 'URL: ' . route('blog.show', $post->slug);
                    $lines[] = Str::limit(strip_tags((string) ($post->meta_description ?: $post->content)), 350);
                    $lines[] = '';
                }
            }

            return implode("\n", $lines);
        });

        return response($content, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
