<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Canonical grouped permissions catalog covering ALL Admin Panel & Android App features.
     */
    public static function catalog(): array
    {
        return [
            // Dashboard & Reports
            'dashboard.view'          => 'Access Admin Panel & Mobile Dashboard',
            'reports.view'            => 'View analytics, KPIs, and activity logs',
            'logs.view'               => 'View system audit & login history logs',

            // Leads Management
            'leads.view'              => 'View assigned leads & Google Maps profile',
            'leads.view_all'          => 'View all team leads (not just assigned)',
            'leads.create'            => 'Sync / add new leads via API or extension',
            'leads.status'            => 'Update lead pipeline status',
            'leads.assign'            => 'Assign & bulk-assign leads to staff members',
            'leads.audit'             => 'Run Digital Audit & generate/download PDFs',
            'leads.proposals'         => 'Create draft proposals for leads',
            'leads.proposals.approve' => 'Approve final client proposals',
            'leads.export'            => 'Export leads & reports',
            'leads.delete'            => 'Archive, bulk delete, or permanently delete leads',

            // Call Schedules & Reminders
            'calls.view'              => 'View assigned customer call schedules',
            'calls.view_all'          => 'View all team call schedules',
            'calls.manage'            => 'Create, edit, reschedule & complete calls',
            'calls.delete'            => 'Delete scheduled calls',
            'calls.remind_email'      => 'Send email reminders for scheduled calls',

            // Contact Inquiries
            'contacts.view'           => 'View public contact inquiries',
            'contacts.manage'         => 'Reply, mark replied & manage contact inquiries',
            'contacts.delete'         => 'Delete public contact inquiries',

            // Website & Portfolio Content
            'content.manage'          => 'Manage all website & frontend sections (full CMS)',
            'projects.manage'         => 'Create, edit & delete portfolio projects',
            'posts.manage'            => 'Manage blog posts & categories',
            'services.manage'         => 'Manage services catalog & hero/service settings',
            'plans.manage'            => 'Manage pricing plans & packages',
            'testimonials.manage'     => 'Manage client testimonials',
            'videos.manage'           => 'Manage videos & media reels',
            'media.manage'            => 'Manage photo albums & galleries',
            'skills.manage'           => 'Manage skills, stats, process steps & why-choose-us',
            'social_links.manage'     => 'Manage social profile links',

            // Notifications & Push
            'notifications.manage'    => 'Manage push subscriptions & call reminder alerts',

            // Team, Security & Settings
            'profile.manage'          => 'Edit own profile, phone & password',
            'api_tokens.manage'       => 'Generate and revoke Sanctum API tokens',
            'users.manage'            => 'Create, edit, deactivate team users & assign roles',
            'roles.manage'            => 'Manage roles & granular permissions matrix',
            'settings.manage'         => 'Manage site branding, SEO, SMTP & system settings',
        ];
    }

    public function run(): void
    {
        $permissions = self::catalog();

        $permIds = [];
        foreach ($permissions as $name => $desc) {
            $perm = Permission::firstOrCreate(
                ['name' => $name],
                ['description' => $desc]
            );
            if ($perm->description !== $desc) {
                $perm->update(['description' => $desc]);
            }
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
                    'dashboard.view', 'reports.view',
                    'leads.view', 'leads.view_all', 'leads.create', 'leads.status',
                    'leads.assign', 'leads.audit', 'leads.proposals', 'leads.proposals.approve',
                    'leads.export', 'leads.delete',
                    'calls.view', 'calls.view_all', 'calls.manage', 'calls.delete', 'calls.remind_email',
                    'contacts.view', 'contacts.manage',
                    'notifications.manage', 'profile.manage',
                ],
            ],
            'staff' => [
                'description' => 'Team caller/executive — accesses assigned leads, audits & own call reminders',
                'permissions' => [
                    'dashboard.view',
                    'leads.view', 'leads.status', 'leads.audit', 'leads.proposals',
                    'calls.view', 'calls.manage', 'calls.remind_email',
                    'notifications.manage', 'profile.manage',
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
