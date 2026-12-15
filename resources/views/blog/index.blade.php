@extends('layouts.app')

@php
    $siteName = $settings['site_name'] ?? 'AmanProjects';
    $activeCategory = $category ?? null;
    $queryTerm = $searchTerm ?? request('q', '');
    $canonicalUrl = $activeCategory
        ? route('category.show', $activeCategory->slug)
        : route('blog');
    $pageTitle = $activeCategory
        ? ($activeCategory->name . ' Articles & Tutorials — ' . $siteName)
        : ('Tech Blog, Engineering Guides & Tutorials — ' . $siteName);
    $pageDesc = $activeCategory
        ? ('Read practical tutorials, engineering breakdowns, and tips in ' . $activeCategory->name . ' from ' . $siteName . '.')
        : ('Deep technical articles, coding guides, cybersecurity checklists, and SaaS architecture insights from ' . $siteName . '.');
    $currentPage = method_exists($posts, 'currentPage') ? $posts->currentPage() : 1;
@endphp

@section('title', $pageTitle)
@section('meta_description', $pageDesc)
@section('canonical', $canonicalUrl)

@push('schema')
@php
    $postList = [];
    foreach ($posts as $idx => $postItem) {
        $postList[] = [
            '@type' => 'ListItem',
            'position' => $idx + 1,
            'name' => $postItem->title,
            'url' => route('blog.show', $postItem->slug),
        ];
    }

    $breadcrumbItems = [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => route('blog')],
    ];
    if ($activeCategory) {
        $breadcrumbItems[] = [
            '@type' => 'ListItem',
            'position' => 3,
            'name' => $activeCategory->name,
            'item' => $canonicalUrl,
        ];
    }

    $blogSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Blog',
                'name' => $pageTitle,
                'description' => $pageDesc,
                'url' => $canonicalUrl,
                'publisher' => ['@id' => rtrim(url('/'), '/') . '/#organization'],
                'mainEntity' => [
                    '@type' => 'ItemList',
                    'numberOfItems' => count($postList),
                    'itemListElement' => $postList,
                ],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => $breadcrumbItems,
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($blogSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
<section class="tb-page-hero">
    <div class="container">
        <nav aria-label="Breadcrumb">
            <ol class="tb-breadcrumb">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li aria-hidden="true">/</li>
                @if($activeCategory)
                    <li><a href="{{ route('blog') }}">Blog</a></li>
                    <li aria-hidden="true">/</li>
                    <li>{{ $activeCategory->name }}</li>
                @else
                    <li>Blog</li>
                @endif
            </ol>
        </nav>

        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="tb-section-badge" style="background: rgba(255,102,0,0.18); color: #ff9f5a;">
                    <i class="fa-solid fa-newspaper me-1"></i>
                    {{ $activeCategory ? $activeCategory->name : 'Knowledge Hub & Tech Guides' }}
                </span>
                <h1 class="display-5 fw-bold text-white mt-2 mb-3">
                    @if($activeCategory)
                        <span style="color: var(--tb-primary);">{{ $activeCategory->name }}</span> Articles
                    @else
                        Engineering <span style="color: var(--tb-primary);">Blog &amp; Guides</span>
                    @endif
                </h1>
                <p class="lead mb-0" style="color: #94a3b8;">{{ $pageDesc }}</p>
            </div>

            <div class="col-lg-5">
                <form action="{{ route('blog') }}" method="GET" role="search"
                      class="p-2 rounded-4 d-flex gap-2"
                      style="background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.14);">
                    <input type="search"
                           name="q"
                           value="{{ $queryTerm }}"
                           class="form-control border-0 bg-transparent text-white shadow-none"
                           placeholder="Search tutorials, Laravel, SEO, security..."
                           aria-label="Search blog articles">
                    <button type="submit" class="tb-btn-primary py-2 px-3 flex-shrink-0">
                        <i class="fa-solid fa-magnifying-glass"></i> Search
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>

<section class="tb-section tb-bg-light">
    <div class="container">
        @if(isset($categories) && $categories->isNotEmpty())
            <div class="tb-filter-tabs justify-content-start mb-4">
                <a href="{{ route('blog') }}"
                   class="tb-filter-tab {{ !$activeCategory ? 'active' : '' }}">
                    All Articles
                </a>
                @foreach($categories as $cat)
                    <a href="{{ route('category.show', $cat->slug) }}"
                       class="tb-filter-tab {{ ($activeCategory && $activeCategory->id === $cat->id) ? 'active' : '' }}">
                        {{ $cat->name }}
                    </a>
                @endforeach
            </div>
        @endif

        @if(!empty($queryTerm))
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 p-3 bg-white rounded-3 border">
                <span class="small text-secondary">
                    Showing results for <strong class="text-dark">"{{ $queryTerm }}"</strong>
                    ({{ method_exists($posts, 'total') ? $posts->total() : $posts->count() }} found)
                </span>
                <a href="{{ route('blog') }}" class="small fw-semibold text-decoration-none" style="color: var(--tb-primary);">
                    Clear Search <i class="fa-solid fa-xmark ms-1"></i>
                </a>
            </div>
        @endif

        @if($posts->count() > 0)
            <div class="row g-4">
                @foreach($posts as $post)
                    @php
                        $primaryCat = $post->categories->first();
                        $pubDate = $post->published_at ?? $post->created_at;
                        $readMins = max(1, (int) ceil(str_word_count(strip_tags($post->content ?? '')) / 200));
                    @endphp
                    <div class="col-md-6 col-lg-4">
                        <article class="tb-blog-card">
                            <a href="{{ route('blog.show', $post->slug) }}" class="tb-card-media d-block text-decoration-none">
                                @if($post->featured_image)
                                    <img src="@fileUrl($post->featured_image)" alt="{{ $post->title }}" loading="lazy">
                                @else
                                    <div class="w-100 h-100 d-flex flex-column align-items-center justify-content-center p-4 text-center"
                                         style="background: linear-gradient(135deg, #0d1b2a, #1b2838);">
                                        <i class="fa-solid fa-file-code fs-1 mb-2" style="color: var(--tb-primary);"></i>
                                        <span class="text-white-50 small fw-semibold">{{ $siteName }} Guide</span>
                                    </div>
                                @endif

                                @if($primaryCat)
                                    <span class="tb-video-category" style="background: var(--tb-primary);">
                                        {{ $primaryCat->name }}
                                    </span>
                                @endif
                            </a>

                            <div class="tb-card-body">
                                <div class="d-flex align-items-center gap-3 small text-muted mb-2">
                                    @if($pubDate)
                                        <span><i class="fa-regular fa-calendar me-1"></i> {{ $pubDate->format('M d, Y') }}</span>
                                    @endif
                                    <span><i class="fa-regular fa-clock me-1"></i> {{ $readMins }} min read</span>
                                </div>

                                <h2 class="tb-video-title h5">
                                    <a href="{{ route('blog.show', $post->slug) }}">{{ $post->title }}</a>
                                </h2>

                                <p class="tb-video-desc">
                                    {{ $post->meta_description ?: \Illuminate\Support\Str::limit(strip_tags($post->content ?? ''), 125) }}
                                </p>

                                <div class="tb-video-meta">
                                    <a href="{{ route('blog.show', $post->slug) }}" class="fw-semibold text-decoration-none" style="color: var(--tb-primary);">
                                        Read Article <i class="fa-solid fa-arrow-right ms-1"></i>
                                    </a>
                                    @if($post->categories->count() > 1)
                                        <span>+{{ $post->categories->count() - 1 }} topic</span>
                                    @endif
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>

            @if(method_exists($posts, 'hasPages') && $posts->hasPages())
                <nav class="tb-pagination mt-5" aria-label="Blog pagination">
                    @if($posts->onFirstPage())
                        <span class="opacity-50" aria-disabled="true"><i class="fa-solid fa-chevron-left"></i></span>
                    @else
                        <a href="{{ $posts->appends(['q' => $queryTerm ?: null])->previousPageUrl() }}" rel="prev" aria-label="Previous page">
                            <i class="fa-solid fa-chevron-left"></i>
                        </a>
                    @endif

                    @for($page = 1; $page <= $posts->lastPage(); $page++)
                        @if($page === $currentPage)
                            <span class="active" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $posts->appends(['q' => $queryTerm ?: null])->url($page) }}">{{ $page }}</a>
                        @endif
                    @endfor

                    @if($posts->hasMorePages())
                        <a href="{{ $posts->appends(['q' => $queryTerm ?: null])->nextPageUrl() }}" rel="next" aria-label="Next page">
                            <i class="fa-solid fa-chevron-right"></i>
                        </a>
                    @else
                        <span class="opacity-50" aria-disabled="true"><i class="fa-solid fa-chevron-right"></i></span>
                    @endif
                </nav>
            @endif
        @else
            <div class="tb-content-card text-center py-5">
                <i class="fa-solid fa-book-open fs-1 mb-3" style="color: var(--tb-primary);"></i>
                <h2 class="h4 fw-bold mb-2">No Articles Matched</h2>
                <p class="text-muted mb-4">
                    @if(!empty($queryTerm))
                        No published posts matched "{{ $queryTerm }}". Try a broader keyword or browse all guides.
                    @else
                        Fresh engineering articles and tutorials are coming soon.
                    @endif
                </p>
                <a href="{{ route('blog') }}" class="tb-btn-primary">Browse All Articles</a>
            </div>
        @endif
    </div>
</section>

<section class="tb-cta-section">
    <div class="container">
        <div class="tb-cta-box">
            <div class="tb-cta-icon"><i class="fa-solid fa-lightbulb"></i></div>
            <h2 class="text-white fw-bold mb-2">Want Custom Implementation Help?</h2>
            <p class="mb-4" style="color: #94a3b8; max-width: 560px; margin-inline: auto;">
                Whether you need web engineering, SaaS architecture, API integration, or SEO optimization, our team can build it for you.
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a href="{{ route('contact') }}" class="tb-btn-primary">
                    <i class="fa-solid fa-paper-plane"></i> Get Free Consultation
                </a>
                <a href="{{ route('videos.index') }}" class="tb-btn-outline-light">
                    <i class="fa-brands fa-youtube"></i> Watch Video Tutorials
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
