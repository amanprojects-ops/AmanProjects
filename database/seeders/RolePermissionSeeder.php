<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Core
            'dashboard.view'         => 'Access Admin Panel Dashboard',

            // Leads
            'leads.view'             => 'View assigned leads & Google Maps profile',
            'leads.view_all'         => 'View all team leads (not just assigned)',
            'leads.assign'           => 'Assign & bulk-assign leads to staff members',
            'leads.audit'            => 'Run Digital Audit & generate/download PDFs',
            'leads.proposals'        => 'Create draft proposals for leads',
            'leads.proposals.approve'=> 'Approve final client proposals',
            'leads.delete'           => 'Archive, bulk delete, or permanently delete leads',

            // Calls
            'calls.view'             => 'View assigned customer call schedules',
            'calls.view_all'         => 'View all team call schedules',
            'calls.manage'           => 'Create, edit, reschedule & complete calls',

            // Content & Communication
            'contacts.manage'        => 'Manage public contact inquiries',
            'content.manage'         => 'Manage projects, blogs, services, videos & frontend',

            // Administration
            'api_tokens.manage'      => 'Generate and revoke Sanctum API tokens',
            'users.manage'           => 'Create, edit, deactivate team users & assign roles',
            'roles.manage'           => 'Manage roles & granular permissions matrix',
            'settings.manage'        => 'Manage site branding, SEO, SMTP & system settings',
        ];

        $permIds = [];
        foreach ($permissions as $name => $desc) {
            $perm = Permission::firstOrCreate(
                ['name' => $name],
                ['description' => $desc]
            );
            $permIds[$name] = $perm->id;
        }

        $roles = [
            'super-admin' => [
                'description' => 'Full unrestricted system access',
                'permissions' => array_keys($permissions),
            ],
            'admin' => [
                'description' => 'Administrator with full team, leads, content & settings access',
                'permissions' => array_keys($permissions),
            ],
            'sales-manager' => [
                'description' => 'Manages all leads, assigns staff, audits, proposals & call schedules',
                'permissions' => [
                    'dashboard.view',
                    'leads.view',
                    'leads.view_all',
                    'leads.assign',
                    'leads.audit',
                    'leads.proposals',
                    'leads.proposals.approve',
                    'leads.delete',
                    'calls.view',
                    'calls.view_all',
                    'calls.manage',
                    'contacts.manage',
                ],
            ],
            'staff' => [
                'description' => 'Team caller/executive — accesses assigned leads, audits & own call reminders',
                'permissions' => [
                    'dashboard.view',
                    'leads.view',
                    'leads.audit',
                    'leads.proposals',
                    'calls.view',
                    'calls.manage',
                ],
            ],
        ];

        foreach ($roles as $roleName => $meta) {
            $role = Role::firstOrCreate(
                ['name' => $roleName],
                ['description' => $meta['description']]
            );
            $ids = array_values(array_intersect_key($permIds, array_flip($meta['permissions'])));
            $role->permissions()->syncWithoutDetaching($ids);
        }
    }
}
