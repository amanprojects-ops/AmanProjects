@extends('layouts.app')

@php
    $siteName = $settings['site_name'] ?? 'AmanProjects';
    $canonicalUrl = route('blog.show', $post->slug);
    $metaDesc = $post->meta_description ?: \Illuminate\Support\Str::limit(strip_tags($post->content ?? ''), 160);
    $pageTitle = $post->meta_title ?: ($post->title . ' — ' . $siteName);
    $ogImageUrl = $post->featured_image ? \App\Helpers\FileUrlHelper::get($post->featured_image) : null;
    $pubDate = $post->published_at ?? $post->created_at;
    $modDate = $post->updated_at ?? $pubDate;
    $authorName = $post->user->full_name ?? $post->user->name ?? $siteName;
    $primaryCat = $post->categories->first();
    $wordCount = str_word_count(strip_tags($post->content ?? ''));
    $readMins = max(1, (int) ceil($wordCount / 200));
@endphp

@section('title', $pageTitle)
@section('meta_description', $metaDesc)
@section('og_type', 'article')
@section('canonical', $canonicalUrl)
@if($ogImageUrl)
    @section('og_image', $ogImageUrl)
@endif

@push('schema')
@php
    $blogPosting = [
        '@type' => 'BlogPosting',
        'headline' => $post->title,
        'description' => $metaDesc,
        'url' => $canonicalUrl,
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonicalUrl],
        'author' => [
            '@type' => 'Person',
            'name' => $authorName,
        ],
        'publisher' => ['@id' => rtrim(url('/'), '/') . '/#organization'],
        'wordCount' => $wordCount,
        'inLanguage' => 'en-IN',
    ];
    if ($ogImageUrl) {
        $blogPosting['image'] = $ogImageUrl;
    }
    if ($pubDate) {
        $blogPosting['datePublished'] = $pubDate->toIso8601String();
    }
    if ($modDate) {
        $blogPosting['dateModified'] = $modDate->toIso8601String();
    }
    if ($primaryCat) {
        $blogPosting['articleSection'] = $primaryCat->name;
    }

    $breadcrumbItems = [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => route('blog')],
    ];
    $pos = 3;
    if ($primaryCat) {
        $breadcrumbItems[] = [
            '@type' => 'ListItem',
            'position' => $pos++,
            'name' => $primaryCat->name,
            'item' => route('category.show', $primaryCat->slug),
        ];
    }
    $breadcrumbItems[] = [
        '@type' => 'ListItem',
        'position' => $pos,
        'name' => $post->title,
        'item' => $canonicalUrl,
    ];

    $postSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            $blogPosting,
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => $breadcrumbItems,
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($postSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@push('styles')
<style>
    .tb-prose img {
        max-width: 100%;
        height: auto;
        border-radius: 12px;
        margin: 1.25rem 0;
        box-shadow: 0 6px 20px rgba(13, 27, 42, 0.08);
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
                <li><a href="{{ route('blog') }}">Blog</a></li>
                @if($primaryCat)
                    <li aria-hidden="true">/</li>
                    <li><a href="{{ route('category.show', $primaryCat->slug) }}">{{ $primaryCat->name }}</a></li>
                @endif
                <li aria-hidden="true">/</li>
                <li>{{ \Illuminate\Support\Str::limit($post->title, 42) }}</li>
            </ol>
        </nav>

        @if($post->categories->isNotEmpty())
            <div class="d-flex flex-wrap gap-2 mb-3">
                @foreach($post->categories as $cat)
                    <a href="{{ route('category.show', $cat->slug) }}"
                       class="badge rounded-pill text-decoration-none px-3 py-2 fw-semibold"
                       style="background: rgba(255,102,0,0.2); color: #ff9f5a; border: 1px solid rgba(255,102,0,0.35);">
                        {{ $cat->name }}
                    </a>
                @endforeach
            </div>
        @endif

        <h1 class="display-5 fw-bold text-white mb-3" style="max-width: 900px;">{{ $post->title }}</h1>

        <div class="d-flex flex-wrap align-items-center gap-4 small" style="color: #94a3b8;">
            <span><i class="fa-regular fa-user me-1" style="color: var(--tb-primary);"></i> {{ $authorName }}</span>
            @if($pubDate)
                <span><i class="fa-regular fa-calendar me-1" style="color: var(--tb-primary);"></i> {{ $pubDate->format('F d, Y') }}</span>
            @endif
            <span><i class="fa-regular fa-clock me-1" style="color: var(--tb-primary);"></i> {{ $readMins }} min read</span>
        </div>
    </div>
</section>

<section class="tb-section tb-bg-light">
    <div class="container">
        <div class="row g-4 align-items-start">
            <div class="col-lg-8">
                @if($post->featured_image)
                    <div class="tb-content-card p-2 mb-4">
                        <img src="{{ $ogImageUrl }}"
                             alt="{{ $post->title }}"
                             class="img-fluid w-100 rounded-3"
                             style="max-height: 440px; object-fit: cover;">
                    </div>
                @endif

                <article class="tb-content-card tb-prose">
                    {!! \App\Helpers\HtmlPurifier::clean($post->content ?? '') !!}
                </article>

                <div class="tb-content-card mt-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div>
                        <h2 class="h6 fw-bold mb-1" style="color: var(--tb-dark);">Share this guide</h2>
                        <p class="small text-muted mb-0">Helpful tutorial? Share it with your team or network.</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="https://wa.me/?text={{ urlencode($post->title . ' — ' . $canonicalUrl) }}"
                           target="_blank" rel="noopener noreferrer"
                           class="tb-social-link" style="background: #16a34a; color: #fff;" title="Share on WhatsApp" aria-label="Share on WhatsApp">
                            <i class="fa-brands fa-whatsapp"></i>
                        </a>
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($canonicalUrl) }}"
                           target="_blank" rel="noopener noreferrer"
                           class="tb-social-link" style="background: #0a66c2; color: #fff;" title="Share on LinkedIn" aria-label="Share on LinkedIn">
                            <i class="fa-brands fa-linkedin-in"></i>
                        </a>
                        <a href="https://twitter.com/intent/tweet?text={{ urlencode($post->title) }}&url={{ urlencode($canonicalUrl) }}"
                           target="_blank" rel="noopener noreferrer"
                           class="tb-social-link" style="background: #0f172a; color: #fff;" title="Share on X" aria-label="Share on X">
                            <i class="fa-brands fa-x-twitter"></i>
                        </a>
                        <button type="button" class="tb-social-link border-0"
                                style="background: var(--tb-primary); color: #fff;"
                                onclick="navigator.clipboard?.writeText('{{ $canonicalUrl }}'); this.innerHTML='<i class=\'fa-solid fa-check\'></i>';"
                                title="Copy Link" aria-label="Copy Article URL">
                            <i class="fa-solid fa-link"></i>
                        </button>
                    </div>
                </div>
            </div>

            <aside class="col-lg-4">
                <div class="tb-contact-info-card mb-4">
                    <h2 class="h5 fw-bold mb-2" style="color: var(--tb-dark);">Need Engineering Support?</h2>
                    <p class="small text-muted mb-3">
                        Work directly with {{ $siteName }} on Laravel SaaS apps, technical SEO, speed optimization, or website security.
                    </p>
                    <div class="d-grid gap-2">
                        <a href="{{ route('contact') }}" class="tb-btn-primary justify-content-center">
                            <i class="fa-solid fa-paper-plane"></i> Book Free Consultation
                        </a>
                        <a href="{{ route('services.index') }}" class="tb-btn-outline-dark justify-content-center">
                            <i class="fa-solid fa-layer-group"></i> View All Services
                        </a>
                    </div>
                </div>

                @if(isset($relatedPosts) && $relatedPosts->isNotEmpty())
                    <div class="tb-contact-info-card">
                        <h2 class="h5 fw-bold mb-3" style="color: var(--tb-dark);">Related Guides</h2>
                        <div class="d-flex flex-column gap-3">
                            @foreach($relatedPosts as $rel)
                                <a href="{{ route('blog.show', $rel->slug) }}"
                                   class="text-decoration-none p-2 rounded-3 border d-block bg-light">
                                    <div class="fw-semibold text-dark small mb-1">{{ $rel->title }}</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        <i class="fa-regular fa-calendar me-1"></i>
                                        {{ ($rel->published_at ?? $rel->created_at)?->format('M d, Y') }}
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </aside>
        </div>

        <div class="mt-4">
            <a href="{{ route('blog') }}" class="tb-btn-outline-dark">
                <i class="fa-solid fa-arrow-left"></i> Back to All Articles
            </a>
        </div>
    </div>
</section>
@endsection
