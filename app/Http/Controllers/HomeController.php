<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Plan;
use App\Models\Post;
use App\Models\ProcessStep;
use App\Models\Project;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Skill;
use App\Models\Stat;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\Video;
use App\Models\WhyChooseUs;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HomeController extends Controller
{
    const CACHE_SETTINGS_TTL  = 60;   // minutes
    const CACHE_HOME_DATA_TTL = 30;   // minutes

    /**
     * Home page — cache-first data delivery with _lagcy layout & full SEO.
     */
    public function index(): View
    {
        $settings = $this->getSettings();
        $data = $this->buildPageData($settings);

        $siteNameParts = $this->splitSiteName($data->settings['site_name'] ?? 'AmanProjects');
        $cleanPhone    = $this->cleanPhone($data->profile?->phone ?? ($data->settings['whatsapp_number'] ?? '917061029304'));
        $heroProjects  = $this->buildHeroProjects($data);

        return view('welcome', compact('data', 'siteNameParts', 'cleanPhone', 'heroProjects', 'settings'));
    }

    // =========================================================================
    // SERVICES & VIDEOS CATALOG (_lagcy integrated)
    // =========================================================================

    public function servicesIndex(Request $request): View
    {
        $settings = $this->getSettings();
        $data = $this->buildPageData($settings);

        $catId = max(0, $request->integer('cat'));
        $page  = max(1, $request->integer('page', $request->integer('p', 1)));

        $services = Service::active()->get();
        $activeService = $catId > 0 ? $services->firstWhere('id', $catId) : null;

        $videosQuery = Video::with('service')->active();
        if ($catId > 0) {
            $videosQuery->where('service_id', $catId);
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $videosQuery->where(function ($sub) use ($q) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
            });
        }

        $videos = $videosQuery->paginate(9, ['*'], 'page', $page)->withQueryString();

        return view('pages.services.index', compact('services', 'activeService', 'videos', 'catId', 'settings', 'data'));
    }

    public function videos(Request $request): View
    {
        $settings = $this->getSettings();
        $data = $this->buildPageData($settings);

        $catId = max(0, $request->integer('cat'));
        $page  = max(1, $request->integer('page', $request->integer('p', 1)));

        $services = Service::active()->get();
        $activeService = $catId > 0 ? $services->firstWhere('id', $catId) : null;

        $videosQuery = Video::with('service')->active();
        if ($catId > 0) {
            $videosQuery->where('service_id', $catId);
        }
        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $videosQuery->where(function ($sub) use ($q) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
            });
        }

        $videos = $videosQuery->paginate(9, ['*'], 'page', $page)->withQueryString();

        return view('videos.index', compact('services', 'activeService', 'videos', 'catId', 'settings', 'data'));
    }

    public function videoShow(string $slug): View
    {
        $video = Video::with('service')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $video->increment('views');

        $settings = $this->getSettings();
        $data = $this->buildPageData($settings);

        $relatedVideos = Video::with('service')
            ->active()
            ->where('id', '!=', $video->id)
            ->when($video->service_id, fn ($q) => $q->orderByRaw('CASE WHEN service_id = ? THEN 0 ELSE 1 END', [$video->service_id]))
            ->take(3)
            ->get();

        return view('videos.show', compact('video', 'relatedVideos', 'settings', 'data'));
    }

    // =========================================================================
    // BLOG
    // =========================================================================

    public function blog(Request $request): View
    {
        $query = Post::with('categories')
            ->where('status', 'published')
            ->latest('published_at');

        $searchTerm = trim((string) $request->input('q', ''));
        if ($searchTerm !== '') {
            $query->where(function ($sub) use ($searchTerm) {
                $sub->where('title', 'like', "%{$searchTerm}%")
                    ->orWhere('content', 'like', "%{$searchTerm}%")
                    ->orWhere('meta_description', 'like', "%{$searchTerm}%");
            });
        }

        $posts = $query->paginate(9)->withQueryString();
        $categories = Category::orderBy('name')->get();

        $settings = $this->getSettings();
        $data     = $this->buildPageData($settings);

        return view('blog.index', compact('posts', 'categories', 'searchTerm', 'settings', 'data'));
    }

    public function blogShow(string $slug): View
    {
        $post = Post::with('categories')
            ->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        $relatedPosts = Post::with('categories')
            ->where('status', 'published')
            ->where('id', '!=', $post->id)
            ->latest('published_at')
            ->take(3)
            ->get();

        $settings = $this->getSettings();
        $data     = $this->buildPageData($settings);

        return view('blog.show', compact('post', 'relatedPosts', 'settings', 'data'));
    }

    public function categoryShow(string $slug): View
    {
        $category = Category::where('slug', $slug)->firstOrFail();

        $posts = Post::with('categories')
            ->whereHas('categories', function ($query) use ($category) {
                $query->where('categories.id', $category->id);
            })
            ->where('status', 'published')
            ->latest('published_at')
            ->paginate(9);

        $categories = Category::orderBy('name')->get();
        $searchTerm = '';

        $settings = $this->getSettings();
        $data     = $this->buildPageData($settings);

        return view('blog.index', compact('posts', 'categories', 'searchTerm', 'settings', 'category', 'data'));
    }

    // =========================================================================
    // PROJECTS
    // =========================================================================

    public function projects(): View
    {
        $projects = Project::published()
            ->orderByDesc('featured')
            ->latest()
            ->paginate(12);

        $settings = $this->getSettings();
        $data     = $this->buildPageData($settings);

        return view('project.index', compact('projects', 'settings', 'data'));
    }

    public function projectShow(string $slug): View
    {
        $project = Project::with(['albums' => function ($query) {
                $query->where('is_active', true)->orderBy('sort_order');
            }, 'albums.images'])
            ->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        $settings = $this->getSettings();
        $data     = $this->buildPageData($settings);

        return view('project.show', compact('project', 'settings', 'data'));
    }

    // =========================================================================
    // CONTACT (Supports both traditional POST and _lagcy AJAX JSON)
    // =========================================================================

    public function contact(ContactRequest $request): JsonResponse|RedirectResponse
    {
        // Honeypot bot-trap
        if ($request->filled('honeypot')) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Thank you for your message!']);
            }
            return back();
        }

        $validated = $request->validated();
        $contact = Contact::create([
            'name'       => $validated['name'],
            'email'      => $validated['email'],
            'phone'      => $validated['phone'] ?? null,
            'subject'    => !empty($validated['subject']) ? $validated['subject'] : 'Website Inquiry',
            'message'    => $validated['message'],
            'ip_address' => $request->ip(),
        ]);

        // Send Email Notification to business email if enabled
        try {
            if (Setting::get('mail_enable_notifications', true)) {
                $recipient = Setting::get('local_business_email') ?: config('mail.from.address');
                if ($recipient && filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
                    $siteName   = Setting::get('site_name', 'AmanProjects');
                    $msgName    = $contact->name;
                    $msgEmail   = $contact->email;
                    $msgPhone   = $contact->phone ?: 'N/A';
                    $msgSubject = $contact->subject ?? 'New Inquiry';
                    $msgBody    = $contact->message;

                    Mail::raw(
                        "You have received a new contact message on {$siteName}:\n\n" .
                        "Sender: {$msgName}\n" .
                        "Email: {$msgEmail}\n" .
                        "Phone: {$msgPhone}\n" .
                        "Subject: {$msgSubject}\n\n" .
                        "Message:\n{$msgBody}\n\n" .
                        "---\nSent automatically from {$siteName}",
                        function ($mail) use ($recipient, $siteName, $msgSubject, $msgEmail, $msgName) {
                            $mail->to($recipient)
                                ->replyTo($msgEmail, $msgName)
                                ->subject("[{$siteName}] New Inquiry: {$msgSubject}");
                        }
                    );
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Contact notification email could not be dispatched: ' . $e->getMessage());
        }

        $successMessage = 'Thank you! Your message has been received. We will reply within 24 hours.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $successMessage,
            ]);
        }

        return back()->with('success', $successMessage);
    }

    public function about(): View
    {
        $settings = $this->getSettings();
        $data = $this->buildPageData($settings);
        return view('pages.about', compact('data', 'settings'));
    }

    public function showContactForm(): View
    {
        $settings = $this->getSettings();
        $data = $this->buildPageData($settings);
        return view('pages.contact', compact('data', 'settings'));
    }

    public function terms(): View
    {
        $settings = $this->getSettings();
        $data = $this->buildPageData($settings);
        return view('pages.terms', compact('data', 'settings'));
    }

    public function privacy(): View
    {
        $settings = $this->getSettings();
        $data = $this->buildPageData($settings);
        return view('pages.privacy', compact('data', 'settings'));
    }

    public function apiDocs(): View
    {
        $settings = $this->getSettings();
        $data = $this->buildPageData($settings);
        $apiBaseUrl = url('/api/v1');

        return view('pages.api-docs', compact('data', 'settings', 'apiBaseUrl'));
    }

    /**
     * Dynamic Service Landing Page
     */
    public function serviceShow(string $slug): View
    {
        $service = Service::where('slug', $slug)
            ->where('is_active', true)
            ->first();

        if (!$service) {
            abort(404);
        }

        $settings = $this->getSettings();
        $data = $this->buildPageData($settings);

        $otherServices = Service::where('is_active', true)
            ->where('id', '!=', $service->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $serviceVideos = Video::active()
            ->where('service_id', $service->id)
            ->take(6)
            ->get();

        $customView = 'pages.services.' . $service->slug;
        if (view()->exists($customView)) {
            return view($customView, compact('service', 'data', 'settings', 'otherServices', 'serviceVideos'));
        }

        return view('pages.services.show', compact('service', 'data', 'settings', 'otherServices', 'serviceVideos'));
    }

    // =========================================================================
    // PRIVATE — CACHE HELPERS
    // =========================================================================

    private function buildPageData(array $settings): object
    {
        $ttl = now()->addMinutes(self::CACHE_HOME_DATA_TTL);

        $user = Cache::remember('ap_user_data', $ttl, function () {
            return User::with([
                'profile',
                'socialLinks' => function ($query) {
                    $query->where('is_active', true)->orderBy('name');
                }
            ])->first();
        });

        $data = (object) [
            'user'        => $user,
            'profile'     => $user?->profile,
            'socialLinks' => $user?->socialLinks ?? collect(),
            'settings'    => $settings,
        ];

        if ($settings['skills_enabled']) {
            $data->skills = Cache::remember('ap_skills', $ttl, function () {
                return Skill::where('show', true)
                    ->orderBy('category')
                    ->orderBy('name')
                    ->get();
            });
        }

        if ($settings['projects_enabled']) {
            $data->projects = Cache::remember('ap_projects', $ttl, function () {
                return Project::where('status', 'published')
                    ->orderByDesc('featured')
                    ->latest()
                    ->get();
            });
        }

        if ($settings['blog_enabled']) {
            $data->posts = Cache::remember('ap_posts', $ttl, function () {
                return Post::with('categories')
                    ->where('status', 'published')
                    ->latest('published_at')
                    ->take(3)
                    ->get();
            });
        }

        if ($settings['stats_enabled']) {
            $data->stats = Cache::remember('ap_stats', $ttl, function () {
                return Stat::all();
            });
        }

        if ($settings['services_enabled']) {
            $data->services = Cache::remember('ap_services', $ttl, function () {
                return Service::active()->get();
            });
        }

        if ($settings['videos_enabled'] ?? true) {
            $data->videos = Cache::remember('ap_featured_videos', $ttl, function () {
                $featured = Video::with('service')->featured()->take(6)->get();
                if ($featured->isEmpty()) {
                    return Video::with('service')->active()->take(6)->get();
                }
                return $featured;
            });
        }

        if ($settings['pricing_enabled']) {
            $data->plans = Cache::remember('ap_plans', $ttl, function () {
                return Plan::all();
            });
        }

        if ($settings['testimonials_enabled']) {
            $data->testimonials = Cache::remember('ap_testimonials', $ttl, function () {
                return Testimonial::all();
            });
        }

        if ($settings['why_us_enabled']) {
            $data->whys = Cache::remember('ap_whys', $ttl, function () {
                return WhyChooseUs::all();
            });
        }

        if ($settings['how_we_work_enabled']) {
            $data->steps = Cache::remember('ap_steps', $ttl, function () {
                return ProcessStep::orderBy('num')->get();
            });
        }

        return $data;
    }

    private function getSettings(): array
    {
        return Cache::remember('ap_settings', now()->addMinutes(self::CACHE_SETTINGS_TTL), function () {
            return Setting::getMany([
                'site_name'                  => 'AmanProjects',
                'site_title'                 => 'AmanProjects | Custom Software & Web Development in Saharsa, Bihar',
                'site_tagline'               => 'Custom Software, SaaS & Tech Solutions',
                'about_text'                 => 'AmanProjects builds custom software, SaaS platforms, cybersecurity audits, and practical technical tutorials in simple Hindi & English.',
                'meta_description'           => 'AmanProjects (Aman Saharsa) is a leading software company based in Saharsa, Bihar. We specialize in custom software, SaaS products, web development, and cybersecurity solutions.',
                'meta_keywords'              => 'aman projects, aman saharsa, aman projects saharsa, aman projects saharsa bihar, aman projects bihar, software company saharsa, web development bihar, technical aman, laravel developer bihar',
                'meta_author'                => 'AmanProjects',
                'meta_robots'                => 'index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1',
                'favicon'                    => '',
                'apple_touch_icon'           => '',
                'logo'                       => '',
                'logo_dark'                  => '',
                'og_image'                   => '',
                'og_title'                   => '',
                'og_description'             => '',
                'twitter_card_type'          => 'summary_large_image',
                'twitter_creator'            => '@AmanProjects',
                'google_site_verification'   => '',
                'bing_site_verification'     => '',
                'google_analytics_id'        => '',
                'google_tag_manager_id'      => '',
                'custom_head_scripts'        => '',
                'custom_footer_scripts'      => '',
                'primary_color'              => '#ff6600',
                'secondary_color'            => '#0d1b2a',
                'whatsapp_number'            => '+91 7061029304',
                'local_business_address'     => 'Saharsa, Bihar, India',
                'local_business_locality'    => 'Saharsa',
                'local_business_region'      => 'Bihar',
                'local_business_postal_code' => '852201',
                'local_business_country'     => 'India',
                'local_business_phone'       => '+91 7061029304',
                'local_business_email'       => 'contact@amanprojects.com',
                'local_business_lat'         => '25.8835',
                'local_business_lng'         => '86.6006',
                'youtube_channel'            => 'https://youtube.com/@SafeBanda',
                'facebook_url'               => '',
                'instagram_url'              => '',
                'twitter_url'                => '',
                'maps_embed_url'             => 'https://maps.google.com/maps?q=Saharsa,Bihar,India&output=embed',
                'subscriber_count'           => '100K+',
                'video_count'                => '500+',
                'views_count'                => '1 Cr+',
                'about_enabled'              => true,
                'skills_enabled'             => true,
                'projects_enabled'           => true,
                'how_we_work_enabled'        => true,
                'blog_enabled'               => true,
                'contact_enabled'            => true,
                'stats_enabled'              => true,
                'services_enabled'           => true,
                'videos_enabled'             => true,
                'pricing_enabled'            => true,
                'testimonials_enabled'       => true,
                'why_us_enabled'             => true,
                'hero_badge'                 => 'Trusted Software Partner from Saharsa, Bihar',
                'hero_title_line1'           => 'We Build.',
                'hero_title_line2'           => 'We Scale.',
                'hero_title_line3'           => 'We Secure.',
                'hero_subtitle'              => 'AmanProjects is a premier digital engineering & tech agency in Saharsa, Bihar. We turn your ideas into powerful custom software, SaaS products, and security solutions.',
                'hero_cta1_text'             => 'Explore Services',
                'hero_cta1_link'             => '#services',
                'hero_cta2_text'             => 'Watch Videos',
                'hero_cta2_link'             => '/services',
                'hero_trust1'                => '20+ Projects Delivered',
                'hero_trust2'                => 'Security-First Approach',
                'hero_trust3'                => 'Made in India',
                'services_badge'             => 'What We Do',
                'services_title'             => 'Our Services',
                'services_subtitle'          => 'We deliver end-to-end digital solutions tailored for startups, SMBs, and enterprises — built for performance, security, and scale.',
                'services_cta_title'         => 'Need Something Custom?',
                'services_cta_desc'          => "Every great product starts with a conversation. Let's discuss yours.",
                'services_cta_btn_text'      => 'Start a Project',
                'services_cta_btn_link'      => '#contact',
            ]);
        });
    }

    private function splitSiteName(string $siteName): array
    {
        if (preg_match('/^([A-Z][a-z]+)([A-Z].*)$/', $siteName, $matches)) {
            return [$matches[1], $matches[2]];
        }
        if (str_contains($siteName, ' ')) {
            $parts = explode(' ', $siteName, 2);
            return [$parts[0], $parts[1]];
        }
        return [$siteName, ''];
    }

    private function cleanPhone(string $phone): string
    {
        return preg_replace('/[^0-9]/', '', $phone) ?: '917061029304';
    }

    private function buildHeroProjects(object $data): array
    {
        $colors = ['#ff6600', '#1a73e8', '#28a745', '#6f42c1', '#fd7e14'];

        if (isset($data->projects) && $data->projects->isNotEmpty()) {
            return $data->projects->map(function ($proj, $idx) use ($colors) {
                return [
                    'name'      => $proj->title,
                    'desc'      => Str::limit(strip_tags((string) $proj->description), 80),
                    'color'     => $colors[$idx % count($colors)],
                    'url'       => $proj->live_demo_link ?: route('project.show', $proj->slug),
                    'thumbnail' => $proj->thumbnail_image,
                    'slug'      => $proj->slug,
                ];
            })->toArray();
        }

        return [
            ['name' => 'AP Coaching', 'desc' => 'Coaching Centre Management SaaS', 'color' => '#ff6600', 'url' => '#services', 'thumbnail' => null, 'slug' => null],
            ['name' => 'AP Library', 'desc' => 'Library Seat Booking Platform', 'color' => '#1a73e8', 'url' => '#services', 'thumbnail' => null, 'slug' => null],
            ['name' => 'SecureAudit', 'desc' => 'Cybersecurity Audit Dashboard', 'color' => '#28a745', 'url' => '#services', 'thumbnail' => null, 'slug' => null],
        ];
    }

    public static function renderHeadline(?string $line): string
    {
        if (empty($line)) {
            return '';
        }
        $words = explode(' ', trim($line));
        if (count($words) > 1) {
            $last = array_pop($words);
            return e(implode(' ', $words)) . ' <span class="tb-gradient-text">' . e($last) . '</span>';
        }
        return '<span class="tb-gradient-text">' . e($line) . '</span>';
    }

    public static function flushCache(?string $key = null): void
    {
        if ($key) {
            Cache::forget($key);
            if ($key === 'ap_videos') {
                Cache::forget('ap_featured_videos');
            }
            Cache::forget('ap_llms_txt');
            Cache::forget('ap_llms_full_txt');
        } else {
            $keys = [
                'ap_settings', 'ap_user_data', 'ap_skills', 'ap_projects',
                'ap_posts', 'ap_stats', 'ap_services', 'ap_videos', 'ap_featured_videos',
                'ap_plans', 'ap_testimonials', 'ap_whys', 'ap_steps',
                'ap_schema_testimonials', 'ap_schema_projects', 'ap_schema_videos',
                'ap_llms_txt', 'ap_llms_full_txt',
            ];
            foreach ($keys as $k) {
                Cache::forget($k);
            }
        }
    }
}
