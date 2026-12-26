er @extends('layouts.admin')

@section('title', $lead->business_name . ' — Google Maps Profile')

@push('styles')
<style>
    .lead-profile-page .btn {
        text-transform: none !important;
        letter-spacing: 0 !important;
        font-weight: 600;
        box-shadow: none;
    }

    /* ── Business Profile Hero Card ── */
    .profile-hero {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.06);
        margin-bottom: 22px;
    }
    .profile-hero-banner {
        height: 112px;
        background: linear-gradient(135deg, #1e1b4b 0%, #3730a3 55%, #0ea5e9 100%);
        position: relative;
    }
    .profile-hero-banner::after {
        content: '';
        position: absolute;
        inset: 0;
        background: radial-gradient(circle at 80% 30%, rgba(255,255,255,0.18), transparent 55%);
    }
    .profile-hero-body {
        padding: 0 24px 22px;
        position: relative;
    }
    .profile-avatar-row {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
        margin-top: -36px;
        margin-bottom: 14px;
    }
    .profile-avatar-badge {
        width: 76px;
        height: 76px;
        border-radius: 18px;
        background: linear-gradient(135deg, #4f46e5, #06b6d4);
        border: 4px solid #fff;
        color: #fff;
        font-size: 26px;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.16);
        flex-shrink: 0;
    }
    .profile-rating-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 999px;
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #92400e;
        font-size: 13px;
        font-weight: 700;
    }
    .profile-quick-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 16px;
        padding-top: 16px;
        border-top: 1px solid #f1f5f9;
    }
    .btn-wa {
        background: #16a34a;
        color: #fff;
        border: none;
    }
    .btn-wa:hover { background: #15803d; color: #fff; }
    .btn-maps {
        background: #ea4335;
        color: #fff;
        border: none;
    }
    .btn-maps:hover { background: #d33426; color: #fff; }

    /* ── Safe Google Maps Embed Card ── */
    .maps-embed-frame {
        width: 100%;
        height: 290px;
        border: 0;
        display: block;
        background: #e2e8f0;
    }
    .maps-actions-strip {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        padding: 12px 16px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
    }
    .profile-copy-btn {
        border: none;
        background: transparent;
        color: #64748b;
        cursor: pointer;
        padding: 2px 6px;
        border-radius: 6px;
        font-size: 12px;
    }
    .profile-copy-btn:hover { background: #e2e8f0; color: #0f172a; }
    .profile-kv-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        padding: 9px 0;
        border-bottom: 1px solid #f1f5f9;
        font-size: 13px;
    }
    .profile-kv-row:last-child { border-bottom: none; }
    .profile-kv-row .k { color: #64748b; flex-shrink: 0; }
    /* ── Clean Form & Proposal Styling ── */
    .lead-profile-page .form-control,
    .lead-profile-page .form-select {
        border-radius: 9px;
        border: 1px solid #cbd5e1;
        font-size: 13px;
        background-color: #fff;
    }
    .lead-profile-page .form-control:focus,
    .lead-profile-page .form-select:focus {
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.12);
    }
    .score-mini-bar {
        height: 5px;
        border-radius: 999px;
        background: #e2e8f0;
        overflow: hidden;
        margin-top: 6px;
    }
    .score-mini-bar > span {
        display: block;
        height: 100%;
        border-radius: 999px;
    }
    .proposal-summary-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        padding: 12px 14px;
    }
    .proposal-total-preview {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        padding: 10px 14px;
        border-radius: 10px;
        background: #eef2ff;
        border: 1px solid #c7d2fe;
        font-size: 13px;
        color: #1e1b4b;
        margin-bottom: 12px;
    }
    .profile-kv-row .v { color: #0f172a; font-weight: 600; text-align: right; word-break: break-word; min-width: 0; }
</style>
@endpush

@section('content')
@php
    $initials = collect(preg_split('/\s+/', trim($lead->business_name)))
        ->filter()->take(2)->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'LD';
    $rating = (float) ($lead->rating ?? 0);
    $fullStars = (int) floor($rating);
    $hasHalf = ($rating - $fullStars) >= 0.4;
    $maps = $googleMaps ?? [];
@endphp

<div class="container-fluid px-0 lead-profile-page">

    {{-- Top Navigation --}}
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <a href="{{ route('admin.leads.index') }}" class="back-link mb-0">
            <i class="fa-solid fa-arrow-left"></i> Back to Leads List
        </a>
        <div class="d-flex align-items-center gap-2">
            <form action="{{ route('admin.leads.destroy', $lead->id) }}" method="POST"
                  data-confirm="Archive this lead?"
                  data-confirm-title="Archive Lead?"
                  data-confirm-type="warning">
                @csrf
                @method('DELETE')
                <input type="hidden" name="delete_mode" value="archive" />
                <button type="submit" class="btn btn-sm btn-outline-warning" style="border-radius: 8px;">
                    <i class="fa-solid fa-box-archive me-1"></i> Archive
                </button>
            </form>
            <form action="{{ route('admin.leads.destroy', $lead->id) }}" method="POST"
                  data-confirm="PERMANENTLY delete this lead and all related records? This cannot be undone!"
                  data-confirm-title="Delete Permanently?"
                  data-confirm-type="danger">
                @csrf
                @method('DELETE')
                <input type="hidden" name="delete_mode" value="permanent" />
                <button type="submit" class="btn btn-sm btn-outline-danger" style="border-radius: 8px;">
                    <i class="fa-solid fa-trash-can me-1"></i> Delete Permanently
                </button>
            </form>
        </div>
    </div>

    {{-- Business Profile Hero Card --}}
    <div class="profile-hero">
        <div class="profile-hero-banner"></div>
        <div class="profile-hero-body">
            <div class="profile-avatar-row">
                <div class="d-flex align-items-end gap-3 flex-wrap">
                    <div class="profile-avatar-badge">{{ $initials }}</div>
                    <div class="pb-1">
                        <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                            <h1 class="h4 mb-0 fw-bold text-dark">{{ $lead->business_name }}</h1>
                            <span class="status-badge {{ $lead->status === 'new' ? 'draft' : ($lead->status === 'won' ? 'published' : 'active') }}">
                                {{ ucfirst(str_replace('_', ' ', $lead->status)) }}
                            </span>
                            @if(!empty($maps['is_in_mobile']))
                                <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1">
                                    <i class="fa-solid fa-mobile-screen-button me-1"></i>IN Mobile Verified
                                </span>
                            @endif
                        </div>
                        <div class="small text-muted">
                            <i class="fa-solid fa-tag me-1"></i>{{ $lead->category ?? 'General Business' }}
                            @if($lead->address)
                                &bull; <i class="fa-solid fa-location-dot me-1 text-danger"></i>{{ Str::limit($lead->address, 65) }}
                            @endif
                        </div>
                    </div>
                </div>

                @if($rating > 0)
                    <div class="profile-rating-pill">
                        <span>
                            @for($i = 1; $i <= 5; $i++)
                                @if($i <= $fullStars)
                                    <i class="fa-solid fa-star text-warning"></i>
                                @elseif($i === $fullStars + 1 && $hasHalf)
                                    <i class="fa-solid fa-star-half-stroke text-warning"></i>
                                @else
                                    <i class="fa-regular fa-star text-warning"></i>
                                @endif
                            @endfor
                        </span>
                        <span>{{ number_format($rating, 1) }}</span>
                        <span class="text-muted fw-semibold">({{ number_format($lead->review_count) }} reviews)</span>
                    </div>
                @endif
            </div>

            {{-- Quick Contact & Map Actions --}}
            <div class="profile-quick-bar">
                @if(!empty($maps['whatsapp_url']))
                    <a href="{{ $maps['whatsapp_url'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-wa" style="border-radius: 9px;">
                        <i class="fa-brands fa-whatsapp me-1"></i> WhatsApp Chat
                    </a>
                @endif
                @if(!empty($maps['tel_href']))
                    <a href="{{ $maps['tel_href'] }}" class="btn btn-sm btn-outline-primary" style="border-radius: 9px;">
                        <i class="fa-solid fa-phone me-1"></i> Call {{ $lead->primary_phone }}
                    </a>
                @endif
                @if($lead->primary_email)
                    <a href="mailto:{{ $lead->primary_email }}" class="btn btn-sm btn-outline-secondary" style="border-radius: 9px;">
                        <i class="fa-solid fa-envelope me-1"></i> Email
                    </a>
                @endif
                @if(!empty($maps['safe_website']))
                    <a href="{{ $maps['safe_website'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-info" style="border-radius: 9px;">
                        <i class="fa-solid fa-globe me-1"></i> Visit Website
                    </a>
                @else
                    <span class="btn btn-sm btn-light border text-danger disabled" style="border-radius: 9px; opacity: 1;">
                        <i class="fa-solid fa-circle-exclamation me-1"></i> No Website (Pitch Opportunity)
                    </span>
                @endif
                @if(!empty($maps['open_url']))
                    <a href="{{ $maps['open_url'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-maps" style="border-radius: 9px;">
                        <i class="fa-solid fa-map-location-dot me-1"></i> Open in Google Maps
                    </a>
                @endif
                <form action="{{ route('admin.leads.analyze', $lead->id) }}" method="POST" class="ms-auto">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-primary" style="background: var(--accent); border-color: var(--accent); border-radius: 9px;">
                        <i class="fa-solid fa-bolt me-1"></i> Run Digital Audit
                    </button>
                </form>
            </div>
            {{-- Warning banner if closed / DNC --}}
            @if($lead->status === 'disqualified')
                <div class="alert alert-danger py-2 px-3 small fw-semibold mb-3 mt-2" style="border-radius: 10px;">
                    <i class="fa-solid fa-ban me-1"></i> DO NOT CONTACT (DNC) — Staff should skip this client. Blocked from future re-sync.
                </div>
            @elseif($lead->status === 'lost')
                <div class="alert alert-warning py-2 px-3 small fw-semibold mb-3 mt-2" style="border-radius: 10px;">
                    <i class="fa-solid fa-circle-xmark me-1"></i> Baat Nahi Bani (Not Interested / Closed) — Moved out of Active Leads queue.
                </div>
            @elseif($lead->status === 'won')
                <div class="alert alert-success py-2 px-3 small fw-semibold mb-3 mt-2" style="border-radius: 10px;">
                    <i class="fa-solid fa-circle-check me-1"></i> Kaam Hua (Won / Closed) — Client already converted.
                </div>
            @endif

            {{-- 1-Click Label / Mark Status Bar --}}
            <div class="d-flex align-items-center flex-wrap gap-2 mt-3 pt-2 border-top">
                <span class="small fw-bold text-muted text-uppercase me-1" style="letter-spacing: 0.04em;"><i class="fa-solid fa-tag me-1"></i>Mark / Label:</span>
                @foreach([
                    'contacted'     => ['label' => 'Baat Hui (Contacted)', 'icon' => 'fa-phone-volume', 'on' => 'btn-info text-white', 'off' => 'btn-outline-info'],
                    'verified'      => ['label' => 'Interested / Verified', 'icon' => 'fa-thumbs-up', 'on' => 'btn-primary', 'off' => 'btn-outline-primary'],
                    'proposal_sent' => ['label' => 'Proposal Sent', 'icon' => 'fa-paper-plane', 'on' => 'btn-secondary', 'off' => 'btn-outline-secondary'],
                    'won'           => ['label' => 'Kaam Hua (Won)', 'icon' => 'fa-circle-check', 'on' => 'btn-success', 'off' => 'btn-outline-success'],
                    'lost'          => ['label' => 'Baat Nahi Bani (Lost)', 'icon' => 'fa-circle-xmark', 'on' => 'btn-warning text-dark', 'off' => 'btn-outline-warning'],
                    'disqualified'  => ['label' => 'Do Not Contact (DNC)', 'icon' => 'fa-ban', 'on' => 'btn-danger', 'off' => 'btn-outline-danger'],
                    'new'           => ['label' => 'Reopen (New)', 'icon' => 'fa-rotate-left', 'on' => 'btn-dark', 'off' => 'btn-outline-secondary'],
                ] as $stCode => $stMeta)
                    <form action="{{ route('admin.leads.status', $lead->id) }}" method="POST" class="d-inline">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="{{ $stCode }}">
                        <button type="submit" class="btn btn-sm {{ $lead->status === $stCode ? $stMeta['on'] : $stMeta['off'] }}" style="border-radius: 8px; font-size: 12px;">
                            <i class="fa-solid {{ $stMeta['icon'] }} me-1"></i>{{ $stMeta['label'] }}
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    </div>

    <div class="row g-4">

        {{-- Left Column: Interactive Google Maps + Profile + Contacts + Socials --}}
        <div class="col-12 col-lg-5">

            {{-- Safe Google Maps Preview Card --}}
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <h3><i class="fa-solid fa-map-location-dot me-2 text-danger"></i>Google Maps Location</h3>
                    @if(!empty($maps['is_trusted_src']))
                        <span class="badge bg-success-subtle text-success small">
                            <i class="fa-solid fa-shield-check me-1"></i>Verified Link
                        </span>
                    @endif
                </div>
                @if(!empty($maps['embed_url']))
                    <iframe
                        class="maps-embed-frame"
                        src="{{ $maps['embed_url'] }}"
                        loading="lazy"
                        allowfullscreen
                        referrerpolicy="no-referrer-when-downgrade"
                        sandbox="allow-scripts allow-same-origin allow-popups"
                        title="Google Maps location for {{ $lead->business_name }}">
                    </iframe>
                    <div class="maps-actions-strip">
                        @if(!empty($maps['open_url']))
                            <a href="{{ $maps['open_url'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-danger" style="border-radius: 8px;">
                                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Maps
                            </a>
                        @endif
                        @if(!empty($maps['directions_url']))
                            <a href="{{ $maps['directions_url'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary" style="border-radius: 8px;">
                                <i class="fa-solid fa-route me-1"></i> Directions
                            </a>
                        @endif
                        @if(!empty($maps['reviews_url']))
                            <a href="{{ $maps['reviews_url'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-warning" style="border-radius: 8px;">
                                <i class="fa-solid fa-star me-1"></i> Reviews
                            </a>
                        @endif
                        @if(!empty($maps['open_url']))
                            <button type="button" class="btn btn-sm btn-light border copy-btn" data-copy="{{ $maps['open_url'] }}" style="border-radius: 8px;">
                                <i class="fa-regular fa-copy me-1"></i> Copy Link
                            </button>
                        @endif
                        @if(!empty($maps['coord_str']))
                            <button type="button" class="btn btn-sm btn-light border copy-btn" data-copy="{{ $maps['coord_str'] }}" style="border-radius: 8px;">
                                <i class="fa-solid fa-crosshairs me-1"></i> {{ $maps['coord_str'] }}
                            </button>
                        @endif
                    </div>
                @else
                    <div class="p-4 text-center text-muted small">
                        <i class="fa-solid fa-map-pin fa-2x mb-2 opacity-50"></i>
                        <div>No coordinates or address saved for this business yet.</div>
                    </div>
                @endif
            </div>

            {{-- Core Business Profile Card --}}
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <h3><i class="fa-solid fa-building me-2 text-primary"></i>Business Details</h3>
                    <span class="badge bg-light text-secondary small">{{ $lead->provenance_source ?? 'extension_assisted' }}</span>
                </div>
                <div class="admin-card-body p-3">
                    <div class="profile-kv-row">
                        <span class="k">Website</span>
                        <span class="v">
                            @if(!empty($maps['safe_website']))
                                <a href="{{ $maps['safe_website'] }}" target="_blank" rel="noopener noreferrer" class="text-primary text-decoration-none">
                                    {{ Str::limit($lead->normalized_domain ?: $maps['safe_website'], 32) }}
                                    <i class="fa-solid fa-arrow-up-right-from-square ms-1 small"></i>
                                </a>
                            @else
                                <span class="badge bg-danger-subtle text-danger">None (Opportunity)</span>
                            @endif
                        </span>
                    </div>
                    <div class="profile-kv-row">
                        <span class="k">Primary Phone</span>
                        <span class="v">
                            @if($lead->primary_phone)
                                {{ $lead->primary_phone }}
                                <button type="button" class="profile-copy-btn copy-btn" data-copy="{{ $lead->primary_phone }}" title="Copy phone">
                                    <i class="fa-regular fa-copy"></i>
                                </button>
                            @else
                                <span class="text-muted fw-normal">N/A</span>
                            @endif
                        </span>
                    </div>
                    <div class="profile-kv-row">
                        <span class="k">Primary Email</span>
                        <span class="v">
                            @if($lead->primary_email)
                                <a href="mailto:{{ $lead->primary_email }}" class="text-decoration-none">{{ $lead->primary_email }}</a>
                                <button type="button" class="profile-copy-btn copy-btn" data-copy="{{ $lead->primary_email }}" title="Copy email">
                                    <i class="fa-regular fa-copy"></i>
                                </button>
                            @else
                                <span class="text-muted fw-normal">N/A</span>
                            @endif
                        </span>
                    </div>
                    <div class="profile-kv-row">
                        <span class="k">Address</span>
                        <span class="v fw-normal">{{ $lead->address ?? 'Not recorded' }}</span>
                    </div>
                    <div class="profile-kv-row">
                        <span class="k">Google Place ID</span>
                        <span class="v font-monospace small text-muted fw-normal">
                            {{ Str::limit($lead->google_place_id ?? 'N/A', 26) }}
                            @if($lead->google_place_id)
                                <button type="button" class="profile-copy-btn copy-btn" data-copy="{{ $lead->google_place_id }}" title="Copy Place ID">
                                    <i class="fa-regular fa-copy"></i>
                                </button>
                            @endif
                        </span>
                    </div>
                    @if($lead->google_cid)
                    <div class="profile-kv-row">
                        <span class="k">Google CID</span>
                        <span class="v font-monospace small text-muted fw-normal">{{ $lead->google_cid }}</span>
                    </div>
                    @endif
                    <div class="profile-kv-row">
                        <span class="k">Captured</span>
                        <span class="v fw-normal text-muted">{{ $lead->created_at->format('M d, Y h:i A') }}</span>
                    </div>
                </div>
            </div>

            {{-- Verified Contacts --}}
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <h3><i class="fa-solid fa-address-book me-2 text-primary"></i>Verified Contacts</h3>
                    <span class="badge bg-secondary-subtle text-secondary">{{ $lead->contacts->count() }} records</span>
                </div>
                <div class="admin-card-body p-3">
                    @forelse($lead->contacts as $contact)
                    <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="badge bg-light border text-dark text-uppercase">{{ $contact->type }}</span>
                            <span class="fw-semibold small text-truncate">{{ $contact->value }}</span>
                        </div>
                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                            @if($contact->is_offline_valid)
                                <span class="badge bg-success-subtle text-success small" title="Syntax format verified">
                                    <i class="fa-solid fa-check me-1"></i>OK
                                </span>
                            @endif
                            <button type="button" class="profile-copy-btn copy-btn" data-copy="{{ $contact->value }}" title="Copy">
                                <i class="fa-regular fa-copy"></i>
                            </button>
                        </div>
                    </div>
                    @empty
                    <div class="text-center text-muted py-3 small">No extra contact records verified.</div>
                    @endforelse
                </div>
            </div>

            {{-- Connected Social Profiles --}}
            <div class="admin-card">
                <div class="admin-card-header">
                    <h3><i class="fa-solid fa-share-nodes me-2 text-primary"></i>Social Presence</h3>
                </div>
                <div class="admin-card-body p-3">
                    @forelse($lead->socialProfiles as $sp)
                        @php $safeSocial = preg_match('/^https?:\/\//i', $sp->profile_url ?? '') ? $sp->profile_url : null; @endphp
                        @if($safeSocial)
                        <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <span class="badge bg-light border text-dark text-capitalize">{{ $sp->platform }}</span>
                                <a href="{{ $safeSocial }}" target="_blank" rel="noopener noreferrer" class="small text-primary text-decoration-none text-truncate">
                                    {{ Str::limit($safeSocial, 38) }}
                                </a>
                            </div>
                        </div>
                        @endif
                    @empty
                    <div class="text-center text-muted py-3 small">No connected social profiles detected.</div>
                    @endforelse
                </div>
            </div>

        </div>

        {{-- Right Column: Opportunity Analysis & Proposal Generation --}}
        <div class="col-12 col-lg-7">

            {{-- Digital Opportunity Scorecard --}}
            @php $analysis = $lead->latestAnalysis; @endphp
            <div class="admin-card mb-4">
                <div class="admin-card-header flex-wrap gap-2">
                    <h3><i class="fa-solid fa-gauge-high me-2 text-primary"></i>Digital Opportunity Scorecard</h3>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        @if($analysis)
                            <span class="badge bg-primary px-3 py-2">Score: {{ $analysis->overall_score }}/100</span>
                            <a href="{{ route('admin.leads.audit.pdf', $lead->id) }}" target="_blank" rel="noopener"
                               class="btn btn-sm btn-outline-secondary" style="border-radius: 8px;" title="Preview Audit PDF">
                                <i class="fa-solid fa-eye me-1"></i> Preview PDF
                            </a>
                            <a href="{{ route('admin.leads.audit.pdf', ['id' => $lead->id, 'download' => 1]) }}"
                               class="btn btn-sm btn-outline-danger" style="border-radius: 8px;" title="Download Audit PDF">
                                <i class="fa-solid fa-file-pdf me-1"></i> Download PDF
                            </a>
                            <form action="{{ route('admin.leads.audit.save', $lead->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-success" style="border-radius: 8px;" title="Save PDF copy to server">
                                    <i class="fa-solid fa-floppy-disk me-1"></i> Save PDF
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
                <div class="admin-card-body p-4">
                    @if($analysis)
                        <div class="row g-3 mb-4">
                            <div class="col-6 col-md-3 text-center p-3 rounded bg-light border">
                                <div class="text-muted small fw-semibold mb-1">Web Need</div>
                                <div class="h5 mb-0 fw-bold text-danger">{{ (int) $analysis->web_score }}%</div>
                                <div class="score-mini-bar"><span style="width: {{ min(100, (int) $analysis->web_score) }}%; background:#ef4444;"></span></div>
                            </div>
                            <div class="col-6 col-md-3 text-center p-3 rounded bg-light border">
                                <div class="text-muted small fw-semibold mb-1">Mobile App Fit</div>
                                <div class="h5 mb-0 fw-bold text-primary">{{ (int) $analysis->mobile_score }}%</div>
                                <div class="score-mini-bar"><span style="width: {{ min(100, (int) $analysis->mobile_score) }}%; background:#4f46e5;"></span></div>
                            </div>
                            <div class="col-6 col-md-3 text-center p-3 rounded bg-light border">
                                <div class="text-muted small fw-semibold mb-1">SEO Need</div>
                                <div class="h5 mb-0 fw-bold text-warning-emphasis">{{ (int) $analysis->seo_score }}%</div>
                                <div class="score-mini-bar"><span style="width: {{ min(100, (int) $analysis->seo_score) }}%; background:#f59e0b;"></span></div>
                            </div>
                            <div class="col-6 col-md-3 text-center p-3 rounded bg-light border">
                                <div class="text-muted small fw-semibold mb-1">Brand Need</div>
                                <div class="h5 mb-0 fw-bold text-info">{{ (int) $analysis->reputation_score }}%</div>
                                <div class="score-mini-bar"><span style="width: {{ min(100, (int) $analysis->reputation_score) }}%; background:#06b6d4;"></span></div>
                            </div>
                        </div>

                        @if($analysis->executive_summary)
                        <div class="alert alert-light border small text-dark mb-4">
                            <strong><i class="fa-solid fa-lightbulb text-warning me-1"></i>Assessment:</strong>
                            {{ $analysis->executive_summary }}
                        </div>
                        @endif

                        <h6 class="fw-bold text-dark small text-uppercase mb-2">Identified Deficiencies</h6>
                        <div class="mb-4">
                            @forelse($analysis->identified_gaps ?? [] as $gap)
                            <div class="p-2 border rounded mb-2 small d-flex align-items-start gap-2 bg-white">
                                <span class="badge bg-{{ $gap['severity'] === 'critical' ? 'danger' : ($gap['severity'] === 'high' ? 'warning' : 'info') }} mt-1">
                                    {{ ucfirst($gap['severity']) }}
                                </span>
                                <div>
                                    <strong class="text-dark">{{ $gap['title'] ?? $gap['code'] }}</strong>
                                    <div class="text-muted">{{ $gap['description'] }}</div>
                                </div>
                            </div>
                            @empty
                            <p class="text-muted small">No critical deficits detected.</p>
                            @endforelse
                        </div>

                        <h6 class="fw-bold text-dark small text-uppercase mb-2">Recommended Catalog Services</h6>
                        <div>
                            @forelse($analysis->recommended_services ?? [] as $rec)
                            <div class="p-3 border rounded mb-2 bg-light d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div>
                                    <div class="fw-bold text-dark">{{ $rec['service_title'] }} &bull; <span class="text-muted">{{ $rec['plan_name'] }}</span></div>
                                    <div class="small text-muted">{{ $rec['rationale'] }}</div>
                                </div>
                                <div class="text-end">
                                    @php
                                        $rawPrice = $rec['standard_price'] ?? 0;
                                        $numericPrice = null;
                                        if (is_int($rawPrice) || is_float($rawPrice)) {
                                            $numericPrice = (float) $rawPrice;
                                        } elseif (is_string($rawPrice)) {
                                            $noComma = str_replace(',', '', trim($rawPrice));
                                            if (preg_match('/\d+(?:\.\d+)?/', $noComma, $pm)) {
                                                $numericPrice = (float) $pm[0];
                                            }
                                        }
                                    @endphp
                                    <div class="fw-bold text-primary">
                                        @if($numericPrice !== null)
                                            ₹{{ number_format($numericPrice) }}
                                        @else
                                            {{ $rawPrice ?: 'Custom' }}
                                        @endif
                                    </div>
                                    <span class="badge bg-success-subtle text-success small">DB Verified</span>
                                </div>
                            </div>
                            @empty
                            <p class="text-muted small">No specific catalog service recommended yet.</p>
                            @endforelse
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fa-solid fa-chart-line fa-3x text-muted opacity-50 mb-3"></i>
                            <h6>Audit Pending</h6>
                            <p class="text-muted small mb-3">Click "Run Digital Audit" to evaluate this business's digital gaps and recommend catalog services.</p>
                        </div>
                    @endif

                    {{-- Saved Audit PDF Copies --}}
                    @if(!empty($savedAudits))
                        <div class="border-top mt-4 pt-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <h6 class="fw-bold text-dark small text-uppercase mb-0">
                                    <i class="fa-solid fa-folder-open text-primary me-1"></i>Saved Audit PDFs
                                </h6>
                                <span class="badge bg-light text-secondary border">{{ count($savedAudits) }} saved</span>
                            </div>
                            <div class="d-flex flex-column gap-2">
                                @foreach($savedAudits as $sf)
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 p-2 rounded border bg-light small">
                                        <div class="min-w-0">
                                            <div class="fw-semibold text-dark text-truncate" title="{{ $sf['name'] }}">
                                                <i class="fa-solid fa-file-pdf text-danger me-1"></i>{{ $sf['name'] }}
                                            </div>
                                            <div class="text-muted" style="font-size: 11px;">
                                                {{ $sf['size_kb'] }} KB &bull; {{ \Carbon\Carbon::createFromTimestamp($sf['updated_at'])->format('M d, Y h:i A') }}
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                            <a href="{{ route('admin.leads.audit.file.download', [$lead->id, $sf['name']]) }}"
                                               target="_blank" rel="noopener" class="btn btn-sm btn-light border py-1 px-2" style="border-radius: 7px;" title="View PDF">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                            <a href="{{ route('admin.leads.audit.file.download', [$lead->id, $sf['name'], 'download' => 1]) }}"
                                               class="btn btn-sm btn-outline-primary py-1 px-2" style="border-radius: 7px;" title="Download PDF">
                                                <i class="fa-solid fa-download"></i>
                                            </a>
                                            <form action="{{ route('admin.leads.audit.file.destroy', [$lead->id, $sf['name']]) }}" method="POST"
                                                  data-confirm="Delete this saved PDF copy?"
                                                  data-confirm-title="Delete PDF?"
                                                  data-confirm-type="danger">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" style="border-radius: 7px;" title="Delete PDF">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Call Follow-Ups & Reminders --}}
            <div class="admin-card mb-4">
                <div class="admin-card-header flex-wrap gap-2">
                    <h3><i class="fa-solid fa-phone-volume me-2 text-success"></i>Call Follow-Ups &amp; Reminders</h3>
                    <div class="d-flex align-items-center gap-2">
                        <a href="{{ route('admin.call-schedules.index') }}" class="btn btn-sm btn-outline-secondary" style="border-radius: 8px;">
                            All Reminders
                        </a>
                    </div>
                </div>
                <div class="admin-card-body p-4">
                    @if(empty($hasCallSchedulesTable))
                        <div class="alert alert-warning small mb-0">
                            Run <code>php artisan migrate</code> to enable customer call schedules &amp; reminders.
                        </div>
                    @else
                        {{-- Quick Schedule Call Form --}}
                        <form action="{{ route('admin.call-schedules.store') }}" method="POST" class="p-3 rounded-3 border bg-light mb-3">
                            @csrf
                            <input type="hidden" name="lead_id" value="{{ $lead->id }}">
                            <div class="small fw-bold text-dark text-uppercase mb-2">
                                <i class="fa-solid fa-calendar-plus text-primary me-1"></i>Schedule Customer Free Time
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6 col-md-3">
                                    <label class="form-label small text-muted mb-1">Date</label>
                                    <input type="date" name="scheduled_date" class="form-control form-control-sm" value="{{ today()->format('Y-m-d') }}" required>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small text-muted mb-1">Time</label>
                                    <input type="time" name="scheduled_time" class="form-control form-control-sm" value="{{ now()->addHour()->format('H:00') }}" required>
                                </div>
                                <div class="col-4 col-md-2">
                                    <label class="form-label small text-muted mb-1">Remind</label>
                                    <select name="remind_before_minutes" class="form-select form-select-sm">
                                        <option value="5">5m</option>
                                        <option value="10">10m</option>
                                        <option value="15" selected>15m</option>
                                        <option value="30">30m</option>
                                        <option value="60">1h</option>
                                    </select>
                                </div>
                                <div class="col-4 col-md-2">
                                    <label class="form-label small text-muted mb-1">Priority</label>
                                    <select name="priority" class="form-select form-select-sm">
                                        <option value="low">Low</option>
                                        <option value="normal" selected>Normal</option>
                                        <option value="high">High</option>
                                        <option value="urgent">Urgent</option>
                                    </select>
                                </div>
                                <div class="col-4 col-md-2">
                                    <label class="form-label small text-muted mb-1">Type</label>
                                    <select name="call_type" class="form-select form-select-sm">
                                        <option value="phone" selected>Phone</option>
                                        <option value="whatsapp">WhatsApp</option>
                                        <option value="video">Video</option>
                                        <option value="follow_up">Follow-Up</option>
                                    </select>
                                </div>
                            </div>
                            <div class="d-flex gap-2 flex-wrap">
                                <input type="text" name="notes" class="form-control form-control-sm flex-grow-1" placeholder="Customer note (e.g., Free after 4 PM, send website pricing)...">
                                <button type="submit" class="btn btn-sm btn-success px-3" style="border-radius: 8px;">
                                    <i class="fa-solid fa-bell me-1"></i> Save Reminder
                                </button>
                            </div>
                        </form>

                        {{-- Existing Call Schedules for this Lead --}}
                        @forelse($lead->callSchedules as $sched)
                            <div class="border rounded-3 p-3 mb-2 {{ $sched->is_overdue ? 'border-danger bg-danger-subtle bg-opacity-10' : ($sched->status === 'completed' ? 'bg-light opacity-75' : 'bg-white') }}">
                                <div class="d-flex align-items-start justify-content-between flex-wrap gap-2">
                                    <div>
                                        <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                            <strong class="text-dark">
                                                <i class="fa-regular fa-clock me-1 text-primary"></i>{{ $sched->scheduled_at->format('M d, Y h:i A') }}
                                            </strong>
                                            @if($sched->status === 'pending' && $sched->is_overdue)
                                                <span class="badge bg-danger">Overdue</span>
                                            @else
                                                <span class="badge {{ $sched->status === 'completed' ? 'bg-success' : ($sched->status === 'missed' ? 'bg-danger' : 'bg-primary') }} text-capitalize">{{ $sched->status }}</span>
                                            @endif
                                            <span class="badge bg-light border text-dark text-capitalize">{{ $sched->priority }}</span>
                                            <span class="badge bg-light border text-secondary text-capitalize">{{ str_replace('_', ' ', $sched->call_type) }}</span>
                                        </div>
                                        @if($sched->notes)
                                            <div class="small text-muted">{{ $sched->notes }}</div>
                                        @endif
                                        @if($sched->outcome)
                                            <div class="small text-success mt-1"><strong>Outcome:</strong> {{ $sched->outcome }}</div>
                                        @endif
                                    </div>
                                    <div class="d-flex align-items-center gap-1">
                                        @if($sched->status !== 'completed')
                                            <form action="{{ route('admin.call-schedules.status', $sched->id) }}" method="POST" class="d-inline">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="completed">
                                                <button type="submit" class="btn btn-sm btn-outline-success py-1 px-2" style="border-radius: 7px;" title="Mark Done">
                                                    <i class="fa-solid fa-check"></i>
                                                </button>
                                            </form>
                                        @endif
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" style="border-radius: 7px;"
                                                onclick="document.getElementById('editSched-{{ $sched->id }}').classList.toggle('d-none')" title="Edit / Reschedule">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                        <form action="{{ route('admin.call-schedules.destroy', $sched->id) }}" method="POST" class="d-inline"
                                              data-confirm="Delete this call schedule?"
                                              data-confirm-title="Delete Call Reminder?"
                                              data-confirm-type="danger">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" style="border-radius: 7px;" title="Delete">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                {{-- Inline Edit / Reschedule Form --}}
                                <form id="editSched-{{ $sched->id }}" action="{{ route('admin.call-schedules.update', $sched->id) }}" method="POST" class="d-none border-top mt-2 pt-2">
                                    @csrf @method('PUT')
                                    <div class="row g-2 mb-2">
                                        <div class="col-6 col-md-3">
                                            <input type="date" name="scheduled_date" class="form-control form-control-sm" value="{{ $sched->scheduled_date?->format('Y-m-d') }}" required>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <input type="time" name="scheduled_time" class="form-control form-control-sm" value="{{ \Carbon\Carbon::parse($sched->scheduled_time)->format('H:i') }}" required>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <select name="status" class="form-select form-select-sm">
                                                @foreach(['pending', 'completed', 'missed', 'rescheduled', 'cancelled'] as $stOpt)
                                                    <option value="{{ $stOpt }}" {{ $sched->status === $stOpt ? 'selected' : '' }}>{{ ucfirst($stOpt) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <select name="priority" class="form-select form-select-sm">
                                                @foreach(['low', 'normal', 'high', 'urgent'] as $prOpt)
                                                    <option value="{{ $prOpt }}" {{ $sched->priority === $prOpt ? 'selected' : '' }}>{{ ucfirst($prOpt) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-12 col-md-5">
                                            <input type="text" name="notes" class="form-control form-control-sm" value="{{ $sched->notes }}" placeholder="Notes...">
                                        </div>
                                        <div class="col-12 col-md-5">
                                            <input type="text" name="outcome" class="form-control form-control-sm" value="{{ $sched->outcome }}" placeholder="Call outcome...">
                                        </div>
                                        <div class="col-12 col-md-2">
                                            <button type="submit" class="btn btn-sm btn-primary w-100" style="background: var(--accent); border-color: var(--accent); border-radius: 7px;">Save</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        @empty
                            <div class="text-center text-muted small py-2">No follow-up calls scheduled for this customer yet.</div>
                        @endforelse
                    @endif
                </div>
            </div>

            {{-- Proposals & Human Approval Gate --}}
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <h3><i class="fa-solid fa-file-invoice-dollar me-2 text-primary"></i>Client Proposals &amp; Quotations</h3>
                    <span class="badge bg-secondary-subtle text-secondary">{{ $lead->proposals->count() }} drafts</span>
                </div>
                <div class="admin-card-body p-4">
                    @if($errors->any())
                        <div class="alert alert-danger small py-2 mb-3">
                            <strong>Please fix the following:</strong>
                            <ul class="mb-0 mt-1 ps-3">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @forelse($lead->proposals as $proposal)
                    @php
                        $curSymbol = strtoupper($proposal->currency ?? 'INR') === 'USD' ? '$' : '₹';
                    @endphp
                    <div class="border rounded-3 p-3 mb-3 bg-white shadow-sm">
                        <div class="d-flex align-items-start justify-content-between flex-wrap gap-2 mb-2">
                            <div class="min-w-0">
                                <strong class="text-dark">{{ $proposal->proposal_number }}</strong>
                                <div class="small text-muted">{{ $proposal->title }}</div>
                            </div>
                            <div class="flex-shrink-0">
                                @if($proposal->status === 'approved')
                                    <span class="badge bg-success"><i class="fa-solid fa-check-double me-1"></i>Approved</span>
                                @else
                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Draft (Pending Approval)</span>
                                @endif
                            </div>
                        </div>

                        <div class="small proposal-summary-box mb-2">
                            @foreach($proposal->items as $pItem)
                            <div class="d-flex justify-content-between gap-2 py-1">
                                <span>{{ $pItem->item_title }} <span class="text-muted">(Qty: {{ (int) $pItem->quantity }})</span></span>
                                <span class="fw-semibold flex-shrink-0">{{ $curSymbol }}{{ number_format((float) $pItem->line_total, 2) }}</span>
                            </div>
                            @endforeach
                            @if((float) $proposal->discount_amount > 0)
                            <div class="d-flex justify-content-between py-1 text-success">
                                <span>Discount</span>
                                <span>-{{ $curSymbol }}{{ number_format((float) $proposal->discount_amount, 2) }}</span>
                            </div>
                            @endif
                            @if((float) $proposal->tax_amount > 0)
                            <div class="d-flex justify-content-between py-1 text-muted">
                                <span>Tax / GST</span>
                                <span>+{{ $curSymbol }}{{ number_format((float) $proposal->tax_amount, 2) }}</span>
                            </div>
                            @endif
                            <div class="d-flex justify-content-between border-top mt-1 pt-2 fw-bold text-dark">
                                <span>Total Amount</span>
                                <span>{{ $curSymbol }}{{ number_format((float) $proposal->total_amount, 2) }}</span>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-2 pt-2 border-top">
                            <span class="small text-muted">
                                @if($proposal->approved_at)
                                    Approved by {{ $proposal->approver?->name ?? 'Admin' }} on {{ $proposal->approved_at->format('M d, Y') }}
                                @else
                                    <span class="text-warning-emphasis"><i class="fa-solid fa-shield-halved me-1"></i>Requires human sign-off</span>
                                @endif
                                @if($proposal->valid_until)
                                    &bull; Valid until {{ $proposal->valid_until->format('M d, Y') }}
                                @endif
                            </span>

                            <div class="d-flex gap-2">
                                @if(!$proposal->approved_at)
                                <form action="{{ route('admin.leads.proposals.approve', [$lead->id, $proposal->id]) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success" style="border-radius: 8px;">
                                        <i class="fa-solid fa-check me-1"></i> Approve Proposal
                                    </button>
                                </form>
                                @else
                                <span class="badge bg-light text-secondary border small">
                                    Token: {{ Str::limit($proposal->public_view_token, 16) }}
                                </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="text-center text-muted py-3 small mb-3 bg-light rounded-3 border">No proposal created for this prospect yet.</div>
                    @endforelse

                    <div class="border-top pt-3 mt-2">
                        <h6 class="fw-bold text-dark small text-uppercase mb-3"><i class="fa-solid fa-plus-circle me-1 text-primary"></i>Draft New Quotation</h6>

                        @if($services->isEmpty())
                            <div class="alert alert-warning small mb-0">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i>
                                Add at least one active service in <strong>Services</strong> before creating a proposal draft.
                            </div>
                        @else
                        <form action="{{ route('admin.leads.proposals.store', $lead->id) }}" method="POST" id="proposalDraftForm">
                            @csrf
                            <div class="row g-2 mb-2">
                                <div class="col-12 col-md-8">
                                    <label class="form-label small fw-semibold text-muted mb-1">Proposal Title</label>
                                    <input type="text" name="title" class="form-control form-control-sm"
                                           value="{{ old('title', 'Digital Modernization Package — ' . $lead->business_name) }}" required>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label small fw-semibold text-muted mb-1">Currency</label>
                                    <select name="currency" id="proposalCurrency" class="form-select form-select-sm">
                                        <option value="INR" {{ old('currency', 'INR') === 'INR' ? 'selected' : '' }}>INR (₹)</option>
                                        <option value="USD" {{ old('currency') === 'USD' ? 'selected' : '' }}>USD ($)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row g-2 mb-2">
                                <div class="col-12 col-md-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">Select Catalog Service</label>
                                    <select name="service_id" class="form-select form-select-sm" required>
                                        @foreach($services as $s)
                                            <option value="{{ $s->id }}" {{ (string) old('service_id') === (string) $s->id ? 'selected' : '' }}>{{ $s->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small fw-semibold text-muted mb-1">Tier / Plan</label>
                                    <select name="plan_id" id="proposalPlanSelect" class="form-select form-select-sm">
                                        <option value="" data-price="">None / Custom</option>
                                        @foreach($plans as $p)
                                            @php
                                                $pNoComma = str_replace(',', '', trim((string) ($p->price ?? '')));
                                                $pNumeric = preg_match('/\d+(?:\.\d+)?/', $pNoComma, $pm) ? (float) $pm[0] : 0;
                                            @endphp
                                            <option value="{{ $p->id }}" data-price="{{ $pNumeric > 0 ? $pNumeric : '' }}" {{ (string) old('plan_id') === (string) $p->id ? 'selected' : '' }}>
                                                {{ $p->name }}{{ $pNumeric > 0 ? ' (₹' . number_format($pNumeric) . ')' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small fw-semibold text-muted mb-1" id="unitPriceLabel">Price (₹)</label>
                                    <input type="number" step="0.01" name="unit_price" id="proposalUnitPrice" class="form-control form-control-sm"
                                           value="{{ old('unit_price', 15000) }}" min="0" required>
                                </div>
                            </div>

                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold text-muted mb-1" id="discountLabel">Discount (₹)</label>
                                    <input type="number" step="0.01" name="discount_amount" id="proposalDiscount" class="form-control form-control-sm"
                                           value="{{ old('discount_amount', 0) }}" min="0">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold text-muted mb-1" id="taxLabel">Tax / GST (₹)</label>
                                    <input type="number" step="0.01" name="tax_amount" id="proposalTax" class="form-control form-control-sm"
                                           value="{{ old('tax_amount', 0) }}" min="0">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-muted mb-1">Terms &amp; Conditions (Optional)</label>
                                <textarea name="terms" rows="2" class="form-control form-control-sm"
                                          placeholder="Leave blank for default 50% advance milestone terms...">{{ old('terms') }}</textarea>
                            </div>

                            <div class="proposal-total-preview">
                                <span class="fw-semibold">Estimated Grand Total</span>
                                <span class="fw-bold fs-6" id="proposalGrandTotal">₹15,000.00</span>
                            </div>

                            <button type="submit" id="proposalSubmitBtn" class="btn btn-sm btn-primary w-100 py-2" style="background: var(--accent); border-color: var(--accent); border-radius: 9px;">
                                <i class="fa-solid fa-file-pen me-1"></i> Generate Draft Proposal
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.copy-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const text = btn.getAttribute('data-copy');
            if (!text || !navigator.clipboard) return;
            navigator.clipboard.writeText(text).then(function () {
                const icon = btn.querySelector('i');
                if (!icon) return;
                const prev = icon.className;
                icon.className = 'fa-solid fa-check text-success';
                setTimeout(function () { icon.className = prev; }, 1500);
            });
        });
    });

    // Live Proposal Draft Calculator & Plan Price Auto-Fill
    (function () {
        const curEl = document.getElementById('proposalCurrency');
        const planEl = document.getElementById('proposalPlanSelect');
        const priceEl = document.getElementById('proposalUnitPrice');
        const discEl = document.getElementById('proposalDiscount');
        const taxEl = document.getElementById('proposalTax');
        const totalEl = document.getElementById('proposalGrandTotal');
        const priceLbl = document.getElementById('unitPriceLabel');
        const discLbl = document.getElementById('discountLabel');
        const taxLbl = document.getElementById('taxLabel');
        const formEl = document.getElementById('proposalDraftForm');
        const submitBtn = document.getElementById('proposalSubmitBtn');

        if (!totalEl || !priceEl) return;

        function updateTotal() {
            const sym = curEl && curEl.value === 'USD' ? '$' : '₹';
            if (priceLbl) priceLbl.textContent = 'Price (' + sym + ')';
            if (discLbl) discLbl.textContent = 'Discount (' + sym + ')';
            if (taxLbl) taxLbl.textContent = 'Tax / GST (' + sym + ')';

            const price = Math.max(0, parseFloat(priceEl.value) || 0);
            const disc = Math.max(0, parseFloat(discEl?.value) || 0);
            const tax = Math.max(0, parseFloat(taxEl?.value) || 0);
            const grand = Math.max(0, price - disc + tax);
            totalEl.textContent = sym + grand.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        planEl?.addEventListener('change', function () {
            const opt = planEl.options[planEl.selectedIndex];
            const planPrice = opt?.getAttribute('data-price');
            if (planPrice && parseFloat(planPrice) > 0) {
                priceEl.value = planPrice;
            }
            updateTotal();
        });

        [curEl, priceEl, discEl, taxEl].forEach(function (el) {
            el?.addEventListener('input', updateTotal);
            el?.addEventListener('change', updateTotal);
        });

        formEl?.addEventListener('submit', function () {
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Generating Draft...';
            }
        });

        updateTotal();
    })();
</script>
@endpush
