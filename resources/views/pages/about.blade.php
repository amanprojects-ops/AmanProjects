@extends('layouts.app')

@php
    $siteName = $data->settings['site_name'] ?? ($settings['site_name'] ?? 'AmanProjects');
    $metaDesc = $data->settings['meta_description'] ?? ($settings['meta_description'] ?? 'Learn about AmanProjects, our engineering mission, leadership, and security-first software craftsmanship.');
    $profile = $data->profile ?? null;
    $user = $data->user ?? null;
    $socialLinks = $data->socialLinks ?? collect();
    $services = $data->services ?? collect();
    $stats = $data->stats ?? collect();
    $whys = $data->whys ?? collect();

    $aboutFaqs = [
        [
            'What services does ' . $siteName . ' offer?',
            'We provide end-to-end web application development using Laravel, React, Node.js, SaaS platform engineering, cybersecurity audits, and RESTful API integrations.',
        ],
        [
            'Where is ' . $siteName . ' located?',
            'We are proudly based in ' . ($profile->location ?? 'Saharsa, Bihar, India') . ', serving clients locally across Bihar and globally.',
        ],
        [
            'How do you secure web applications?',
            'We implement OWASP security standards, strict CSRF protection, parameterized queries against SQL injection, XSS filtering, and rate limiting.',
        ],
        [
            'How can I get a consultation or quote?',
            'You can submit a query on our Contact page or message us directly on WhatsApp to discuss your project specifications.',
        ],
    ];
@endphp

@section('title', 'About Us — ' . $siteName)
@section('meta_description', $metaDesc)
@section('meta_keywords', $data->settings['meta_keywords'] ?? 'about amanprojects, software agency bihar, technical aman, laravel developer saharsa')

@push('schema')
@php
    $aboutSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'AboutPage',
                '@id' => route('about') . '#aboutpage',
                'url' => route('about'),
                'name' => 'About ' . $siteName,
                'description' => $metaDesc,
                'isPartOf' => ['@id' => url('/') . '/#website'],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'About Us', 'item' => route('about')],
                ],
            ],
            [
                '@type' => 'FAQPage',
                'mainEntity' => array_map(fn ($f) => [
                    '@type' => 'Question',
                    'name' => $f[0],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]],
                ], $aboutFaqs),
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($aboutSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')

<section class="tb-page-hero">
    <div class="container">
        <nav class="tb-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span>About Us</span>
        </nav>
        <h1>About <span class="tb-gradient-text">{{ $siteName }}</span></h1>
        <p class="mt-2 mb-0" style="max-width:680px;">
            {{ $data->settings['hero_subtitle'] ?? $metaDesc }}
        </p>
    </div>
</section>

{{-- ==================== MISSION & WHY CHOOSE US ==================== --}}
<section class="tb-section bg-white">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6">
                <span class="tb-section-badge">Who We Are</span>
                <h2 class="tb-section-title">Our Mission &amp; <span class="tb-gradient-text">Engineering Vision</span></h2>
                <div class="tb-prose mt-3">
                    <p>
                        <strong>{{ $siteName }}</strong> is a software engineering and cybersecurity studio based in
                        {{ $profile->location ?? ($settings['local_business_address'] ?? 'Saharsa, Bihar, India') }}.
                        Led by <em>{{ $user->name ?? 'Technical Aman' }}</em>, we build high-speed web applications, scalable SaaS platforms, and practical technical tutorials.
                    </p>
                    <p>
                        We enforce a strict <strong>security-first development methodology</strong>: every database model, API endpoint, and UI layout follows OWASP best practices to protect against SQL injection, XSS, and CSRF threats.
                    </p>
                    <p class="mb-0">
                        Our goal is to help businesses in Bihar and across India launch reliable, SEO-dominant digital products.
                    </p>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="row g-3">
                    @if($whys->isNotEmpty())
                        @foreach($whys->take(4) as $why)
                            <div class="col-sm-6">
                                <div class="tb-service-card" style="--service-color:#ff6600;">
                                    <div class="tb-service-icon"><i class="fa-solid fa-shield-halved"></i></div>
                                    <h3 class="tb-service-title h6">{{ $why->title }}</h3>
                                    <p class="tb-service-desc mb-0">{{ $why->desc }}</p>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="col-sm-6">
                            <div class="tb-service-card" style="--service-color:#ff6600;">
                                <div class="tb-service-icon"><i class="fa-solid fa-shield-halved"></i></div>
                                <h3 class="tb-service-title h6">Security-First</h3>
                                <p class="tb-service-desc mb-0">Built to OWASP standards with strict input &amp; auth protection.</p>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="tb-service-card" style="--service-color:#1a73e8;">
                                <div class="tb-service-icon"><i class="fa-solid fa-bolt"></i></div>
                                <h3 class="tb-service-title h6">High Performance</h3>
                                <p class="tb-service-desc mb-0">Lightweight architecture for Core Web Vitals and SEO speed.</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ==================== STATS BAR ==================== --}}
@if($stats->isNotEmpty())
<section class="tb-stats py-5">
    <div class="container">
        <div class="row g-4 text-center">
            @foreach($stats as $st)
                <div class="col-6 col-md-3">
                    <div class="tb-stat-card">
                        <div class="tb-stat-number" data-count="{{ (int) $st->value }}" data-suffix="{{ $st->suffix ?? '+' }}">
                            {{ number_format((int) $st->value) }}{{ $st->suffix ?? '+' }}
                        </div>
                        <div class="tb-stat-label">{{ $st->label }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ==================== LEADERSHIP BIO ==================== --}}
<section class="tb-section tb-bg-light">
    <div class="container">
        <div class="tb-content-card">
            <div class="row g-4 align-items-center">
                <div class="col-md-4 text-center">
                    <div class="mx-auto mb-3 rounded-4 overflow-hidden shadow" style="width:140px;height:140px;background:linear-gradient(135deg,#ff6600,#ff9500);display:flex;align-items:center;justify-content:center;">
                        @if(!empty($profile?->profile_image))
                            <img src="@fileUrl($profile->profile_image)" alt="{{ $user->name ?? 'Founder' }}" class="w-100 h-100 object-fit-cover">
                        @else
                            <span class="text-white fw-bold fs-1">{{ strtoupper(substr($user->name ?? 'AP', 0, 2)) }}</span>
                        @endif
                    </div>
                    <h3 class="h5 mb-1">{{ $user->name ?? 'Technical Aman' }}</h3>
                    <p class="small fw-semibold mb-2" style="color:var(--tb-primary);">{{ $profile->title ?? 'Founder & Lead Software Engineer' }}</p>
                    @if($socialLinks->isNotEmpty())
                        <div class="d-flex justify-content-center gap-2">
                            @foreach($socialLinks as $link)
                                <a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary rounded-circle" aria-label="{{ $link->name }}">
                                    <i class="{{ $link->icon ?: 'fa-solid fa-link' }}"></i>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="col-md-8">
                    <h2 class="h4 mb-3">Leadership &amp; Engineering Bio</h2>
                    <p class="text-secondary" style="line-height:1.8;">
                        {{ $profile->bio ?? ($data->settings['about_text'] ?? 'We build software that is fast, secure, and scalable for ambitious startups and businesses across India.') }}
                    </p>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <span class="tb-feature-pill"><i class="fa-solid fa-location-dot text-danger"></i> {{ $profile->location ?? 'Saharsa, Bihar, India' }}</span>
                        @if($profile?->phone)
                            <span class="tb-feature-pill"><i class="fa-solid fa-phone text-success"></i> {{ $profile->phone }}</span>
                        @endif
                        @if($user?->email)
                            <span class="tb-feature-pill"><i class="fa-solid fa-envelope text-primary"></i> {{ $user->email }}</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ==================== CORE SERVICES ==================== --}}
@if($services->isNotEmpty())
<section class="tb-section bg-white">
    <div class="container">
        <div class="tb-section-header text-center">
            <span class="tb-section-badge">What We Deliver</span>
            <h2 class="tb-section-title">Our Core <span class="tb-gradient-text">Services</span></h2>
        </div>
        <div class="row g-4">
            @foreach($services->take(6) as $svc)
                <div class="col-md-4">
                    <a href="{{ $svc->url }}" class="text-decoration-none d-block h-100">
                        <div class="tb-service-card" style="--service-color: {{ $svc->resolved_accent_color }};">
                            <div class="tb-service-icon"><i class="{{ $svc->icon_class }}"></i></div>
                            <h3 class="tb-service-title h5">{{ $svc->title }}</h3>
                            <p class="tb-service-desc">{{ \Illuminate\Support\Str::limit($svc->desc, 120) }}</p>
                            <div class="tb-service-link">Explore Service <i class="fa-solid fa-arrow-right ms-1"></i></div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ==================== FAQ ==================== --}}
<section class="tb-section tb-bg-light">
    <div class="container">
        <div class="tb-section-header text-center">
            <span class="tb-section-badge">FAQ</span>
            <h2 class="tb-section-title">Frequently Asked <span class="tb-gradient-text">Questions</span></h2>
        </div>
        <div class="row justify-content-center">
            <div class="col-lg-9">
                @foreach($aboutFaqs as $idx => $faq)
                    <details class="tb-faq-item" {{ $idx === 0 ? 'open' : '' }}>
                        <summary>{{ $faq[0] }}</summary>
                        <div class="tb-faq-body">{{ $faq[1] }}</div>
                    </details>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- ==================== CTA ==================== --}}
<section class="tb-cta-section">
    <div class="container">
        <div class="tb-cta-box text-center">
            <h2>Ready to Work Together?</h2>
            <p class="mt-2 mb-4">Discuss your next software product, security audit, or web platform with our team.</p>
            <a href="{{ route('contact') }}" class="btn tb-btn-primary btn-lg px-4">
                <i class="fa-solid fa-paper-plane me-2"></i> Contact Us
            </a>
        </div>
    </div>
</section>

@endsection
