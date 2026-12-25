@extends('layouts.admin')

@section('title', 'Call Reminders & Follow-Up Schedule')

@push('styles')
<style>
    .calls-page .btn {
        text-transform: none !important;
        letter-spacing: 0 !important;
        font-weight: 600;
        box-shadow: none;
    }
    .calls-kpi-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }
    @media (max-width: 1199px) {
        .calls-kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @media (max-width: 640px) {
        .calls-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    .calls-kpi-card {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 14px 16px;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        text-decoration: none;
        color: #0f172a;
        transition: all 0.16s ease;
    }
    .calls-kpi-card:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(15,23,42,0.08); color: #0f172a; }
    .calls-kpi-card.active { border-color: var(--c-color); box-shadow: 0 0 0 2px rgba(99,102,241,0.14); }
    .calls-kpi-icon {
        width: 40px; height: 40px; border-radius: 11px;
        display: flex; align-items: center; justify-content: center;
        background: var(--c-bg); color: var(--c-color); font-size: 16px; flex-shrink: 0;
    }
    .calls-kpi-label { font-size: 11px; font-weight: 600; color: #64748b; text-transform: uppercase; }
    .calls-kpi-val { font-size: 22px; font-weight: 800; line-height: 1.15; }

    .call-filter-pills { display: flex; flex-wrap: wrap; gap: 8px; }
    .call-pill {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 6px 13px; border-radius: 999px;
        border: 1px solid #e2e8f0; background: #f8fafc;
        color: #475569; font-size: 12.5px; font-weight: 600; text-decoration: none;
    }
    .call-pill:hover { background: #eef2ff; color: #4338ca; border-color: #818cf8; }
    .call-pill.active { background: #4f46e5; border-color: #4f46e5; color: #fff; }

    .call-date-group-header {
        display: flex; align-items: center; justify-content: space-between;
        padding: 9px 14px; border-radius: 10px;
        background: #eef2ff; color: #312e81;
        font-size: 13px; font-weight: 700; margin: 16px 0 10px;
    }
    .call-date-group-header.is-today { background: #ecfdf5; color: #065f46; }
    .call-date-group-header.is-past { background: #fef2f2; color: #991b1b; }

    .call-row-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #6366f1;
        border-radius: 13px;
        padding: 14px 16px;
        margin-bottom: 10px;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
    }
    .call-row-card.is-overdue { border-left-color: #dc2626; background: #fffafa; }
    .call-row-card.is-completed { border-left-color: #10b981; opacity: 0.85; }
    .call-row-card.is-high { border-left-color: #f59e0b; }
    .call-time-box {
        min-width: 96px;
        padding: 8px 10px;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        text-align: center;
        flex-shrink: 0;
    }
    .call-time-val { font-size: 14px; font-weight: 800; color: #0f172a; line-height: 1.2; }
    .call-time-sub { font-size: 10.5px; color: #64748b; margin-top: 2px; font-weight: 600; }

    .call-modal-backdrop {
        position: fixed; inset: 0; z-index: 2100;
        background: rgba(15, 23, 42, 0.55);
        backdrop-filter: blur(4px);
        display: none; align-items: center; justify-content: center; padding: 16px;
    }
    .call-modal-backdrop.open { display: flex; }
    .call-modal-box {
        width: 100%; max-width: 540px;
        background: #fff; border-radius: 16px;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.25);
        overflow: hidden;
    }
    .call-modal-head {
        display: flex; align-items: center; justify-content: space-between;
        padding: 15px 20px; border-bottom: 1px solid #e2e8f0; background: #f8fafc;
    }
    .call-modal-body { padding: 18px 20px; }
</style>
@endpush

@section('content')
<div class="container-fluid px-0 calls-page">

    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-3">
        <div>
            <h1 class="h4 mb-1 text-dark fw-bold">⏰ Customer Call Schedules &amp; Reminders</h1>
            <p class="text-muted small mb-0">Multiple customer calls per day — grouped chronologically with live in-panel reminders.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('admin.leads.index') }}" class="btn btn-sm btn-outline-secondary" style="border-radius: 8px;">
                <i class="fa-solid fa-crosshairs me-1"></i> Leads List
            </a>
            @if($tableReady)
                <button type="button" id="openAddCallModal" class="btn btn-sm btn-primary" style="background: var(--accent); border-color: var(--accent); border-radius: 8px;">
                    <i class="fa-solid fa-plus me-1"></i> Schedule New Call
                </button>
            @endif
        </div>
    </div>

    @if(!$tableReady)
        <div class="alert alert-warning border">
            <strong><i class="fa-solid fa-database me-1"></i>Migration Required:</strong>
            Run <code>php artisan migrate</code> on your server to create the <code>lead_call_schedules</code> table and activate call reminders.
        </div>
    @else

    {{-- Self-Hosted Email & Web Push Control Bar --}}
    <div class="admin-card mb-3">
        <div class="admin-card-body p-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge bg-indigo-subtle text-primary border px-2 py-1">
                    <i class="fa-solid fa-bell me-1"></i>Self-Hosted Alerts
                </span>
                <span class="small text-muted" id="pushStatusText">
                    No third-party API needed (uses local VAPID Web Push + Laravel Mail).
                </span>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button" id="enablePushBtn" class="btn btn-sm btn-outline-primary" style="border-radius: 8px;">
                    <i class="fa-solid fa-bell me-1"></i> Enable Web Push
                </button>
                <button type="button" id="testPushBtn" class="btn btn-sm btn-outline-success" style="border-radius: 8px;">
                    <i class="fa-solid fa-paper-plane me-1"></i> Test Push
                </button>
                <button type="button" id="disablePushBtn" class="btn btn-sm btn-outline-danger" style="border-radius: 8px; display:none;">
                    Disable Push
                </button>
            </div>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="calls-kpi-grid">
        <a href="{{ route('admin.call-schedules.index', ['filter' => 'overdue']) }}"
           class="calls-kpi-card {{ $filter === 'overdue' ? 'active' : '' }}" style="--c-color:#dc2626;--c-bg:#fef2f2;">
            <div class="calls-kpi-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
            <div><div class="calls-kpi-label">Overdue</div><div class="calls-kpi-val">{{ $stats['overdue'] }}</div></div>
        </a>
        <a href="{{ route('admin.call-schedules.index', ['filter' => 'today']) }}"
           class="calls-kpi-card {{ $filter === 'today' ? 'active' : '' }}" style="--c-color:#059669;--c-bg:#ecfdf5;">
            <div class="calls-kpi-icon"><i class="fa-solid fa-calendar-day"></i></div>
            <div><div class="calls-kpi-label">Today</div><div class="calls-kpi-val">{{ $stats['today'] }}</div></div>
        </a>
        <a href="{{ route('admin.call-schedules.index', ['filter' => 'tomorrow']) }}"
           class="calls-kpi-card {{ $filter === 'tomorrow' ? 'active' : '' }}" style="--c-color:#4f46e5;--c-bg:#eef2ff;">
            <div class="calls-kpi-icon"><i class="fa-solid fa-calendar-plus"></i></div>
            <div><div class="calls-kpi-label">Tomorrow</div><div class="calls-kpi-val">{{ $stats['tomorrow'] }}</div></div>
        </a>
        <a href="{{ route('admin.call-schedules.index', ['filter' => 'upcoming']) }}"
           class="calls-kpi-card {{ $filter === 'upcoming' ? 'active' : '' }}" style="--c-color:#0284c7;--c-bg:#f0f9ff;">
            <div class="calls-kpi-icon"><i class="fa-solid fa-clock"></i></div>
            <div><div class="calls-kpi-label">Upcoming</div><div class="calls-kpi-val">{{ $stats['upcoming'] }}</div></div>
        </a>
        <a href="{{ route('admin.call-schedules.index', ['filter' => 'completed']) }}"
           class="calls-kpi-card {{ $filter === 'completed' ? 'active' : '' }}" style="--c-color:#7c3aed;--c-bg:#f5f3ff;">
            <div class="calls-kpi-icon"><i class="fa-solid fa-circle-check"></i></div>
            <div><div class="calls-kpi-label">Done Today</div><div class="calls-kpi-val">{{ $stats['completed_today'] }}</div></div>
        </a>
    </div>

    {{-- Filters Card --}}
    <div class="admin-card mb-3">
        <div class="admin-card-body p-3">
            <div class="call-filter-pills mb-3">
                @foreach([
                    'today_and_overdue' => 'Today & Overdue',
                    'overdue' => 'Overdue',
                    'today' => 'Today',
                    'tomorrow' => 'Tomorrow',
                    'upcoming' => 'Upcoming',
                    'completed' => 'Completed',
                    'all' => 'All Calls',
                ] as $fKey => $fLbl)
                    <a href="{{ route('admin.call-schedules.index', ['filter' => $fKey]) }}"
                       class="call-pill {{ !$selectedDate && $filter === $fKey ? 'active' : '' }}">{{ $fLbl }}</a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('admin.call-schedules.index') }}" class="row g-2 align-items-end">
                <input type="hidden" name="filter" value="{{ $filter }}">
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Search</label>
                    <input type="text" name="search" class="form-control form-control-sm" value="{{ $search }}" placeholder="Business name, phone, notes...">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Specific Date</label>
                    <input type="date" name="date" class="form-control form-control-sm" value="{{ $selectedDate }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Priority</label>
                    <select name="priority" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach(['urgent', 'high', 'normal', 'low'] as $pr)
                            <option value="{{ $pr }}" {{ $priority === $pr ? 'selected' : '' }}>{{ ucfirst($pr) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary flex-grow-1" style="background: var(--accent); border-color: var(--accent); border-radius: 8px;">Filter</button>
                    <a href="{{ route('admin.call-schedules.index') }}" class="btn btn-sm btn-outline-secondary" style="border-radius: 8px;">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Grouped Call Schedules by Date --}}
    @forelse($groupedSchedules as $dateKey => $items)
        @php
            $dObj = \Carbon\Carbon::parse($dateKey);
            $isToday = $dObj->isToday();
            $isPast = $dObj->isPast() && !$isToday;
            $label = $isToday ? 'Today' : ($dObj->isTomorrow() ? 'Tomorrow' : ($dObj->isYesterday() ? 'Yesterday' : $dObj->format('l')));
        @endphp
        <div class="call-date-group-header {{ $isToday ? 'is-today' : ($isPast ? 'is-past' : '') }}">
            <span><i class="fa-regular fa-calendar me-2"></i>{{ $label }} — {{ $dObj->format('M d, Y') }}</span>
            <span class="badge bg-white text-dark border">{{ $items->count() }} call{{ $items->count() === 1 ? '' : 's' }}</span>
        </div>

        @foreach($items as $sched)
            @php
                $lead = $sched->lead;
                $cardCls = $sched->status === 'completed'
                    ? 'is-completed'
                    : ($sched->is_overdue ? 'is-overdue' : (in_array($sched->priority, ['high', 'urgent'], true) ? 'is-high' : ''));
                $priBadge = match($sched->priority) {
                    'urgent' => 'bg-danger',
                    'high' => 'bg-warning text-dark',
                    'low' => 'bg-secondary-subtle text-secondary',
                    default => 'bg-info-subtle text-info-emphasis',
                };
                $stBadge = match($sched->status) {
                    'completed' => 'bg-success',
                    'missed' => 'bg-danger',
                    'rescheduled' => 'bg-warning text-dark',
                    'cancelled' => 'bg-secondary',
                    default => $sched->is_overdue ? 'bg-danger' : 'bg-primary',
                };
            @endphp
            <div class="call-row-card {{ $cardCls }}">
                <div class="d-flex align-items-start gap-3 flex-grow-1 min-w-0">
                    <div class="call-time-box">
                        <div class="call-time-val">{{ $sched->formatted_time }}</div>
                        <div class="call-time-sub">
                            @if($sched->status === 'pending' && $sched->is_overdue)
                                <span class="text-danger">OVERDUE</span>
                            @elseif($sched->status === 'pending' && $sched->is_due_soon)
                                <span class="text-warning-emphasis">DUE SOON</span>
                            @else
                                Remind {{ $sched->remind_before_minutes }}m
                            @endif
                        </div>
                    </div>

                    <div class="min-w-0 flex-grow-1">
                        <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                            <a href="{{ route('admin.leads.show', $sched->lead_id) }}" class="fw-bold text-dark text-decoration-none">
                                {{ $lead?->business_name ?? "Lead #{$sched->lead_id}" }}
                            </a>
                            <span class="badge {{ $stBadge }} text-capitalize">{{ $sched->status === 'pending' && $sched->is_overdue ? 'Overdue' : $sched->status }}</span>
                            <span class="badge {{ $priBadge }} text-capitalize">{{ $sched->priority }}</span>
                            <span class="badge bg-light border text-secondary text-capitalize">{{ str_replace('_', ' ', $sched->call_type) }}</span>
                        </div>
                        <div class="small text-muted mb-1">
                            @if($lead?->primary_phone)
                                <i class="fa-solid fa-phone me-1"></i>{{ $lead->primary_phone }} &bull;
                            @endif
                            {{ $sched->scheduled_at->diffForHumans() }}
                            @if(!empty($sched->email_reminded_at))
                                &bull; <span class="text-success fw-semibold"><i class="fa-solid fa-envelope-circle-check"></i> Emailed</span>
                            @endif
                            @if(!empty($sched->push_reminded_at))
                                &bull; <span class="text-primary fw-semibold"><i class="fa-solid fa-bell"></i> Pushed</span>
                            @endif
                        </div>
                        @if($sched->notes)
                            <div class="small text-dark bg-light border rounded px-2 py-1 mt-1">
                                <i class="fa-regular fa-note-sticky text-muted me-1"></i>{{ $sched->notes }}
                            </div>
                        @endif
                        @if($sched->outcome)
                            <div class="small text-success bg-success-subtle rounded px-2 py-1 mt-1">
                                <strong>Outcome:</strong> {{ $sched->outcome }}
                            </div>
                        @endif
                    </div>
                </div>

                <div class="d-flex align-items-center flex-wrap gap-1 flex-shrink-0">
                    @if($sched->whatsapp_url)
                        <a href="{{ $sched->whatsapp_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-success py-1 px-2" style="border-radius: 8px;" title="WhatsApp">
                            <i class="fa-brands fa-whatsapp"></i>
                        </a>
                    @endif
                    @if($sched->tel_href)
                        <a href="{{ $sched->tel_href }}" class="btn btn-sm btn-outline-primary py-1 px-2" style="border-radius: 8px;" title="Call">
                            <i class="fa-solid fa-phone"></i>
                        </a>
                    @endif

                    @if($sched->status !== 'completed')
                        <form action="{{ route('admin.call-schedules.status', $sched->id) }}" method="POST" class="d-inline">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="completed">
                            <button type="submit" class="btn btn-sm btn-outline-success py-1 px-2" style="border-radius: 8px;" title="Mark Completed">
                                <i class="fa-solid fa-check"></i> Done
                            </button>
                        </form>
                    @endif

                    <form action="{{ route('admin.call-schedules.send-email', $sched->id) }}" method="POST" class="d-inline" title="Send Email Reminder Now">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-info py-1 px-2" style="border-radius: 8px;" title="Send Email Reminder">
                            <i class="fa-regular fa-envelope"></i>
                        </button>
                    </form>

                    <button type="button"
                            class="btn btn-sm btn-outline-secondary py-1 px-2 edit-call-btn"
                            style="border-radius: 8px;"
                            data-id="{{ $sched->id }}"
                            data-lead-name="{{ $lead?->business_name }}"
                            data-date="{{ $sched->scheduled_date?->format('Y-m-d') }}"
                            data-time="{{ \Carbon\Carbon::parse($sched->scheduled_time)->format('H:i') }}"
                            data-remind="{{ $sched->remind_before_minutes }}"
                            data-priority="{{ $sched->priority }}"
                            data-type="{{ $sched->call_type }}"
                            data-status="{{ $sched->status }}"
                            data-notes="{{ $sched->notes }}"
                            data-outcome="{{ $sched->outcome }}"
                            title="Edit / Reschedule">
                        <i class="fa-solid fa-pen"></i>
                    </button>

                    <form action="{{ route('admin.call-schedules.destroy', $sched->id) }}" method="POST" class="d-inline"
                          data-confirm="Delete this scheduled call?"
                          data-confirm-title="Delete Call Reminder?"
                          data-confirm-type="danger">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" style="border-radius: 8px;" title="Delete">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </form>
                </div>
            </div>
        @endforeach
    @empty
        <div class="admin-card">
            <div class="empty-state">
                <i class="fa-regular fa-calendar-check"></i>
                <h5>No Calls Scheduled Here</h5>
                <p class="text-muted small">Click "Schedule New Call" above or schedule follow-ups directly from any Lead card.</p>
            </div>
        </div>
    @endforelse

    {{-- Add Call Modal --}}
    <div id="addCallModal" class="call-modal-backdrop">
        <div class="call-modal-box">
            <div class="call-modal-head">
                <h5 class="mb-0 fw-bold fs-6"><i class="fa-solid fa-calendar-plus text-primary me-2"></i>Schedule Customer Call</h5>
                <button type="button" class="btn-close" data-close-modal="addCallModal"></button>
            </div>
            <div class="call-modal-body">
                <form action="{{ route('admin.call-schedules.store') }}" method="POST">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small fw-semibold text-muted mb-1">Select Lead Customer</label>
                        <select name="lead_id" class="form-select form-select-sm" required>
                            <option value="">-- Choose a lead --</option>
                            @foreach($leads as $l)
                                <option value="{{ $l->id }}">{{ $l->business_name }}{{ $l->primary_phone ? ' (' . $l->primary_phone . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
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
                            <label class="form-label small fw-semibold text-muted mb-1">Remind Before</label>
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
                            <label class="form-label small fw-semibold text-muted mb-1">Call Type</label>
                            <select name="call_type" class="form-select form-select-sm">
                                <option value="phone" selected>Phone</option>
                                <option value="whatsapp">WhatsApp</option>
                                <option value="video">Video</option>
                                <option value="follow_up">Follow-Up</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted mb-1">Notes (What customer said)</label>
                        <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="e.g. Owner free after 4 PM, interested in website package..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary w-100 py-2" style="background: var(--accent); border-color: var(--accent); border-radius: 9px;">
                        Save Call Reminder
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Edit / Reschedule Modal --}}
    <div id="editCallModal" class="call-modal-backdrop">
        <div class="call-modal-box">
            <div class="call-modal-head">
                <h5 class="mb-0 fw-bold fs-6"><i class="fa-solid fa-pen text-primary me-2"></i>Update / Reschedule Call — <span id="editCallLeadName"></span></h5>
                <button type="button" class="btn-close" data-close-modal="editCallModal"></button>
            </div>
            <div class="call-modal-body">
                <form id="editCallForm" method="POST">
                    @csrf @method('PUT')
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-muted mb-1">Date</label>
                            <input type="date" name="scheduled_date" id="editDate" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-muted mb-1">Time</label>
                            <input type="time" name="scheduled_time" id="editTime" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold text-muted mb-1">Remind</label>
                            <select name="remind_before_minutes" id="editRemind" class="form-select form-select-sm">
                                <option value="5">5 min</option>
                                <option value="10">10 min</option>
                                <option value="15">15 min</option>
                                <option value="30">30 min</option>
                                <option value="60">1 hour</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold text-muted mb-1">Priority</label>
                            <select name="priority" id="editPriority" class="form-select form-select-sm">
                                <option value="low">Low</option>
                                <option value="normal">Normal</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold text-muted mb-1">Type</label>
                            <select name="call_type" id="editType" class="form-select form-select-sm">
                                <option value="phone">Phone</option>
                                <option value="whatsapp">WhatsApp</option>
                                <option value="video">Video</option>
                                <option value="follow_up">Follow-Up</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold text-muted mb-1">Status</label>
                            <select name="status" id="editStatus" class="form-select form-select-sm">
                                <option value="pending">Pending</option>
                                <option value="completed">Completed</option>
                                <option value="missed">Missed</option>
                                <option value="rescheduled">Rescheduled</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold text-muted mb-1">Notes</label>
                        <textarea name="notes" id="editNotes" rows="2" class="form-control form-control-sm"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted mb-1">Call Outcome</label>
                        <textarea name="outcome" id="editOutcome" rows="2" class="form-control form-control-sm" placeholder="Result after call (optional)..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary w-100 py-2" style="background: var(--accent); border-color: var(--accent); border-radius: 9px;">
                        Update Call Schedule
                    </button>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    (function () {
        document.getElementById('openAddCallModal')?.addEventListener('click', function () {
            document.getElementById('addCallModal')?.classList.add('open');
        });
        document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById(btn.getAttribute('data-close-modal'))?.classList.remove('open');
            });
        });
        document.querySelectorAll('.call-modal-backdrop').forEach(function (bg) {
            bg.addEventListener('click', function (e) {
                if (e.target === bg) bg.classList.remove('open');
            });
        });
        document.querySelectorAll('.edit-call-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const id = btn.dataset.id;
                document.getElementById('editCallForm').action = "{{ url('admin/call-schedules') }}/" + id;
                document.getElementById('editCallLeadName').textContent = btn.dataset.leadName || ('#' + id);
                document.getElementById('editDate').value = btn.dataset.date || '';
                document.getElementById('editTime').value = btn.dataset.time || '';
                document.getElementById('editRemind').value = btn.dataset.remind || '15';
                document.getElementById('editPriority').value = btn.dataset.priority || 'normal';
                document.getElementById('editType').value = btn.dataset.type || 'phone';
                document.getElementById('editStatus').value = btn.dataset.status || 'pending';
                document.getElementById('editNotes').value = btn.dataset.notes || '';
                document.getElementById('editOutcome').value = btn.dataset.outcome || '';
                document.getElementById('editCallModal').classList.add('open');
            });
        });

        // ── Self-Hosted Web Push Registration (Zero Third-Party API) ──
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const statusText = document.getElementById('pushStatusText');
        const enableBtn = document.getElementById('enablePushBtn');
        const testBtn = document.getElementById('testPushBtn');
        const disableBtn = document.getElementById('disablePushBtn');

        function urlBase64ToUint8Array(base64String) {
            const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
            const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
            const rawData = window.atob(base64);
            const outputArray = new Uint8Array(rawData.length);
            for (let i = 0; i < rawData.length; ++i) {
                outputArray[i] = rawData.charCodeAt(i);
            }
            return outputArray;
        }

        function setPushUI(subscribed, message) {
            if (statusText && message) statusText.textContent = message;
            if (enableBtn) enableBtn.style.display = subscribed ? 'none' : 'inline-flex';
            if (disableBtn) disableBtn.style.display = subscribed ? 'inline-flex' : 'none';
        }

        async function checkExistingPush() {
            if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
                setPushUI(false, 'Browser does not support Service Worker Web Push.');
                return;
            }
            try {
                const reg = await navigator.serviceWorker.getRegistration("{{ asset('sw.js') }}");
                const sub = reg ? await reg.pushManager.getSubscription() : null;
                if (sub) {
                    setPushUI(true, '✓ Self-hosted Web Push is active on this browser.');
                }
            } catch (_) {}
        }

        enableBtn?.addEventListener('click', async function () {
            if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
                setPushUI(false, 'Web Push requires Chrome/Edge/Firefox on HTTPS or localhost.');
                return;
            }
            enableBtn.disabled = true;
            try {
                const perm = await Notification.requestPermission();
                if (perm !== 'granted') {
                    setPushUI(false, 'Notification permission denied by browser.');
                    return;
                }
                const keyResp = await fetch("{{ route('admin.push.vapid-key') }}", { headers: { Accept: 'application/json' } });
                const keyJson = await keyResp.json();
                if (!keyJson.ok || !keyJson.public_key) {
                    setPushUI(false, keyJson.table_ready === false
                        ? 'Run php artisan migrate first to enable Web Push.'
                        : 'VAPID keys unavailable (verify minishlink/web-push is installed).');
                    return;
                }

                const reg = await navigator.serviceWorker.register("{{ asset('sw.js') }}");
                await navigator.serviceWorker.ready;
                const sub = await reg.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(keyJson.public_key),
                });

                const subResp = await fetch("{{ route('admin.push.subscribe') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify(sub.toJSON()),
                });
                const subJson = await subResp.json();
                if (subResp.ok && subJson.ok) {
                    setPushUI(true, '✓ Browser subscribed for self-hosted Web Push!');
                } else {
                    setPushUI(false, subJson.message || 'Subscription failed.');
                }
            } catch (err) {
                setPushUI(false, 'Push setup error: ' + err.message);
            } finally {
                enableBtn.disabled = false;
            }
        });

        disableBtn?.addEventListener('click', async function () {
            try {
                const reg = await navigator.serviceWorker.getRegistration("{{ asset('sw.js') }}");
                const sub = reg ? await reg.pushManager.getSubscription() : null;
                if (sub) {
                    await fetch("{{ route('admin.push.unsubscribe') }}", {
                        method: 'DELETE',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ endpoint: sub.endpoint }),
                    });
                    await sub.unsubscribe();
                }
                setPushUI(false, 'Web Push disabled on this browser.');
            } catch (err) {
                setPushUI(false, 'Failed to unsubscribe: ' + err.message);
            }
        });

        testBtn?.addEventListener('click', async function () {
            testBtn.disabled = true;
            try {
                const resp = await fetch("{{ route('admin.push.test') }}", {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                });
                const json = await resp.json();
                setPushUI(resp.ok && json.ok ? true : undefined, json.message || 'Done.');
            } catch (err) {
                setPushUI(undefined, 'Test push error: ' + err.message);
            } finally {
                testBtn.disabled = false;
            }
        });

        checkExistingPush();
    })();
</script>
@endpush
