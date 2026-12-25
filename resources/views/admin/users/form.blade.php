@extends('layouts.admin')

@section('title', $user->exists ? 'Edit Team Member' : 'Add Team Member')

@section('content')
<div class="container-fluid px-0" style="max-width: 780px;">
    <a href="{{ route('admin.users.index') }}" class="back-link">
        <i class="fa-solid fa-arrow-left"></i> Back to Team Users
    </a>

    <div class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fa-solid {{ $user->exists ? 'fa-user-pen' : 'fa-user-plus' }} me-2 text-primary"></i>{{ $user->exists ? 'Edit Team Member: ' . $user->name : 'Add New Team Member' }}</h3>
        </div>
        <div class="admin-card-body p-4">
            <form action="{{ $user->exists ? route('admin.users.update', $user->id) : route('admin.users.store') }}" method="POST">
                @csrf
                @if($user->exists) @method('PUT') @endif

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold text-muted">Full Name *</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold text-muted">Phone / WhatsApp</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}" placeholder="+91 98765 43210">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-muted">Email Address (Login ID) *</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold text-muted">{{ $user->exists ? 'New Password (optional)' : 'Password *' }}</label>
                        <input type="password" name="password" class="form-control" {{ $user->exists ? '' : 'required' }} minlength="6" autocomplete="new-password">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold text-muted">Confirm Password</label>
                        <input type="password" name="password_confirmation" class="form-control" {{ $user->exists ? '' : 'required' }} minlength="6" autocomplete="new-password">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-muted d-block mb-2">Assign Role(s) *</label>
                    @php
                        $selectedRoles = old('roles', $user->exists ? $user->roles->pluck('id')->all() : []);
                    @endphp
                    <div class="row g-2">
                        @foreach($roles as $role)
                            @if($role->name === 'super-admin' && !auth()->user()->isSuperAdmin())
                                @continue
                            @endif
                            <div class="col-12 col-sm-6">
                                <label class="d-flex align-items-start gap-2 p-3 border rounded-3 bg-light h-100" style="cursor: pointer;">
                                    <input type="checkbox" name="roles[]" value="{{ $role->id }}" class="form-check-input mt-1"
                                           {{ in_array($role->id, $selectedRoles) ? 'checked' : '' }}>
                                    <div>
                                        <div class="fw-bold text-dark text-capitalize">{{ str_replace('-', ' ', $role->name) }}</div>
                                        <div class="small text-muted">{{ $role->description ?: $role->permissions->count() . ' permissions' }}</div>
                                    </div>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="form-check form-switch mb-4">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="userActiveSwitch"
                           {{ old('is_active', $user->is_active ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label fw-semibold" for="userActiveSwitch">Active (Can login to Admin Panel &amp; Android App)</label>
                </div>

                <div class="d-flex gap-2 flex-wrap">
                    <button type="submit" class="btn btn-primary px-4" style="background: var(--accent); border-color: var(--accent); border-radius: 9px; text-transform:none;">
                        <i class="fa-solid fa-check me-1"></i> {{ $user->exists ? 'Save Changes' : 'Create Team Member' }}
                    </button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary px-4" style="border-radius: 9px; text-transform:none;">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
