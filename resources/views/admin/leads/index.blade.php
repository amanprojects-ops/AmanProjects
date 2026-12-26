@extends('layouts.admin')

@section('title', 'Leads & Opportunities')

@push('styles')
<style>
    /* ── Leads Page Scoped Reset (MDB5 harmony) ── */
    .leads-page .btn {
        text-transform: none !important;
        letter-spacing: 0 !important;
        font-weight: 600;
        box-shadow: none;
    }
    .leads-page .btn-accent {
        background: linear-gradient(135deg, #6366f1, #4f46e5);
        color: #fff;
        border: none;
        box-shadow: 0 3px 10px rgba(79, 70, 229, 0.22);
    }
    .leads-page .btn-accent:hover {
        background: linear-gradient(135deg, #4f46e5, #4338ca);
        color: #fff;
    }

    /* ── Compact Balanced KPI Grid (6 Equal Columns) ── */
    .leads-kpi-grid {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }
    @media (max-width: 1280px) {
        .leads-kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @media (max-width: 640px) {
        .leads-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    .leads-kpi-card {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 14px 16px;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        text-decoration: none;
        color: #0f172a;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
        min-width: 0;
    }
    .leads-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
        border-color: #cbd5e1;
        color: #0f172a;
    }
    .leads-kpi-card.active {
        border-color: var(--kpi-color, #6366f1);
        box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.14);
        background: #fafbff;
    }
    .leads-kpi-icon {
        width: 40px;
        height: 40px;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
        background: var(--kpi-bg, #eef2ff);
        color: var(--kpi-color, #4f46e5);
    }
    .leads-kpi-meta {
        min-width: 0;
        display: flex;
        flex-direction: column;
    }
    .leads-kpi-label {
        font-size: 11px;
        font-weight: 600;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .leads-kpi-value {
        font-size: 22px;
        font-weight: 800;
        line-height: 1.2;
        color: #0f172a;
    }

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
        background: #f8fafc;
        color: #475569;
        font-size: 12.5px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .lead-group-pill:hover {
        border-color: #818cf8;
        color: #4338ca;
        background: #eef2ff;
    }
    .lead-group-pill.active {
        background: #4f46e5;
        border-color: #4f46e5;
        color: #fff;
        box-shadow: 0 3px 10px rgba(79, 70, 229, 0.24);
    }
    .lead-group-pill .pill-num {
        padding: 1px 7px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        background: #e2e8f0;
        color: #334155;
    }
    .lead-group-pill.active .pill-num {
        background: rgba(255, 255, 255, 0.22);
        color: #fff;
    }

    /* ── Balanced Smart Filter Grid ── */
    .leads-filter-row-1 {
        display: grid;
        grid-template-columns: 2.2fr 1.1fr 1.1fr 1fr 1fr;
        gap: 10px;
        margin-bottom: 10px;
    }
    .leads-filter-row-2 {
        display: grid;
        grid-template-columns: 1.8fr 1fr 1.1fr 1.2fr 0.85fr 1.6fr;
        gap: 10px;
        align-items: end;
    }
    @media (max-width: 1199px) {
        .leads-filter-row-1 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .leads-filter-row-2 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @media (max-width: 640px) {
        .leads-filter-row-1,
        .leads-filter-row-2 { grid-template-columns: 1fr; }
    }
    .leads-field {
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
    }
    .leads-field label {
        font-size: 11px;
        font-weight: 600;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin: 0;
    }
    .leads-input,
    .leads-select {
        width: 100%;
        height: 38px;
        padding: 0 12px;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        background-color: #fff;
        color: #1e293b;
        font-size: 13px;
        font-family: 'Inter', sans-serif;
        outline: none;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .leads-input:focus,
    .leads-select:focus {
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.12);
    }
    .leads-search-wrap {
        position: relative;
    }
    .leads-search-wrap i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }
    .leads-search-wrap .leads-input {
        padding-left: 34px;
    }
    .leads-filter-btns {
        display: flex;
        gap: 8px;
        height: 38px;
    }
    .leads-filter-btns .btn {
        height: 38px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        font-size: 13px;
        padding: 0 14px;
    }

    /* ── Collapsible Lead Cards ── */
    .lead-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #6366f1;
        border-radius: 14px;
        margin-bottom: 12px;
        overflow: hidden;
        transition: border-color 0.18s ease, box-shadow 0.18s ease;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
    }
    .lead-card.accent-hot { border-left-color: #ef4444; }
    .lead-card.accent-good { border-left-color: #10b981; }
    .lead-card.accent-warn { border-left-color: #f59e0b; }
    .lead-card:hover {
        box-shadow: 0 5px 16px rgba(15, 23, 42, 0.08);
    }
    .lead-card.is-open {
        border-color: #c7d2fe;
        border-left-color: #4f46e5;
        box-shadow: 0 8px 24px rgba(79, 70, 229, 0.1);
    }
    .lead-card-header {
        display: flex;
        align-items: center;
        gap: 14px;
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
    .lead-avatar {
        width: 42px;
        height: 42px;
        border-radius: 11px;
        background: linear-gradient(135deg, #eef2ff, #e0e7ff);
        color: #4338ca;
        font-size: 14px;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        border: 1px solid #c7d2fe;
    }
    .lead-header-main {
        flex: 1 1 auto;
        min-width: 0;
    }
    .lead-card-title-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 6px;
    }
    .lead-card-name {
        font-size: 15px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.3;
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
        line-height: 1.35;
        white-space: nowrap;
        max-width: 100%;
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
    .lead-quick-btn:hover { background: #f1f5f9; color: #0f172a; border-color: #cbd5e1; }
    .lead-quick-btn.wa { background: #ecfdf5; border-color: #86efac; color: #16a34a; }
    .lead-quick-btn.wa:hover { background: #dcfce7; color: #15803d; }
    .lead-quick-btn.del { background: #fef2f2; border-color: #fecaca; color: #dc2626; }
    .lead-quick-btn.del:hover { background: #fee2e2; color: #b91c1c; }

    /* ── Bulk Action Bar & Card Checkbox ── */
    .leads-bulk-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        padding: 10px 16px;
        margin-bottom: 12px;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        transition: border-color 0.16s ease, background 0.16s ease;
    }
    .leads-bulk-bar.has-selection {
        background: #eef2ff;
        border-color: #818cf8;
        box-shadow: 0 4px 14px rgba(79, 70, 229, 0.12);
    }
    .lead-select-wrap {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        padding: 4px;
    }
    .lead-checkbox {
        width: 17px;
        height: 17px;
        accent-color: #4f46e5;
        cursor: pointer;
    }
    .lead-card.is-selected {
        border-color: #818cf8;
        background: #fafbff;
    }
    .lead-card.is-selected .lead-card-header {
        background: #eef2ff;
    }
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

    /* Expanded Body */
    .lead-card-collapse {
        display: none;
        padding: 16px 18px 14px;
        background: #fff;
        animation: leadCardOpen 0.18s ease-out;
    }
    .lead-card.is-open .lead-card-collapse {
        display: block;
    }
    @keyframes leadCardOpen {
        from { opacity: 0; transform: translateY(-4px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .lead-detail-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        padding: 13px 15px;
        height: 100%;
    }
    .lead-detail-title {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 10px;
    }
    .lead-detail-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 10px;
        font-size: 12.5px;
        padding: 4px 0;
    }
    .lead-detail-row .k { color: #64748b; flex-shrink: 0; }
    .lead-detail-row .v { color: #0f172a; font-weight: 600; text-align: right; word-break: break-word; min-width: 0; }
    .lead-copy-btn {
        border: none;
        background: transparent;
        color: #64748b;
        cursor: pointer;
        padding: 1px 5px;
        border-radius: 5px;
        font-size: 11.5px;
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
        border-top: 1px solid #f1f5f9;
    }

    /* Clean Pagination Fix */
    .leads-pagination nav {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        width: 100%;
    }
    .leads-pagination .pagination {
        margin-bottom: 0;
    }
    .leads-pagination .page-link {
        border-radius: 8px !important;
        margin: 0 2px;
        color: #334155;
        font-size: 13px;
        font-weight: 600;
        border-color: #e2e8f0;
    }
    .leads-pagination .page-item.active .page-link {
        background: #4f46e5;
        border-color: #4f46e5;
        color: #fff;
    }

    @media (max-width: 767px) {
        .lead-card-header {
            flex-wrap: wrap;
        }
        .lead-header-actions {
            width: 100%;
            justify-content: flex-end;
            padding-top: 6px;
            border-top: 1px dashed #e2e8f0;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0 leads-page">

    {{-- Page Header --}}
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-3">
        <div>
            <h1 class="h4 mb-1 text-dark fw-bold">🎯 Business Leads &amp; Digital Opportunities</h1>
            <p class="text-muted small mb-0">Filter, validate, and manage leads synced safely from your Chrome Extension.</p>
        </div>
        <div class="d-flex align-items-center flex-wrap gap-2">
            <button type="button" id="expandAllLeads" class="btn btn-sm btn-outline-secondary" style="border-radius: 8px;">
                <i class="fa-solid fa-angles-down me-1"></i> Expand All
            </button>
            <button type="button" id="collapseAllLeads" class="btn btn-sm btn-outline-secondary" style="border-radius: 8px;">
                <i class="fa-solid fa-angles-up me-1"></i> Collapse All
            </button>
            <a href="{{ route('admin.api-tokens.index') }}" class="btn btn-sm btn-accent" style="border-radius: 8px;">
                <i class="fa-solid fa-key me-1"></i> API Tokens
            </a>
        </div>
    </div>

    {{-- Compact Equal-Height KPI Row (6 distinct accents) --}}
    <div class="leads-kpi-grid">
        <a href="{{ route('admin.leads.index') }}"
           class="leads-kpi-card {{ ($quickGroup ?? 'all') === 'all' ? 'active' : '' }}"
           style="--kpi-color:#4f46e5; --kpi-bg:#eef2ff;">
            <div class="leads-kpi-icon"><i class="fa-solid fa-bullseye"></i></div>
            <div class="leads-kpi-meta">
                <span class="leads-kpi-label">Total Leads</span>
                <span class="leads-kpi-value">{{ number_format($stats['total']) }}</span>
            </div>
        </a>
        <a href="{{ route('admin.leads.index', ['quick_group' => 'in_mobile']) }}"
           class="leads-kpi-card {{ ($quickGroup ?? '') === 'in_mobile' ? 'active' : '' }}"
           style="--kpi-color:#059669; --kpi-bg:#ecfdf5;">
            <div class="leads-kpi-icon"><i class="fa-solid fa-mobile-screen-button"></i></div>
            <div class="leads-kpi-meta">
                <span class="leads-kpi-label">IN Mobile</span>
                <span class="leads-kpi-value">{{ number_format($stats['in_mobile']) }}</span>
            </div>
        </a>
        <a href="{{ route('admin.leads.index', ['quick_group' => 'no_mobile']) }}"
           class="leads-kpi-card {{ ($quickGroup ?? '') === 'no_mobile' ? 'active' : '' }}"
           style="--kpi-color:#7c3aed; --kpi-bg:#f5f3ff;">
            <div class="leads-kpi-icon"><i class="fa-solid fa-phone-slash"></i></div>
            <div class="leads-kpi-meta">
                <span class="leads-kpi-label">No Mobile</span>
                <span class="leads-kpi-value">{{ number_format($stats['no_mobile']) }}</span>
            </div>
        </a>
        <a href="{{ route('admin.leads.index', ['quick_group' => 'no_email']) }}"
           class="leads-kpi-card {{ ($quickGroup ?? '') === 'no_email' ? 'active' : '' }}"
           style="--kpi-color:#d97706; --kpi-bg:#fffbeb;">
            <div class="leads-kpi-icon"><i class="fa-solid fa-envelope-open-text"></i></div>
            <div class="leads-kpi-meta">
                <span class="leads-kpi-label">No Email</span>
                <span class="leads-kpi-value">{{ number_format($stats['no_email']) }}</span>
            </div>
        </a>
        <a href="{{ route('admin.leads.index', ['quick_group' => 'no_website']) }}"
           class="leads-kpi-card {{ ($quickGroup ?? '') === 'no_website' ? 'active' : '' }}"
           style="--kpi-color:#dc2626; --kpi-bg:#fef2f2;">
            <div class="leads-kpi-icon"><i class="fa-solid fa-globe"></i></div>
            <div class="leads-kpi-meta">
                <span class="leads-kpi-label">No Website</span>
                <span class="leads-kpi-value">{{ number_format($stats['no_website']) }}</span>
            </div>
        </a>
        <a href="{{ route('admin.leads.index', ['quick_group' => 'audited']) }}"
           class="leads-kpi-card {{ ($quickGroup ?? '') === 'audited' ? 'active' : '' }}"
           style="--kpi-color:#0284c7; --kpi-bg:#f0f9ff;">
            <div class="leads-kpi-icon"><i class="fa-solid fa-chart-pie"></i></div>
            <div class="leads-kpi-meta">
                <span class="leads-kpi-label">Audited</span>
                <span class="leads-kpi-value">{{ number_format($stats['analyzed']) }}</span>
            </div>
        </a>
    </div>

    {{-- Quick Smart Group Pills --}}
    @php
        $quickGroups = [
            'all'             => ['label' => 'Active Leads', 'icon' => 'fa-layer-group'],
            'hot_opportunity' => ['label' => 'Hot Opportunity (Phone + No Web)', 'icon' => 'fa-fire'],
            'in_mobile'       => ['label' => 'Valid IN Mobile', 'icon' => 'fa-mobile-screen-button'],
            'no_mobile'       => ['label' => 'No Mobile', 'icon' => 'fa-phone-slash'],
            'no_email'        => ['label' => 'No Email', 'icon' => 'fa-envelope'],
            'no_website'      => ['label' => 'No Website', 'icon' => 'fa-ban'],
            'audited'         => ['label' => 'Audited', 'icon' => 'fa-check-double'],
            'not_audited'     => ['label' => 'Not Audited', 'icon' => 'fa-clock'],
            'won'             => ['label' => 'Kaam Hua (Won)', 'icon' => 'fa-circle-check'],
            'lost'            => ['label' => 'Baat Nahi Bani (Lost)', 'icon' => 'fa-circle-xmark'],
            'do_not_contact'  => ['label' => 'Do Not Contact (DNC)', 'icon' => 'fa-user-slash'],
            'closed_dnc'      => ['label' => 'All Closed / DNC', 'icon' => 'fa-box-archive'],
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

    {{-- Balanced Smart Filter Bar --}}
    <div class="admin-card mb-4">
        <div class="admin-card-body p-3">
            <form method="GET" action="{{ route('admin.leads.index') }}">
                <input type="hidden" name="quick_group" value="{{ $quickGroup ?? 'all' }}">

                <div class="leads-filter-row-1">
                    <div class="leads-field">
                        <label for="f-search">Search</label>
                        <div class="leads-search-wrap">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input id="f-search" type="text" name="search" class="leads-input"
                                   placeholder="Business name, phone, email, address..." value="{{ request('search') }}">
                        </div>
                    </div>

                    <div class="leads-field">
                        <label for="f-status">Status</label>
                        <select id="f-status" name="status" class="leads-select">
                            <option value="">All Statuses</option>
                            @foreach(['new', 'verified', 'analyzed', 'contacted', 'proposal_sent', 'won', 'lost', 'disqualified'] as $st)
                                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="leads-field">
                        <label for="f-phone">Phone Filter</label>
                        <select id="f-phone" name="phone_filter" class="leads-select">
                            <option value="">Any Phone</option>
                            <option value="in_mobile" {{ request('phone_filter') === 'in_mobile' ? 'selected' : '' }}>Valid IN Mobile</option>
                            <option value="no_mobile" {{ request('phone_filter') === 'no_mobile' ? 'selected' : '' }}>No IN Mobile</option>
                            <option value="has_phone" {{ request('phone_filter') === 'has_phone' ? 'selected' : '' }}>Has Any Phone</option>
                            <option value="no_phone" {{ request('phone_filter') === 'no_phone' ? 'selected' : '' }}>No Phone</option>
                        </select>
                    </div>

                    <div class="leads-field">
                        <label for="f-email">Email</label>
                        <select id="f-email" name="email_filter" class="leads-select">
                            <option value="">Any</option>
                            <option value="has_email" {{ request('email_filter') === 'has_email' ? 'selected' : '' }}>Has Email</option>
                            <option value="no_email" {{ request('email_filter') === 'no_email' ? 'selected' : '' }}>No Email</option>
                        </select>
                    </div>

                    <div class="leads-field">
                        <label for="f-website">Website</label>
                        <select id="f-website" name="website_filter" class="leads-select">
                            <option value="">Any</option>
                            <option value="has_website" {{ request('website_filter') === 'has_website' ? 'selected' : '' }}>Has Website</option>
                            <option value="no_website" {{ request('website_filter') === 'no_website' ? 'selected' : '' }}>No Website</option>
                        </select>
                    </div>
                </div>

                <div class="leads-filter-row-2">
                    <div class="leads-field">
                        <label for="f-category">Category</label>
                        <select id="f-category" name="category" class="leads-select">
                            <option value="">All Categories</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ Str::limit($cat, 28) }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if(!empty($canViewAllLeads) && $teamMembers->isNotEmpty())
                    <div class="leads-field">
                        <label for="f-assigned">Assigned To</label>
                        <select id="f-assigned" name="assigned_to" class="leads-select">
                            <option value="">All Team</option>
                            <option value="unassigned" {{ request('assigned_to') === 'unassigned' ? 'selected' : '' }}>Unassigned</option>
                            @foreach($teamMembers as $tm)
                                <option value="{{ $tm->id }}" {{ (string) request('assigned_to') === (string) $tm->id ? 'selected' : '' }}>{{ $tm->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    <div class="leads-field">
                        <label for="f-rating">Min Rating</label>
                        <select id="f-rating" name="rating_min" class="leads-select">
                            <option value="">Any</option>
                            <option value="3" {{ request('rating_min') === '3' ? 'selected' : '' }}>3.0+</option>
                            <option value="3.5" {{ request('rating_min') === '3.5' ? 'selected' : '' }}>3.5+</option>
                            <option value="4" {{ request('rating_min') === '4' ? 'selected' : '' }}>4.0+</option>
                            <option value="4.5" {{ request('rating_min') === '4.5' ? 'selected' : '' }}>4.5+</option>
                        </select>
                    </div>

                    <div class="leads-field">
                        <label for="f-audit">Audit</label>
                        <select id="f-audit" name="audit_filter" class="leads-select">
                            <option value="">Any</option>
                            <option value="audited" {{ request('audit_filter') === 'audited' ? 'selected' : '' }}>Audited</option>
                            <option value="not_audited" {{ request('audit_filter') === 'not_audited' ? 'selected' : '' }}>Not Audited</option>
                            <option value="high_score" {{ request('audit_filter') === 'high_score' ? 'selected' : '' }}>High Score (70+)</option>
                        </select>
                    </div>

                    <div class="leads-field">
                        <label for="f-sort">Sort By</label>
                        <select id="f-sort" name="sort" class="leads-select">
                            <option value="newest" {{ request('sort', 'newest') === 'newest' ? 'selected' : '' }}>Newest First</option>
                            <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>Oldest First</option>
                            <option value="rating_desc" {{ request('sort') === 'rating_desc' ? 'selected' : '' }}>Top Rated</option>
                            <option value="reviews_desc" {{ request('sort') === 'reviews_desc' ? 'selected' : '' }}>Most Reviews</option>
                            <option value="name_asc" {{ request('sort') === 'name_asc' ? 'selected' : '' }}>Name (A–Z)</option>
                        </select>
                    </div>

                    <div class="leads-field">
                        <label for="f-per-page">Per Page</label>
                        <select id="f-per-page" name="per_page" class="leads-select">
                            @foreach([15, 30, 50] as $pp)
                                <option value="{{ $pp }}" {{ (int) request('per_page', 15) === $pp ? 'selected' : '' }}>{{ $pp }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="leads-filter-btns">
                        <button type="submit" class="btn btn-accent flex-grow-1">
                            <i class="fa-solid fa-filter me-1"></i> Apply Filters
                        </button>
                        <a href="{{ route('admin.leads.index') }}" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Bulk Selection & Delete Action Bar --}}
    <div class="leads-bulk-bar" id="leadsBulkBar">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <label class="d-inline-flex align-items-center gap-2 mb-0 small fw-semibold text-dark" style="cursor: pointer;">
                <input type="checkbox" id="selectAllLeads" class="lead-checkbox" />
                <span>Select All on Page</span>
            </label>
            <span class="badge bg-light text-secondary border" id="selectedLeadsCount">0 selected</span>
            <span class="small text-muted d-none d-md-inline">
                Showing <strong class="text-dark">{{ $leads->firstItem() ?? 0 }}–{{ $leads->lastItem() ?? 0 }}</strong> of <strong class="text-dark">{{ $leads->total() }}</strong>
            </span>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if(!empty($canAssignLeads) && $teamMembers->isNotEmpty())
                <form id="bulkAssignForm" method="POST" action="{{ route('admin.leads.bulk-assign') }}" class="d-flex align-items-center gap-1 flex-wrap">
                    @csrf
                    <div id="bulkAssignHiddenInputs"></div>
                    <select name="assigned_user_id" id="bulkAssignUser" class="form-select form-select-sm" style="width: auto; min-width: 150px; border-radius: 8px;">
                        <option value="">Unassign</option>
                        @foreach($teamMembers as $tm)
                            <option value="{{ $tm->id }}">{{ $tm->name }}</option>
                        @endforeach
                    </select>
                    <button type="button" id="bulkAssignBtn" class="btn btn-sm btn-outline-primary" style="border-radius: 8px;" disabled>
                        <i class="fa-solid fa-user-check me-1"></i> Assign
                    </button>
                </form>
            @endif

            @if(!empty($canDeleteLeads))
                <form id="bulkDeleteForm" method="POST" action="{{ route('admin.leads.bulk-destroy') }}" class="d-flex align-items-center gap-2 flex-wrap">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="delete_mode" id="bulkDeleteMode" value="archive" />
                    <div id="bulkHiddenInputs"></div>

                    <button type="button" id="bulkArchiveBtn" class="btn btn-sm btn-outline-warning" style="border-radius: 8px;" disabled>
                        <i class="fa-solid fa-box-archive me-1"></i> Archive Selected
                    </button>
                    <button type="button" id="bulkPermanentBtn" class="btn btn-sm btn-outline-danger" style="border-radius: 8px;" disabled>
                        <i class="fa-solid fa-trash-can me-1"></i> Delete Permanently
                    </button>
                </form>
            @endif

            <button type="button" id="bulkClearBtn" class="btn btn-sm btn-light border" style="border-radius: 8px; display: none;">
                Clear
            </button>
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
                $initials = collect(preg_split('/\s+/', trim($lead->business_name)))
                    ->filter()->take(2)->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'LD';
                $accentClass = !$lead->website ? 'accent-hot' : ($hasMobile && $lead->primary_email ? 'accent-good' : (!$lead->primary_email ? 'accent-warn' : ''));
            @endphp
            <div class="lead-card {{ $accentClass }}" data-lead-id="{{ $lead->id }}">
                {{-- Card Header (Always Visible) --}}
                <div class="lead-card-header" role="button" tabindex="0" aria-expanded="false">
                    <label class="lead-select-wrap mb-0" data-stop-toggle="1" title="Select lead">
                        <input type="checkbox" class="lead-checkbox lead-item-checkbox" value="{{ $lead->id }}" aria-label="Select {{ $lead->business_name }}" />
                    </label>
                    <div class="lead-avatar">{{ $initials }}</div>

                    <div class="lead-header-main">
                        <div class="lead-card-title-row">
                            <span class="lead-card-name">{{ $lead->business_name }}</span>
                            <span class="status-badge {{ $lead->status === 'new' ? 'draft' : ($lead->status === 'won' ? 'published' : 'active') }}">
                                {{ ucfirst(str_replace('_', ' ', $lead->status)) }}
                            </span>
                            @if($lead->category)
                                <span class="lead-chip neutral"><i class="fa-solid fa-tag"></i>{{ Str::limit($lead->category, 26) }}</span>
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

                            @if($lead->relationLoaded('nextCallSchedule') && $lead->nextCallSchedule)
                                @php $ncs = $lead->nextCallSchedule; @endphp
                                <span class="lead-chip {{ $ncs->is_overdue ? 'bad' : 'info' }}">
                                    <i class="fa-solid fa-phone-volume"></i>
                                    {{ $ncs->is_overdue ? 'Overdue: ' : 'Call: ' }}{{ $ncs->scheduled_at->format('M d, h:i A') }}
                                </span>
                            @endif

                            @if($lead->relationLoaded('assignedUser') && $lead->assignedUser)
                                <span class="lead-chip neutral">
                                    <i class="fa-solid fa-user-tie"></i>{{ $lead->assignedUser->name }}
                                </span>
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
                        <a href="{{ route('admin.leads.show', $lead->id) }}" class="lead-quick-btn" title="Open Google Maps Profile & Dossier">
                            <i class="fa-solid fa-map-location-dot"></i>
                        </a>
                        <button type="button" class="lead-quick-btn schedule-call-btn"
                                data-lead-id="{{ $lead->id }}"
                                data-lead-name="{{ $lead->business_name }}"
                                title="Schedule Call Follow-Up">
                            <i class="fa-regular fa-calendar-plus"></i>
                        </button>
                        @if(!empty($canDeleteLeads))
                        <form action="{{ route('admin.leads.destroy', $lead->id) }}" method="POST" class="d-inline"
                              data-confirm="Archive {{ $lead->business_name }}?"
                              data-confirm-title="Archive Lead?"
                              data-confirm-type="warning">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="lead-quick-btn del" title="Archive / Delete Lead">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </form>
                        @endif
                        <button type="button" class="lead-chevron" title="Expand / Collapse" data-toggle-btn="1">
                            <i class="fa-solid fa-chevron-down"></i>
                        </button>
                    </div>
                </div>

                {{-- Card Expanded Body --}}
                <div class="lead-card-collapse">
                    <div class="row g-3">
                        <div class="col-12 col-lg-5">
                            <div class="lead-detail-box">
                                <div class="lead-detail-title"><i class="fa-solid fa-address-card me-1"></i>Contact &amp; Location</div>
                                <div class="lead-detail-row">
                                    <span class="k">Phone</span>
                                    <span class="v">
                                        @if($lead->primary_phone)
                                            {{ $lead->primary_phone }}
                                            <button type="button" class="lead-copy-btn" data-copy="{{ $lead->primary_phone }}" title="Copy phone">
                                                <i class="fa-regular fa-copy"></i>
                                            </button>
                                        @else
                                            <span class="text-muted fw-normal fst-italic">Not available</span>
                                        @endif
                                    </span>
                                </div>
                                <div class="lead-detail-row">
                                    <span class="k">Email</span>
                                    <span class="v">
                                        @if($lead->primary_email)
                                            <a href="mailto:{{ $lead->primary_email }}" class="text-decoration-none">{{ $lead->primary_email }}</a>
                                            <button type="button" class="lead-copy-btn" data-copy="{{ $lead->primary_email }}" title="Copy email">
                                                <i class="fa-regular fa-copy"></i>
                                            </button>
                                        @else
                                            <span class="text-muted fw-normal fst-italic">Not available</span>
                                        @endif
                                    </span>
                                </div>
                                <div class="lead-detail-row">
                                    <span class="k">Website</span>
                                    <span class="v">
                                        @if($lead->website)
                                            <a href="{{ $lead->website }}" target="_blank" rel="noopener" class="text-primary text-decoration-none">
                                                {{ Str::limit($lead->normalized_domain ?: $lead->website, 30) }} <i class="fa-solid fa-arrow-up-right-from-square ms-1 small"></i>
                                            </a>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger">No Website (Pitch Opportunity)</span>
                                        @endif
                                    </span>
                                </div>
                                @if($lead->address)
                                    <div class="lead-detail-row border-top mt-2 pt-2">
                                        <span class="k">Address</span>
                                        <span class="v fw-normal">{{ $lead->address }}</span>
                                    </div>
                                @endif
                                @if($lead->google_place_id)
                                    <div class="lead-detail-row border-top mt-2 pt-2">
                                        <span class="k">Place ID</span>
                                        <span class="v fw-normal font-monospace text-muted small">{{ Str::limit($lead->google_place_id, 24) }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="col-12 col-lg-3">
                            <div class="lead-detail-box">
                                <div class="lead-detail-title"><i class="fa-solid fa-share-nodes me-1"></i>Contacts &amp; Socials</div>
                                @if($lead->contacts->isNotEmpty())
                                    <div class="d-flex flex-column gap-2 mb-2">
                                        @foreach($lead->contacts->take(4) as $c)
                                            <div class="small d-flex align-items-center gap-2">
                                                <span class="badge bg-white border text-dark text-uppercase">{{ $c->type }}</span>
                                                <span class="text-truncate flex-grow-1" title="{{ $c->value }}">{{ $c->value }}</span>
                                                @if($c->is_offline_valid)
                                                    <i class="fa-solid fa-circle-check text-success flex-shrink-0" title="Format OK"></i>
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
                                            <a href="{{ $sp->profile_url }}" target="_blank" rel="noopener"
                                               class="btn btn-sm btn-light border py-0 px-2 text-capitalize" style="font-size: 11px;">
                                                {{ $sp->platform }} ↗
                                            </a>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="small text-muted pt-2 border-top fst-italic">No social links.</div>
                                @endif
                            </div>
                        </div>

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
                                    <p class="small text-muted mb-2">Run a digital audit to calculate Web, SEO, Mobile &amp; Brand opportunity scores.</p>
                                    <form action="{{ route('admin.leads.analyze', $lead->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-primary" style="border-radius: 8px;">
                                            <i class="fa-solid fa-bolt me-1"></i> Run Quick Audit
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="lead-card-footer">
                        <div class="d-flex align-items-center gap-1 flex-wrap">
                            <span class="small fw-bold text-muted me-1"><i class="fa-solid fa-tag me-1"></i>Mark:</span>
                            <form action="{{ route('admin.leads.status', $lead->id) }}" method="POST" class="d-inline">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="contacted">
                                <button type="submit" class="btn btn-sm {{ $lead->status === 'contacted' ? 'btn-info text-white' : 'btn-outline-info' }}" style="border-radius: 7px; font-size: 11px; padding: 3px 8px;">
                                    <i class="fa-solid fa-phone-volume me-1"></i>Baat Hui
                                </button>
                            </form>
                            <form action="{{ route('admin.leads.status', $lead->id) }}" method="POST" class="d-inline">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="verified">
                                <button type="submit" class="btn btn-sm {{ $lead->status === 'verified' ? 'btn-primary' : 'btn-outline-primary' }}" style="border-radius: 7px; font-size: 11px; padding: 3px 8px;">
                                    Interested
                                </button>
                            </form>
                            <form action="{{ route('admin.leads.status', $lead->id) }}" method="POST" class="d-inline">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="won">
                                <button type="submit" class="btn btn-sm {{ $lead->status === 'won' ? 'btn-success' : 'btn-outline-success' }}" style="border-radius: 7px; font-size: 11px; padding: 3px 8px;">
                                    <i class="fa-solid fa-check me-1"></i>Kaam Hua
                                </button>
                            </form>
                            <form action="{{ route('admin.leads.status', $lead->id) }}" method="POST" class="d-inline">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="lost">
                                <button type="submit" class="btn btn-sm {{ $lead->status === 'lost' ? 'btn-warning text-dark' : 'btn-outline-warning' }}" style="border-radius: 7px; font-size: 11px; padding: 3px 8px;">
                                    <i class="fa-solid fa-xmark me-1"></i>Baat Nahi Bani
                                </button>
                            </form>
                            <form action="{{ route('admin.leads.status', $lead->id) }}" method="POST" class="d-inline"
                                  data-confirm="Mark {{ $lead->business_name }} as Do Not Contact? It will be moved out of Active Leads &amp; blocked from future re-sync."
                                  data-confirm-title="Mark DNC?"
                                  data-confirm-type="warning">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="disqualified">
                                <button type="submit" class="btn btn-sm {{ $lead->status === 'disqualified' ? 'btn-danger' : 'btn-outline-danger' }}" style="border-radius: 7px; font-size: 11px; padding: 3px 8px;">
                                    <i class="fa-solid fa-ban me-1"></i>DNC
                                </button>
                            </form>
                            @if(in_array($lead->status, ['won', 'lost', 'disqualified'], true))
                                <form action="{{ route('admin.leads.status', $lead->id) }}" method="POST" class="d-inline">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="new">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" style="border-radius: 7px; font-size: 11px; padding: 3px 8px;">
                                        <i class="fa-solid fa-rotate-left me-1"></i>Reopen
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <div class="lead-card-footer" style="margin-top: 8px; padding-top: 10px;">
                        <div class="small text-muted">
                            <i class="fa-regular fa-clock me-1"></i>Captured {{ $lead->created_at->format('M d, Y h:i A') }}
                            &bull; Source: <span class="badge bg-light text-secondary">{{ $lead->provenance_source ?? 'extension_assisted' }}</span>
                            @if($lead->proposals->count() > 0)
                                &bull; <span class="badge bg-success-subtle text-success">{{ $lead->proposals->count() }} Proposal(s)</span>
                            @endif
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <a href="{{ route('admin.leads.show', $lead->id) }}" class="btn btn-sm btn-accent" style="border-radius: 8px;">
                                <i class="fa-solid fa-eye me-1"></i> Full Dossier &amp; Proposals
                            </a>
                            <form action="{{ route('admin.leads.analyze', $lead->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-secondary" style="border-radius: 8px;">
                                    <i class="fa-solid fa-bolt me-1"></i> {{ $analysis ? 'Re-Audit' : 'Audit' }}
                                </button>
                            </form>
                            @if(!empty($canDeleteLeads))
                            <form action="{{ route('admin.leads.destroy', $lead->id) }}" method="POST"
                                  data-confirm="Archive this lead (soft delete)?"
                                  data-confirm-title="Archive Lead?"
                                  data-confirm-type="warning">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="delete_mode" value="archive" />
                                <button type="submit" class="btn btn-sm btn-outline-warning" style="border-radius: 8px;" title="Archive Lead">
                                    <i class="fa-solid fa-box-archive me-1"></i> Archive
                                </button>
                            </form>
                            <form action="{{ route('admin.leads.destroy', $lead->id) }}" method="POST"
                                  data-confirm="PERMANENTLY delete this lead and all its contacts/social links? This cannot be undone!"
                                  data-confirm-title="Delete Permanently?"
                                  data-confirm-type="danger">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="delete_mode" value="permanent" />
                                <button type="submit" class="btn btn-sm btn-outline-danger" style="border-radius: 8px;" title="Delete Permanently">
                                    <i class="fa-solid fa-trash-can me-1"></i> Delete
                                </button>
                            </form>
                            @endif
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
        <div class="leads-pagination mt-3">
            {{ $leads->links('pagination::bootstrap-5') }}
        </div>
    @endif

    {{-- Quick Schedule Call Modal --}}
    <div id="quickCallModal" style="display:none;position:fixed;inset:0;z-index:2100;background:rgba(15,23,42,0.55);backdrop-filter:blur(4px);align-items:center;justify-content:center;padding:16px;">
        <div style="width:100%;max-width:480px;background:#fff;border-radius:16px;box-shadow:0 24px 60px rgba(15,23,42,0.25);overflow:hidden;">
            <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid #e2e8f0;background:#f8fafc;">
                <h6 class="mb-0 fw-bold"><i class="fa-solid fa-phone-volume text-primary me-2"></i>Schedule Call — <span id="qcLeadName"></span></h6>
                <button type="button" class="btn-close" id="closeQuickCallModal"></button>
            </div>
            <div style="padding:16px 18px;">
                <form action="{{ route('admin.call-schedules.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="lead_id" id="qcLeadId" value="">
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-muted mb-1">Free Date</label>
                            <input type="date" name="scheduled_date" class="form-control form-control-sm" value="{{ today()->format('Y-m-d') }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-muted mb-1">Free Time</label>
                            <input type="time" name="scheduled_time" class="form-control form-control-sm" value="{{ now()->addHour()->format('H:00') }}" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-4">
                            <label class="form-label small fw-semibold text-muted mb-1">Remind</label>
                            <select name="remind_before_minutes" class="form-select form-select-sm">
                                <option value="5">5 min</option>
                                <option value="10">10 min</option>
                                <option value="15" selected>15 min</option>
                                <option value="30">30 min</option>
                                <option value="60">1 hour</option>
                            </select>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold text-muted mb-1">Priority</label>
                            <select name="priority" class="form-select form-select-sm">
                                <option value="low">Low</option>
                                <option value="normal" selected>Normal</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold text-muted mb-1">Type</label>
                            <select name="call_type" class="form-select form-select-sm">
                                <option value="phone" selected>Phone</option>
                                <option value="whatsapp">WhatsApp</option>
                                <option value="video">Video</option>
                                <option value="follow_up">Follow-Up</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted mb-1">Notes</label>
                        <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="e.g., Customer free after 4 PM..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-sm btn-accent w-100 py-2" style="border-radius: 9px;">
                        <i class="fa-solid fa-bell me-1"></i> Save Call Reminder
                    </button>
                </form>
            </div>
        </div>
    </div>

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

        // ── Bulk Select & Safe Bulk Delete ──
        const selectAllEl = document.getElementById('selectAllLeads');
        const itemBoxes = Array.from(document.querySelectorAll('.lead-item-checkbox'));
        const countBadge = document.getElementById('selectedLeadsCount');
        const bulkBar = document.getElementById('leadsBulkBar');
        const archiveBtn = document.getElementById('bulkArchiveBtn');
        const permBtn = document.getElementById('bulkPermanentBtn');
        const assignBtn = document.getElementById('bulkAssignBtn');
        const assignForm = document.getElementById('bulkAssignForm');
        const assignHidden = document.getElementById('bulkAssignHiddenInputs');
        const clearBtn = document.getElementById('bulkClearBtn');
        const bulkForm = document.getElementById('bulkDeleteForm');
        const bulkModeInput = document.getElementById('bulkDeleteMode');
        const hiddenInputs = document.getElementById('bulkHiddenInputs');

        function syncBulkUI() {
            const checked = itemBoxes.filter(function (cb) { return cb.checked; });
            const n = checked.length;

            if (countBadge) countBadge.textContent = n + ' selected';
            if (bulkBar) bulkBar.classList.toggle('has-selection', n > 0);
            if (archiveBtn) archiveBtn.disabled = n === 0;
            if (permBtn) permBtn.disabled = n === 0;
            if (assignBtn) assignBtn.disabled = n === 0;
            if (clearBtn) clearBtn.style.display = n > 0 ? 'inline-flex' : 'none';

            if (selectAllEl) {
                selectAllEl.checked = itemBoxes.length > 0 && n === itemBoxes.length;
                selectAllEl.indeterminate = n > 0 && n < itemBoxes.length;
            }

            itemBoxes.forEach(function (cb) {
                const card = cb.closest('.lead-card');
                if (card) card.classList.toggle('is-selected', cb.checked);
            });
        }

        function submitBulk(mode) {
            const checked = itemBoxes.filter(function (cb) { return cb.checked; });
            if (checked.length === 0 || !bulkForm) return;

            const isPerm = mode === 'permanent';
            const text = isPerm
                ? 'PERMANENTLY delete ' + checked.length + ' selected lead(s) and all their contacts/socials? This cannot be undone!'
                : 'Archive ' + checked.length + ' selected lead(s)?';

            window.AdminSwal.confirm({
                title: isPerm ? 'Delete Permanently?' : 'Archive Selected Leads?',
                text: text,
                type: isPerm ? 'danger' : 'warning',
                confirmText: isPerm ? 'Yes, Delete All' : 'Yes, Archive',
            }).then(function (res) {
                if (!res.isConfirmed) return;
                bulkModeInput.value = mode;
                hiddenInputs.innerHTML = '';
                checked.forEach(function (cb) {
                    const inp = document.createElement('input');
                    inp.type = 'hidden';
                    inp.name = 'lead_ids[]';
                    inp.value = cb.value;
                    hiddenInputs.appendChild(inp);
                });
                bulkForm.submit();
            });
        }

        assignBtn?.addEventListener('click', function () {
            const checked = itemBoxes.filter(function (cb) { return cb.checked; });
            if (checked.length === 0 || !assignForm) return;
            const sel = document.getElementById('bulkAssignUser');
            const targetName = sel?.options[sel.selectedIndex]?.text || 'Unassigned';
            window.AdminSwal.confirm({
                title: 'Assign Leads?',
                text: 'Assign ' + checked.length + ' selected lead(s) to ' + targetName + '?',
                type: 'info',
                confirmText: 'Yes, Assign',
            }).then(function (res) {
                if (!res.isConfirmed) return;
                assignHidden.innerHTML = '';
                checked.forEach(function (cb) {
                    const inp = document.createElement('input');
                    inp.type = 'hidden';
                    inp.name = 'lead_ids[]';
                    inp.value = cb.value;
                    assignHidden.appendChild(inp);
                });
                assignForm.submit();
            });
        });

        selectAllEl?.addEventListener('change', function () {
            itemBoxes.forEach(function (cb) { cb.checked = selectAllEl.checked; });
            syncBulkUI();
        });

        itemBoxes.forEach(function (cb) {
            cb.addEventListener('change', syncBulkUI);
        });

        archiveBtn?.addEventListener('click', function () { submitBulk('archive'); });
        permBtn?.addEventListener('click', function () { submitBulk('permanent'); });
        clearBtn?.addEventListener('click', function () {
            itemBoxes.forEach(function (cb) { cb.checked = false; });
            syncBulkUI();
        });

        syncBulkUI();

        // ── Quick Schedule Call Modal ──
        const qcModal = document.getElementById('quickCallModal');
        const qcLeadId = document.getElementById('qcLeadId');
        const qcLeadName = document.getElementById('qcLeadName');
        document.querySelectorAll('.schedule-call-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (!qcModal) return;
                qcLeadId.value = btn.dataset.leadId || '';
                qcLeadName.textContent = btn.dataset.leadName || 'Lead';
                qcModal.style.display = 'flex';
            });
        });
        document.getElementById('closeQuickCallModal')?.addEventListener('click', function () {
            if (qcModal) qcModal.style.display = 'none';
        });
        qcModal?.addEventListener('click', function (e) {
            if (e.target === qcModal) qcModal.style.display = 'none';
        });
    })();
</script>
@endpush
