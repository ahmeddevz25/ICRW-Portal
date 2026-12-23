<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Models\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\AdminRbacSeeder;
use Inertia\Testing\AssertableInertia as Assert;

class AdminPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AdminRbacSeeder::class);
    }

    public function test_admin_login_screen_renders_successfully(): void
    {
        $response = $this->get('/admin/login');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page->component('Admin/Auth/Login'));
    }

    public function test_unauthenticated_user_cannot_access_admin_dashboard(): void
    {
        $response = $this->get('/admin/dashboard');
        $response->assertRedirect('/admin/login');
    }

    public function test_super_admin_can_login_and_access_dashboard(): void
    {
        $admin = User::where('email', 'admin@icrw.net')->first();
        $this->assertNotNull($admin);

        $loginResponse = $this->post('/admin/login', [
            'email'    => 'admin@icrw.net',
            'password' => 'Admin@12345',
        ]);

        $loginResponse->assertRedirect('/admin/dashboard');

        $this->assertAuthenticatedAs($admin);

        $dashboardResponse = $this->actingAs($admin)->get('/admin/dashboard');
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->has('kpis')
            ->has('visitorStats')
        );
    }

    public function test_super_admin_can_access_users_management(): void
    {
        $admin = User::where('email', 'admin@icrw.net')->first();

        $response = $this->actingAs($admin)->get('/admin/users');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Users/Index')
            ->has('roles')
        );
    }

    public function test_super_admin_can_access_roles_management(): void
    {
        $admin = User::where('email', 'admin@icrw.net')->first();

        $response = $this->actingAs($admin)->get('/admin/roles');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Roles/Index')
            ->has('roles')
            ->has('groupedPermissions')
        );
    }

    public function test_admin_can_update_role_permissions(): void
    {
        $admin = User::where('email', 'admin@icrw.net')->first();
        $role = Role::where('slug', 'super-admin')->first();

        $permIds = Permission::whereIn('slug', ['users.view', 'roles.view'])->pluck('id')->map(fn($id) => (string) $id)->toArray();

        $response = $this->actingAs($admin)->postJson("/roles/{$role->id}/update", [
            'name'        => 'Super Administrator',
            'permissions' => $permIds,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertEquals(2, $role->fresh()->permissions()->count());
    }

    public function test_revoking_permission_from_role_blocks_access_and_hides_menu(): void
    {
        $admin = User::where('email', 'admin@icrw.net')->first();
        $role = Role::where('slug', 'super-admin')->first();

        // Initially has cms.view and can access CMS
        $this->actingAs($admin)->get('/admin/cms/pages')->assertStatus(200);

        // Revoke cms permissions from role (keep only users.view & roles.view)
        $permIds = Permission::whereIn('slug', ['users.view', 'roles.view'])->pluck('id')->toArray();
        $role->permissions()->sync($permIds);

        // Now cms.view is revoked
        $this->assertFalse($admin->fresh()->hasPermission('cms.view'));

        // Route is blocked with 403 Forbidden
        $this->actingAs($admin->fresh())->get('/admin/cms/pages')->assertStatus(403);

        // Sidebar does not show Pages & Sections
        $dashboardResponse = $this->actingAs($admin->fresh())->get('/admin/dashboard');
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertDontSee('Pages &amp; Sections');
    }

    public function test_super_admin_can_access_permissions_management(): void
    {
        $admin = User::where('email', 'admin@icrw.net')->first();

        $response = $this->actingAs($admin)->get('/admin/permissions');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Permissions/Index')
            ->has('permissions')
        );

        // Verify DataTables AJAX endpoint
        $ajaxResponse = $this->actingAs($admin)->getJson('/admin/permissions');
        $ajaxResponse->assertStatus(200);
        $ajaxResponse->assertJsonStructure(['data', 'recordsTotal']);
    }

    public function test_super_admin_can_access_activity_logs(): void
    {
        $admin = User::where('email', 'admin@icrw.net')->first();

        $response = $this->actingAs($admin)->get('/admin/logs');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Logs/Index')
            ->has('modules')
            ->has('actions')
        );
    }

    public function test_cache_clear_endpoint_returns_json_success(): void
    {
        $admin = User::where('email', 'admin@icrw.net')->first();

        $response = $this->actingAs($admin)->postJson('/admin/cache-clear');
        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
    }

    public function test_idle_session_timeout_automatically_logs_out_admin(): void
    {
        $admin = User::where('email', 'admin@icrw.net')->first();

        // Keep-alive refreshes session cleanly
        $this->actingAs($admin)
            ->postJson('/admin/keep-alive')
            ->assertStatus(200)
            ->assertJson(['status' => true]);

        // Simulate 20 minutes of inactivity (exceeds 15-minute default)
        $response = $this->actingAs($admin)
            ->withSession(['admin_last_activity' => now()->subMinutes(20)->timestamp])
            ->get('/admin/dashboard');

        $response->assertRedirect('/admin/login');
        $this->assertGuest();

        $this->assertTrue(
            ActivityLog::where('action', 'IDLE_TIMEOUT_LOGOUT')->where('user_id', $admin->id)->exists()
        );
    }
}
