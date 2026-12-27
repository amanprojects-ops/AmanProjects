<aside id="adminSidebar">
    @php
        $navUser = auth()->user();
        $isAdminRole = $navUser && $navUser->isAdmin();
        $canManageContent = $isAdminRole || ($navUser && $navUser->hasPermission('content.manage'));
        $canManageContacts = $isAdminRole || ($navUser && $navUser->hasPermission('contacts.manage'));
        $canManageTokens = $isAdminRole || ($navUser && $navUser->hasPermission('api_tokens.manage'));
        $canManageUsers = $isAdminRole || ($navUser && $navUser->hasPermission('users.manage'));
        $canManageRoles = $isAdminRole || ($navUser && $navUser->hasPermission('roles.manage'));
    @endphp

    {{-- Brand Header --}}
    <a href="{{ route('admin.dashboard') }}" class="sidebar-brand">
        @if(!empty($settings['logo']))
            <img src="@fileUrl($settings['logo'])" alt="{{ $settings['site_name'] ?? 'Logo' }}" style="max-height: 38px; border-radius: 8px;">
        @else
            <div class="brand-icon">
                <i class="fa-solid fa-bolt"></i>
            </div>
        @endif
        <div class="brand-text">
            <span class="brand-title">{{ $settings['site_name'] ?? 'Admin Panel' }}</span>
            <span class="brand-sub">{{ $isAdminRole ? 'Control Center' : 'Team Portal' }}</span>
        </div>
    </a>

    {{-- Navigation --}}
    <nav class="sidebar-nav">

        <div class="nav-section-label">Overview</div>

        <div class="nav-item">
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fa-solid fa-gauge-high"></i></span>
                Dashboard
            </a>
        </div>

        <div class="nav-section-label">Prospecting &amp; Growth</div>

        <div class="nav-item">
            <a href="{{ route('admin.leads.index') }}" class="{{ request()->routeIs('admin.leads.*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fa-solid fa-crosshairs"></i></span>
                {{ $isAdminRole || ($navUser && $navUser->hasPermission('leads.view_all')) ? 'Leads & Opportunities' : 'My Assigned Leads' }}
            </a>
        </div>
        @php
            $dueCallsBadge = 0;
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('lead_call_schedules')) {
                    $badgeQ = \App\Models\LeadCallSchedule::where('status', 'pending')
                        ->whereDate('scheduled_date', '<=', today())
                        ->whereHas('lead');
                    if (!$isAdminRole && $navUser && !$navUser->hasPermission('calls.view_all')) {
                        $badgeQ->where(function ($sub) use ($navUser) {
                            $sub->where('user_id', $navUser->id)
                                ->orWhereHas('lead', fn ($lq) => $lq->where('assigned_user_id', $navUser->id));
                        });
                    }
                    $dueCallsBadge = $badgeQ->count();
                }
            } catch (\Throwable $e) {
                $dueCallsBadge = 0;
            }
        @endphp
        <div class="nav-item">
            <a href="{{ route('admin.call-schedules.index') }}" class="{{ request()->routeIs('admin.call-schedules.*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fa-solid fa-phone-volume"></i></span>
                <span class="flex-grow-1">Call Reminders</span>
                <span id="sidebarDueCallsBadge" class="badge rounded-pill bg-danger ms-auto" style="font-size: 10.5px; {{ $dueCallsBadge > 0 ? '' : 'display:none;' }}">{{ $dueCallsBadge }}</span>
            </a>
        </div>
        @if($canManageTokens)
        <div class="nav-item">
            <a href="{{ route('admin.api-tokens.index') }}" class="{{ request()->routeIs('admin.api-tokens.*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fa-solid fa-key"></i></span>
                API Tokens
            </a>
        </div>
        @endif

        @if($canManageContent)
        <div class="nav-section-label">Content Management</div>

        <div class="nav-item">
            <a href="{{ route('admin.projects.index') }}" class="{{ request()->routeIs('admin.projects.*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fa-solid fa-diagram-project"></i></span>
                Projects
            </a>
        </div>
        <div class="nav-item">
            <a href="{{ route('admin.videos.index') }}" class="{{ request()->routeIs('admin.videos.*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fa-solid fa-video"></i></span>
                Videos Library
            </a>
        </div>
        <div class="nav-item">
            <a href="{{ route('admin.frontend-manage') }}" class="{{ request()->routeIs('admin.frontend-manage', 'admin.hero-settings.*', 'admin.services-settings.*', 'admin.stats.*', 'admin.services.*', 'admin.videos.*', 'admin.plans.*', 'admin.testimonials.*', 'admin.why-choose-uses.*', 'admin.process-steps.*', 'admin.skills.*', 'admin.albums.*', 'admin.social-links.*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fa-solid fa-laptop-code"></i></span>
                Manage Frontend
            </a>
        </div>

        <div class="nav-section-label">Blog</div>

        <div class="nav-item">
            <a href="{{ route('admin.posts.index') }}" class="{{ request()->routeIs('admin.posts.*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fa-solid fa-newspaper"></i></span>
                Blog Posts
            </a>
        </div>
        <div class="nav-item">
            <a href="{{ route('admin.categories.index') }}" class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fa-solid fa-folder-open"></i></span>
                Categories
            </a>
        </div>
        @endif

        @if($canManageContacts)
        <div class="nav-section-label">Communication</div>

        <div class="nav-item">
            <a href="{{ route('admin.contacts.index') }}" class="{{ request()->routeIs('admin.contacts.*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fa-solid fa-envelope"></i></span>
                Messages
            </a>
        </div>
        @endif

        @if($canManageUsers || $canManageRoles || $isAdminRole)
        <div class="nav-section-label">Team &amp; System</div>

        @if($canManageUsers)
        <div class="nav-item">
            <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fa-solid fa-users-gear"></i></span>
                Team Users
            </a>
        </div>
        @endif
        @if($canManageRoles)
        <div class="nav-item">
            <a href="{{ route('admin.roles.index') }}" class="{{ request()->routeIs('admin.roles.*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fa-solid fa-shield-halved"></i></span>
                Roles &amp; Permissions
            </a>
        </div>
        @endif
        @if($isAdminRole)
        <div class="nav-item">
            <a href="{{ route('admin.app-releases.index') }}" class="{{ request()->routeIs('admin.app-releases.*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fa-brands fa-android"></i></span>
                Android App (APK)
            </a>
        </div>
        <div class="nav-item">
            <a href="{{ route('admin.settings.edit') }}" class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fa-solid fa-server"></i></span>
                System Manager
            </a>
        </div>
        @endif
        @endif

        <div class="nav-section-label">Account</div>
        <div class="nav-item">
            <a href="{{ route('admin.profile.edit') }}" class="{{ request()->routeIs('admin.profile.*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fa-solid fa-user"></i></span>
                My Profile
            </a>
        </div>

    </nav>

    {{-- Sidebar Footer --}}
    <div class="sidebar-footer">
        <button type="button" id="sidebarInstallAppBtn" style="display:none;align-items:center;gap:12px;padding:9px 14px;margin-bottom:6px;border-radius:10px;color:#c7d2fe;background:rgba(99,102,241,0.18);border:1px solid rgba(99,102,241,0.35);cursor:pointer;font-size:13px;font-weight:600;width:100%;">
            <span style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;border-radius:8px;background:#4f46e5;color:#fff;font-size:13px;flex-shrink:0;">
                <i class="fa-brands fa-android"></i>
            </span>
            Install Android App
        </button>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="w-100" style="display:flex;align-items:center;gap:12px;padding:9px 14px;border-radius:10px;color:rgba(255,255,255,0.6);background:transparent;border:none;cursor:pointer;font-size:13.5px;font-weight:500;transition:all 0.18s;width:100%;" onmouseover="this.style.background='rgba(239,68,68,0.12)';this.style.color='#f87171'" onmouseout="this.style.background='transparent';this.style.color='rgba(255,255,255,0.6)'">
                <span style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;border-radius:8px;background:rgba(239,68,68,0.1);font-size:13px;flex-shrink:0;">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </span>
                Sign Out
            </button>
        </form>
    </div>

</aside>
