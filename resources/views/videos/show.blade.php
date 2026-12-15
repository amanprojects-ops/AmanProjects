@extends('layouts.app')

@php
    $siteName = $settings['site_name'] ?? 'AmanProjects';
    $pageTitle = ($video->meta_title ?: $video->title) . ' — ' . $siteName;
    $metaDesc = $video->meta_description ?: \Illuminate\Support\Str::limit(strip_tags((string) ($video->description ?: $video->title)), 160);
@endphp

@section('title', $pageTitle)
@section('meta_description', $metaDesc)
@section('og_type', 'video.other')
@section('og_image', $video->thumbnail_url)
@section('canonical', route('videos.show', $video->slug))

@push('schema')
@php
    $videoObj = [
        '@type' => 'VideoObject',
        'name' => $video->title,
        'description' => $metaDesc,
        'thumbnailUrl' => [$video->thumbnail_url],
        'uploadDate' => ($video->published_at ?? $video->created_at ?? now())->toIso8601String(),
        'embedUrl' => $video->embed_url,
        'contentUrl' => $video->watch_url,
        'publisher' => ['@id' => url('/') . '/#organization'],
    ];
    if ($video->iso_duration) {
        $videoObj['duration'] = $video->iso_duration;
    }

    $schema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            $videoObj,
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Videos', 'item' => route('videos.index')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $video->title, 'item' => route('videos.show', $video->slug)],
                ],
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')

<section class="tb-page-hero">
    <div class="container">
        <nav class="tb-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            <i class="fa-solid fa-chevron-right"></i>
            <a href="{{ route('videos.index') }}">Videos</a>
            @if($video->service)
                <i class="fa-solid fa-chevron-right"></i>
                <a href="{{ $video->service->url }}">{{ $video->service->title }}</a>
            @endif
            <i class="fa-solid fa-chevron-right"></i>
            <span>{{ \Illuminate\Support\Str::limit($video->title, 45) }}</span>
        </nav>

        <h1>{{ $video->title }}</h1>
        <div class="d-flex flex-wrap gap-3 mt-3 text-white-50 small">
            @if($video->service)
                <span><i class="{{ $video->service->icon_class }} me-1 text-warning"></i> {{ $video->service->title }}</span>
            @endif
            @if($video->duration)
                <span><i class="fa-solid fa-clock me-1"></i> {{ $video->duration }}</span>
            @endif
            <span><i class="fa-solid fa-eye me-1"></i> {{ number_format((int) $video->views) }} views</span>
            <span><i class="fa-regular fa-calendar me-1"></i> {{ ($video->published_at ?? $video->created_at)?->format('M d, Y') }}</span>
        </div>
    </div>
</section>

<section class="tb-section bg-white">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="rounded-4 overflow-hidden shadow-lg bg-black mb-4">
                    <div class="ratio ratio-16x9">
                        <iframe src="{{ $video->embed_url }}?rel=0"
                                title="{{ $video->title }}"
                                allowfullscreen
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>
                    </div>
                </div>

                <div class="tb-content-card tb-prose">
                    <h2 class="mt-0">About This Video</h2>
                    <p>{!! nl2br(e($video->description ?: 'Watch this tutorial on ' . $siteName . ' to learn step-by-step practical implementation details.')) !!}</p>

                    <div class="d-flex flex-wrap gap-2 mt-4 pt-3 border-top">
                        <a href="{{ $video->watch_url }}" target="_blank" rel="noopener noreferrer" class="btn tb-btn-youtube">
                            <i class="fa-brands fa-youtube me-2"></i> Watch on YouTube
                        </a>
                        @if($video->service)
                            <a href="{{ $video->service->url }}" class="btn tb-btn-primary">
                                <i class="fa-solid fa-layer-group me-2"></i> Explore {{ $video->service->title }} Service
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="tb-content-card mb-4">
                    <h3 class="h6 text-uppercase text-muted mb-3">Video Details</h3>
                    <ul class="list-unstyled mb-0 small">
                        <li class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Category</span>
                            <strong>{{ $video->service?->title ?? 'General' }}</strong>
                        </li>
                        <li class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Duration</span>
                            <strong>{{ $video->duration ?: 'Standard' }}</strong>
                        </li>
                        <li class="d-flex justify-content-between py-2">
                            <span class="text-muted">Published</span>
                            <strong>{{ ($video->published_at ?? $video->created_at)?->format('d M Y') }}</strong>
                        </li>
                    </ul>
                </div>

                @if($relatedVideos->isNotEmpty())
                    <div class="tb-content-card">
                        <h3 class="h6 text-uppercase text-muted mb-3">Related Videos</h3>
                        <div class="d-flex flex-column gap-3">
                            @foreach($relatedVideos as $rel)
                                <a href="{{ route('videos.show', $rel->slug) }}" class="d-flex gap-3 text-decoration-none align-items-center">
                                    <img src="{{ $rel->thumbnail_url }}" alt="{{ $rel->title }}"
                                         style="width:110px;height:62px;object-fit:cover;border-radius:8px;flex-shrink:0;">
                                    <div>
                                        <div class="fw-semibold small text-dark">{{ \Illuminate\Support\Str::limit($rel->title, 52) }}</div>
                                        @if($rel->duration)
                                            <small class="text-muted">{{ $rel->duration }}</small>
                                        @endif
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

@endsection
