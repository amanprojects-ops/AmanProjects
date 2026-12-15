@extends('layouts.app')

@php
    $siteName = $data->settings['site_name'] ?? ($settings['site_name'] ?? 'AmanProjects');
    $metaDesc = $data->settings['meta_description'] ?? ($settings['meta_description'] ?? 'Contact AmanProjects for custom software, SaaS development, security audits, or video collaborations.');
    $profile = $data->profile ?? null;
    $user = $data->user ?? null;
    $cEmail = $settings['local_business_email'] ?? $user?->email ?? 'contact@amanprojects.com';
    $cPhone = $settings['local_business_phone'] ?? $profile?->phone ?? '+91 98765 43210';
    $cAddress = $settings['local_business_address'] ?? $profile?->location ?? 'Saharsa, Bihar, India';
    $cleanPhone = preg_replace('/[^0-9]/', '', $cPhone) ?: '919876543210';
    $mapsEmbed = $settings['maps_embed_url'] ?? 'https://maps.google.com/maps?q=Saharsa,Bihar,India&output=embed';
@endphp

@section('title', 'Contact Us — ' . $siteName)
@section('meta_description', $metaDesc)
@section('meta_keywords', $data->settings['meta_keywords'] ?? 'contact amanprojects, software development bihar, contact technical aman')

@push('schema')
@php
    $contactSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'ContactPage',
                '@id' => route('contact') . '#contactpage',
                'url' => route('contact'),
                'name' => 'Contact ' . $siteName,
                'description' => $metaDesc,
                'isPartOf' => ['@id' => url('/') . '/#website'],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Contact Us', 'item' => route('contact')],
                ],
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($contactSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')

{{-- ==================== PAGE HERO (_lagcy/contact.php) ==================== --}}
<section class="tb-page-hero">
    <div class="container">
        <nav class="tb-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span>Contact / Sampark</span>
        </nav>
        <h1><i class="fa-solid fa-envelope-open-text text-warning me-2"></i> Hum se Baat Karo / Contact Us</h1>
        <p class="mt-2 mb-0" style="max-width:650px;">
            Have a project query, SaaS idea, security audit request, or collaboration? Send us a message — we respond within 24 hours!
        </p>
    </div>
</section>

{{-- ==================== CONTACT CONTENT ==================== --}}
<section class="tb-section bg-white">
    <div class="container">
        <div class="row g-4">

            {{-- Left: Contact Form --}}
            <div class="col-lg-7">
                <div class="tb-contact-card">
                    <h2 class="h4 mb-1">Send a Message <i class="fa-solid fa-paper-plane ms-1" style="color:var(--tb-primary);"></i></h2>
                    <p class="text-muted mb-4">Hum 24 ghante ke andar reply karte hain.</p>

                    <div id="contactAlert" class="tb-alert" style="display:none;"></div>

                    @if(session('success'))
                        <div class="tb-alert tb-alert-success">
                            <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="tb-alert tb-alert-error">
                            <ul class="mb-0 ps-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form id="contactForm" action="{{ route('contact.store') }}" method="POST" novalidate>
                        @csrf
                        <div class="visually-hidden" aria-hidden="true">
                            <input type="text" name="honeypot" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="tb-form-label" for="name">
                                    <i class="fa-solid fa-user me-1 text-muted"></i> Full Name / Aapka Naam *
                                </label>
                                <input type="text" id="name" name="name" class="tb-form-control"
                                       placeholder="e.g. Rahul Kumar" required maxlength="150" value="{{ old('name') }}">
                            </div>

                            <div class="col-md-6">
                                <label class="tb-form-label" for="email">
                                    <i class="fa-solid fa-envelope me-1 text-muted"></i> Email Address *
                                </label>
                                <input type="email" id="email" name="email" class="tb-form-control"
                                       placeholder="rahul@example.com" required maxlength="150" value="{{ old('email') }}">
                            </div>

                            <div class="col-md-6">
                                <label class="tb-form-label" for="phone">
                                    <i class="fa-solid fa-phone me-1 text-muted"></i> Phone / WhatsApp
                                </label>
                                <input type="tel" id="phone" name="phone" class="tb-form-control"
                                       placeholder="+91 98765 43210" maxlength="30" value="{{ old('phone') }}">
                            </div>

                            <div class="col-md-6">
                                <label class="tb-form-label" for="subject">
                                    <i class="fa-solid fa-tag me-1 text-muted"></i> Subject / Vishay
                                </label>
                                <input type="text" id="subject" name="subject" class="tb-form-control"
                                       placeholder="e.g. Website, SaaS, Security Audit..." maxlength="300" value="{{ old('subject') }}">
                            </div>

                            <div class="col-12">
                                <label class="tb-form-label" for="message">
                                    <i class="fa-solid fa-message me-1 text-muted"></i> Message / Sandesh *
                                </label>
                                <textarea id="message" name="message" class="tb-form-control"
                                          rows="6" placeholder="Write your message or project details..." required maxlength="2000">{{ old('message') }}</textarea>
                                <div class="text-end mt-1">
                                    <small class="text-muted" id="msgCount">0 / 2000</small>
                                </div>
                            </div>

                            <div class="col-12">
                                <button type="submit" class="btn tb-btn-primary btn-lg w-100">
                                    <i class="fa-solid fa-paper-plane me-2"></i> Send Message
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Right: Dark Contact Info Card (_lagcy) --}}
            <div class="col-lg-5">
                <div class="tb-contact-info-card">
                    <h2 class="h4 text-white mb-4">
                        Contact Information <i class="fa-solid fa-address-card ms-2" style="color:var(--tb-primary);"></i>
                    </h2>

                    <div class="tb-contact-info-item">
                        <div class="tb-contact-info-icon"><i class="fa-solid fa-envelope"></i></div>
                        <div class="tb-contact-info-text">
                            <h5>Email</h5>
                            <a href="mailto:{{ $cEmail }}">{{ $cEmail }}</a>
                        </div>
                    </div>

                    <div class="tb-contact-info-item">
                        <div class="tb-contact-info-icon"><i class="fa-solid fa-phone"></i></div>
                        <div class="tb-contact-info-text">
                            <h5>Phone / Mobile</h5>
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $cPhone) }}">{{ $cPhone }}</a>
                        </div>
                    </div>

                    <div class="tb-contact-info-item">
                        <div class="tb-contact-info-icon"><i class="fa-solid fa-location-dot"></i></div>
                        <div class="tb-contact-info-text">
                            <h5>Address / Pata</h5>
                            <p>{{ $cAddress }}</p>
                        </div>
                    </div>

                    <div class="tb-contact-info-item">
                        <div class="tb-contact-info-icon"><i class="fa-solid fa-clock"></i></div>
                        <div class="tb-contact-info-text">
                            <h5>Business Hours &amp; Response Time</h5>
                            <p>Mon–Fri: 9 AM – 7 PM IST | Sat: 10 AM – 4 PM IST<br>Typical reply within 1–24 hours</p>
                        </div>
                    </div>

                    <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode('Hi ' . $siteName . '! I would like to discuss a project.') }}"
                       target="_blank" rel="noopener noreferrer"
                       class="btn w-100 mb-4 fw-semibold text-white"
                       style="background:#25d366;border-radius:12px;padding:12px;">
                        <i class="fa-brands fa-whatsapp me-2"></i> Chat Directly on WhatsApp
                    </a>

                    <h5 class="text-white h6 mb-3">Connect on Social Media</h5>
                    <div class="tb-social-links">
                        @if(!empty($settings['youtube_channel']))
                            <a href="{{ $settings['youtube_channel'] }}" target="_blank" rel="noopener noreferrer" class="tb-social-link youtube" title="YouTube">
                                <i class="fa-brands fa-youtube"></i>
                            </a>
                        @endif
                        @if(!empty($settings['facebook_url']))
                            <a href="{{ $settings['facebook_url'] }}" target="_blank" rel="noopener noreferrer" class="tb-social-link facebook" title="Facebook">
                                <i class="fa-brands fa-facebook-f"></i>
                            </a>
                        @endif
                        @if(!empty($settings['instagram_url']))
                            <a href="{{ $settings['instagram_url'] }}" target="_blank" rel="noopener noreferrer" class="tb-social-link instagram" title="Instagram">
                                <i class="fa-brands fa-instagram"></i>
                            </a>
                        @endif
                        @if(!empty($settings['twitter_url']))
                            <a href="{{ $settings['twitter_url'] }}" target="_blank" rel="noopener noreferrer" class="tb-social-link" title="Twitter / X">
                                <i class="fa-brands fa-x-twitter"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </div>

        </div>

        {{-- Google Map Embed (_lagcy) --}}
        <div class="mt-5">
            <h2 class="h3 text-center mb-3">Our Location <i class="fa-solid fa-location-dot text-danger"></i></h2>
            <div class="tb-contact-map shadow-sm">
                <iframe src="{{ $mapsEmbed }}"
                        width="100%" height="380" style="border:0;display:block;" allowfullscreen="" loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade" title="{{ $siteName }} Location Map"></iframe>
            </div>
        </div>
    </div>
</section>

@endsection
