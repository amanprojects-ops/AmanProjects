@php
    $footerSettings = $settings ?? ($data->settings ?? []);
    $siteName = $footerSettings['site_name'] ?? 'AmanProjects';
    $siteTagline = $footerSettings['site_tagline'] ?? 'Custom Software, SaaS & Tech Solutions';
    $initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $siteName), 0, 2) ?: 'AP');
    $ttl = now()->addMinutes(30);

    $user = $user ?? ($data->user ?? null);
    if (!$user) {
        $user = \Illuminate\Support\Facades\Cache::remember('ap_user_data', $ttl, function () {
            return \App\Models\User::with([
                'profile',
                'socialLinks' => fn ($q) => $q->where('is_active', true)->orderBy('name'),
            ])->first();
        });
    }

    $socialLinks = $user?->socialLinks ?? collect();
    $footerServices = isset($data->services) && $data->services->isNotEmpty()
        ? $data->services
        : \Illuminate\Support\Facades\Cache::remember('ap_services', $ttl, fn () => \App\Models\Service::active()->get());

    $footerAbout = $footerSettings['about_text']
        ?? $user?->profile?->bio
        ?? $footerSettings['meta_description']
        ?? 'Building high-speed custom software, SaaS platforms, cybersecurity solutions, and tech education.';

    $contactEmail = $footerSettings['local_business_email'] ?? $user?->email ?? 'contact@amanprojects.com';
    $contactPhone = $footerSettings['local_business_phone'] ?? $user?->profile?->phone ?? '+91 98765 43210';
    $contactAddress = $footerSettings['local_business_address'] ?? $user?->profile?->location ?? 'Saharsa, Bihar, India';
@endphp

<footer class="tb-footer">
    <div class="container">
        <div class="row g-4">

            {{-- Brand Column --}}
            <div class="col-lg-4 col-md-6">
                <a href="{{ route('home') }}" class="tb-footer-brand mb-3">
                    @if(!empty($footerSettings['logo']))
                        <img src="@fileUrl($footerSettings['logo'])" alt="{{ $siteName }}" height="34" style="height:34px;width:auto;object-fit:contain;" class="me-2">
                    @else
                        <div class="tb-logo-icon-sm">{{ $initials }}</div>
                    @endif
                    <span>{{ $siteName }}</span>
                </a>
                <p class="tb-footer-tagline mb-2">{{ $siteTagline }}</p>
                <p class="tb-footer-about">{{ \Illuminate\Support\Str::limit(strip_tags($footerAbout), 160) }}</p>

                <div class="tb-social-links mt-3">
                    @if(!empty($footerSettings['youtube_channel']))
                        <a href="{{ $footerSettings['youtube_channel'] }}" target="_blank" rel="noopener noreferrer" class="tb-social-link youtube" aria-label="YouTube" title="YouTube">
                            <i class="fa-brands fa-youtube"></i>
                        </a>
                    @endif
                    @if(!empty($footerSettings['facebook_url']))
                        <a href="{{ $footerSettings['facebook_url'] }}" target="_blank" rel="noopener noreferrer" class="tb-social-link facebook" aria-label="Facebook" title="Facebook">
                            <i class="fa-brands fa-facebook-f"></i>
                        </a>
                    @endif
                    @if(!empty($footerSettings['instagram_url']))
                        <a href="{{ $footerSettings['instagram_url'] }}" target="_blank" rel="noopener noreferrer" class="tb-social-link instagram" aria-label="Instagram" title="Instagram">
                            <i class="fa-brands fa-instagram"></i>
                        </a>
                    @endif
                    @if(!empty($footerSettings['twitter_url']))
                        <a href="{{ $footerSettings['twitter_url'] }}" target="_blank" rel="noopener noreferrer" class="tb-social-link" aria-label="Twitter X" title="Twitter / X">
                            <i class="fa-brands fa-x-twitter"></i>
                        </a>
                    @endif
                    @foreach($socialLinks as $link)
                        <a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer" class="tb-social-link" aria-label="{{ $link->name }}" title="{{ $link->name }}">
                            <i class="{{ $link->icon ?: 'fa-solid fa-link' }}"></i>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Quick Links --}}
            <div class="col-lg-2 col-md-6">
                <h5 class="tb-footer-heading">Quick Links</h5>
                <ul class="tb-footer-links">
                    <li><a href="{{ route('home') }}"><i class="fa-solid fa-chevron-right me-1"></i>Home</a></li>
                    <li><a href="{{ route('services.index') }}"><i class="fa-solid fa-chevron-right me-1"></i>Services</a></li>
                    <li><a href="{{ route('videos.index') }}"><i class="fa-solid fa-chevron-right me-1"></i>Videos</a></li>
                    <li><a href="{{ route('projects') }}"><i class="fa-solid fa-chevron-right me-1"></i>Projects</a></li>
                    <li><a href="{{ route('blog') }}"><i class="fa-solid fa-chevron-right me-1"></i>Blog</a></li>
                    <li><a href="{{ route('about') }}"><i class="fa-solid fa-chevron-right me-1"></i>About Us</a></li>
                    <li><a href="{{ route('contact') }}"><i class="fa-solid fa-chevron-right me-1"></i>Contact</a></li>
                </ul>
            </div>

            {{-- Services / Content --}}
            <div class="col-lg-3 col-md-6">
                <h5 class="tb-footer-heading">Services &amp; Topics</h5>
                <ul class="tb-footer-links">
                    @foreach($footerServices->take(6) as $svc)
                        <li>
                            <a href="{{ $svc->url }}">
                                <i class="{{ $svc->icon_class }} me-1"></i>
                                {{ $svc->title }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Contact Info --}}
            <div class="col-lg-3 col-md-6">
                <h5 class="tb-footer-heading">Contact / Sampark</h5>
                <ul class="tb-footer-contact">
                    @if(!empty($contactEmail))
                        <li>
                            <i class="fa-solid fa-envelope"></i>
                            <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
                        </li>
                    @endif
                    @if(!empty($contactPhone))
                        <li>
                            <i class="fa-solid fa-phone"></i>
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $contactPhone) }}">{{ $contactPhone }}</a>
                        </li>
                    @endif
                    @if(!empty($contactAddress))
                        <li>
                            <i class="fa-solid fa-location-dot"></i>
                            <span>{{ $contactAddress }}</span>
                        </li>
                    @endif
                </ul>
            </div>

        </div>

        {{-- Footer Bottom --}}
        <div class="tb-footer-bottom">
            <div class="row align-items-center g-2">
                <div class="col-md-7">
                    <p class="mb-0">
                        {{ $footerSettings['site_copyright'] ?? ('© ' . date('Y') . ' ' . $siteName . '. All Rights Reserved.') }}
                        <span class="mx-2 opacity-50">|</span>
                        <a href="{{ route('privacy') }}">Privacy Policy</a>
                        <span class="mx-1 opacity-50">&middot;</span>
                        <a href="{{ route('terms') }}">Terms</a>
                        <span class="mx-1 opacity-50">&middot;</span>
                        <a href="{{ route('sitemap.index') }}">Sitemap</a>
                        <span class="mx-1 opacity-50">&middot;</span>
                        <a href="{{ route('llms.txt') }}">llms.txt</a>
                        <span class="mx-1 opacity-50">&middot;</span>
                        <a href="{{ route('api.docs') }}">API Docs</a>
                    </p>
                </div>
                <div class="col-md-5 text-md-end">
                    <p class="mb-0">Made with <i class="fa-solid fa-heart text-danger"></i> in India</p>
                </div>
            </div>
        </div>
    </div>
</footer>
