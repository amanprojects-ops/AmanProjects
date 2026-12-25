<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RoleAdminController extends Controller
{
    private const SYSTEM_ROLES = ['super-admin', 'admin', 'sales-manager', 'staff'];

    public function index(): View
    {
        $roles = Role::with(['permissions'])->withCount('users')->orderBy('id')->get();
        $permissions = Permission::orderBy('name')->get()->groupBy(function (Permission $p) {
            return explode('.', $p->name)[0] ?? 'general';
        });

        $systemRoles = self::SYSTEM_ROLES;
        return view('admin.roles.index', compact('roles', 'permissions', 'systemRoles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:60',
            'description'   => 'nullable|string|max:255',
            'permissions'   => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $slug = Str::slug($validated['name']);
        if (Role::where('name', $slug)->exists()) {
            return back()->withErrors(['name' => "Role \"{$slug}\" already exists."]);
        }

        $role = Role::create([
            'name'        => $slug,
            'description' => $validated['description'] ?? null,
        ]);

        $role->permissions()->sync($validated['permissions'] ?? []);

        return redirect()->route('admin.roles.index')
            ->with('success', "Role \"{$role->name}\" created with " . count($validated['permissions'] ?? []) . " permission(s).");
    }

    public function updatePermissions(Request $request, int $id): RedirectResponse
    {
        $role = Role::findOrFail($id);
        if ($role->name === 'super-admin' && !$request->user()->isSuperAdmin()) {
            abort(403, 'Only super-admin can modify super-admin permissions.');
        }

        $validated = $request->validate([
            'description'   => 'nullable|string|max:255',
            'permissions'   => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        if ($role->name === 'super-admin') {
            // Super-admin always retains all permissions
            $role->permissions()->sync(Permission::pluck('id')->all());
        } else {
            $role->permissions()->sync($validated['permissions'] ?? []);
        }

        if (array_key_exists('description', $validated)) {
            $role->update(['description' => $validated['description']]);
        }

        return redirect()->route('admin.roles.index')
            ->with('success', "Permissions updated for role \"{$role->name}\".");
    }

    public function destroy(int $id): RedirectResponse
    {
        $role = Role::withCount('users')->findOrFail($id);
        if (in_array($role->name, self::SYSTEM_ROLES, true)) {
            return back()->withErrors(['role' => 'Core system roles cannot be deleted.']);
        }
        if ($role->users_count > 0) {
            return back()->withErrors(['role' => "Reassign {$role->users_count} user(s) before deleting \"{$role->name}\"."]);
        }

        $name = $role->name;
        $role->permissions()->detach();
        $role->delete();

        return redirect()->route('admin.roles.index')
            ->with('success', "Role \"{$name}\" deleted.");
    }
}
