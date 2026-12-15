@extends('layouts.app')

@php
    $siteName = $settings['site_name'] ?? 'AmanProjects';
    $canonicalUrl = route('projects');
    $currentPage = method_exists($projects, 'currentPage') ? $projects->currentPage() : 1;
@endphp

@section('title', 'Portfolio & Software Projects — ' . $siteName)
@section('meta_description', 'Explore real-world web platforms, SaaS applications, cybersecurity tools, and custom software engineered by ' . $siteName . '.')
@section('canonical', $canonicalUrl)

@push('schema')
@php
    $itemListElements = [];
    foreach ($projects as $idx => $proj) {
        $itemListElements[] = [
            '@type' => 'ListItem',
            'position' => $idx + 1,
            'name' => $proj->title,
            'url' => route('project.show', $proj->slug),
        ];
    }

    $projectSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'CollectionPage',
                'name' => 'Portfolio & Software Projects — ' . $siteName,
                'url' => $canonicalUrl,
                'description' => 'Portfolio of web applications, SaaS products, and custom software built by ' . $siteName . '.',
                'mainEntity' => [
                    '@type' => 'ItemList',
                    'numberOfItems' => count($itemListElements),
                    'itemListElement' => $itemListElements,
                ],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Projects', 'item' => $canonicalUrl],
                ],
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($projectSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
<section class="tb-page-hero">
    <div class="container">
        <nav aria-label="Breadcrumb">
            <ol class="tb-breadcrumb">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li aria-hidden="true">/</li>
                <li>Projects</li>
            </ol>
        </nav>

        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="tb-section-badge" style="background: rgba(255,102,0,0.18); color: #ff9f5a;">
                    <i class="fa-solid fa-layer-group me-1"></i> Engineering Case Studies
                </span>
                <h1 class="display-5 fw-bold text-white mt-2 mb-3">
                    Production <span style="color: var(--tb-primary);">Software &amp; Web Projects</span>
                </h1>
                <p class="lead mb-0" style="color: #94a3b8; max-width: 660px;">
                    Custom SaaS applications, high-conversion business websites, automation pipelines, and security-hardened web systems crafted for speed and reliability.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="{{ route('contact') }}" class="tb-btn-primary">
                    <i class="fa-solid fa-paper-plane"></i> Discuss Your Project
                </a>
            </div>
        </div>
    </div>
</section>

<section class="tb-section tb-bg-light">
    <div class="container">
        @if($projects->count() > 0)
            <div class="row g-4">
                @foreach($projects as $project)
                    <div class="col-md-6 col-lg-4">
                        <article class="tb-project-card">
                            <a href="{{ route('project.show', $project->slug) }}" class="tb-card-media d-block text-decoration-none">
                                @if($project->thumbnail_image)
                                    <img src="@fileUrl($project->thumbnail_image)"
                                         alt="{{ $project->title }}"
                                         loading="lazy">
                                @else
                                    <div class="w-100 h-100 d-flex flex-column align-items-center justify-content-center text-center p-4"
                                         style="background: linear-gradient(135deg, #0d1b2a, #1b2838);">
                                        <i class="fa-solid fa-laptop-code fs-1 mb-2" style="color: var(--tb-primary);"></i>
                                        <span class="text-white-50 small fw-semibold">{{ \Illuminate\Support\Str::limit($project->title, 36) }}</span>
                                    </div>
                                @endif

                                @if($project->featured)
                                    <span class="tb-video-category" style="background: var(--tb-primary);">
                                        <i class="fa-solid fa-star me-1"></i> Featured
                                    </span>
                                @endif
                            </a>

                            <div class="tb-card-body">
                                <h2 class="tb-video-title h5">
                                    <a href="{{ route('project.show', $project->slug) }}">{{ $project->title }}</a>
                                </h2>
                                <p class="tb-video-desc">
                                    {{ \Illuminate\Support\Str::limit(strip_tags($project->description ?? ''), 125) }}
                                </p>

                                @if(!empty($project->tech_stack_array))
                                    <div class="d-flex flex-wrap gap-1 mb-3">
                                        @foreach(array_slice($project->tech_stack_array, 0, 4) as $tech)
                                            <span class="tb-tech-pill">{{ $tech }}</span>
                                        @endforeach
                                        @if(count($project->tech_stack_array) > 4)
                                            <span class="tb-tech-pill">+{{ count($project->tech_stack_array) - 4 }}</span>
                                        @endif
                                    </div>
                                @endif

                                <div class="tb-video-meta">
                                    <a href="{{ route('project.show', $project->slug) }}" class="fw-semibold text-decoration-none" style="color: var(--tb-primary);">
                                        Case Study <i class="fa-solid fa-arrow-right ms-1"></i>
                                    </a>
                                    <div class="d-flex align-items-center gap-3">
                                        @if($project->live_demo_link)
                                            <a href="{{ $project->live_demo_link }}" target="_blank" rel="noopener noreferrer"
                                               class="text-decoration-none text-secondary" title="Live Demo" aria-label="Live Demo for {{ $project->title }}">
                                                <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                            </a>
                                        @endif
                                        @if($project->github_link)
                                            <a href="{{ $project->github_link }}" target="_blank" rel="noopener noreferrer"
                                               class="text-decoration-none text-secondary" title="Source Code" aria-label="GitHub repository for {{ $project->title }}">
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

            @if(method_exists($projects, 'hasPages') && $projects->hasPages())
                <nav class="tb-pagination mt-5" aria-label="Projects pagination">
                    @if($projects->onFirstPage())
                        <span class="opacity-50" aria-disabled="true"><i class="fa-solid fa-chevron-left"></i></span>
                    @else
                        <a href="{{ $projects->previousPageUrl() }}" rel="prev" aria-label="Previous page"><i class="fa-solid fa-chevron-left"></i></a>
                    @endif

                    @for($page = 1; $page <= $projects->lastPage(); $page++)
                        @if($page === $currentPage)
                            <span class="active" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $projects->url($page) }}">{{ $page }}</a>
                        @endif
                    @endfor

                    @if($projects->hasMorePages())
                        <a href="{{ $projects->nextPageUrl() }}" rel="next" aria-label="Next page"><i class="fa-solid fa-chevron-right"></i></a>
                    @else
                        <span class="opacity-50" aria-disabled="true"><i class="fa-solid fa-chevron-right"></i></span>
                    @endif
                </nav>
            @endif
        @else
            <div class="tb-content-card text-center py-5">
                <i class="fa-solid fa-folder-open fs-1 mb-3" style="color: var(--tb-primary);"></i>
                <h2 class="h4 fw-bold mb-2">Projects Showcase Updating</h2>
                <p class="text-muted mb-4">We are preparing detailed case studies for our latest builds. Reach out to view private demos.</p>
                <a href="{{ route('contact') }}" class="tb-btn-primary">Request Live Demo</a>
            </div>
        @endif
    </div>
</section>

<section class="tb-cta-section">
    <div class="container">
        <div class="tb-cta-box">
            <div class="tb-cta-icon"><i class="fa-solid fa-rocket"></i></div>
            <h2 class="text-white fw-bold mb-2">Need a Custom Product Like These?</h2>
            <p class="mb-4" style="color: #94a3b8; max-width: 560px; margin-inline: auto;">
                From rapid MVP launches to scalable enterprise platforms, {{ $siteName }} delivers clean code and measurable results.
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a href="{{ route('contact') }}" class="tb-btn-primary">
                    <i class="fa-solid fa-paper-plane"></i> Start a Project
                </a>
                <a href="{{ route('services.index') }}" class="tb-btn-outline-light">
                    Explore Services <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
