@extends('layouts.app')

@php
    $siteName = $data->settings['site_name'] ?? 'AmanProjects';
    $siteTitle = $data->settings['site_title'] ?? ($siteName . ' — Custom Software, SaaS & Tech Tutorials');
    $metaDesc = $data->settings['meta_description'] ?? 'AmanProjects builds high-speed custom software, SaaS platforms, cybersecurity solutions, and Hindi/English tech tutorials.';
    $metaKeywords = $data->settings['meta_keywords'] ?? 'aman projects, software company saharsa, web development bihar, saas development, cybersecurity, tech tutorials';
    $youtubeUrl = $data->settings['youtube_channel'] ?? '';
    $services = $data->services ?? collect();
    $videos = $data->videos ?? collect();
    $projects = $data->projects ?? collect();
    $posts = $data->posts ?? collect();
    $stats = $data->stats ?? collect();
    $plans = $data->plans ?? collect();
    $testimonials = $data->testimonials ?? collect();
    $whys = $data->whys ?? collect();
    $steps = $data->steps ?? collect();
    $skills = $data->skills ?? collect();

    $faqItems = [
        [
            'q' => "What services does {$siteName} offer?",
            'a' => "{$siteName} provides custom web development, mobile app development, multi-tenant SaaS engineering, ethical hacking & OWASP security audits, REST/GraphQL API integrations, and practical technical video tutorials.",
        ],
        [
            'q' => "Where is {$siteName} based and do you work remotely?",
            'a' => "{$siteName} is based in " . ($data->profile?->location ?? ($data->settings['local_business_address'] ?? 'Saharsa, Bihar, India')) . " and works with clients locally across Bihar as well as remotely across India and worldwide.",
        ],
        [
            'q' => "What technologies does {$siteName} specialize in?",
            'a' => 'We specialize in Laravel (PHP 8+), React, Next.js, Flutter, MySQL, PostgreSQL, Redis, REST APIs, and OWASP security hardening on AWS and DigitalOcean.',
        ],
        [
            'q' => "How much does a custom website or software project cost?",
            'a' => 'Starter websites begin at ₹4,999–₹7,999, while custom dynamic portals, mobile apps, and multi-tenant SaaS platforms are scoped transparently by milestone. Contact us for a tailored quote.',
        ],
        [
            'q' => "How can I contact {$siteName}?",
            'a' => 'You can send a message through our contact form below, visit our Contact page, email us directly, or start a WhatsApp chat for quick consultation.',
        ],
    ];
@endphp

@section('title', $siteTitle)
@section('meta_description', $metaDesc)
@section('meta_keywords', $metaKeywords)

@push('schema')
@php
    $homeGraph = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebPage',
                '@id' => url('/') . '/#webpage',
                'url' => url('/'),
                'name' => $siteTitle,
                'description' => $metaDesc,
                'isPartOf' => ['@id' => url('/') . '/#website'],
                'about' => ['@id' => url('/') . '/#organization'],
            ],
            [
                '@type' => 'FAQPage',
                '@id' => url('/') . '/#faqpage',
                'mainEntity' => array_map(fn ($f) => [
                    '@type' => 'Question',
                    'name' => $f['q'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $f['a'],
                    ],
                ], $faqItems),
            ],
        ],
    ];

    if ($projects->isNotEmpty()) {
        $homeGraph['@graph'][] = [
            '@type' => 'ItemList',
            'name' => $siteName . ' Featured Projects',
            'itemListElement' => $projects->take(6)->values()->map(fn ($p, $idx) => [
                '@type' => 'ListItem',
                'position' => $idx + 1,
                'item' => [
                    '@type' => 'SoftwareApplication',
                    'name' => $p->title,
                    'description' => \Illuminate\Support\Str::limit(strip_tags((string) $p->description), 260),
                    'url' => route('project.show', $p->slug),
                    'applicationCategory' => 'WebApplication',
                    'operatingSystem' => 'Web',
                ],
            ])->toArray(),
        ];
    }

    if ($videos->isNotEmpty()) {
        $homeGraph['@graph'][] = [
            '@type' => 'ItemList',
            'name' => $siteName . ' Featured Videos',
            'itemListElement' => $videos->values()->map(function ($v, $idx) {
                $vo = [
                    '@type' => 'VideoObject',
                    'name' => $v->title,
                    'description' => \Illuminate\Support\Str::limit(strip_tags((string) ($v->description ?: $v->title)), 250),
                    'thumbnailUrl' => [$v->thumbnail_url],
                    'uploadDate' => ($v->published_at ?? $v->created_at ?? now())->toIso8601String(),
                    'embedUrl' => $v->embed_url,
                    'contentUrl' => $v->watch_url,
                    'url' => route('videos.show', $v->slug),
                ];
                if ($v->iso_duration) {
                    $vo['duration'] = $v->iso_duration;
                }
                return [
                    '@type' => 'ListItem',
                    'position' => $idx + 1,
                    'item' => $vo,
                ];
            })->toArray(),
        ];
    }
@endphp
<script type="application/ld+json">{!! json_encode($homeGraph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')

{{-- ==================== HERO SECTION (_lagcy) ==================== --}}
<section class="tb-hero" id="home">
    <div class="tb-hero-bg">
        <div class="tb-hero-particles"></div>
        <div class="tb-hero-overlay"></div>
    </div>
    <div class="container position-relative" style="z-index:1;">
        <div class="row align-items-center py-5" style="min-height: calc(100vh - 74px);">
            <div class="col-lg-7 col-md-8">
                <div class="tb-hero-content">
                    <div class="tb-hero-badge mb-3">
                        <i class="fa-solid fa-bolt"></i>
                        <span>{{ $data->settings['hero_badge'] ?? 'Trusted Software Partner from Saharsa, Bihar' }}</span>
                    </div>

                    <h1 class="tb-hero-title">
                        {!! \App\Http\Controllers\HomeController::renderHeadline($data->settings['hero_title_line1'] ?? 'We Build.') !!}<br>
                        {!! \App\Http\Controllers\HomeController::renderHeadline($data->settings['hero_title_line2'] ?? 'We Scale.') !!}<br>
                        {!! \App\Http\Controllers\HomeController::renderHeadline($data->settings['hero_title_line3'] ?? 'We Secure.') !!}
                    </h1>

                    <p class="tb-hero-subtitle mt-3">
                        {{ $data->settings['hero_subtitle'] ?? $metaDesc }}
                    </p>

                    <div class="tb-hero-actions mt-4 d-flex flex-wrap gap-3">
                        <a href="{{ $data->settings['hero_cta1_link'] ?? '#services' }}" class="btn tb-btn-primary btn-lg px-4">
                            <i class="fa-solid fa-rocket me-2"></i>{{ $data->settings['hero_cta1_text'] ?? 'Explore Services' }}
                        </a>
                        <a href="{{ $data->settings['hero_cta2_link'] ?? route('services.index') }}" class="btn tb-btn-outline-light btn-lg px-4">
                            <i class="fa-solid fa-play me-2"></i>{{ $data->settings['hero_cta2_text'] ?? 'Watch Videos' }}
                        </a>
                    </div>

                    <div class="tb-hero-trust">
                        <span class="tb-hero-trust-item">
                            <i class="fa-solid fa-circle-check"></i> {{ $data->settings['hero_trust1'] ?? '20+ Projects Delivered' }}
                        </span>
                        <span class="tb-hero-trust-item">
                            <i class="fa-solid fa-shield-halved"></i> {{ $data->settings['hero_trust2'] ?? 'Security-First Approach' }}
                        </span>
                        <span class="tb-hero-trust-item">
                            <i class="fa-solid fa-location-dot"></i> {{ $data->settings['hero_trust3'] ?? 'Made in India' }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="col-lg-5 col-md-4 d-none d-md-flex justify-content-center">
                <div class="tb-hero-visual">
                    <div class="tb-hero-card">
                        <div class="text-center mb-3">
                            @if(!empty($youtubeUrl))
                                <i class="fa-brands fa-youtube tb-hero-yt-icon" style="color:#ff0000;"></i>
                            @else
                                <i class="fa-solid fa-laptop-code tb-hero-yt-icon"></i>
                            @endif
                            <h2 class="h5 text-white mb-1">{{ $siteName }}</h2>
                            <p class="small mb-0" style="color:rgba(255,255,255,0.68);">
                                {{ $data->settings['site_tagline'] ?? 'Custom Software, SaaS & Tech Solutions' }}
                            </p>
                        </div>

                        <div class="tb-hero-stats-mini mb-3">
                            <div class="tb-mini-stat">
                                <span class="num">{{ $data->settings['subscriber_count'] ?? '100K+' }}</span>
                                <span class="label">Community</span>
                            </div>
                            <div class="tb-mini-stat">
                                <span class="num">{{ $data->settings['video_count'] ?? '500+' }}</span>
                                <span class="label">Videos</span>
                            </div>
                            <div class="tb-mini-stat">
                                <span class="num">{{ $data->settings['views_count'] ?? '1 Cr+' }}</span>
                                <span class="label">Views</span>
                            </div>
                        </div>

                        @if(!empty($heroProjects))
                            @php $leadHeroProj = $heroProjects[0]; @endphp
                            <div class="p-3 rounded-3" style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.1);">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge" style="background:var(--tb-primary);">Featured Build</span>
                                    <span class="small" style="color:#4da3ff;"><i class="fa-solid fa-circle me-1" style="font-size:0.55rem;"></i>Live</span>
                                </div>
                                <div class="fw-bold text-white">{{ $leadHeroProj['name'] }}</div>
                                <div class="small" style="color:rgba(255,255,255,0.65);">{{ $leadHeroProj['desc'] }}</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="tb-scroll-indicator">
        <a href="#stats" aria-label="Scroll to stats"><i class="fa-solid fa-chevron-down"></i></a>
    </div>
</section>

{{-- ==================== STATS SECTION ==================== --}}
@if($data->settings['stats_enabled'] ?? true)
<section class="tb-stats py-5" id="stats">
    <div class="container">
        <div class="row g-4 text-center">
            @php
                $displayStats = $stats->isNotEmpty() ? $stats : collect([
                    (object)['value' => 20, 'suffix' => '+', 'label' => 'Projects Delivered', 'icon' => 'fa-solid fa-rocket'],
                    (object)['value' => 10, 'suffix' => '+', 'label' => 'Happy Clients', 'icon' => 'fa-solid fa-users'],
                    (object)['value' => 3,  'suffix' => '+', 'label' => 'Years Experience', 'icon' => 'fa-solid fa-clock'],
                    (object)['value' => 10, 'suffix' => '+', 'label' => 'Technologies', 'icon' => 'fa-solid fa-code'],
                ]);
            @endphp
            @foreach($displayStats as $stat)
                @php
                    $rawIcon = $stat->icon ?? 'fa-solid fa-chart-line';
                    $isFaClass = str_contains($rawIcon, 'fa-');
                @endphp
                <div class="col-6 col-md-3">
                    <div class="tb-stat-card">
                        <div class="tb-stat-icon">
                            @if($isFaClass)
                                <i class="{{ $rawIcon }}"></i>
                            @else
                                <i class="fa-solid fa-chart-line"></i>
                            @endif
                        </div>
                        <div class="tb-stat-number" data-count="{{ (int) $stat->value }}" data-suffix="{{ $stat->suffix ?? '+' }}">
                            {{ number_format((int) $stat->value) }}{{ $stat->suffix ?? '+' }}
                        </div>
                        <div class="tb-stat-label">{{ $stat->label }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ==================== SERVICES SECTION (_lagcy cards) ==================== --}}
@if(($data->settings['services_enabled'] ?? true) && $services->isNotEmpty())
<section class="tb-section tb-services-home bg-white" id="services">
    <div class="container">
        <div class="tb-section-header text-center">
            <span class="tb-section-badge">
                <i class="fa-solid fa-layer-group me-1"></i> {{ $data->settings['services_badge'] ?? 'What We Do' }}
            </span>
            <h2 class="tb-section-title">
                {!! \App\Http\Controllers\HomeController::renderHeadline($data->settings['services_title'] ?? 'Our Services') !!}
            </h2>
            <p class="tb-section-subtitle">
                {{ $data->settings['services_subtitle'] ?? 'End-to-end custom software, SaaS platforms, security audits, and practical video tutorials.' }}
            </p>

            <div class="tb-feature-pills">
                <span class="tb-feature-pill"><i class="fa-solid fa-bolt text-warning"></i> 100% Custom Code</span>
                <span class="tb-feature-pill"><i class="fa-solid fa-shield-halved text-danger"></i> Security-First</span>
                <span class="tb-feature-pill"><i class="fa-solid fa-language text-info"></i> Hindi + English</span>
                <span class="tb-feature-pill"><i class="fa-solid fa-gauge-high text-success"></i> SEO &amp; AI Ready</span>
            </div>
        </div>

        <div class="row g-4">
            @foreach($services as $service)
                <div class="col-lg-4 col-md-6">
                    <a href="{{ $service->url }}" class="text-decoration-none d-block h-100">
                        <article class="tb-service-card" style="--service-color: {{ $service->resolved_accent_color }}">
                            <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
                                <span class="tb-card-tag">
                                    <i class="fa-solid fa-sparkles me-1"></i> {{ $service->badge ?: 'Digital Service' }}
                                </span>
                                <span class="tb-card-badge">
                                    <i class="fa-solid fa-check me-1"></i> Pro
                                </span>
                            </div>

                            <div class="tb-service-icon">
                                <i class="{{ $service->icon_class }}"></i>
                            </div>

                            <h3 class="tb-service-title">{{ $service->title }}</h3>
                            @if(!empty($service->title_hi))
                                <div class="tb-service-title-hi">{{ $service->title_hi }}</div>
                            @endif

                            <p class="tb-service-desc">{{ \Illuminate\Support\Str::limit($service->desc, 145) }}</p>

                            @if(!empty($service->features) && is_array($service->features))
                                <ul class="tb-service-features list-unstyled">
                                    @foreach(array_slice($service->features, 0, 2) as $feat)
                                        <li>
                                            <i class="fa-solid fa-check text-success me-2 mt-1"></i>
                                            <span>{{ \Illuminate\Support\Str::limit($feat, 58) }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            <div class="tb-service-link">
                                <span>Explore Service</span>
                                <i class="fa-solid fa-arrow-right ms-1"></i>
                            </div>
                        </article>
                    </a>
                </div>
            @endforeach
        </div>

        <div class="text-center mt-5 d-flex flex-wrap justify-content-center gap-3">
            <a href="{{ route('services.index') }}" class="btn tb-btn-primary btn-lg px-4">
                <i class="fa-solid fa-film me-2"></i> All Services &amp; Video Library <i class="fa-solid fa-arrow-right ms-2"></i>
            </a>
            <a href="{{ $data->settings['services_cta_btn_link'] ?? route('contact') }}" class="btn tb-btn-outline-dark btn-lg px-4">
                {{ $data->settings['services_cta_btn_text'] ?? 'Start a Project' }}
            </a>
        </div>
    </div>
</section>
@endif

{{-- ==================== FEATURED VIDEOS SECTION (_lagcy) ==================== --}}
@if(($data->settings['videos_enabled'] ?? true) && $videos->isNotEmpty())
<section class="tb-section tb-bg-light" id="featured-videos">
    <div class="container">
        <div class="tb-section-header text-center">
            <span class="tb-section-badge"><i class="fa-solid fa-fire me-1"></i> Video Tutorials &amp; Demos</span>
            <h2 class="tb-section-title">Featured <span class="tb-gradient-text">Videos</span></h2>
            <p class="tb-section-subtitle">Practical tech tutorials, walkthroughs, and engineering guides in Hindi &amp; English.</p>
        </div>

        <div class="row g-4">
            @foreach($videos as $video)
                <div class="col-lg-4 col-md-6">
                    <article class="tb-video-card">
                        <div class="tb-video-thumb" data-yt-id="{{ $video->youtube_id }}" data-video-title="{{ $video->title }}">
                            <img src="{{ $video->thumbnail_url }}" alt="{{ $video->title }}" loading="lazy" width="480" height="270">
                            <div class="tb-video-play-btn"><i class="fa-solid fa-play"></i></div>
                            @if(!empty($video->duration))
                                <span class="tb-video-duration">{{ $video->duration }}</span>
                            @endif
                            @if($video->service)
                                <span class="tb-video-category" style="background: {{ $video->service->resolved_accent_color }}">
                                    {{ $video->service->title }}
                                </span>
                            @endif
                        </div>

                        <div class="tb-video-info">
                            <h3 class="tb-video-title">
                                <a href="{{ route('videos.show', $video->slug) }}">{{ $video->title }}</a>
                            </h3>
                            @if(!empty($video->description))
                                <p class="tb-video-desc">{{ \Illuminate\Support\Str::limit(strip_tags($video->description), 95) }}</p>
                            @endif
                            <div class="tb-video-meta">
                                <span><i class="fa-solid fa-clock me-1"></i>{{ ($video->published_at ?? $video->created_at)?->diffForHumans() }}</span>
                                <a href="{{ route('videos.show', $video->slug) }}" class="tb-watch-yt">
                                    <i class="fa-solid fa-play-circle me-1"></i> Watch Page
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>

        <div class="text-center mt-5">
            <a href="{{ route('videos.index') }}" class="btn tb-btn-secondary btn-lg px-4">
                Browse All Videos <i class="fa-solid fa-arrow-right ms-2"></i>
            </a>
        </div>
    </div>
</section>
@endif

{{-- ==================== PROJECTS / PORTFOLIO SECTION ==================== --}}
@if(($data->settings['projects_enabled'] ?? true) && $projects->isNotEmpty())
<section class="tb-section bg-white" id="products">
    <div class="container">
        <div class="tb-section-header text-center">
            <span class="tb-section-badge"><i class="fa-solid fa-diagram-project me-1"></i> Our Work</span>
            <h2 class="tb-section-title">Featured <span class="tb-gradient-text">Projects</span></h2>
            <p class="tb-section-subtitle">Custom software platforms, SaaS applications, and web portals engineered for scale and security.</p>
        </div>

        <div class="row g-4">
            @foreach($projects->take(6) as $project)
                <div class="col-lg-4 col-md-6">
                    <article class="tb-project-card">
                        <a href="{{ route('project.show', $project->slug) }}" class="tb-card-media d-block text-decoration-none">
                            @if($project->thumbnail_image)
                                <img src="@fileUrl($project->thumbnail_image)" alt="{{ $project->title }}" loading="lazy" width="480" height="270">
                            @else
                                <div class="w-100 h-100 d-flex flex-column align-items-center justify-content-center text-white p-4"
                                     style="background: linear-gradient(135deg, #0d1b2a, #1e2f45);">
                                    <i class="fa-solid fa-laptop-code fa-2x mb-2" style="color:var(--tb-primary);"></i>
                                    <span class="fw-bold text-center">{{ $project->title }}</span>
                                </div>
                            @endif
                            <span class="tb-video-category" style="background: {{ $project->featured ? '#ff6600' : '#1a73e8' }};">
                                {{ $project->featured ? 'Featured' : 'Live' }}
                            </span>
                        </a>

                        <div class="tb-card-body">
                            <h3 class="tb-video-title">
                                <a href="{{ route('project.show', $project->slug) }}">{{ $project->title }}</a>
                            </h3>
                            <p class="tb-video-desc">{{ \Illuminate\Support\Str::limit(strip_tags((string) $project->description), 115) }}</p>

                            @if($project->tech_stack_tags)
                                <div class="d-flex flex-wrap gap-1 mb-3">
                                    @foreach(array_slice($project->tech_stack_array, 0, 4) as $tag)
                                        <span class="tb-tech-pill">{{ $tag }}</span>
                                    @endforeach
                                </div>
                            @endif

                            <div class="tb-video-meta">
                                <a href="{{ route('project.show', $project->slug) }}" class="fw-semibold text-decoration-none" style="color:var(--tb-primary);">
                                    View Details <i class="fa-solid fa-arrow-right ms-1"></i>
                                </a>
                                <div class="d-flex gap-2">
                                    @if($project->live_demo_link)
                                        <a href="{{ $project->live_demo_link }}" target="_blank" rel="noopener noreferrer" class="text-decoration-none text-secondary" title="Live Demo">
                                            <i class="fa-solid fa-arrow-up-right-from-square"></i> Demo
                                        </a>
                                    @endif
                                    @if($project->github_link)
                                        <a href="{{ $project->github_link }}" target="_blank" rel="noopener noreferrer" class="text-decoration-none text-dark" title="GitHub">
                                            <i class="fa-brands fa-github"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>

        <div class="text-center mt-5">
            <a href="{{ route('projects') }}" class="btn tb-btn-primary btn-lg px-4">
                View All Projects <i class="fa-solid fa-arrow-right ms-2"></i>
            </a>
        </div>
    </div>
</section>
@endif

{{-- ==================== HOW WE WORK / PROCESS ==================== --}}
@if(($data->settings['how_we_work_enabled'] ?? true) && $steps->isNotEmpty())
<section class="tb-section tb-bg-light" id="process">
    <div class="container">
        <div class="tb-section-header text-center">
            <span class="tb-section-badge"><i class="fa-solid fa-list-check me-1"></i> Our Process</span>
            <h2 class="tb-section-title">How We <span class="tb-gradient-text">Work</span></h2>
            <p class="tb-section-subtitle">A clear, transparent workflow built for on-time delivery and rock-solid quality.</p>
        </div>

        <div class="row g-4">
            @foreach($steps as $step)
                <div class="col-lg col-md-6">
                    <div class="tb-process-card text-center">
                        <div class="tb-step-num">{{ $step->num }}</div>
                        <h3 class="h6 fw-bold mb-2" style="color:var(--tb-dark);">{{ $step->title }}</h3>
                        <p class="small text-muted mb-0">{{ $step->desc }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ==================== WHY CHOOSE US & SKILLS ==================== --}}
@if(($data->settings['why_us_enabled'] ?? true) && $whys->isNotEmpty())
<section class="tb-section bg-white" id="why-us">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-5">
                <span class="tb-section-badge"><i class="fa-solid fa-award me-1"></i> Why {{ $siteName }}</span>
                <h2 class="tb-section-title">Why <span class="tb-gradient-text">Choose Us</span></h2>
                <p class="tb-section-subtitle mb-4">
                    We combine clean architecture, OWASP security practices, and transparent communication so your product thrives from day one.
                </p>
                <a href="{{ route('contact') }}" class="btn tb-btn-primary btn-lg px-4">
                    <i class="fa-solid fa-comments me-2"></i> Let's Talk
                </a>
            </div>
            <div class="col-lg-7">
                <div class="row g-4">
                    @foreach($whys as $why)
                        <div class="col-sm-6">
                            <div class="tb-service-card" style="--service-color: #ff6600;">
                                <div class="tb-service-icon">
                                    <i class="fa-solid fa-shield-halved"></i>
                                </div>
                                <h3 class="tb-service-title">{{ $why->title }}</h3>
                                <p class="tb-service-desc mb-0">{{ $why->desc }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
@endif

@if(($data->settings['skills_enabled'] ?? true) && $skills->isNotEmpty())
<section class="tb-section tb-bg-light" id="skills">
    <div class="container">
        <div class="tb-section-header text-center">
            <span class="tb-section-badge"><i class="fa-solid fa-code me-1"></i> Tech Stack</span>
            <h2 class="tb-section-title">Skills &amp; <span class="tb-gradient-text">Technologies</span></h2>
            <p class="tb-section-subtitle">Modern frameworks, cloud databases, and security tools we use every day.</p>
        </div>

        <div class="row g-3">
            @foreach($skills as $skill)
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="tb-skill-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <strong style="color:var(--tb-dark);">{{ $skill->name }}</strong>
                            <span class="small fw-bold" style="color:var(--tb-primary);">{{ $skill->level }}%</span>
                        </div>
                        @if($skill->category)
                            <div class="small text-muted">{{ $skill->category }}</div>
                        @endif
                        <div class="tb-skill-bar">
                            <div class="tb-skill-fill" style="width: {{ min(100, max(0, (int) $skill->level)) }}%;"></div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ==================== PRICING SECTION ==================== --}}
@if(($data->settings['pricing_enabled'] ?? true) && $plans->isNotEmpty())
<section class="tb-section bg-white" id="pricing">
    <div class="container">
        <div class="tb-section-header text-center">
            <span class="tb-section-badge"><i class="fa-solid fa-tags me-1"></i> Transparent Pricing</span>
            <h2 class="tb-section-title">Plans &amp; <span class="tb-gradient-text">Packages</span></h2>
            <p class="tb-section-subtitle">Flexible plans for startups, coaching institutes, SMBs, and growing enterprises.</p>
        </div>

        <div class="row g-4 justify-content-center">
            @foreach($plans as $plan)
                <div class="col-lg-4 col-md-6">
                    <div class="tb-pricing-card {{ $plan->featured ? 'featured' : '' }}">
                        @if($plan->featured)
                            <span class="badge position-absolute top-0 end-0 m-3" style="background:var(--tb-primary);">Most Popular</span>
                        @endif
                        <h3 class="h4 fw-bold mb-1" style="color:var(--tb-dark);">{{ $plan->name }}</h3>
                        <p class="small text-muted mb-3">{{ $plan->desc }}</p>
                        <div class="mb-4">
                            <span class="tb-pricing-price">{{ $plan->price }}</span>
                            @if($plan->period)
                                <span class="text-muted small">{{ $plan->period }}</span>
                            @endif
                        </div>

                        @if(is_array($plan->features))
                            <ul class="list-unstyled mb-4 flex-grow-1">
                                @foreach($plan->features as $feature)
                                    @php $excluded = str_starts_with($feature, '❌'); @endphp
                                    <li class="d-flex align-items-start gap-2 mb-2 small {{ $excluded ? 'text-muted text-decoration-line-through' : 'text-dark' }}">
                                        <i class="fa-solid {{ $excluded ? 'fa-xmark text-muted' : 'fa-circle-check text-success' }} mt-1"></i>
                                        <span>{{ str_replace('❌ ', '', $feature) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        <a href="{{ route('contact') }}" class="btn {{ $plan->featured ? 'tb-btn-primary' : 'tb-btn-outline-dark' }} w-100 py-2">
                            Get Started
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ==================== TESTIMONIALS ==================== --}}
@if(($data->settings['testimonials_enabled'] ?? true) && $testimonials->isNotEmpty())
<section class="tb-section tb-bg-light" id="testimonials">
    <div class="container">
        <div class="tb-section-header text-center">
            <span class="tb-section-badge"><i class="fa-solid fa-star me-1"></i> Client Reviews</span>
            <h2 class="tb-section-title">What Clients <span class="tb-gradient-text">Say</span></h2>
        </div>

        <div class="row g-4">
            @foreach($testimonials->take(4) as $t)
                <div class="col-lg-6">
                    <div class="tb-testimonial-card">
                        <div class="mb-2 text-warning">
                            @for($s = 0; $s < (int) ($t->rating ?? 5); $s++)
                                <i class="fa-solid fa-star"></i>
                            @endfor
                        </div>
                        <p class="fst-italic mb-4" style="color:#475569;">"{{ $t->text }}"</p>
                        <div class="d-flex align-items-center gap-3">
                            <div class="tb-avatar-circle">
                                {{ $t->avatar && strlen($t->avatar) <= 4 ? $t->avatar : strtoupper(substr($t->name, 0, 2)) }}
                            </div>
                            <div>
                                <div class="fw-bold" style="color:var(--tb-dark);">{{ $t->name }}</div>
                                <div class="small text-muted">{{ $t->designation }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ==================== LATEST BLOG INSIGHTS ==================== --}}
@if(($data->settings['blog_enabled'] ?? true) && $posts->isNotEmpty())
<section class="tb-section bg-white" id="blog">
    <div class="container">
        <div class="tb-section-header text-center">
            <span class="tb-section-badge"><i class="fa-solid fa-newspaper me-1"></i> Dev Insights</span>
            <h2 class="tb-section-title">Latest from <span class="tb-gradient-text">Our Blog</span></h2>
            <p class="tb-section-subtitle">In-depth tutorials, architecture notes, and security guides.</p>
        </div>

        <div class="row g-4">
            @foreach($posts as $post)
                <div class="col-lg-4 col-md-6">
                    <article class="tb-blog-card">
                        <a href="{{ route('blog.show', $post->slug) }}" class="tb-card-media d-block text-decoration-none">
                            @if($post->featured_image)
                                <img src="@fileUrl($post->featured_image)" alt="{{ $post->title }}" loading="lazy" width="480" height="270">
                            @else
                                <div class="w-100 h-100 d-flex align-items-center justify-content-center" style="background:linear-gradient(135deg,#0d1b2a,#1e2f45);">
                                    <i class="fa-solid fa-newspaper fa-2x" style="color:var(--tb-primary);"></i>
                                </div>
                            @endif
                            @if($post->categories->first())
                                <span class="tb-video-category" style="background:var(--tb-primary);">
                                    {{ $post->categories->first()->name }}
                                </span>
                            @endif
                        </a>

                        <div class="tb-card-body">
                            <h3 class="tb-video-title">
                                <a href="{{ route('blog.show', $post->slug) }}">{{ $post->title }}</a>
                            </h3>
                            <p class="tb-video-desc">{{ \Illuminate\Support\Str::limit(strip_tags($post->content), 120) }}</p>
                            <div class="tb-video-meta">
                                <span><i class="fa-regular fa-calendar me-1"></i>{{ ($post->published_at ?? $post->created_at)->format('M d, Y') }}</span>
                                <a href="{{ route('blog.show', $post->slug) }}" class="fw-semibold text-decoration-none" style="color:var(--tb-primary);">
                                    Read More <i class="fa-solid fa-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>

        <div class="text-center mt-5">
            <a href="{{ route('blog') }}" class="btn tb-btn-outline-dark btn-lg px-4">
                View All Articles <i class="fa-solid fa-arrow-right ms-2"></i>
            </a>
        </div>
    </div>
</section>
@endif

{{-- ==================== VISIBLE FAQ SECTION (SEO + AEO) ==================== --}}
<section class="tb-section tb-bg-light" id="faq">
    <div class="container">
        <div class="tb-section-header text-center">
            <span class="tb-section-badge"><i class="fa-solid fa-circle-question me-1"></i> Quick Answers</span>
            <h2 class="tb-section-title">Frequently Asked <span class="tb-gradient-text">Questions</span></h2>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-9">
                @foreach($faqItems as $idx => $faq)
                    <details class="tb-faq-item" {{ $idx === 0 ? 'open' : '' }}>
                        <summary>{{ $faq['q'] }}</summary>
                        <div class="tb-faq-body">{{ $faq['a'] }}</div>
                    </details>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- ==================== CTA BANNER (_lagcy) ==================== --}}
<section class="tb-cta-section">
    <div class="container">
        <div class="tb-cta-box text-center">
            <div class="tb-cta-icon mb-3">
                @if(!empty($youtubeUrl))
                    <i class="fa-brands fa-youtube" style="color:#ff0000;"></i>
                @else
                    <i class="fa-solid fa-rocket"></i>
                @endif
            </div>
            <h2>{{ $data->settings['services_cta_title'] ?? 'Ready to Build Something Great?' }}</h2>
            <p class="mt-2 mb-4">{{ $data->settings['services_cta_desc'] ?? 'Start your software project or subscribe to our technical channel for free tutorials.' }}</p>
            <div class="d-flex flex-wrap gap-3 justify-content-center">
                @if(!empty($youtubeUrl))
                    <a href="{{ $youtubeUrl }}" target="_blank" rel="noopener noreferrer" class="btn tb-btn-youtube btn-lg px-4">
                        <i class="fa-brands fa-youtube me-2"></i> Subscribe on YouTube
                    </a>
                @endif
                <a href="{{ route('contact') }}" class="btn tb-btn-primary btn-lg px-4">
                    <i class="fa-solid fa-envelope me-2"></i> Contact Us Today
                </a>
            </div>
        </div>
    </div>
</section>

{{-- ==================== CONTACT SECTION (_lagcy) ==================== --}}
@if($data->settings['contact_enabled'] ?? true)
<section class="tb-section bg-white" id="contact">
    <div class="container">
        <div class="tb-section-header text-center">
            <span class="tb-section-badge"><i class="fa-solid fa-paper-plane me-1"></i> Get In Touch</span>
            <h2 class="tb-section-title">Contact <span class="tb-gradient-text">Us</span></h2>
            <p class="tb-section-subtitle">Have a project in mind or want to collaborate? Send us a message and we will respond within 24 hours.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="tb-contact-card">
                    <h3 class="h4 mb-1">Send a Message <i class="fa-solid fa-paper-plane ms-1" style="color:var(--tb-primary);"></i></h3>
                    <p class="text-muted mb-4">We reply within 24 hours during business days.</p>

                    <div id="contactAlert" class="tb-alert" style="display:none;"></div>
                    @if(session('success'))
                        <div class="tb-alert tb-alert-success">{{ session('success') }}</div>
                    @endif

                    <form id="contactForm" action="{{ route('contact.store') }}" method="POST" novalidate>
                        @csrf
                        <div class="visually-hidden" aria-hidden="true">
                            <input type="text" name="honeypot" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="tb-form-label" for="name">Your Name *</label>
                                <input type="text" id="name" name="name" class="tb-form-control" placeholder="Rahul Kumar" required maxlength="150" value="{{ old('name') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="tb-form-label" for="email">Email Address *</label>
                                <input type="email" id="email" name="email" class="tb-form-control" placeholder="rahul@example.com" required maxlength="150" value="{{ old('email') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="tb-form-label" for="phone">Phone / WhatsApp</label>
                                <input type="tel" id="phone" name="phone" class="tb-form-control" placeholder="+91 98765 43210" maxlength="30" value="{{ old('phone') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="tb-form-label" for="subject">Subject</label>
                                <input type="text" id="subject" name="subject" class="tb-form-control" placeholder="Project inquiry, consultation..." maxlength="300" value="{{ old('subject') }}">
                            </div>
                            <div class="col-12">
                                <label class="tb-form-label" for="message">Message *</label>
                                <textarea id="message" name="message" class="tb-form-control" rows="5" placeholder="Write your requirements or message..." required maxlength="2000">{{ old('message') }}</textarea>
                                <div class="text-end mt-1"><small class="text-muted" id="msgCount">0 / 2000</small></div>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn tb-btn-primary btn-lg w-100">
                                    <i class="fa-solid fa-paper-plane me-2"></i> Send Message
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="tb-contact-info-card">
                    <h3 class="h4 text-white mb-4">Contact Information</h3>

                    @php
                        $cEmail = $data->settings['local_business_email'] ?? $data->user?->email ?? 'contact@amanprojects.com';
                        $cPhone = $data->settings['local_business_phone'] ?? $data->profile?->phone ?? '+91 98765 43210';
                        $cAddr  = $data->settings['local_business_address'] ?? $data->profile?->location ?? 'Saharsa, Bihar, India';
                    @endphp

                    <div class="tb-contact-info-item">
                        <div class="tb-contact-info-icon"><i class="fa-solid fa-envelope"></i></div>
                        <div class="tb-contact-info-text">
                            <h5>Email</h5>
                            <a href="mailto:{{ $cEmail }}">{{ $cEmail }}</a>
                        </div>
                    </div>

                    <div class="tb-contact-info-item">
                        <div class="tb-contact-info-icon"><i class="fa-solid fa-phone"></i></div>
                        <div class="tb-contact-info-text">
                            <h5>Phone</h5>
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $cPhone) }}">{{ $cPhone }}</a>
                        </div>
                    </div>

                    <div class="tb-contact-info-item">
                        <div class="tb-contact-info-icon"><i class="fa-solid fa-location-dot"></i></div>
                        <div class="tb-contact-info-text">
                            <h5>Location</h5>
                            <p>{{ $cAddr }}</p>
                        </div>
                    </div>

                    <div class="tb-contact-info-item">
                        <div class="tb-contact-info-icon"><i class="fa-solid fa-clock"></i></div>
                        <div class="tb-contact-info-text">
                            <h5>Business Hours</h5>
                            <p>Mon–Fri: 9:00 AM – 7:00 PM IST<br>Sat: 10:00 AM – 4:00 PM IST</p>
                        </div>
                    </div>

                    <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode('Hi ' . $siteName . '! I want to discuss a project.') }}"
                       target="_blank" rel="noopener noreferrer"
                       class="btn w-100 mt-2 fw-semibold text-white"
                       style="background:#25d366;border-radius:12px;padding:12px;">
                        <i class="fa-brands fa-whatsapp me-2"></i> Chat on WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endif

@endsection
