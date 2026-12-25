@extends('layouts.admin')

@section('title', 'Team Users & Access Control')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-3">
        <div>
            <h1 class="h4 mb-1 text-dark fw-bold">👥 Team Users &amp; Staff</h1>
            <p class="text-muted small mb-0">Manage admins, sales managers, and callers with role-based lead access.</p>
        </div>
        <div class="d-flex align-items-center flex-wrap gap-2">
            <a href="{{ route('admin.roles.index') }}" class="btn btn-sm btn-outline-secondary" style="border-radius: 8px; text-transform:none;">
                <i class="fa-solid fa-shield-halved me-1"></i> Roles &amp; Permissions
            </a>
            <a href="{{ route('admin.users.create') }}" class="btn btn-sm btn-primary" style="background: var(--accent); border-color: var(--accent); border-radius: 8px; text-transform:none;">
                <i class="fa-solid fa-user-plus me-1"></i> Add Team Member
            </a>
        </div>
    </div>

    {{-- Stats --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="stat-card indigo py-3 px-3">
                <div class="stat-label mb-1">Total Users</div>
                <div class="stat-value" style="font-size: 26px;">{{ $stats['total'] }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card teal py-3 px-3">
                <div class="stat-label mb-1">Active</div>
                <div class="stat-value" style="font-size: 26px;">{{ $stats['active'] }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card violet py-3 px-3">
                <div class="stat-label mb-1">Admins</div>
                <div class="stat-value" style="font-size: 26px;">{{ $stats['admins'] }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card rose py-3 px-3">
                <div class="stat-label mb-1">Managers / Staff</div>
                <div class="stat-value" style="font-size: 26px;">{{ $stats['staff'] }}</div>
            </div>
        </div>
    </div>

    {{-- Filter --}}
    <div class="admin-card mb-3">
        <div class="admin-card-body p-3">
            <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-5">
                    <label class="form-label small fw-semibold text-muted mb-1">Search</label>
                    <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Name, email, or phone...">
                </div>
                <div class="col-6 col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Role</label>
                    <select name="role" class="form-select form-select-sm">
                        <option value="">All Roles</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->name }}" {{ request('role') === $role->name ? 'selected' : '' }}>{{ ucfirst(str_replace('-', ' ', $role->name)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary flex-grow-1" style="background: var(--accent); border-color: var(--accent); border-radius: 8px; text-transform:none;">Filter</button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary" style="border-radius: 8px; text-transform:none;">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Responsive Users Table --}}
    <div class="admin-card">
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Member</th>
                        <th>Role(s)</th>
                        <th>Status</th>
                        <th>Assigned Leads</th>
                        <th>Calls</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $u)
                        @php $isActive = isset($u->is_active) ? (bool) $u->is_active : true; @endphp
                        <tr>
                            <td>
                                <div class="fw-bold text-dark">{{ $u->name }} @if($u->id === auth()->id()) <span class="badge bg-info-subtle text-info small">You</span> @endif</div>
                                <div class="small text-muted">{{ $u->email }} @if($u->phone) &bull; {{ $u->phone }} @endif</div>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    @forelse($u->roles as $r)
                                        @php
                                            $rCls = match($r->name) {
                                                'super-admin' => 'bg-danger text-white',
                                                'admin' => 'bg-primary text-white',
                                                'sales-manager' => 'bg-warning text-dark',
                                                default => 'bg-info-subtle text-info-emphasis',
                                            };
                                        @endphp
                                        <span class="badge {{ $rCls }} text-capitalize">{{ str_replace('-', ' ', $r->name) }}</span>
                                    @empty
                                        <span class="badge bg-light text-muted">No Role</span>
                                    @endforelse
                                </div>
                            </td>
                            <td>
                                <span class="status-badge {{ $isActive ? 'active' : 'inactive' }}">
                                    {{ $isActive ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td><span class="fw-semibold">{{ $u->assigned_leads_count ?? 0 }}</span></td>
                            <td><span class="fw-semibold">{{ $u->call_schedules_count ?? 0 }}</span></td>
                            <td class="text-end">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <a href="{{ route('admin.users.edit', $u->id) }}" class="btn btn-sm btn-outline-primary py-1 px-2" style="border-radius: 7px;" title="Edit User">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    @if($u->id !== auth()->id())
                                        <form action="{{ route('admin.users.toggle-active', $u->id) }}" method="POST" class="d-inline"
                                              data-confirm="{{ $isActive ? 'Deactivate' : 'Activate' }} {{ $u->name }}?"
                                              data-confirm-title="Change User Status">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="btn btn-sm {{ $isActive ? 'btn-outline-warning' : 'btn-outline-success' }} py-1 px-2" style="border-radius: 7px;" title="{{ $isActive ? 'Deactivate' : 'Activate' }}">
                                                <i class="fa-solid {{ $isActive ? 'fa-user-slash' : 'fa-user-check' }}"></i>
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.users.destroy', $u->id) }}" method="POST" class="d-inline"
                                              data-confirm="Delete team member {{ $u->name }}? Assigned leads will remain safe."
                                              data-confirm-title="Delete User?"
                                              data-confirm-type="danger">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" style="border-radius: 7px;" title="Delete User">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state"><h5>No team users found.</h5></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div class="p-3 border-top">{{ $users->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
</div>
@endsection
