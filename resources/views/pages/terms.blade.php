@extends('layouts.app')

@php
    $siteName = $data->settings['site_name'] ?? ($settings['site_name'] ?? 'AmanProjects');
    $metaDesc = $data->settings['meta_description'] ?? ($settings['meta_description'] ?? 'Terms and Conditions of using AmanProjects services and website.');
@endphp

@section('title', 'Terms and Conditions — ' . $siteName)
@section('meta_description', $metaDesc)
@section('meta_keywords', 'terms and conditions, client contracts, software agreement, ' . $siteName)

@push('schema')
@php
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        'url' => route('terms'),
        'name' => 'Terms and Conditions — ' . $siteName,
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
            <span>Terms &amp; Conditions</span>
        </nav>
        <h1>Terms &amp; <span class="tb-gradient-text">Conditions</span></h1>
        <p class="mt-2 mb-0" style="max-width:660px;">
            Please read these Terms and Conditions carefully before using our website or contracting software development services.
        </p>
    </div>
</section>

<section class="tb-section tb-bg-light">
    <div class="container">
        <div class="row g-4">
            <aside class="col-lg-3 d-none d-lg-block">
                <div class="tb-content-card sticky-top" style="top:96px;padding:24px;">
                    <h2 class="h6 text-uppercase text-muted mb-3">Table of Contents</h2>
                    <nav class="d-flex flex-column gap-2 small">
                        <a href="#agreement" class="text-decoration-none text-dark">1. Agreement to Terms</a>
                        <a href="#ipr" class="text-decoration-none text-dark">2. Intellectual Property</a>
                        <a href="#contracts" class="text-decoration-none text-dark">3. Client Contracts</a>
                        <a href="#payments" class="text-decoration-none text-dark">4. Payments &amp; Invoicing</a>
                        <a href="#liability" class="text-decoration-none text-dark">5. Liability &amp; Warranty</a>
                        <a href="#termination" class="text-decoration-none text-dark">6. Termination</a>
                        <a href="#governing" class="text-decoration-none text-dark">7. Governing Law</a>
                    </nav>
                </div>
            </aside>

            <article class="col-lg-9">
                <div class="tb-content-card tb-prose">
                    <div class="small text-muted mb-3">Last updated: {{ date('F d, Y') }}</div>
                    <p>
                        Welcome to <strong>{{ $siteName }}</strong>. These Terms and Conditions constitute a legally binding agreement governing your access to and use of our website and services.
                    </p>

                    <h2 id="agreement">1. Agreement to Terms</h2>
                    <p>By accessing this website or signing a project proposal with us, you agree to be bound by these Terms and Conditions.</p>

                    <h2 id="ipr">2. Intellectual Property Rights</h2>
                    <p>Unless otherwise stated, all site content, designs, and brand assets remain the intellectual property of {{ $siteName }}. For custom software contracts, ownership of custom deliverables transfers upon full final settlement unless agreed otherwise in writing.</p>

                    <h2 id="contracts">3. Client Contracts &amp; Project Scopes</h2>
                    <p>Each software project or security audit is governed by a written scope outlining deliverables, milestones, timelines, testing criteria, and maintenance terms.</p>

                    <h2 id="payments">4. Payments &amp; Invoicing</h2>
                    <p>Unless explicitly agreed otherwise, software development projects require an upfront milestone deposit prior to kickoff, with invoices payable within 7 days of issue.</p>

                    <h2 id="liability">5. Limitation of Liability &amp; Warranty</h2>
                    <p>Services are provided on an "as-is" and "as-available" basis. While we follow rigorous OWASP security practices, neither party shall be liable for indirect or consequential damages beyond the agreed contract scope.</p>

                    <h2 id="termination">6. Termination of Services</h2>
                    <p>Either party may terminate an engagement if a material breach remains uncured after 14 days' written notice.</p>

                    <h2 id="governing">7. Governing Law &amp; Dispute Resolution</h2>
                    <p>These Terms are governed by the laws of India, with jurisdiction in Saharsa, Bihar, India.</p>

                    <div class="mt-4 pt-3 border-top small text-muted">
                        Questions regarding these Terms? Contact us via our <a href="{{ route('contact') }}">Contact Page</a>.
                    </div>
                </div>
            </article>
        </div>
    </div>
</section>

@endsection
