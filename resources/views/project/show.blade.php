@extends('layouts.app')

@php
    $siteName = $settings['site_name'] ?? 'AmanProjects';
    $canonicalUrl = route('project.show', $project->slug);
    $plainDesc = trim(strip_tags($project->description ?? ''));
    $metaDesc = \Illuminate\Support\Str::limit($plainDesc, 155) ?: ($project->title . ' — Custom software project engineered by ' . $siteName . '.');
    $ogImageUrl = $project->thumbnail_image ? \App\Helpers\FileUrlHelper::get($project->thumbnail_image) : null;

    $galleryImages = [];
    if ($project->thumbnail_image) {
        $galleryImages[] = [
            'src' => $ogImageUrl,
            'caption' => $project->title . ' — Cover Preview',
            'album' => 'Overview',
        ];
    }
    if ($project->relationLoaded('albums') || $project->albums) {
        foreach ($project->albums as $album) {
            foreach ($album->images as $img) {
                $galleryImages[] = [
                    'src' => \App\Helpers\FileUrlHelper::get($img->image_path),
                    'caption' => $img->caption ?: $album->title,
                    'album' => $album->title,
                ];
            }
        }
    }
@endphp

@section('title', $project->title . ' — Case Study | ' . $siteName)
@section('meta_description', $metaDesc)
@section('canonical', $canonicalUrl)
@if($ogImageUrl)
    @section('og_image', $ogImageUrl)
@endif

@push('schema')
@php
    $softwareNode = [
        '@type' => 'SoftwareApplication',
        'name' => $project->title,
        'description' => $metaDesc,
        'url' => $canonicalUrl,
        'applicationCategory' => 'DeveloperApplication',
        'operatingSystem' => 'Web, Cross-Platform',
        'author' => [
            '@type' => 'Organization',
            '@id' => rtrim(url('/'), '/') . '/#organization',
            'name' => $siteName,
        ],
    ];
    if ($ogImageUrl) {
        $softwareNode['image'] = $ogImageUrl;
    }
    if (!empty($project->tech_stack_array)) {
        $softwareNode['keywords'] = implode(', ', $project->tech_stack_array);
    }
    if ($project->created_at) {
        $softwareNode['datePublished'] = $project->created_at->toIso8601String();
    }

    $showSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            $softwareNode,
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Projects', 'item' => route('projects')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $project->title, 'item' => $canonicalUrl],
                ],
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($showSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@push('styles')
<style>
    .tb-gallery-tile {
        position: relative;
        aspect-ratio: 16 / 10;
        border-radius: 14px;
        overflow: hidden;
        border: 1px solid var(--tb-card-border);
        background: var(--tb-dark2);
        cursor: pointer;
        transition: transform var(--tb-transition), box-shadow var(--tb-transition), border-color var(--tb-transition);
    }
    .tb-gallery-tile:hover {
        transform: translateY(-4px);
        box-shadow: var(--tb-shadow);
        border-color: rgba(255, 102, 0, 0.45);
    }
    .tb-gallery-tile img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.35s ease;
    }
    .tb-gallery-tile:hover img {
        transform: scale(1.04);
    }
    .tb-gallery-zoom {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(13, 27, 42, 0.45);
        color: #ffffff;
        opacity: 0;
        transition: opacity 0.25s ease;
    }
    .tb-gallery-tile:hover .tb-gallery-zoom {
        opacity: 1;
    }
</style>
@endpush

@section('content')
<section class="tb-page-hero">
    <div class="container">
        <nav aria-label="Breadcrumb">
            <ol class="tb-breadcrumb">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('projects') }}">Projects</a></li>
                <li aria-hidden="true">/</li>
                <li>{{ \Illuminate\Support\Str::limit($project->title, 40) }}</li>
            </ol>
        </nav>

        <div class="row align-items-end g-4">
            <div class="col-lg-8">
                @if($project->featured)
                    <span class="tb-section-badge" style="background: rgba(255,102,0,0.18); color: #ff9f5a;">
                        <i class="fa-solid fa-star me-1"></i> Featured Case Study
                    </span>
                @else
                    <span class="tb-section-badge" style="background: rgba(255,102,0,0.18); color: #ff9f5a;">
                        <i class="fa-solid fa-code me-1"></i> Software Project
                    </span>
                @endif

                <h1 class="display-5 fw-bold text-white mt-2 mb-3">{{ $project->title }}</h1>

                @if(!empty($project->tech_stack_array))
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($project->tech_stack_array as $tech)
                            <span class="badge rounded-pill px-3 py-2 fw-semibold"
                                  style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.15); color: #e2e8f0;">
                                {{ $tech }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="col-lg-4 d-flex flex-wrap gap-2 justify-content-lg-end">
                @if($project->live_demo_link)
                    <a href="{{ $project->live_demo_link }}" target="_blank" rel="noopener noreferrer" class="tb-btn-primary">
                        <i class="fa-solid fa-arrow-up-right-from-square"></i> Live Demo
                    </a>
                @endif
                @if($project->github_link)
                    <a href="{{ $project->github_link }}" target="_blank" rel="noopener noreferrer" class="tb-btn-outline-light">
                        <i class="fa-brands fa-github"></i> Source Code
                    </a>
                @endif
            </div>
        </div>
    </div>
</section>

<section class="tb-section tb-bg-light">
    <div class="container">
        <div class="row g-4 align-items-start">
            <div class="col-lg-8">
                @if($project->thumbnail_image)
                    <div class="tb-content-card p-2 mb-4">
                        <button type="button"
                                class="w-100 border-0 p-0 bg-transparent tb-gallery-tile"
                                style="aspect-ratio: 16/9;"
                                onclick="openProjectLightbox(0)"
                                aria-label="View full screenshot of {{ $project->title }}">
                            <img src="{{ $ogImageUrl }}" alt="{{ $project->title }}">
                            <span class="tb-gallery-zoom">
                                <span class="badge bg-dark px-3 py-2 fs-6">
                                    <i class="fa-solid fa-magnifying-glass-plus me-1"></i> Expand Screenshot
                                </span>
                            </span>
                        </button>
                    </div>
                @endif

                <div class="tb-content-card mb-4">
                    <h2 class="h4 fw-bold mb-3" style="color: var(--tb-dark);">
                        <i class="fa-solid fa-circle-info me-2" style="color: var(--tb-primary);"></i> Project Overview
                    </h2>
                    <div class="tb-prose">
                        @if(strip_tags($project->description ?? '') !== ($project->description ?? ''))
                            {!! \App\Helpers\HtmlPurifier::clean($project->description) !!}
                        @else
                            <p>{!! nl2br(e($project->description)) !!}</p>
                        @endif
                    </div>
                </div>

                @if($project->albums && $project->albums->isNotEmpty())
                    @php $lightboxIndex = $project->thumbnail_image ? 1 : 0; @endphp
                    <div class="tb-content-card">
                        <h2 class="h4 fw-bold mb-4" style="color: var(--tb-dark);">
                            <i class="fa-solid fa-images me-2" style="color: var(--tb-primary);"></i> Visual Gallery &amp; Screens
                        </h2>

                        @foreach($project->albums as $album)
                            @if($album->images->isNotEmpty())
                                <div class="mb-4 last:mb-0">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h3 class="h6 fw-bold mb-0">{{ $album->title }}</h3>
                                        <span class="badge bg-light text-secondary border">{{ $album->images->count() }} screens</span>
                                    </div>
                                    @if($album->description)
                                        <p class="small text-muted mb-3">{{ $album->description }}</p>
                                    @endif

                                    <div class="row g-3">
                                        @foreach($album->images as $img)
                                            @php $idx = $lightboxIndex++; @endphp
                                            <div class="col-sm-6">
                                                <button type="button"
                                                        class="w-100 border-0 p-0 bg-transparent tb-gallery-tile"
                                                        onclick="openProjectLightbox({{ $idx }})"
                                                        aria-label="{{ $img->caption ?: ($album->title . ' screenshot') }}">
                                                    <img src="@fileUrl($img->image_path)" alt="{{ $img->caption ?: $project->title }}" loading="lazy">
                                                    <span class="tb-gallery-zoom">
                                                        <i class="fa-solid fa-expand fs-4"></i>
                                                    </span>
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            <aside class="col-lg-4">
                <div class="tb-contact-info-card mb-4">
                    <h2 class="h5 fw-bold mb-3" style="color: var(--tb-dark);">Project Details</h2>

                    @if(!empty($project->tech_stack_array))
                        <div class="mb-4">
                            <div class="small fw-semibold text-uppercase text-muted mb-2">Technology Stack</div>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($project->tech_stack_array as $tech)
                                    <span class="tb-tech-pill">{{ $tech }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="d-grid gap-2">
                        @if($project->live_demo_link)
                            <a href="{{ $project->live_demo_link }}" target="_blank" rel="noopener noreferrer" class="tb-btn-primary justify-content-center">
                                <i class="fa-solid fa-globe"></i> Visit Live Demo
                            </a>
                        @endif
                        @if($project->github_link)
                            <a href="{{ $project->github_link }}" target="_blank" rel="noopener noreferrer" class="tb-btn-outline-dark justify-content-center">
                                <i class="fa-brands fa-github"></i> View GitHub Repo
                            </a>
                        @endif
                        <a href="{{ route('contact') }}" class="tb-btn-secondary justify-content-center">
                            <i class="fa-solid fa-paper-plane"></i> Build Similar Project
                        </a>
                    </div>
                </div>

                <div class="tb-contact-info-card">
                    <h2 class="h6 fw-bold mb-3" style="color: var(--tb-dark);">Share Case Study</h2>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="https://wa.me/?text={{ urlencode($project->title . ' — ' . $canonicalUrl) }}"
                           target="_blank" rel="noopener noreferrer"
                           class="tb-social-link" style="background: #16a34a; color: #fff;" title="Share on WhatsApp" aria-label="Share on WhatsApp">
                            <i class="fa-brands fa-whatsapp"></i>
                        </a>
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($canonicalUrl) }}"
                           target="_blank" rel="noopener noreferrer"
                           class="tb-social-link" style="background: #0a66c2; color: #fff;" title="Share on LinkedIn" aria-label="Share on LinkedIn">
                            <i class="fa-brands fa-linkedin-in"></i>
                        </a>
                        <a href="https://twitter.com/intent/tweet?text={{ urlencode($project->title) }}&url={{ urlencode($canonicalUrl) }}"
                           target="_blank" rel="noopener noreferrer"
                           class="tb-social-link" style="background: #0f172a; color: #fff;" title="Share on X" aria-label="Share on X">
                            <i class="fa-brands fa-x-twitter"></i>
                        </a>
                        <button type="button" class="tb-social-link border-0"
                                style="background: var(--tb-primary); color: #fff;"
                                onclick="navigator.clipboard?.writeText('{{ $canonicalUrl }}'); this.innerHTML='<i class=\'fa-solid fa-check\'></i>';"
                                title="Copy URL" aria-label="Copy Project URL">
                            <i class="fa-solid fa-link"></i>
                        </button>
                    </div>
                </div>
            </aside>
        </div>

        <div class="mt-4">
            <a href="{{ route('projects') }}" class="tb-btn-outline-dark">
                <i class="fa-solid fa-arrow-left"></i> Back to All Projects
            </a>
        </div>
    </div>
</section>

@if(count($galleryImages) > 0)
<div class="modal fade" id="projectLightboxModal" tabindex="-1" aria-labelledby="lightboxCaption" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-0 rounded-4 overflow-hidden">
            <div class="modal-header border-secondary border-opacity-25 px-4 py-3">
                <div>
                    <h5 class="modal-title fs-6 mb-0" id="lightboxCaption">{{ $project->title }}</h5>
                    <small class="text-white-50" id="lightboxCounter"></small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-2 p-md-3 text-center bg-black position-relative">
                <img id="lightboxImg" src="" alt="{{ $project->title }}" class="img-fluid rounded" style="max-height: 75vh; object-fit: contain;">
            </div>
            @if(count($galleryImages) > 1)
                <div class="modal-footer border-secondary border-opacity-25 justify-content-between px-4 py-2">
                    <button type="button" class="btn btn-sm btn-outline-light" onclick="stepLightbox(-1)">
                        <i class="fa-solid fa-chevron-left me-1"></i> Previous
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-light" onclick="stepLightbox(1)">
                        Next <i class="fa-solid fa-chevron-right ms-1"></i>
                    </button>
                </div>
            @endif
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
@if(count($galleryImages) > 0)
<script>
(function () {
    const images = @json($galleryImages);
    let currentIndex = 0;

    function renderLightbox() {
        const item = images[currentIndex];
        if (!item) return;
        const imgEl = document.getElementById('lightboxImg');
        const capEl = document.getElementById('lightboxCaption');
        const cntEl = document.getElementById('lightboxCounter');
        if (imgEl) imgEl.src = item.src;
        if (capEl) capEl.textContent = item.caption || '{{ addslashes($project->title) }}';
        if (cntEl) cntEl.textContent = (item.album ? item.album + ' — ' : '') + (currentIndex + 1) + ' / ' + images.length;
    }

    window.openProjectLightbox = function (index) {
        currentIndex = Math.max(0, Math.min(index, images.length - 1));
        renderLightbox();
        const modalEl = document.getElementById('projectLightboxModal');
        if (modalEl && window.bootstrap) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    };

    window.stepLightbox = function (delta) {
        currentIndex = (currentIndex + delta + images.length) % images.length;
        renderLightbox();
    };
})();
</script>
@endif
@endpush
