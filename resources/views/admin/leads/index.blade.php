@extends('layouts.admin')

@section('title', 'Leads & Opportunities')

@push('styles')
<style>
    /* ── Smart Group Pills ── */
    .lead-group-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .lead-group-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 13px;
        border-radius: 999px;
        border: 1px solid #e2e8f0;
        background: #fff;
        color: #475569;
        font-size: 12.5px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.16s ease;
    }
    .lead-group-pill:hover {
        border-color: #6366f1;
        color: #4f46e5;
        background: #eef2ff;
    }
    .lead-group-pill.active {
        background: #4f46e5;
        border-color: #4f46e5;
        color: #fff;
        box-shadow: 0 3px 10px rgba(79, 70, 229, 0.25);
    }
    .lead-group-pill .pill-num {
        padding: 1px 7px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        background: #f1f5f9;
        color: #334155;
    }
    .lead-group-pill.active .pill-num {
        background: rgba(255, 255, 255, 0.22);
        color: #fff;
    }

    /* ── Clickable KPI Cards ── */
    .kpi-link {
        text-decoration: none;
        display: block;
    }
    .kpi-link .stat-card {
        transition: transform 0.16s ease, box-shadow 0.16s ease;
    }
    .kpi-link:hover .stat-card {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.1);
    }

    /* ── Collapsible Lead Cards ── */
    .lead-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        margin-bottom: 12px;
        overflow: hidden;
        transition: border-color 0.18s ease, box-shadow 0.18s ease;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
    }
    .lead-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.07);
    }
    .lead-card.is-open {
        border-color: #6366f1;
        box-shadow: 0 6px 20px rgba(99, 102, 241, 0.12);
    }
    .lead-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 18px;
        cursor: pointer;
        user-select: none;
        background: #fff;
        transition: background 0.15s ease;
    }
    .lead-card.is-open .lead-card-header {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }
    .lead-card-title-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 5px;
    }
    .lead-card-name {
        font-size: 15px;
        font-weight: 700;
        color: #0f172a;
    }
    .lead-card-chips {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }
    .lead-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 600;
        white-space: nowrap;
    }
    .lead-chip.ok { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .lead-chip.warn { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
    .lead-chip.bad { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .lead-chip.info { background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; }
    .lead-chip.neutral { background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; }

    .lead-header-actions {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
    }
    .lead-quick-btn {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #e2e8f0;
        background: #fff;
        color: #475569;
        text-decoration: none;
        font-size: 13px;
        transition: all 0.15s ease;
    }
    .lead-quick-btn:hover { background: #f1f5f9; color: #0f172a; }
    .lead-quick-btn.wa { background: #ecfdf5; border-color: #86efac; color: #16a34a; }
    .lead-quick-btn.wa:hover { background: #dcfce7; }
    .lead-chevron {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #475569;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.2s ease, background 0.15s ease;
    }
    .lead-card.is-open .lead-chevron {
        transform: rotate(180deg);
        background: #eef2ff;
        border-color: #c7d2fe;
        color: #4f46e5;
    }

    /* Smooth Collapse Body */
    .lead-card-collapse {
        display: none;
        padding: 16px 18px;
        background: #fff;
    }
    .lead-card.is-open .lead-card-collapse {
        display: block;
    }
    .lead-detail-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 14px;
        height: 100%;
    }
    .lead-detail-title {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 8px;
    }
    .lead-copy-btn {
        border: none;
        background: transparent;
        color: #64748b;
        cursor: pointer;
        padding: 2px 5px;
        border-radius: 5px;
        font-size: 11px;
    }
    .lead-copy-btn:hover { background: #e2e8f0; color: #0f172a; }
    .lead-card-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid #e2e8f0;
    }

    @media (max-width: 767px) {
        .lead-card-header {
            flex-direction: column;
            align-items: flex-start;
        }
        .lead-header-actions {
            width: 100%;
            justify-content: flex-end;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">

    {{-- Page Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
        <div>
            <h1 class="h4 mb-1 text-dark fw-bold">🎯 Business Leads &amp; Digital Opportunities</h1>
            <p class="text-muted small mb-0">Filter, validate, and manage leads synced safely from your Chrome Extension.</p>
        </div>
        <div class="d-flex align-items-center flex-wrap gap-2">
            <button type="button" id="expandAllLeads" class="btn btn-sm btn-outline-secondary" style="border-radius: 8px; font-weight: 600;">
                <i class="fa-solid fa-angles-down me-1"></i> Expand All
            </button>
            <button type="button" id="collapseAllLeads" class="btn btn-sm btn-outline-secondary" style="border-radius: 8px; font-weight: 600;">
                <i class="fa-solid fa-angles-up me-1"></i> Collapse All
            </button>
            <a href="{{ route('admin.api-tokens.index') }}" class="btn btn-sm btn-outline-primary" style="border-radius: 8px; font-weight: 600;">
                <i class="fa-solid fa-key me-1"></i> API Tokens
            </a>
        </div>
    </div>

    {{-- Clickable KPI Stats Row --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3 col-xl-2">
            <a href="{{ route('admin.leads.index') }}" class="kpi-link">
                <div class="stat-card indigo">
                    <div class="stat-icon"><i class="fa-solid fa-bullseye"></i></div>
                    <div class="stat-label">Total Leads</div>
                    <div class="stat-value">{{ number_format($stats['total']) }}</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3 col-xl-2">
            <a href="{{ route('admin.leads.index', ['quick_group' => 'in_mobile']) }}" class="kpi-link">
                <div class="stat-card teal">
                    <div class="stat-icon"><i class="fa-solid fa-mobile-screen-button"></i></div>
                    <div class="stat-label">IN Mobile</div>
                    <div class="stat-value">{{ number_format($stats['in_mobile']) }}</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3 col-xl-2">
            <a href="{{ route('admin.leads.index', ['quick_group' => 'no_mobile']) }}" class="kpi-link">
                <div class="stat-card violet">
                    <div class="stat-icon"><i class="fa-solid fa-phone-slash"></i></div>
                    <div class="stat-label">No Mobile</div>
                    <div class="stat-value">{{ number_format($stats['no_mobile']) }}</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3 col-xl-2">
            <a href="{{ route('admin.leads.index', ['quick_group' => 'no_email']) }}" class="kpi-link">
                <div class="stat-card rose">
                    <div class="stat-icon"><i class="fa-solid fa-envelope-open-text"></i></div>
                    <div class="stat-label">No Email</div>
                    <div class="stat-value">{{ number_format($stats['no_email']) }}</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3 col-xl-2">
            <a href="{{ route('admin.leads.index', ['quick_group' => 'no_website']) }}" class="kpi-link">
                <div class="stat-card rose">
                    <div class="stat-icon"><i class="fa-solid fa-globe"></i></div>
                    <div class="stat-label">No Website</div>
                    <div class="stat-value">{{ number_format($stats['no_website']) }}</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3 col-xl-2">
            <a href="{{ route('admin.leads.index', ['quick_group' => 'audited']) }}" class="kpi-link">
                <div class="stat-card indigo">
                    <div class="stat-icon"><i class="fa-solid fa-chart-pie"></i></div>
                    <div class="stat-label">Audited</div>
                    <div class="stat-value">{{ number_format($stats['analyzed']) }}</div>
                </div>
            </a>
        </div>
    </div>

    {{-- Quick Smart Group Pills --}}
    @php
        $quickGroups = [
            'all'             => ['label' => 'All Leads', 'icon' => 'fa-layer-group'],
            'hot_opportunity' => ['label' => 'Hot Opportunity (Phone + No Web)', 'icon' => 'fa-fire'],
            'in_mobile'       => ['label' => 'Valid IN Mobile', 'icon' => 'fa-mobile-screen-button'],
            'no_mobile'       => ['label' => 'No Mobile', 'icon' => 'fa-phone-slash'],
            'no_email'        => ['label' => 'No Email', 'icon' => 'fa-envelope'],
            'no_website'      => ['label' => 'No Website', 'icon' => 'fa-ban'],
            'audited'         => ['label' => 'Audited', 'icon' => 'fa-check-double'],
            'not_audited'     => ['label' => 'Not Audited', 'icon' => 'fa-clock'],
        ];
    @endphp
    <div class="admin-card mb-3">
        <div class="admin-card-body p-3">
            <div class="small fw-bold text-uppercase text-muted mb-2" style="letter-spacing: 0.05em;">
                <i class="fa-solid fa-wand-magic-sparkles me-1 text-primary"></i>Smart Lead Groups
            </div>
            <div class="lead-group-pills">
                @foreach($quickGroups as $gKey => $gMeta)
                    <a href="{{ route('admin.leads.index', array_merge(request()->except('page'), ['quick_group' => $gKey])) }}"
                       class="lead-group-pill {{ ($quickGroup ?? 'all') === $gKey ? 'active' : '' }}">
                        <i class="fa-solid {{ $gMeta['icon'] }}"></i>
                        <span>{{ $gMeta['label'] }}</span>
                        <span class="pill-num">{{ number_format($groupCounts[$gKey] ?? 0) }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Smart Combinable Filter Bar --}}
    <div class="admin-card mb-4">
        <div class="admin-card-body p-3">
            <form method="GET" action="{{ route('admin.leads.index') }}" class="row g-2 align-items-end">
                <input type="hidden" name="quick_group" value="{{ $quickGroup ?? 'all' }}">

                <div class="col-12 col-md-4 col-lg-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Search</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" name="search" class="form-control border-start-0" placeholder="Name, phone, email, address..." value="{{ request('search') }}">
                    </div>
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        @foreach(['new', 'verified', 'analyzed', 'contacted', 'proposal_sent', 'won', 'lost', 'disqualified'] as $st)
                            <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Phone Filter</label>
                    <select name="phone_filter" class="form-select form-select-sm">
                        <option value="">Any Phone</option>
                        <option value="in_mobile" {{ request('phone_filter') === 'in_mobile' ? 'selected' : '' }}>Valid IN Mobile</option>
                        <option value="no_mobile" {{ request('phone_filter') === 'no_mobile' ? 'selected' : '' }}>No IN Mobile</option>
                        <option value="has_phone" {{ request('phone_filter') === 'has_phone' ? 'selected' : '' }}>Has Any Phone</option>
                        <option value="no_phone" {{ request('phone_filter') === 'no_phone' ? 'selected' : '' }}>No Phone</option>
                    </select>
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Email</label>
                    <select name="email_filter" class="form-select form-select-sm">
                        <option value="">Any</option>
                        <option value="has_email" {{ request('email_filter') === 'has_email' ? 'selected' : '' }}>Has Email</option>
                        <option value="no_email" {{ request('email_filter') === 'no_email' ? 'selected' : '' }}>No Email</option>
                    </select>
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Website</label>
                    <select name="website_filter" class="form-select form-select-sm">
                        <option value="">Any</option>
                        <option value="has_website" {{ request('website_filter') === 'has_website' ? 'selected' : '' }}>Has Website</option>
                        <option value="no_website" {{ request('website_filter') === 'no_website' ? 'selected' : '' }}>No Website</option>
                    </select>
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Category</label>
                    <select name="category" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ Str::limit($cat, 26) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Min Rating</label>
                    <select name="rating_min" class="form-select form-select-sm">
                        <option value="">Any</option>
                        <option value="3" {{ request('rating_min') === '3' ? 'selected' : '' }}>3.0+</option>
                        <option value="3.5" {{ request('rating_min') === '3.5' ? 'selected' : '' }}>3.5+</option>
                        <option value="4" {{ request('rating_min') === '4' ? 'selected' : '' }}>4.0+</option>
                        <option value="4.5" {{ request('rating_min') === '4.5' ? 'selected' : '' }}>4.5+</option>
                    </select>
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Audit</label>
                    <select name="audit_filter" class="form-select form-select-sm">
                        <option value="">Any</option>
                        <option value="audited" {{ request('audit_filter') === 'audited' ? 'selected' : '' }}>Audited</option>
                        <option value="not_audited" {{ request('audit_filter') === 'not_audited' ? 'selected' : '' }}>Not Audited</option>
                        <option value="high_score" {{ request('audit_filter') === 'high_score' ? 'selected' : '' }}>High Score (70+)</option>
                    </select>
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Sort By</label>
                    <select name="sort" class="form-select form-select-sm">
                        <option value="newest" {{ request('sort', 'newest') === 'newest' ? 'selected' : '' }}>Newest First</option>
                        <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>Oldest First</option>
                        <option value="rating_desc" {{ request('sort') === 'rating_desc' ? 'selected' : '' }}>Top Rated</option>
                        <option value="reviews_desc" {{ request('sort') === 'reviews_desc' ? 'selected' : '' }}>Most Reviews</option>
                        <option value="name_asc" {{ request('sort') === 'name_asc' ? 'selected' : '' }}>Name (A–Z)</option>
                    </select>
                </div>

                <div class="col-6 col-md-2 col-lg-1">
                    <label class="form-label small fw-semibold text-muted mb-1">Per Page</label>
                    <select name="per_page" class="form-select form-select-sm">
                        @foreach([15, 30, 50] as $pp)
                            <option value="{{ $pp }}" {{ (int) request('per_page', 15) === $pp ? 'selected' : '' }}>{{ $pp }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-md-4 col-lg-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary flex-grow-1" style="background: var(--accent); border-color: var(--accent);">
                        <i class="fa-solid fa-filter me-1"></i> Apply Filters
                    </button>
                    <a href="{{ route('admin.leads.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Leads Header Summary --}}
    <div class="d-flex align-items-center justify-content-between mb-3 px-1">
        <div class="small fw-semibold text-muted">
            Showing <strong class="text-dark">{{ $leads->firstItem() ?? 0 }}–{{ $leads->lastItem() ?? 0 }}</strong>
            of <strong class="text-dark">{{ $leads->total() }}</strong> leads
        </div>
        <div class="small text-muted">
            Click any card header to expand / collapse full details
        </div>
    </div>

    {{-- Collapsible Lead Cards --}}
    <div id="leadsCardsContainer">
        @forelse($leads as $lead)
            @php
                $analysis = $lead->latestAnalysis;
                $score = $analysis?->overall_score;
                $hasMobile = (bool) $lead->is_indian_mobile;
                $waUrl = $lead->whatsapp_url;
                $telHref = $lead->primary_phone ? 'tel:' . preg_replace('/[^\d+]/', '', $lead->primary_phone) : null;
            @endphp
            <div class="lead-card" data-lead-id="{{ $lead->id }}">
                {{-- Card Collapsed Header --}}
                <div class="lead-card-header" role="button" tabindex="0" aria-expanded="false">
                    <div class="flex-grow-1 min-w-0">
                        <div class="lead-card-title-row">
                            <span class="lead-card-name">{{ $lead->business_name }}</span>
                            <span class="status-badge {{ $lead->status === 'new' ? 'draft' : ($lead->status === 'won' ? 'published' : 'active') }}">
                                {{ ucfirst(str_replace('_', ' ', $lead->status)) }}
                            </span>
                            @if($lead->category)
                                <span class="lead-chip neutral"><i class="fa-solid fa-tag"></i>{{ $lead->category }}</span>
                            @endif
                        </div>

                        <div class="lead-card-chips">
                            @if($hasMobile)
                                <span class="lead-chip ok"><i class="fa-solid fa-mobile-screen-button"></i>{{ $lead->primary_phone }}</span>
                            @elseif($lead->primary_phone)
                                <span class="lead-chip info"><i class="fa-solid fa-phone"></i>{{ $lead->primary_phone }}</span>
                            @else
                                <span class="lead-chip bad"><i class="fa-solid fa-phone-slash"></i>No Phone</span>
                            @endif

                            @if($lead->primary_email)
                                <span class="lead-chip ok"><i class="fa-solid fa-envelope"></i>{{ Str::limit($lead->primary_email, 26) }}</span>
                            @else
                                <span class="lead-chip warn"><i class="fa-solid fa-envelope-open"></i>No Email</span>
                            @endif

                            @if($lead->website)
                                <span class="lead-chip info"><i class="fa-solid fa-globe"></i>{{ Str::limit($lead->normalized_domain ?: $lead->website, 24) }}</span>
                            @else
                                <span class="lead-chip bad"><i class="fa-solid fa-circle-exclamation"></i>No Website</span>
                            @endif

                            @if($lead->rating > 0)
                                <span class="lead-chip neutral">
                                    <i class="fa-solid fa-star text-warning"></i>{{ number_format($lead->rating, 1) }} ({{ $lead->review_count }})
                                </span>
                            @endif

                            @if($score !== null)
                                <span class="lead-chip {{ $score >= 70 ? 'bad' : ($score >= 40 ? 'warn' : 'ok') }}">
                                    <i class="fa-solid fa-gauge-high"></i>Score: {{ $score }}/100
                                </span>
                            @else
                                <span class="lead-chip neutral">Not Audited</span>
                            @endif
                        </div>
                    </div>

                    <div class="lead-header-actions" data-stop-toggle="1">
                        @if($waUrl)
                            <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="lead-quick-btn wa" title="Open WhatsApp Chat">
                                <i class="fa-brands fa-whatsapp"></i>
                            </a>
                        @endif
                        @if($telHref)
                            <a href="{{ $telHref }}" class="lead-quick-btn" title="Call Business">
                                <i class="fa-solid fa-phone"></i>
                            </a>
                        @endif
                        <a href="{{ route('admin.leads.show', $lead->id) }}" class="lead-quick-btn" title="Open Full Dossier">
                            <i class="fa-solid fa-up-right-from-square"></i>
                        </a>
                        <button type="button" class="lead-chevron" title="Expand / Collapse" data-toggle-btn="1">
                            <i class="fa-solid fa-chevron-down"></i>
                        </button>
                    </div>
                </div>

                {{-- Card Expanded Body --}}
                <div class="lead-card-collapse">
                    <div class="row g-3">
                        {{-- Contact & Location --}}
                        <div class="col-12 col-lg-5">
                            <div class="lead-detail-box">
                                <div class="lead-detail-title"><i class="fa-solid fa-address-card me-1"></i>Contact &amp; Location</div>
                                <div class="small d-flex flex-column gap-2">
                                    <div class="d-flex justify-content-between align-items-center gap-2">
                                        <span class="text-muted">Phone:</span>
                                        <span class="fw-semibold text-dark text-end">
                                            @if($lead->primary_phone)
                                                {{ $lead->primary_phone }}
                                                <button type="button" class="lead-copy-btn" data-copy="{{ $lead->primary_phone }}" title="Copy phone">
                                                    <i class="fa-regular fa-copy"></i>
                                                </button>
                                            @else
                                                <span class="text-muted fst-italic">Not available</span>
                                            @endif
                                        </span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center gap-2">
                                        <span class="text-muted">Email:</span>
                                        <span class="fw-semibold text-dark text-end">
                                            @if($lead->primary_email)
                                                <a href="mailto:{{ $lead->primary_email }}" class="text-decoration-none">{{ $lead->primary_email }}</a>
                                                <button type="button" class="lead-copy-btn" data-copy="{{ $lead->primary_email }}" title="Copy email">
                                                    <i class="fa-regular fa-copy"></i>
                                                </button>
                                            @else
                                                <span class="text-muted fst-italic">Not available</span>
                                            @endif
                                        </span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center gap-2">
                                        <span class="text-muted">Website:</span>
                                        <span class="text-end">
                                            @if($lead->website)
                                                <a href="{{ $lead->website }}" target="_blank" rel="noopener" class="text-primary fw-semibold text-decoration-none">
                                                    {{ Str::limit($lead->website, 34) }} <i class="fa-solid fa-arrow-up-right-from-square ms-1 small"></i>
                                                </a>
                                            @else
                                                <span class="badge bg-danger-subtle text-danger">No Website (Pitch Opportunity)</span>
                                            @endif
                                        </span>
                                    </div>
                                    @if($lead->address)
                                        <div class="pt-1 border-top">
                                            <span class="text-muted d-block mb-1">Address:</span>
                                            <span class="text-dark">{{ $lead->address }}</span>
                                        </div>
                                    @endif
                                    @if($lead->google_place_id)
                                        <div class="pt-1 border-top d-flex justify-content-between">
                                            <span class="text-muted">Place ID:</span>
                                            <span class="font-monospace text-muted">{{ Str::limit($lead->google_place_id, 24) }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Verified Contacts & Social Profiles --}}
                        <div class="col-12 col-lg-3">
                            <div class="lead-detail-box">
                                <div class="lead-detail-title"><i class="fa-solid fa-share-nodes me-1"></i>Contacts &amp; Socials</div>
                                @if($lead->contacts->isNotEmpty())
                                    <div class="d-flex flex-column gap-1 mb-2">
                                        @foreach($lead->contacts->take(4) as $c)
                                            <div class="small d-flex align-items-center justify-content-between gap-1">
                                                <span class="badge bg-light text-dark text-uppercase">{{ $c->type }}</span>
                                                <span class="text-truncate" style="max-width: 150px;" title="{{ $c->value }}">{{ $c->value }}</span>
                                                @if($c->is_offline_valid)
                                                    <i class="fa-solid fa-circle-check text-success" title="Format OK"></i>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="small text-muted mb-2 fst-italic">No extra contacts stored.</p>
                                @endif

                                @if($lead->socialProfiles->isNotEmpty())
                                    <div class="d-flex flex-wrap gap-1 pt-2 border-top">
                                        @foreach($lead->socialProfiles as $sp)
                                            <a href="{{ $sp->profile_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-light border py-0 px-2 text-capitalize" style="font-size: 11px;">
                                                {{ $sp->platform }} ↗
                                            </a>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="small text-muted pt-2 border-top fst-italic">No social links.</div>
                                @endif
                            </div>
                        </div>

                        {{-- Digital Opportunity Snapshot --}}
                        <div class="col-12 col-lg-4">
                            <div class="lead-detail-box">
                                <div class="lead-detail-title"><i class="fa-solid fa-gauge-high me-1"></i>Digital Opportunity Snapshot</div>
                                @if($analysis)
                                    <div class="row g-2 mb-2 text-center">
                                        <div class="col-3">
                                            <div class="bg-white rounded border py-1">
                                                <div style="font-size: 10px;" class="text-muted">Web</div>
                                                <div class="fw-bold small text-danger">{{ $analysis->web_score }}%</div>
                                            </div>
                                        </div>
                                        <div class="col-3">
                                            <div class="bg-white rounded border py-1">
                                                <div style="font-size: 10px;" class="text-muted">App</div>
                                                <div class="fw-bold small text-primary">{{ $analysis->mobile_score }}%</div>
                                            </div>
                                        </div>
                                        <div class="col-3">
                                            <div class="bg-white rounded border py-1">
                                                <div style="font-size: 10px;" class="text-muted">SEO</div>
                                                <div class="fw-bold small text-warning-emphasis">{{ $analysis->seo_score }}%</div>
                                            </div>
                                        </div>
                                        <div class="col-3">
                                            <div class="bg-white rounded border py-1">
                                                <div style="font-size: 10px;" class="text-muted">Brand</div>
                                                <div class="fw-bold small text-info">{{ $analysis->reputation_score }}%</div>
                                            </div>
                                        </div>
                                    </div>
                                    <p class="small text-muted mb-0">
                                        {{ Str::limit($analysis->executive_summary ?: 'Audit completed. Open dossier for recommendations.', 150) }}
                                    </p>
                                @else
                                    <p class="small text-muted mb-2">This lead has not been audited yet. Run a digital audit to calculate Web, SEO, Mobile &amp; Brand opportunity scores.</p>
                                    <form action="{{ route('admin.leads.analyze', $lead->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-primary">
                                            <i class="fa-solid fa-bolt me-1"></i> Run Quick Audit
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Card Footer Actions --}}
                    <div class="lead-card-footer">
                        <div class="small text-muted">
                            <i class="fa-regular fa-clock me-1"></i>Captured {{ $lead->created_at->format('M d, Y h:i A') }}
                            &bull; Source: <span class="badge bg-light text-secondary">{{ $lead->provenance_source ?? 'extension_assisted' }}</span>
                            @if($lead->proposals->count() > 0)
                                &bull; <span class="badge bg-success-subtle text-success">{{ $lead->proposals->count() }} Proposal(s)</span>
                            @endif
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <a href="{{ route('admin.leads.show', $lead->id) }}" class="btn btn-sm btn-primary" style="background: var(--accent); border-color: var(--accent); border-radius: 8px;">
                                <i class="fa-solid fa-eye me-1"></i> Full Dossier &amp; Proposals
                            </a>
                            <form action="{{ route('admin.leads.analyze', $lead->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-secondary" style="border-radius: 8px;">
                                    <i class="fa-solid fa-bolt me-1"></i> {{ $analysis ? 'Re-Audit' : 'Audit' }}
                                </button>
                            </form>
                            <form action="{{ route('admin.leads.destroy', $lead->id) }}" method="POST" onsubmit="return confirm('Archive this lead?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" style="border-radius: 8px;" title="Archive Lead">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="admin-card">
                <div class="empty-state">
                    <i class="fa-solid fa-crosshairs"></i>
                    <h5>No Leads Match Your Filters</h5>
                    <p class="text-muted small">Sync prospects from your Chrome Extension or reset your smart filters.</p>
                </div>
            </div>
        @endforelse
    </div>

    @if($leads->hasPages())
        <div class="mt-3 d-flex justify-content-end">
            {{ $leads->links() }}
        </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
    (function () {
        function setCardOpen(card, open) {
            card.classList.toggle('is-open', open);
            const header = card.querySelector('.lead-card-header');
            if (header) header.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        document.querySelectorAll('.lead-card').forEach(function (card) {
            const header = card.querySelector('.lead-card-header');
            if (!header) return;

            header.addEventListener('click', function (e) {
                // Allow clicking links/copy/whatsapp inside header without accidentally toggling
                const inActions = e.target.closest('[data-stop-toggle="1"]');
                const isToggleBtn = e.target.closest('[data-toggle-btn="1"]');
                if (inActions && !isToggleBtn) return;

                setCardOpen(card, !card.classList.contains('is-open'));
            });

            header.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    setCardOpen(card, !card.classList.contains('is-open'));
                }
            });
        });

        document.getElementById('expandAllLeads')?.addEventListener('click', function () {
            document.querySelectorAll('.lead-card').forEach(function (c) { setCardOpen(c, true); });
        });

        document.getElementById('collapseAllLeads')?.addEventListener('click', function () {
            document.querySelectorAll('.lead-card').forEach(function (c) { setCardOpen(c, false); });
        });

        // One-click copy helper for phone/email
        document.querySelectorAll('.lead-copy-btn').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                const text = btn.getAttribute('data-copy');
                if (!text || !navigator.clipboard) return;
                navigator.clipboard.writeText(text).then(function () {
                    const icon = btn.querySelector('i');
                    if (!icon) return;
                    icon.className = 'fa-solid fa-check text-success';
                    setTimeout(function () {
                        icon.className = 'fa-regular fa-copy';
                    }, 1500);
                });
            });
        });
    })();
</script>
@endpush
