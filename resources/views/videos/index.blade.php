@extends('layouts.app')

@php
    $siteName = $settings['site_name'] ?? 'AmanProjects';
    $pageTitle = $activeService
        ? ($activeService->title . ' Videos — ' . $siteName)
        : ('Videos & Tech Tutorials — ' . $siteName);
    $metaDesc = $activeService
        ? ('Watch video tutorials and demos for ' . $activeService->title . ' on ' . $siteName)
        : ('Watch practical Hindi & English software tutorials, cybersecurity demos, and product walkthroughs on ' . $siteName);
@endphp

@section('title', $pageTitle)
@section('meta_description', $metaDesc)

@push('schema')
@php
    $videoCollectionSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'CollectionPage',
                'url' => url()->full(),
                'name' => $pageTitle,
                'description' => $metaDesc,
                'isPartOf' => ['@id' => url('/') . '/#website'],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Videos', 'item' => route('videos.index')],
                ],
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($videoCollectionSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')

<section class="tb-page-hero">
    <div class="container">
        <nav class="tb-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span>Videos</span>
            @if($activeService)
                <i class="fa-solid fa-chevron-right"></i>
                <span>{{ $activeService->title }}</span>
            @endif
        </nav>

        <div class="row align-items-end g-3">
            <div class="col-lg-7">
                <h1><i class="fa-solid fa-video text-warning me-2"></i> Video Tutorials &amp; Demos</h1>
                <p class="mt-2 mb-0">Learn programming, SaaS engineering, cybersecurity, and practical digital skills.</p>
            </div>
            <div class="col-lg-5">
                <form action="{{ route('videos.index') }}" method="GET" class="d-flex gap-2">
                    @if($catId > 0)
                        <input type="hidden" name="cat" value="{{ $catId }}">
                    @endif
                    <input type="search" name="q" value="{{ request('q') }}" class="tb-form-control" placeholder="Search videos...">
                    <button type="submit" class="btn tb-btn-primary px-4">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>

<section class="tb-section bg-white">
    <div class="container">
        <div class="mb-4">
            <div class="tb-filter-tabs">
                <a href="{{ route('videos.index') }}" class="tb-filter-tab {{ $catId === 0 ? 'active' : '' }}">
                    <i class="fa-solid fa-border-all me-1"></i> All Videos
                </a>
                @foreach($services as $svc)
                    <a href="{{ route('videos.index', ['cat' => $svc->id]) }}"
                       class="tb-filter-tab {{ $catId === (int) $svc->id ? 'active' : '' }}">
                        <span style="color: {{ $catId === (int) $svc->id ? '#fff' : $svc->resolved_accent_color }};" class="me-2">
                            <i class="{{ $svc->icon_class }}"></i>
                        </span>
                        {{ $svc->title }}
                    </a>
                @endforeach
            </div>
        </div>

        @if($videos->isEmpty())
            <div class="text-center py-5 tb-content-card">
                <div style="font-size:3rem;color:var(--tb-primary);"><i class="fa-solid fa-video-slash"></i></div>
                <h2 class="h4 mt-3">No videos matched your filter</h2>
                <p class="text-muted">Try clearing your search or switching categories.</p>
                <a href="{{ route('videos.index') }}" class="btn tb-btn-primary mt-2">Show All Videos</a>
            </div>
        @else
            <div class="row g-4">
                @foreach($videos as $video)
                    <div class="col-lg-4 col-md-6">
                        <article class="tb-video-card">
                            <div class="tb-video-thumb" data-yt-id="{{ $video->youtube_id }}" data-video-title="{{ $video->title }}">
                                <img src="{{ $video->thumbnail_url }}" alt="{{ $video->title }}" loading="lazy" width="480" height="270">
                                <div class="tb-video-play-btn"><i class="fa-solid fa-play"></i></div>
                                @if($video->duration)
                                    <span class="tb-video-duration">{{ $video->duration }}</span>
                                @endif
                                @if($video->service)
                                    <span class="tb-video-category" style="background: {{ $video->service->resolved_accent_color }}">
                                        {{ $video->service->title }}
                                    </span>
                                @endif
                            </div>

                            <div class="tb-video-info">
                                <h2 class="tb-video-title h6">
                                    <a href="{{ route('videos.show', $video->slug) }}">{{ $video->title }}</a>
                                </h2>
                                @if($video->description)
                                    <p class="tb-video-desc">{{ \Illuminate\Support\Str::limit(strip_tags($video->description), 95) }}</p>
                                @endif
                                <div class="tb-video-meta">
                                    <span><i class="fa-solid fa-eye me-1"></i>{{ number_format((int) $video->views) }} views</span>
                                    <a href="{{ route('videos.show', $video->slug) }}" class="tb-watch-yt">
                                        Watch Details <i class="fa-solid fa-arrow-right ms-1"></i>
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

@endsection
