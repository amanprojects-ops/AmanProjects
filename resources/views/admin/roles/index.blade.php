@extends('layouts.admin')

@section('title', 'Roles & Permissions Matrix')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-3">
        <div>
            <h1 class="h4 mb-1 text-dark fw-bold">🛡️ Roles &amp; Permissions</h1>
            <p class="text-muted small mb-0">Control exactly which modules, leads, and actions each team role can access.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary" style="border-radius: 8px; text-transform:none;">
                <i class="fa-solid fa-users me-1"></i> Team Users
            </a>
        </div>
    </div>

    {{-- Create New Custom Role --}}
    <div class="admin-card mb-4">
        <div class="admin-card-header">
            <h3><i class="fa-solid fa-plus-circle me-2 text-primary"></i>Create Custom Role</h3>
        </div>
        <div class="admin-card-body p-3">
            <form action="{{ route('admin.roles.store') }}" method="POST" class="row g-2 align-items-end">
                @csrf
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Role Name</label>
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Junior Caller" required>
                </div>
                <div class="col-12 col-md-5">
                    <label class="form-label small fw-semibold text-muted mb-1">Description</label>
                    <input type="text" name="description" class="form-control form-control-sm" placeholder="Can call assigned leads and add follow-up reminders">
                </div>
                <div class="col-12 col-md-3">
                    <button type="submit" class="btn btn-sm btn-primary w-100" style="background: var(--accent); border-color: var(--accent); border-radius: 8px; text-transform:none;">
                        <i class="fa-solid fa-plus me-1"></i> Create Role
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Role Permission Cards --}}
    <div class="row g-3">
        @foreach($roles as $role)
            @php
                $isSystem = in_array($role->name, $systemRoles, true);
                $assignedIds = $role->permissions->pluck('id')->all();
            @endphp
            <div class="col-12 col-xl-6">
                <div class="admin-card h-100">
                    <div class="admin-card-header flex-wrap gap-2">
                        <div>
                            <h3 class="text-capitalize mb-0">
                                <i class="fa-solid fa-user-shield me-1 text-primary"></i>{{ str_replace('-', ' ', $role->name) }}
                            </h3>
                            <div class="small text-muted">{{ $role->users_count }} user(s) &bull; {{ $role->permissions->count() }} permission(s)</div>
                        </div>
                        @if(!$isSystem && $role->users_count === 0)
                            <form action="{{ route('admin.roles.destroy', $role->id) }}" method="POST"
                                  data-confirm="Delete custom role {{ $role->name }}?"
                                  data-confirm-title="Delete Role?"
                                  data-confirm-type="danger">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" style="border-radius: 7px;">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                    <div class="admin-card-body p-3">
                        <form action="{{ route('admin.roles.permissions', $role->id) }}" method="POST">
                            @csrf @method('PUT')
                            <div class="mb-3">
                                <input type="text" name="description" class="form-control form-control-sm" value="{{ $role->description }}" placeholder="Role description...">
                            </div>

                            @foreach($permissions as $group => $groupPerms)
                                <div class="mb-2">
                                    <div class="small fw-bold text-uppercase text-muted mb-1" style="font-size: 10.5px; letter-spacing: 0.05em;">{{ $group }}</div>
                                    <div class="row g-1">
                                        @foreach($groupPerms as $perm)
                                            <div class="col-12 col-sm-6">
                                                <label class="d-flex align-items-start gap-2 small p-2 rounded border bg-light h-100" style="cursor: pointer;">
                                                    <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" class="form-check-input mt-0"
                                                           {{ $role->name === 'super-admin' ? 'checked disabled' : (in_array($perm->id, $assignedIds) ? 'checked' : '') }}>
                                                    <span>
                                                        <strong class="text-dark d-block" style="font-size: 11.5px;">{{ $perm->name }}</strong>
                                                        <span class="text-muted" style="font-size: 10.5px;">{{ $perm->description }}</span>
                                                    </span>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach

                            @if($role->name !== 'super-admin')
                                <button type="submit" class="btn btn-sm btn-primary w-100 mt-2" style="background: var(--accent); border-color: var(--accent); border-radius: 8px; text-transform:none;">
                                    <i class="fa-solid fa-floppy-disk me-1"></i> Save {{ ucfirst(str_replace('-', ' ', $role->name)) }} Permissions
                                </button>
                            @else
                                <div class="small text-muted text-center mt-2">
                                    <i class="fa-solid fa-lock me-1"></i>Super-Admin always holds all system permissions.
                                </div>
                            @endif
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
