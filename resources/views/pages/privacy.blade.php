@extends('layouts.app')

@php
    $siteName = $data->settings['site_name'] ?? ($settings['site_name'] ?? 'AmanProjects');
    $metaDesc = $data->settings['meta_description'] ?? ($settings['meta_description'] ?? 'Privacy Policy of AmanProjects.');
    $user = $data->user ?? null;
@endphp

@section('title', 'Privacy Policy — ' . $siteName)
@section('meta_description', $metaDesc)
@section('meta_keywords', 'privacy policy, data security, dpdp compliance, ' . $siteName)

@push('schema')
@php
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        'url' => route('privacy'),
        'name' => 'Privacy Policy — ' . $siteName,
        'description' => $metaDesc,
        'isPartOf' => ['@id' => url('/') . '/#website'],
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
            <span>Privacy Policy</span>
        </nav>
        <h1>Privacy <span class="tb-gradient-text">Policy</span></h1>
        <p class="mt-2 mb-0" style="max-width:660px;">
            We value your privacy and trust. Learn how we collect, process, and safeguard your personal information.
        </p>
    </div>
</section>

<section class="tb-section tb-bg-light">
    <div class="container">
        <div class="row g-4">
            <aside class="col-lg-3 d-none d-lg-block">
                <div class="tb-content-card sticky-top" style="top:96px;padding:24px;">
                    <h2 class="h6 text-uppercase text-muted mb-3">Sections</h2>
                    <nav class="d-flex flex-column gap-2 small">
                        <a href="#collect" class="text-decoration-none text-dark">1. Information We Collect</a>
                        <a href="#howuse" class="text-decoration-none text-dark">2. How We Use Info</a>
                        <a href="#cookies" class="text-decoration-none text-dark">3. Cookies &amp; Tracking</a>
                        <a href="#protection" class="text-decoration-none text-dark">4. Data Security</a>
                        <a href="#sharing" class="text-decoration-none text-dark">5. Third-Party Sharing</a>
                        <a href="#rights" class="text-decoration-none text-dark">6. Your Data Rights</a>
                        <a href="#updates" class="text-decoration-none text-dark">7. Policy Updates</a>
                    </nav>
                </div>
            </aside>

            <article class="col-lg-9">
                <div class="tb-content-card tb-prose">
                    <div class="small text-muted mb-3">Last updated: {{ date('F d, Y') }}</div>
                    <p>
                        At <strong>{{ $siteName }}</strong>, accessible from <a href="{{ url('/') }}">{{ url('/') }}</a>, safeguarding visitor privacy is one of our main priorities. This policy explains what information is collected and how it is used.
                    </p>

                    <h2 id="collect">1. Information We Collect</h2>
                    <p>We collect personal information you voluntarily provide when submitting our contact form, subscribing to updates, or contracting our software services.</p>

                    <h2 id="howuse">2. How We Use Your Information</h2>
                    <p>We use your information strictly to respond to inquiries, deliver software projects, maintain system security, and improve user experience.</p>

                    <h2 id="cookies">3. Cookies &amp; Tracking Technologies</h2>
                    <p>We use essential session cookies for security (such as CSRF protection) and minimal analytics. You can manage cookies through your browser settings.</p>

                    <h2 id="protection">4. Data Security &amp; Storage</h2>
                    <p>As a security-first engineering team, we apply OWASP-aligned safeguards, TLS encryption, parameterized database queries, and strict access controls.</p>

                    <h2 id="sharing">5. Third-Party Sharing</h2>
                    <p>We do not sell, trade, or lease your personal identification details to third parties.</p>

                    <h2 id="rights">6. Your Data Rights (GDPR &amp; DPDP Act)</h2>
                    <p>Under applicable privacy laws, you have the right to access, correct, or request deletion of your personal records.</p>
                    @if(!empty($user?->email))
                        <p>To exercise any data rights, email <a href="mailto:{{ $user->email }}">{{ $user->email }}</a>.</p>
                    @endif

                    <h2 id="updates">7. Changes to This Privacy Policy</h2>
                    <p>We may update this Privacy Policy periodically. Updates take effect immediately upon publication on this page.</p>

                    <div class="mt-4 pt-3 border-top small text-muted">
                        Have questions? Reach us via our <a href="{{ route('contact') }}">Contact Page</a>.
                    </div>
                </div>
            </article>
        </div>
    </div>
</section>

@endsection
