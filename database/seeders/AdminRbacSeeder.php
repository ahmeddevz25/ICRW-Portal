<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Helpers\ActivityLogger;

class AdminRbacSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Define Permissions by Module
        $modules = [
            'Users Management' => [
                ['name' => 'View Users', 'slug' => 'users.view', 'desc' => 'Can view list of all users and profiles'],
                ['name' => 'Create Users', 'slug' => 'users.create', 'desc' => 'Can add new administrators and users'],
                ['name' => 'Edit Users', 'slug' => 'users.edit', 'desc' => 'Can update user profiles and status'],
                ['name' => 'Delete Users', 'slug' => 'users.delete', 'desc' => 'Can delete or deactivate user accounts'],
            ],
            'Roles Management' => [
                ['name' => 'View Roles', 'slug' => 'roles.view', 'desc' => 'Can view roles and assigned privileges'],
                ['name' => 'Create Roles', 'slug' => 'roles.create', 'desc' => 'Can create new administrative roles'],
                ['name' => 'Edit Roles', 'slug' => 'roles.edit', 'desc' => 'Can edit role permissions and details'],
                ['name' => 'Delete Roles', 'slug' => 'roles.delete', 'desc' => 'Can remove non-system roles'],
            ],
            'Permissions Management' => [
                ['name' => 'View Permissions', 'slug' => 'permissions.view', 'desc' => 'Can view permissions matrix'],
                ['name' => 'Assign Permissions', 'slug' => 'permissions.assign', 'desc' => 'Can assign permissions to roles'],
            ],
            'Audit & Activity Logs' => [
                ['name' => 'View Activity Logs', 'slug' => 'logs.view', 'desc' => 'Can inspect system action audit trail'],
                ['name' => 'Clear Activity Logs', 'slug' => 'logs.clear', 'desc' => 'Can clear or prune legacy logs'],
            ],
            'System Operations' => [
                ['name' => 'Clear Cache', 'slug' => 'system.cache_clear', 'desc' => 'Can trigger route, view, and config cache clear'],
                ['name' => 'System Settings', 'slug' => 'system.settings', 'desc' => 'Can manage portal application settings'],
            ],
            'Content Management (CMS)' => [
                ['name' => 'View CMS Pages & Sections', 'slug' => 'cms.view', 'desc' => 'Can view website pages, sections, and SEO configuration'],
                ['name' => 'Create CMS Pages & Sections', 'slug' => 'cms.create', 'desc' => 'Can create new dynamic pages and page sections'],
                ['name' => 'Edit CMS Pages & Sections', 'slug' => 'cms.edit', 'desc' => 'Can edit content, images, alt tags, and SEO metadata'],
                ['name' => 'Delete CMS Pages & Sections', 'slug' => 'cms.delete', 'desc' => 'Can delete custom CMS pages and sections'],
            ],
            'Site Settings & Global SEO' => [
                ['name' => 'View Site Settings', 'slug' => 'settings.view', 'desc' => 'Can view global branding, contact, and SEO settings'],
                ['name' => 'Edit Site Settings', 'slug' => 'settings.edit', 'desc' => 'Can update logo, social links, contact info, and global SEO tags'],
            ],
            'Curriculum & Academic Topics' => [
                ['name' => 'View Curriculum Topics', 'slug' => 'curriculum.view', 'desc' => 'Can view curriculum offerings and syllabus topics'],
                ['name' => 'Create Curriculum Topics', 'slug' => 'curriculum.create', 'desc' => 'Can add new syllabus topics to academic streams'],
                ['name' => 'Edit Curriculum Topics', 'slug' => 'curriculum.edit', 'desc' => 'Can edit topic modules, outcomes, and syllabuses'],
                ['name' => 'Delete Curriculum Topics', 'slug' => 'curriculum.delete', 'desc' => 'Can archive or delete curriculum topics'],
            ],
            'Workshops Management' => [
                ['name' => 'View Workshops', 'slug' => 'workshops.view', 'desc' => 'Can view workshops list and catalog'],
                ['name' => 'Create Workshops', 'slug' => 'workshops.create', 'desc' => 'Can create and schedule new masterclasses'],
                ['name' => 'Edit Workshops', 'slug' => 'workshops.edit', 'desc' => 'Can edit workshop syllabus, seats, timings and fees'],
                ['name' => 'Delete Workshops', 'slug' => 'workshops.delete', 'desc' => 'Can delete or archive workshops'],
            ],
            'Workshop Registrations & Payments' => [
                ['name' => 'View Registrations', 'slug' => 'registrations.view', 'desc' => 'Can inspect student enrollments and payment statuses'],
                ['name' => 'Verify Payments', 'slug' => 'registrations.verify', 'desc' => 'Can approve or reject student fee payment slips'],
                ['name' => 'Export Registrations', 'slug' => 'registrations.export', 'desc' => 'Can export attendee roster to CSV/Excel'],
            ],
        ];

        $allPermissionIds = [];

        foreach ($modules as $moduleName => $permissions) {
            foreach ($permissions as $p) {
                $perm = Permission::updateOrCreate(
                    ['slug' => $p['slug']],
                    [
                        'module'      => $moduleName,
                        'name'        => $p['name'],
                        'description' => $p['desc'],
                    ]
                );
                $allPermissionIds[] = $perm->id;
            }
        }

        // 2. Define Roles
        $superAdminRole = Role::updateOrCreate(
            ['slug' => 'super-admin'],
            [
                'name'        => 'Super Administrator',
                'description' => 'Unrestricted master control across all modules and audit systems',
                'is_system'   => true,
                'priority'    => 1,
            ]
        );
        $superAdminRole->permissions()->sync($allPermissionIds);

        $academicAdminRole = Role::updateOrCreate(
            ['slug' => 'academic-admin'],
            [
                'name'        => 'Academic Administrator',
                'description' => 'Manages users, faculty, workshops, and general operations',
                'is_system'   => false,
                'priority'    => 2,
            ]
        );
        // Academic admin permissions
        $academicPermSlugs = [
            'users.view', 'users.create', 'users.edit',
            'roles.view', 'logs.view', 'system.cache_clear',
            'cms.view', 'cms.create', 'cms.edit', 'settings.view',
            'curriculum.view', 'curriculum.create', 'curriculum.edit',
            'workshops.view', 'workshops.create', 'workshops.edit',
            'registrations.view', 'registrations.verify',
        ];
        $academicPermIds = Permission::whereIn('slug', $academicPermSlugs)->pluck('id')->toArray();
        $academicAdminRole->permissions()->sync($academicPermIds);

        $studentRole = Role::updateOrCreate(
            ['slug' => 'student'],
            [
                'name'        => 'Student',
                'description' => 'Enrolled student with access to Student Virtual Campus & Dashboard',
                'is_system'   => true,
                'priority'    => 5,
            ]
        );

        $auditorRole = Role::updateOrCreate(
            ['slug' => 'auditor'],
            [
                'name'        => 'Compliance & Auditor',
                'description' => 'Read-only access to users, roles, and audit activity records',
                'is_system'   => false,
                'priority'    => 3,
            ]
        );
        $auditorPermSlugs = ['users.view', 'roles.view', 'permissions.view', 'logs.view'];
        $auditorPermIds = Permission::whereIn('slug', $auditorPermSlugs)->pluck('id')->toArray();
        $auditorRole->permissions()->sync($auditorPermIds);

        // 3. Create Default Super Admin & Distinguished Faculty Accounts
        $admin = User::updateOrCreate(
            ['email' => 'admin@icrw.net'],
            [
                'name'              => 'ICRW Super Admin',
                'password'          => Hash::make('Admin@12345'),
                'is_active'         => true,
                'email_verified_at' => now(),
            ]
        );
        $admin->roles()->sync([$superAdminRole->id]);

        $faculty1 = User::updateOrCreate(
            ['email' => 'syrrina@icrw.net'],
            [
                'name'              => 'Dr. Syrrina Ahsan Ali Haque',
                'password'          => Hash::make('Faculty@12345'),
                'phone'             => '+92 300 1234279',
                'education'         => 'Postdoc Fellow (USA)',
                'avatar'            => 'index/assets/faculty_syrrina.jpg',
                'is_active'         => true,
                'email_verified_at' => now(),
            ]
        );
        $faculty1->roles()->sync([$academicAdminRole->id]);

        $faculty2 = User::updateOrCreate(
            ['email' => 'amber@icrw.net'],
            [
                'name'              => 'Ms. Amber Arif',
                'password'          => Hash::make('Faculty@12345'),
                'phone'             => '+1 647 1234567',
                'education'         => 'MS Computer Science',
                'avatar'            => 'index/assets/faculty_amber.jpg',
                'is_active'         => true,
                'email_verified_at' => now(),
            ]
        );
        $faculty2->roles()->sync([$academicAdminRole->id]);

        // 4. Initial Audit Log
        ActivityLogger::log(
            'System',
            'INITIALIZE',
            'Database initialized with RBAC roles, permissions, and Super Admin account.',
            null,
            ['super_admin' => 'admin@icrw.net'],
            $admin->id
        );
    }
}
