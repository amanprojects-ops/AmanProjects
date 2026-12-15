@php
    $navSettings = $settings ?? ($data->settings ?? []);
    $siteName = $navSettings['site_name'] ?? 'AmanProjects';
    $siteTagline = $navSettings['site_tagline'] ?? 'Custom Software, SaaS & Tech Solutions';
    $initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $siteName), 0, 2) ?: 'AP');
    $youtubeUrl = $navSettings['youtube_channel'] ?? '';
@endphp

<header>
    <nav class="navbar navbar-expand-lg navbar-dark tb-navbar fixed-top" id="mainNav" aria-label="Main navigation">
        <div class="container">
            {{-- Brand Logo --}}
            <a class="navbar-brand tb-brand" href="{{ route('home') }}">
                @if(!empty($navSettings['logo']))
                    <img src="@fileUrl($navSettings['logo'])" alt="{{ $siteName }} logo" height="40" style="height:40px;width:auto;object-fit:contain;">
                @else
                    <div class="tb-logo-icon" aria-hidden="true">{{ $initials }}</div>
                @endif
                <span class="tb-brand-text">
                    {{ $siteName }}
                    <small>{{ \Illuminate\Support\Str::limit($siteTagline, 36) }}</small>
                </span>
            </a>

            {{-- Mobile Toggle --}}
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                    aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            {{-- Navigation Links --}}
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">
                            <i class="fa-solid fa-house me-1"></i> Home
                        </a>
                    </li>

                    @if($navSettings['services_enabled'] ?? true)
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('services.*') ? 'active' : '' }}" href="{{ route('services.index') }}">
                                <i class="fa-solid fa-layer-group me-1"></i> Services
                            </a>
                        </li>
                    @endif

                    @if($navSettings['videos_enabled'] ?? true)
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('videos.*') ? 'active' : '' }}" href="{{ route('videos.index') }}">
                                <i class="fa-solid fa-video me-1"></i> Videos
                            </a>
                        </li>
                    @endif

                    @if($navSettings['projects_enabled'] ?? true)
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('projects', 'project.*') ? 'active' : '' }}" href="{{ route('projects') }}">
                                <i class="fa-solid fa-diagram-project me-1"></i> Projects
                            </a>
                        </li>
                    @endif

                    @if($navSettings['blog_enabled'] ?? true)
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('blog*', 'category.*') ? 'active' : '' }}" href="{{ route('blog') }}">
                                <i class="fa-solid fa-newspaper me-1"></i> Blog
                            </a>
                        </li>
                    @endif

                    @if($navSettings['about_enabled'] ?? true)
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}">
                                <i class="fa-solid fa-circle-info me-1"></i> About
                            </a>
                        </li>
                    @endif

                    @if($navSettings['contact_enabled'] ?? true)
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('contact') ? 'active' : '' }}" href="{{ route('contact') }}">
                                <i class="fa-solid fa-envelope me-1"></i> Contact
                            </a>
                        </li>
                    @endif

                    @if(!empty($youtubeUrl))
                        <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                            <a class="btn tb-btn-youtube btn-sm px-3 py-2" href="{{ $youtubeUrl }}" target="_blank" rel="noopener noreferrer">
                                <i class="fa-brands fa-youtube me-1"></i> YouTube
                            </a>
                        </li>
                    @else
                        <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                            <a class="btn tb-btn-primary btn-sm px-3 py-2" href="{{ route('contact') }}">
                                <i class="fa-solid fa-rocket me-1"></i> Start Project
                            </a>
                        </li>
                    @endif
                </ul>
            </div>
        </div>
    </nav>
</header>
