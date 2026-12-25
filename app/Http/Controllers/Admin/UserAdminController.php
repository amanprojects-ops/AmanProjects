<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserAdminController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::with('roles')->withCount('assignedLeads');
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
            $roleName = $request->role;
            $query->whereHas('roles', fn ($r) => $r->where('name', $roleName));
        }

        $users = $query->orderBy('id')->paginate(20)->withQueryString();
        $roles = Role::orderBy('name')->get();

        $stats = [
            'total'  => User::count(),
            'active' => Schema::hasColumn('users', 'is_active') ? User::where('is_active', true)->count() : User::count(),
            'admins' => User::whereHas('roles', fn ($r) => $r->whereIn('name', ['super-admin', 'admin']))->count(),
            'staff'  => User::whereHas('roles', fn ($r) => $r->whereIn('name', ['sales-manager', 'staff']))->count(),
        ];

        return view('admin.users.index', compact('users', 'roles', 'stats'));
    }

    public function create(): View
    {
        $user = new User();
        $user->is_active = true;
        $roles = Role::with('permissions')->orderBy('name')->get();
        return view('admin.users.form', compact('user', 'roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'      => 'required|string|max:120',
            'email'     => 'required|email|max:150|unique:users,email',
            'phone'     => 'nullable|string|max:30',
            'password'  => 'required|string|min:6|confirmed',
            'roles'     => 'required|array|min:1',
            'roles.*'   => 'exists:roles,id',
            'is_active' => 'nullable|boolean',
        ]);

        // Prevent non-super-admins from assigning super-admin role
        $roleIds = $this->filterAssignableRoleIds($validated['roles'], $request->user());

        $data = [
            'name'     => $validated['name'],
            'email'    => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
        ];
        if (Schema::hasColumn('users', 'phone')) {
            $data['phone'] = $validated['phone'] ?? null;
        }
        if (Schema::hasColumn('users', 'is_active')) {
            $data['is_active'] = $request->boolean('is_active', true);
        }

        $user = User::create($data);
        $user->roles()->sync($roleIds);

        return redirect()->route('admin.users.index')
            ->with('success', "Team member \"{$user->name}\" created successfully.");
    }

    public function edit(int $id): View
    {
        $user = User::with('roles')->findOrFail($id);
        $roles = Role::with('permissions')->orderBy('name')->get();
        return view('admin.users.form', compact('user', 'roles'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $user = User::with('roles')->findOrFail($id);

        $validated = $request->validate([
            'name'      => 'required|string|max:120',
            'email'     => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone'     => 'nullable|string|max:30',
            'password'  => 'nullable|string|min:6|confirmed',
            'roles'     => 'required|array|min:1',
            'roles.*'   => 'exists:roles,id',
            'is_active' => 'nullable|boolean',
        ]);

        $roleIds = $this->filterAssignableRoleIds($validated['roles'], $request->user(), $user);

        $data = [
            'name'  => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
        ];
        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }
        if (Schema::hasColumn('users', 'phone')) {
            $data['phone'] = $validated['phone'] ?? null;
        }
        if (Schema::hasColumn('users', 'is_active')) {
            // Never allow self-deactivation
            $data['is_active'] = $user->id === $request->user()->id
                ? true
                : $request->boolean('is_active', true);
        }

        $user->update($data);
        $user->roles()->sync($roleIds);

        return redirect()->route('admin.users.index')
            ->with('success', "Team member \"{$user->name}\" updated successfully.");
    }

    public function toggleActive(Request $request, int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'You cannot deactivate your own account.']);
        }
        if ($user->isSuperAdmin() && !$request->user()->isSuperAdmin()) {
            abort(403, 'Only a super-admin can modify another super-admin.');
        }

        if (Schema::hasColumn('users', 'is_active')) {
            $user->update(['is_active' => !$user->is_active]);
            $state = $user->is_active ? 'activated' : 'deactivated';
            return back()->with('success', "User \"{$user->name}\" {$state}.");
        }

        return back()->withErrors(['user' => 'Run php artisan migrate first to add is_active column.']);
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'You cannot delete your own account.']);
        }
        if ($user->isSuperAdmin()) {
            $superCount = User::whereHas('roles', fn ($q) => $q->where('name', 'super-admin'))->count();
            if ($superCount <= 1 || !$request->user()->isSuperAdmin()) {
                return back()->withErrors(['user' => 'Cannot delete the last super-admin account.']);
            }
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', "User \"{$name}\" removed.");
    }

    private function filterAssignableRoleIds(array $roleIds, User $actor, ?User $target = null): array
    {
        if ($actor->isSuperAdmin()) {
            return $roleIds;
        }
        $superAdminRoleId = Role::where('name', 'super-admin')->value('id');
        $filtered = array_filter($roleIds, fn ($rid) => (int) $rid !== (int) $superAdminRoleId);
        // Preserve existing super-admin role if editing an existing super-admin
        if ($target && $target->isSuperAdmin() && $superAdminRoleId) {
            $filtered[] = $superAdminRoleId;
        }
        return array_values(array_unique($filtered));
    }
}
