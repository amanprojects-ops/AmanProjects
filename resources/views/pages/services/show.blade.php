@extends('layouts.app')

@php
    $siteName = $data->settings['site_name'] ?? ($settings['site_name'] ?? 'AmanProjects');
    $cleanPhone = preg_replace('/[^0-9]/', '', $data->profile?->phone ?? ($settings['local_business_phone'] ?? '919876543210'));
    $displayPhone = $data->profile?->phone ?? ($settings['local_business_phone'] ?? '+91 98765 43210');
    $pageTitle = $service->meta_title ?: ($service->title . ' — ' . $siteName);
    $metaDesc = $service->meta_description ?: ($service->desc ?? ('Professional ' . $service->title . ' by ' . $siteName));
    $metaKeywords = $service->meta_keywords ?: ($service->title . ', software development, ' . $siteName);
    $accentColor = $service->resolved_accent_color;
    $whatsappText = urlencode("Hi {$siteName}! I am interested in your {$service->title} service.");
@endphp

@section('title', $pageTitle)
@section('meta_description', $metaDesc)
@section('meta_keywords', $metaKeywords)
@section('canonical', $service->url)

@push('schema')
@php
    $schema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Service',
                '@id' => $service->url . '#service',
                'name' => $service->title,
                'serviceType' => $service->title,
                'description' => $service->desc ?? $metaDesc,
                'url' => $service->url,
                'provider' => ['@id' => url('/') . '/#organization'],
                'areaServed' => [
                    ['@type' => 'City', 'name' => 'Saharsa'],
                    ['@type' => 'City', 'name' => 'Supaul'],
                    ['@type' => 'City', 'name' => 'Madhepura'],
                    ['@type' => 'AdministrativeArea', 'name' => 'Bihar'],
                ],
            ],
            [
                '@type' => 'BreadcrumbList',
                '@id' => $service->url . '#breadcrumb',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Services', 'item' => route('services.index')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $service->title, 'item' => $service->url],
                ],
            ],
        ],
    ];

    if (!empty($service->faqs) && is_array($service->faqs)) {
        $schema['@graph'][] = [
            '@type' => 'FAQPage',
            '@id' => $service->url . '#faq',
            'mainEntity' => array_map(fn ($f) => [
                '@type' => 'Question',
                'name' => $f['question'] ?? '',
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $f['answer'] ?? '',
                ],
            ], $service->faqs),
        ];
    }
@endphp
<script type="application/ld+json">{!! json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')

{{-- ==================== PAGE HERO (_lagcy) ==================== --}}
<section class="tb-page-hero">
    <div class="container">
        <nav class="tb-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            <i class="fa-solid fa-chevron-right"></i>
            <a href="{{ route('services.index') }}">Services</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span>{{ $service->title }}</span>
        </nav>

        <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="tb-hero-badge">
                <i class="{{ $service->icon_class }}"></i>
                <span>{{ $service->badge ?: 'Top-Rated Service' }}</span>
            </span>
            @if(!empty($service->title_hi))
                <span class="tb-hero-badge" style="background:rgba(255,255,255,0.08);border-color:rgba(255,255,255,0.2);color:#fff;">
                    {{ $service->title_hi }}
                </span>
            @endif
        </div>

        <h1>{{ $service->title }} <span class="tb-gradient-text">Solutions</span></h1>

        @if($service->tagline)
            <p class="fs-5 text-white-50 mt-2 mb-2" style="max-width:780px;">{{ $service->tagline }}</p>
        @endif

        <p class="mt-2 mb-4" style="max-width:760px;">{{ $service->desc }}</p>

        <div class="d-flex flex-wrap gap-3">
            <a href="https://wa.me/{{ $cleanPhone }}?text={{ $whatsappText }}" target="_blank" rel="noopener noreferrer"
               class="btn btn-lg text-white fw-semibold" style="background:#25d366;border-radius:12px;">
                <i class="fa-brands fa-whatsapp me-2"></i> Chat on WhatsApp
            </a>
            <a href="tel:{{ $cleanPhone }}" class="btn tb-btn-primary btn-lg">
                <i class="fa-solid fa-phone me-2"></i> Call {{ $displayPhone }}
            </a>
            <a href="{{ route('contact') }}" class="btn tb-btn-outline-light btn-lg">
                <i class="fa-solid fa-envelope me-2"></i> Request Quote
            </a>
        </div>
    </div>
</section>

{{-- ==================== CORE FEATURES ==================== --}}
@if(!empty($service->features) && is_array($service->features))
<section class="tb-section bg-white">
    <div class="container">
        <div class="tb-section-header text-center">
            <span class="tb-section-badge">Core Capabilities</span>
            <h2 class="tb-section-title">What You Get with <span class="tb-gradient-text">{{ $service->title }}</span></h2>
        </div>

        <div class="row g-4">
            @foreach($service->features as $feat)
                <div class="col-md-6 col-lg-4">
                    <div class="tb-service-card" style="--service-color: {{ $accentColor }};">
                        <div class="tb-service-icon">
                            <i class="fa-solid fa-check"></i>
                        </div>
                        <h3 class="tb-service-title h6">{{ $feat }}</h3>
                        <p class="tb-service-desc mb-0">
                            Engineered with clean architecture, high speed, OWASP security, and SEO best practices.
                        </p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ==================== LONG-FORM SEO CONTENT ==================== --}}
@if($service->content)
<section class="tb-section tb-bg-light">
    <div class="container">
        <div class="tb-content-card tb-prose">
            {!! \App\Helpers\HtmlPurifier::clean($service->content) !!}
        </div>
    </div>
</section>
@endif

{{-- ==================== RELATED VIDEOS ==================== --}}
@if(isset($serviceVideos) && $serviceVideos->isNotEmpty())
<section class="tb-section bg-white">
    <div class="container">
        <div class="tb-section-header text-center">
            <span class="tb-section-badge"><i class="fa-solid fa-video me-1"></i> Related Tutorials</span>
            <h2 class="tb-section-title">Videos for <span class="tb-gradient-text">{{ $service->title }}</span></h2>
        </div>

        <div class="row g-4">
            @foreach($serviceVideos as $video)
                <div class="col-md-6 col-lg-4">
                    <article class="tb-video-card">
                        <div class="tb-video-thumb" data-yt-id="{{ $video->youtube_id }}" data-video-title="{{ $video->title }}">
                            <img src="{{ $video->thumbnail_url }}" alt="{{ $video->title }}" loading="lazy" width="480" height="270">
                            <div class="tb-video-play-btn"><i class="fa-solid fa-play"></i></div>
                            @if($video->duration)
                                <span class="tb-video-duration">{{ $video->duration }}</span>
                            @endif
                        </div>
                        <div class="tb-video-info">
                            <h3 class="tb-video-title h6"><a href="{{ route('videos.show', $video->slug) }}">{{ $video->title }}</a></h3>
                            <p class="tb-video-desc">{{ \Illuminate\Support\Str::limit(strip_tags((string) $video->description), 90) }}</p>
                            <div class="tb-video-meta">
                                <a href="{{ route('videos.show', $video->slug) }}" class="tb-watch-yt">Watch Full Page</a>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ==================== PROCESS ROADMAP ==================== --}}
@if(!empty($service->process_steps) && is_array($service->process_steps))
<section class="tb-section {{ ($service->content && (!isset($serviceVideos) || $serviceVideos->isEmpty())) ? 'bg-white' : 'tb-bg-light' }}">
    <div class="container">
        <div class="tb-section-header text-center">
            <span class="tb-section-badge">Lifecycle</span>
            <h2 class="tb-section-title">Development <span class="tb-gradient-text">Process</span></h2>
        </div>

        <div class="row g-4">
            @foreach($service->process_steps as $step)
                <div class="col-md-6 col-lg">
                    <div class="tb-process-card">
                        <div class="tb-step-num">{{ $step['step'] ?? ('0' . ($loop->index + 1)) }}</div>
                        <h3 class="h6 fw-bold mb-2">{{ $step['title'] ?? '' }}</h3>
                        <p class="small text-muted mb-0">{{ $step['desc'] ?? '' }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ==================== PRICING TIERS ==================== --}}
@if(!empty($service->pricing_tiers) && is_array($service->pricing_tiers))
<section class="tb-section bg-white" id="pricing">
    <div class="container">
        <div class="tb-section-header text-center">
            <span class="tb-section-badge">Transparent Packages</span>
            <h2 class="tb-section-title">Pricing <span class="tb-gradient-text">Options</span></h2>
        </div>

        <div class="row g-4 justify-content-center">
            @foreach($service->pricing_tiers as $plan)
                @php $isFeatured = !empty($plan['is_featured']); @endphp
                <div class="col-md-6 col-lg-4">
                    <div class="tb-pricing-card {{ $isFeatured ? 'featured' : '' }}">
                        @if($isFeatured)
                            <span class="badge position-absolute top-0 end-0 m-3" style="background:var(--tb-primary);">Recommended</span>
                        @endif
                        <h3 class="h5 fw-bold mb-1">{{ $plan['name'] ?? '' }}</h3>
                        <p class="small text-muted mb-3">{{ $plan['desc'] ?? '' }}</p>
                        <div class="mb-4">
                            <span class="tb-pricing-price">{{ $plan['price'] ?? '' }}</span>
                            @if(!empty($plan['period']))
                                <span class="text-muted small">/ {{ $plan['period'] }}</span>
                            @endif
                        </div>

                        @if(!empty($plan['features']) && is_array($plan['features']))
                            <ul class="list-unstyled mb-4 flex-grow-1">
                                @foreach($plan['features'] as $f)
                                    <li class="d-flex align-items-start gap-2 mb-2 small">
                                        <i class="fa-solid fa-circle-check text-success mt-1"></i>
                                        <span>{{ $f }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode('Hi ' . $siteName . ', I want to inquire about ' . ($plan['name'] ?? '') . ' for ' . $service->title) }}"
                           target="_blank" rel="noopener noreferrer"
                           class="btn {{ $isFeatured ? 'tb-btn-primary' : 'tb-btn-outline-dark' }} w-100 py-2">
                            Choose This Package
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ==================== FAQS ==================== --}}
@if(!empty($service->faqs) && is_array($service->faqs))
<section class="tb-section tb-bg-light" id="faq">
    <div class="container">
        <div class="tb-section-header text-center">
            <span class="tb-section-badge">Got Questions?</span>
            <h2 class="tb-section-title">Frequently Asked <span class="tb-gradient-text">Questions</span></h2>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-9">
                @foreach($service->faqs as $idx => $faq)
                    <details class="tb-faq-item" {{ $idx === 0 ? 'open' : '' }}>
                        <summary>{{ $faq['question'] ?? '' }}</summary>
                        <div class="tb-faq-body">{{ $faq['answer'] ?? '' }}</div>
                    </details>
                @endforeach
            </div>
        </div>
    </div>
</section>
@endif

{{-- ==================== OTHER SERVICES ==================== --}}
@if(isset($otherServices) && $otherServices->isNotEmpty())
<section class="tb-section bg-white">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
            <div>
                <span class="tb-section-badge">Explore More</span>
                <h2 class="tb-section-title mb-0">Other <span class="tb-gradient-text">Services</span></h2>
            </div>
            <a href="{{ route('services.index') }}" class="btn tb-btn-outline-dark">
                All Services <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row g-4">
            @foreach($otherServices->take(3) as $other)
                <div class="col-md-4">
                    <a href="{{ $other->url }}" class="text-decoration-none d-block h-100">
                        <div class="tb-service-card" style="--service-color: {{ $other->resolved_accent_color }};">
                            <div class="tb-service-icon"><i class="{{ $other->icon_class }}"></i></div>
                            <h3 class="tb-service-title h5">{{ $other->title }}</h3>
                            <p class="tb-service-desc">{{ \Illuminate\Support\Str::limit($other->desc, 110) }}</p>
                            <div class="tb-service-link">Learn More <i class="fa-solid fa-arrow-right ms-1"></i></div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ==================== CTA SECTION ==================== --}}
<section class="tb-cta-section">
    <div class="container">
        <div class="tb-cta-box text-center">
            <h2>Let's Build Your {{ $service->title }}</h2>
            <p class="mt-2 mb-4">Get a free technical consultation, timeline estimate, and custom architecture roadmap.</p>
            <div class="d-flex flex-wrap gap-3 justify-content-center">
                <a href="{{ route('contact') }}" class="btn tb-btn-primary btn-lg px-4">
                    <i class="fa-solid fa-envelope me-2"></i> Schedule Consultation
                </a>
                <a href="https://wa.me/{{ $cleanPhone }}?text={{ $whatsappText }}" target="_blank" rel="noopener noreferrer"
                   class="btn tb-btn-outline-light btn-lg px-4">
                    <i class="fa-brands fa-whatsapp me-2"></i> WhatsApp Us
                </a>
            </div>
        </div>
    </div>
</section>

@endsection
