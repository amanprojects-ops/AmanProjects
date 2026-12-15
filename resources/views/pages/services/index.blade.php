@extends('layouts.app')

@php
    $siteName = $settings['site_name'] ?? 'AmanProjects';
    $pageTitle = $activeService
        ? ($activeService->title . ' & Videos — ' . $siteName)
        : ('Services & Video Library — ' . $siteName);
    $metaDesc = $activeService
        ? ($activeService->desc ?: 'Explore services and tutorials for ' . $activeService->title)
        : 'Browse all software services, technical solutions, and video tutorials from ' . $siteName . '.';
@endphp

@section('title', $pageTitle)
@section('meta_description', $metaDesc)

@push('schema')
@php
    $catalogSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'CollectionPage',
                '@id' => route('services.index') . '#page',
                'url' => url()->full(),
                'name' => $pageTitle,
                'description' => $metaDesc,
                'isPartOf' => ['@id' => url('/') . '/#website'],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => array_values(array_filter([
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Services & Videos', 'item' => route('services.index')],
                    $activeService ? ['@type' => 'ListItem', 'position' => 3, 'name' => $activeService->title, 'item' => route('services.index', ['cat' => $activeService->id])] : null,
                ])),
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($catalogSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')

{{-- ==================== PAGE HERO (_lagcy/services.php) ==================== --}}
<section class="tb-page-hero">
    <div class="container">
        <nav class="tb-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span>Services &amp; Videos</span>
            @if($activeService)
                <i class="fa-solid fa-chevron-right"></i>
                <span>{{ $activeService->title }}</span>
            @endif
        </nav>

        <h1>
            @if($activeService)
                <span style="color: {{ $activeService->resolved_accent_color }}" class="me-2">
                    <i class="{{ $activeService->icon_class }}"></i>
                </span>
                {{ $activeService->title }}
            @else
                <i class="fa-solid fa-film text-warning me-2"></i> Services &amp; Content Library
            @endif
        </h1>

        <p class="mt-2 mb-0" style="max-width:660px;">
            @if($activeService)
                {{ $activeService->desc }}
            @else
                All custom software services, digital solutions, and bilingual Hindi/English tech tutorials in one place.
            @endif
        </p>

        @if($activeService)
            <div class="mt-3">
                <a href="{{ $activeService->url }}" class="btn tb-btn-primary btn-sm px-3">
                    <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> View Full {{ $activeService->title }} Service Details
                </a>
            </div>
        @endif
    </div>
</section>

{{-- ==================== FILTER + VIDEOS CATALOG ==================== --}}
<section class="tb-section bg-white">
    <div class="container">

        {{-- Filter Tabs --}}
        <div class="mb-4">
            <div class="tb-filter-tabs">
                <a href="{{ route('services.index') }}" class="tb-filter-tab {{ $catId === 0 ? 'active' : '' }}">
                    <i class="fa-solid fa-border-all me-1"></i> All Topics
                </a>
                @foreach($services as $svc)
                    <a href="{{ route('services.index', ['cat' => $svc->id]) }}"
                       class="tb-filter-tab {{ $catId === (int) $svc->id ? 'active' : '' }}">
                        <span style="color: {{ $catId === (int) $svc->id ? '#fff' : $svc->resolved_accent_color }};" class="me-2">
                            <i class="{{ $svc->icon_class }}"></i>
                        </span>
                        {{ $svc->title }}
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Results Info --}}
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <p class="text-muted mb-0">
                Showing <strong>{{ $videos->count() }}</strong> of <strong>{{ $videos->total() }}</strong> video{{ $videos->total() !== 1 ? 's' : '' }}
                @if($activeService) — <strong>{{ $activeService->title }}</strong> @endif
            </p>
            @if($videos->total() > 0)
                <small class="text-muted">Page {{ $videos->currentPage() }} of {{ $videos->lastPage() }}</small>
            @endif
        </div>

        {{-- Videos Grid --}}
        @if($videos->isEmpty())
            <div class="text-center py-5 tb-content-card">
                <div style="font-size:3rem;color:var(--tb-primary);"><i class="fa-solid fa-video-slash"></i></div>
                <h2 class="h4 mt-3">No videos found in this category</h2>
                <p class="text-muted">Explore our full service details or view all available video tutorials.</p>
                <a href="{{ route('services.index') }}" class="btn tb-btn-primary mt-2">View All Videos</a>
            </div>
        @else
            <div class="row g-4" id="videosGrid">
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
                                @if($video->is_featured)
                                    <span style="position:absolute;top:10px;right:10px;background:var(--tb-primary);color:#fff;padding:2px 9px;border-radius:50px;font-size:0.68rem;font-weight:700;">
                                        Featured
                                    </span>
                                @endif
                            </div>

                            <div class="tb-video-info">
                                <h2 class="tb-video-title h6">
                                    <a href="{{ route('videos.show', $video->slug) }}">{{ $video->title }}</a>
                                </h2>
                                @if(!empty($video->description))
                                    <p class="tb-video-desc">{{ \Illuminate\Support\Str::limit(strip_tags($video->description), 100) }}</p>
                                @endif
                                <div class="tb-video-meta">
                                    <span><i class="fa-solid fa-clock me-1"></i>{{ ($video->published_at ?? $video->created_at)?->diffForHumans() }}</span>
                                    <a href="{{ $video->watch_url }}" target="_blank" rel="noopener noreferrer" class="tb-watch-yt">
                                        <i class="fa-brands fa-youtube me-1"></i> YouTube
                                    </a>
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>

            @if($videos->hasPages())
                <div class="mt-5 d-flex justify-content-center tb-pagination">
                    {{ $videos->links('pagination::bootstrap-5') }}
                </div>
            @endif
        @endif

    </div>
</section>

{{-- ==================== ALL SERVICES OVERVIEW ==================== --}}
<section class="tb-section tb-bg-light">
    <div class="container">
        <div class="tb-section-header text-center">
            <span class="tb-section-badge">Complete Capabilities</span>
            <h2 class="tb-section-title">Explore Our <span class="tb-gradient-text">Services</span></h2>
            <p class="tb-section-subtitle">Click any service below for detailed specifications, pricing packages, and FAQs.</p>
        </div>

        <div class="row g-3">
            @foreach($services as $svc)
                <div class="col-lg-4 col-md-6">
                    <a href="{{ $svc->url }}" class="text-decoration-none d-block h-100">
                        <div class="tb-service-card p-4" style="--service-color: {{ $svc->resolved_accent_color }}">
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <div class="tb-service-icon mb-0" style="width:48px;height:48px;font-size:1.2rem;">
                                    <i class="{{ $svc->icon_class }}"></i>
                                </div>
                                <div>
                                    <h3 class="tb-service-title h6 mb-0">{{ $svc->title }}</h3>
                                    @if(!empty($svc->title_hi))
                                        <div class="tb-service-title-hi mb-0">{{ $svc->title_hi }}</div>
                                    @endif
                                </div>
                            </div>
                            <p class="tb-service-desc mb-2">{{ \Illuminate\Support\Str::limit($svc->desc, 110) }}</p>
                            <div class="tb-service-link pt-2">
                                <span>View Service Details</span> <i class="fa-solid fa-arrow-right ms-1"></i>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>

@endsection
