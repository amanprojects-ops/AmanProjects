<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TeamApiController extends Controller
{
    private const SYSTEM_ROLES = ['super-admin', 'admin', 'sales-manager', 'staff'];

    public function usersIndex(Request $request): JsonResponse
    {
        $this->ensureAdminPermission($request, 'users.manage');

        $query = User::with('roles:id,name,description')->withCount('assignedLeads');
        if (Schema::hasTable('lead_call_schedules')) {
            $query->withCount('callSchedules');
        }
        if ($request->filled('search')) {
            $term = trim($request->search);
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('email', 'like', "%{$term}%")
                  ->orWhere('phone', 'like', "%{$term}%");
            });
        }
        if ($request->filled('role')) {
            $query->whereHas('roles', fn ($r) => $r->where('name', $request->role));
        }

        $users = $query->orderBy('id')->get()->map(fn (User $u) => [
            'id'                   => $u->id,
            'name'                 => $u->name,
            'email'                => $u->email,
            'phone'                => $u->phone ?? '',
            'is_active'            => (bool) ($u->is_active ?? true),
            'assigned_leads_count' => (int) ($u->assigned_leads_count ?? 0),
            'call_schedules_count' => (int) ($u->call_schedules_count ?? 0),
            'roles'                => $u->roles->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->values(),
        ])->values();

        $roles = Role::orderBy('name')->get(['id', 'name', 'description']);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'users' => $users,
                'roles' => $roles,
            ],
        ]);
    }

    public function usersStore(Request $request): JsonResponse
    {
        $this->ensureAdminPermission($request, 'users.manage');

        $validated = $request->validate([
            'name'      => 'required|string|max:120',
            'email'     => 'required|email|max:150|unique:users,email',
            'phone'     => 'nullable|string|max:30',
            'password'  => 'required|string|min:6',
            'role_ids'  => 'required|array|min:1',
            'role_ids.*'=> 'exists:roles,id',
            'is_active' => 'nullable|boolean',
        ]);

        $roleIds = $this->filterAssignableRoleIds($validated['role_ids'], $request->user());
        if (empty($roleIds)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'You do not have permission to assign the selected role(s). Choose Admin, Sales Manager, or Staff.',
            ], 422);
        }
        $data = [
            'name'     => $validated['name'],
            'email'    => strtolower(trim($validated['email'])),
            'password' => $validated['password'],
        ];
        if (Schema::hasColumn('users', 'phone')) {
            $data['phone'] = $validated['phone'] ?? null;
        }
        if (Schema::hasColumn('users', 'is_active')) {
            $data['is_active'] = array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true;
        }

        $user = User::create($data);
        $user->roles()->sync($roleIds);

        return response()->json([
            'status'  => 'success',
            'message' => "Team member \"{$user->name}\" created.",
            'data'    => ['id' => $user->id],
        ], 201);
    }

    public function usersUpdate(Request $request, int $id): JsonResponse
    {
        $this->ensureAdminPermission($request, 'users.manage');
        $user = User::with('roles')->findOrFail($id);

        $validated = $request->validate([
            'name'      => 'required|string|max:120',
            'email'     => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone'     => 'nullable|string|max:30',
            'password'  => 'nullable|string|min:6',
            'role_ids'  => 'required|array|min:1',
            'role_ids.*'=> 'exists:roles,id',
            'is_active' => 'nullable|boolean',
        ]);

        $roleIds = $this->filterAssignableRoleIds($validated['role_ids'], $request->user(), $user);
        if (empty($roleIds)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'At least one assignable role must remain selected.',
            ], 422);
        }
        $data = [
            'name'  => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
        ];
        if (!empty($validated['password'])) {
            $data['password'] = $validated['password'];
        }
        if (Schema::hasColumn('users', 'phone')) {
            $data['phone'] = $validated['phone'] ?? null;
        }
        if (Schema::hasColumn('users', 'is_active') && $user->id !== $request->user()->id && array_key_exists('is_active', $validated)) {
            $data['is_active'] = (bool) $validated['is_active'];
        }

        $user->update($data);
        $user->roles()->sync($roleIds);

        return response()->json([
            'status'  => 'success',
            'message' => "Team member \"{$user->name}\" updated.",
        ]);
    }

    public function usersToggleActive(Request $request, int $id): JsonResponse
    {
        $this->ensureAdminPermission($request, 'users.manage');
        $user = User::findOrFail($id);
        if ($user->id === $request->user()->id) {
            return response()->json(['status' => 'error', 'message' => 'You cannot deactivate your own account.'], 422);
        }
        if ($user->isSuperAdmin() && !$request->user()->isSuperAdmin()) {
            abort(403, 'Only a super-admin can modify another super-admin.');
        }

        $user->update(['is_active' => !($user->is_active ?? true)]);
        return response()->json([
            'status'  => 'success',
            'message' => $user->is_active ? "User \"{$user->name}\" activated." : "User \"{$user->name}\" deactivated.",
            'data'    => ['is_active' => (bool) $user->is_active],
        ]);
    }

    public function usersDestroy(Request $request, int $id): JsonResponse
    {
        $this->ensureAdminPermission($request, 'users.manage');
        $user = User::findOrFail($id);
        if ($user->id === $request->user()->id) {
            return response()->json(['status' => 'error', 'message' => 'You cannot delete your own account.'], 422);
        }
        if ($user->isSuperAdmin() && !$request->user()->isSuperAdmin()) {
            abort(403, 'Only a super-admin can delete another super-admin.');
        }
        $name = $user->name;
        $user->roles()->detach();
        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'status'  => 'success',
            'message' => "User \"{$name}\" deleted.",
        ]);
    }

    public function rolesIndex(Request $request): JsonResponse
    {
        $this->ensureAdminPermission($request, 'roles.manage');

        // Guarantee every canonical feature permission exists even if seeder wasn't re-run after pull
        foreach (\Database\Seeders\RolePermissionSeeder::catalog() as $permName => $permDesc) {
            Permission::firstOrCreate(
                ['name' => $permName],
                ['description' => $permDesc]
            );
        }

        $roles = Role::with('permissions:id,name,description')->withCount('users')->orderBy('id')->get()->map(fn (Role $r) => [
            'id'               => $r->id,
            'name'             => $r->name,
            'description'      => $r->description ?? '',
            'users_count'      => (int) $r->users_count,
            'is_system'        => in_array($r->name, self::SYSTEM_ROLES, true),
            'permissions'      => $r->permissions->pluck('id')->values(),
            'permission_names' => $r->permissions->pluck('name')->values(),
        ])->values();

        $permissions = Permission::orderBy('name')->get(['id', 'name', 'description'])->map(function (Permission $p) {
            $prefix = explode('.', $p->name)[0] ?? 'general';
            return [
                'id'          => $p->id,
                'name'        => $p->name,
                'description' => $p->description ?? '',
                'group'       => $this->groupLabel($prefix),
            ];
        })->values();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'roles'       => $roles,
                'permissions' => $permissions,
            ],
        ]);
    }

    private function groupLabel(string $prefix): string
    {
        return match ($prefix) {
            'dashboard', 'reports', 'logs' => 'Dashboard & Reports',
            'leads'                        => 'Leads Pipeline & Audits',
            'calls'                        => 'Call Schedules & Reminders',
            'contacts'                     => 'Contact Inquiries',
            'content', 'projects', 'posts', 'services', 'plans',
            'testimonials', 'videos', 'media', 'skills', 'social_links'
                                           => 'Website & CMS Content',
            'notifications'                => 'Notifications & Push',
            'users', 'roles', 'api_tokens', 'settings', 'profile'
                                           => 'Team, Security & Settings',
            default                        => 'General',
        };
    }

    public function rolesStore(Request $request): JsonResponse
    {
        $this->ensureAdminPermission($request, 'roles.manage');

        $validated = $request->validate([
            'name'             => 'required|string|max:60',
            'description'      => 'nullable|string|max:255',
            'permission_ids'   => 'nullable|array',
            'permission_ids.*' => 'exists:permissions,id',
        ]);

        $slug = Str::slug($validated['name']);
        if (Role::where('name', $slug)->exists()) {
            return response()->json(['status' => 'error', 'message' => "Role \"{$slug}\" already exists."], 422);
        }

        $role = Role::create([
            'name'        => $slug,
            'description' => $validated['description'] ?? null,
        ]);
        $role->permissions()->sync($validated['permission_ids'] ?? []);

        return response()->json([
            'status'  => 'success',
            'message' => "Role \"{$role->name}\" created.",
            'data'    => ['id' => $role->id],
        ], 201);
    }

    public function rolesUpdatePermissions(Request $request, int $id): JsonResponse
    {
        $this->ensureAdminPermission($request, 'roles.manage');
        $role = Role::findOrFail($id);
        if ($role->name === 'super-admin' && !$request->user()->isSuperAdmin()) {
            abort(403, 'Only super-admin can modify super-admin permissions.');
        }

        $validated = $request->validate([
            'description'      => 'nullable|string|max:255',
            'permission_ids'   => 'nullable|array',
            'permission_ids.*' => 'exists:permissions,id',
        ]);

        if ($role->name === 'super-admin') {
            $role->permissions()->sync(Permission::pluck('id')->all());
        } else {
            $role->permissions()->sync($validated['permission_ids'] ?? []);
        }
        if (array_key_exists('description', $validated)) {
            $role->update(['description' => $validated['description']]);
        }

        return response()->json([
            'status'  => 'success',
            'message' => "Permissions updated for \"{$role->name}\".",
        ]);
    }

    public function rolesDestroy(Request $request, int $id): JsonResponse
    {
        $this->ensureAdminPermission($request, 'roles.manage');
        $role = Role::withCount('users')->findOrFail($id);
        if (in_array($role->name, self::SYSTEM_ROLES, true)) {
            return response()->json(['status' => 'error', 'message' => 'Core system roles cannot be deleted.'], 422);
        }
        if ($role->users_count > 0) {
            return response()->json(['status' => 'error', 'message' => "Reassign {$role->users_count} user(s) first."], 422);
        }

        $name = $role->name;
        $role->permissions()->detach();
        $role->delete();

        return response()->json([
            'status'  => 'success',
            'message' => "Role \"{$name}\" deleted.",
        ]);
    }

    private function ensureAdminPermission(Request $request, string $permission): void
    {
        $user = $request->user();
        if (!$user || (!$user->isAdmin() && !$user->hasPermission($permission))) {
            abort(403, "Missing permission: {$permission}");
        }
    }

    private function filterAssignableRoleIds(array $roleIds, User $actor, ?User $target = null): array
    {
        $superAdminRole = Role::where('name', 'super-admin')->first();
        if ($superAdminRole && !$actor->isSuperAdmin()) {
            $roleIds = array_values(array_diff($roleIds, [$superAdminRole->id]));
            if ($target && $target->isSuperAdmin()) {
                $roleIds[] = $superAdminRole->id;
            }
        }
        return array_values(array_unique($roleIds));
    }
}
