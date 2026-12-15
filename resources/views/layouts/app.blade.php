<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @php
        $siteName = $settings['site_name'] ?? 'AmanProjects';
        $siteTagline = $settings['site_tagline'] ?? 'Custom Software, SaaS & Tech Solutions';
        $defaultTitle = $settings['site_title'] ?? ($siteName . ' — ' . $siteTagline);
        $defaultDesc = $settings['meta_description'] ?? 'AmanProjects builds custom software, SaaS products, cybersecurity audits, and practical tech tutorials.';
        $defaultKeywords = $settings['meta_keywords'] ?? 'aman projects, software development, saas, web development, cybersecurity, tech tutorials';
        $ogImg = !empty($settings['og_image']) ? \App\Helpers\FileUrlHelper::get($settings['og_image']) : asset('assets/profile.jpg');
    @endphp

    {{-- ===== PRIMARY SEO META TAGS ===== --}}
    <title>@yield('title', $defaultTitle)</title>
    <meta name="title" content="@yield('title', $defaultTitle)">
    <meta name="description" content="@yield('meta_description', $defaultDesc)">
    <meta name="keywords" content="@yield('meta_keywords', $defaultKeywords)">
    <meta name="author" content="{{ $settings['meta_author'] ?? ($user->name ?? $siteName) }}">

    {{-- ===== SEARCH ENGINE & AI CRAWLER DIRECTIVES ===== --}}
    <meta name="robots" content="{{ $settings['meta_robots'] ?? 'index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1' }}">
    <meta name="googlebot" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">
    <meta name="bingbot" content="index, follow">
    <meta name="language" content="English, Hindi">
    <meta name="rating" content="general">

    {{-- ===== WEBMASTER VERIFICATION ===== --}}
    @if(!empty($settings['google_site_verification']))
        <meta name="google-site-verification" content="{{ $settings['google_site_verification'] }}">
    @endif
    @if(!empty($settings['bing_site_verification']))
        <meta name="msvalidate.01" content="{{ $settings['bing_site_verification'] }}">
    @endif

    {{-- ===== LOCAL SEO (GEO) ===== --}}
    <meta name="geo.region" content="IN-BR">
    <meta name="geo.placename" content="{{ $settings['local_business_locality'] ?? 'Saharsa' }}, {{ $settings['local_business_region'] ?? 'Bihar' }}, {{ $settings['local_business_country'] ?? 'India' }}">
    <meta name="geo.position" content="{{ $settings['local_business_lat'] ?? '25.8835' }};{{ $settings['local_business_lng'] ?? '86.6006' }}">
    <meta name="ICBM" content="{{ $settings['local_business_lat'] ?? '25.8835' }}, {{ $settings['local_business_lng'] ?? '86.6006' }}">

    {{-- ===== CANONICAL, RSS & AI DISCOVERY LINKS ===== --}}
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <link rel="alternate" type="application/rss+xml" title="{{ $siteName }} Feed" href="{{ route('feed.xml') }}">
    <link rel="alternate" type="text/plain" title="LLMs Index" href="{{ route('llms.txt') }}">

    {{-- ===== OPEN GRAPH ===== --}}
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    <meta property="og:title" content="@yield('title', !empty($settings['og_title']) ? $settings['og_title'] : $defaultTitle)">
    <meta property="og:description" content="@yield('meta_description', !empty($settings['og_description']) ? $settings['og_description'] : $defaultDesc)">
    <meta property="og:image" content="@yield('og_image', $ogImg)">
    <meta property="og:image:alt" content="{{ $siteName }} — {{ $siteTagline }}">
    <meta property="og:locale" content="en_IN">
    <meta property="og:locale:alternate" content="hi_IN">

    {{-- ===== TWITTER / X CARD ===== --}}
    <meta name="twitter:card" content="{{ $settings['twitter_card_type'] ?? 'summary_large_image' }}">
    <meta name="twitter:url" content="@yield('canonical', url()->current())">
    <meta name="twitter:title" content="@yield('title', !empty($settings['og_title']) ? $settings['og_title'] : $defaultTitle)">
    <meta name="twitter:description" content="@yield('meta_description', !empty($settings['og_description']) ? $settings['og_description'] : $defaultDesc)">
    <meta name="twitter:image" content="@yield('og_image', $ogImg)">
    <meta name="twitter:creator" content="{{ $settings['twitter_creator'] ?? '@AmanProjects' }}">

    {{-- ===== FAVICON & THEME COLOR ===== --}}
    @if(!empty($settings['favicon']))
        <link rel="icon" href="@fileUrl($settings['favicon'])">
    @else
        <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    @endif
    @if(!empty($settings['apple_touch_icon']))
        <link rel="apple-touch-icon" sizes="180x180" href="@fileUrl($settings['apple_touch_icon'])">
    @endif
    <meta name="theme-color" content="#0d1b2a">

    {{-- ===== FONTS & STYLES (_lagcy Design System) ===== --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('css/lagcy-theme.css') }}">

    {{-- ===== GLOBAL STRUCTURED DATA (SEO + GEO + AIO) ===== --}}
    @php
        if (!isset($user) && isset($data->user)) {
            $user = $data->user;
        }
        if (!isset($user)) {
            $user = \Illuminate\Support\Facades\Cache::remember('ap_user_data', 30, function () {
                return \App\Models\User::with([
                    'profile',
                    'socialLinks' => fn ($q) => $q->where('is_active', true)->orderBy('name'),
                ])->first();
            });
        }

        $schemaUrl = url('/');
        $schemaLogo = !empty($settings['logo']) ? \App\Helpers\FileUrlHelper::get($settings['logo']) : asset('assets/profile.jpg');
        $schemaPhone = !empty($settings['local_business_phone']) ? $settings['local_business_phone'] : ($user?->profile?->phone ?? '');
        $schemaEmail = !empty($settings['local_business_email']) ? $settings['local_business_email'] : ($user?->email ?? '');
        $schemaLocation = !empty($settings['local_business_address']) ? $settings['local_business_address'] : ($user?->profile?->location ?? 'Saharsa, Bihar, India');
        $schemaLocality = $settings['local_business_locality'] ?? 'Saharsa';
        $schemaRegion = $settings['local_business_region'] ?? 'Bihar';
        $schemaPostal = $settings['local_business_postal_code'] ?? '852201';
        $schemaLat = $settings['local_business_lat'] ?? '25.8835';
        $schemaLng = $settings['local_business_lng'] ?? '86.6006';

        $sameAs = collect($user?->socialLinks ?? [])->pluck('url')
            ->merge([
                $settings['youtube_channel'] ?? null,
                $settings['facebook_url'] ?? null,
                $settings['instagram_url'] ?? null,
                $settings['twitter_url'] ?? null,
            ])
            ->filter(fn ($u) => !empty($u) && filter_var($u, FILTER_VALIDATE_URL))
            ->unique()
            ->values()
            ->toArray();

        $schemaTestimonials = \Illuminate\Support\Facades\Cache::remember('ap_schema_testimonials', 60, function () {
            return \App\Models\Testimonial::whereNotNull('text')
                ->where('text', '!=', '')
                ->orderByDesc('created_at')
                ->get(['name', 'designation', 'rating', 'text', 'created_at']);
        });

        $reviewCount = $schemaTestimonials->count();
        $ratingCount = $reviewCount > 0 ? $reviewCount : 1;
        $ratingSum = $reviewCount > 0 ? $schemaTestimonials->sum(fn ($t) => (int) max(1, min(5, $t->rating ?? 5))) : 5;
        $ratingAvg = round($ratingSum / $ratingCount, 1);

        $orgNode = [
            '@type' => ['Organization', 'LocalBusiness', 'ProfessionalService'],
            '@id' => $schemaUrl . '/#organization',
            'name' => $siteName,
            'alternateName' => ['Aman Saharsa', 'Aman Projects', 'Technical Aman'],
            'url' => $schemaUrl,
            'logo' => [
                '@type' => 'ImageObject',
                'url' => $schemaLogo,
            ],
            'image' => $ogImg,
            'description' => $defaultDesc,
            'telephone' => $schemaPhone,
            'email' => $schemaEmail,
            'priceRange' => '₹₹',
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $schemaLocation,
                'addressLocality' => $schemaLocality,
                'addressRegion' => $schemaRegion,
                'postalCode' => $schemaPostal,
                'addressCountry' => 'IN',
            ],
            'geo' => [
                '@type' => 'GeoCoordinates',
                'latitude' => $schemaLat,
                'longitude' => $schemaLng,
            ],
            'areaServed' => ['Saharsa', 'Bihar', 'India', 'Worldwide'],
            'knowsLanguage' => ['en', 'hi'],
            'sameAs' => $sameAs,
        ];

        $websiteNode = [
            '@type' => 'WebSite',
            '@id' => $schemaUrl . '/#website',
            'url' => $schemaUrl,
            'name' => $siteName,
            'description' => $defaultDesc,
            'publisher' => ['@id' => $schemaUrl . '/#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => $schemaUrl . '/blog?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];

        $globalGraph = [
            '@context' => 'https://schema.org',
            '@graph' => [$orgNode, $websiteNode],
        ];

        if ($reviewCount > 0) {
            $globalGraph['@graph'][] = [
                '@type' => 'Service',
                '@id' => $schemaUrl . '/#agency-service',
                'name' => 'Custom Software, SaaS & Web Development Services',
                'provider' => ['@id' => $schemaUrl . '/#organization'],
                'aggregateRating' => [
                    '@type' => 'AggregateRating',
                    'ratingValue' => (string) number_format($ratingAvg, 1),
                    'bestRating' => '5',
                    'worstRating' => '1',
                    'ratingCount' => $ratingCount,
                    'reviewCount' => $ratingCount,
                ],
            ];
        }
    @endphp
    <script type="application/ld+json">{!! json_encode($globalGraph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>

    @stack('schema')

    @if(!empty($settings['google_analytics_id']))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $settings['google_analytics_id'] }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', '{{ $settings['google_analytics_id'] }}');
        </script>
    @endif

    @if(!empty($settings['google_tag_manager_id']))
        <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
        new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
        j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
        'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
        })(window,document,'script','dataLayer','{{ $settings['google_tag_manager_id'] }}');</script>
    @endif

    @if(!empty($settings['custom_head_scripts']))
        {!! $settings['custom_head_scripts'] !!}
    @endif

    @stack('styles')
</head>
<body>
    @if(!empty($settings['google_tag_manager_id']))
        <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $settings['google_tag_manager_id'] }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    @endif

    <a href="#main-content" class="visually-hidden-focusable position-absolute top-0 start-0 m-2 p-2 bg-white text-dark rounded shadow z-3">
        Skip to main content
    </a>

    {{-- ===== PRELOADER (_lagcy) ===== --}}
    <div id="preloader" aria-hidden="true">
        <div class="preloader-inner">
            <div class="preloader-logo">{{ strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $siteName), 0, 2) ?: 'AP') }}</div>
            <div class="preloader-spinner"></div>
        </div>
    </div>

    {{-- ===== NAVBAR (_lagcy) ===== --}}
    @include('partials.nav')

    {{-- ===== MAIN CONTENT ===== --}}
    <main id="main-content">
        @yield('content')
    </main>

    {{-- ===== FOOTER (_lagcy) ===== --}}
    @include('partials.footer')

    {{-- ===== GLOBAL VIDEO PLAYER MODAL (_lagcy) ===== --}}
    <div class="modal fade" id="videoModal" tabindex="-1" aria-labelledby="videoModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content bg-black border-0 rounded-4 overflow-hidden">
                <div class="modal-header border-0 pb-2 px-4 pt-3">
                    <h5 class="modal-title text-white fs-6 mb-0" id="videoModalTitle">Video Player</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0 pb-3 px-3">
                    <div class="ratio ratio-16x9 rounded overflow-hidden">
                        <iframe id="videoIframe" src="" title="Video Player" allowfullscreen allow="autoplay; encrypted-media" frameborder="0"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== FLOATING CONTROLS ===== --}}
    @include('partials.floating-shortcuts')

    <button class="tb-back-to-top" id="backToTop" type="button" aria-label="Back to top" title="Back to Top">
        <i class="fa-solid fa-arrow-up"></i>
    </button>

    {{-- ===== SCRIPTS ===== --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="{{ asset('js/lagcy-theme.js') }}"></script>

    @if(!empty($settings['custom_footer_scripts']))
        {!! $settings['custom_footer_scripts'] !!}
    @endif

    @stack('scripts')
</body>
</html>
