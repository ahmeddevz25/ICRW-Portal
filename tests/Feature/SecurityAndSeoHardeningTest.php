<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Permission;
use App\Models\User;
use App\Models\Workshop;
use App\Models\CurriculumTopic;
use Database\Seeders\AdminRbacSeeder;
use Database\Seeders\CmsContentSeeder;
use Database\Seeders\WorkshopContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SecurityAndSeoHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $limitedAdmin;
    protected User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AdminRbacSeeder::class);
        $this->seed(CmsContentSeeder::class);
        $this->seed(WorkshopContentSeeder::class);

        $this->superAdmin = User::where('email', 'admin@icrw.net')->firstOrFail();

        // Create a limited admin with ONLY users.edit & roles.edit (no users.view, no settings.edit, not super-admin)
        $limitedRole = Role::create([
            'name'        => 'Limited Editor',
            'slug'        => 'limited-editor',
            'description' => 'Testing restricted permissions',
            'is_system'   => false,
            'priority'    => 50,
        ]);
        $editPerms = Permission::whereIn('slug', ['users.edit', 'users.create', 'roles.edit'])->pluck('id');
        $limitedRole->permissions()->sync($editPerms);

        $this->limitedAdmin = User::create([
            'name'      => 'Limited Admin',
            'email'     => 'limited@icrw.net',
            'password'  => Hash::make('Secret@123'),
            'is_active' => true,
        ]);
        $this->limitedAdmin->roles()->sync([$limitedRole->id]);

        // Create a student account
        $studentRole = Role::firstOrCreate(['slug' => 'student'], ['name' => 'Student']);
        $this->student = User::create([
            'name'      => 'Student Tester',
            'email'     => 'student.test@example.com',
            'password'  => Hash::make('Secret@123'),
            'is_active' => true,
        ]);
        $this->student->roles()->sync([$studentRole->id]);
    }

    public function test_security_headers_are_attached_to_responses()
    {
        $response = $this->get(route('home'));
        $response->assertStatus(200);
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    public function test_rbac_permission_bypass_on_alias_and_demo_routes_is_blocked()
    {
        $this->actingAs($this->limitedAdmin)->get('/admin/users-list')->assertStatus(403);
        $this->actingAs($this->limitedAdmin)->get('/admin/roles-list')->assertStatus(403);
        $this->actingAs($this->limitedAdmin)->get('/admin/perms-list')->assertStatus(403);
        $this->actingAs($this->limitedAdmin)->get('/demo/admin/users')->assertStatus(403);
        $this->actingAs($this->limitedAdmin)->get('/demo/admin/roles')->assertStatus(403);
        $this->actingAs($this->limitedAdmin)->get('/demo/admin/permissions')->assertStatus(403);
        $this->actingAs($this->limitedAdmin)->get('/demo/admin/logs')->assertStatus(403);
        $this->actingAs($this->limitedAdmin)->post('/site-down')->assertStatus(403);
        $this->actingAs($this->limitedAdmin)->get('/clear-cache')->assertStatus(403);
    }

    public function test_destructive_routes_reject_get_requests()
    {
        $this->actingAs($this->superAdmin)->get('/users/delete/' . $this->student->id)->assertStatus(405);
        $this->actingAs($this->superAdmin)->get('/site-down')->assertStatus(405);
        $this->actingAs($this->superAdmin)->get('/site-up')->assertStatus(405);
    }

    public function test_non_super_admin_cannot_escalate_to_super_admin_or_modify_super_admin()
    {
        $superAdminRole = Role::where('slug', 'super-admin')->firstOrFail();

        // Cannot assign super-admin role to a newly created user
        $createRes = $this->actingAs($this->limitedAdmin)->postJson(route('users.store'), [
            'name'     => 'Rogue Admin',
            'email'    => 'rogue@icrw.net',
            'password' => 'Secret@123',
            'role'     => 'super-admin',
        ]);
        $createRes->assertStatus(403);
        $this->assertDatabaseMissing('users', ['email' => 'rogue@icrw.net']);

        // Cannot edit Super Admin user account
        $editRes = $this->actingAs($this->limitedAdmin)->putJson(route('users.update', $this->superAdmin->id), [
            'name'  => 'Hacked Name',
            'email' => $this->superAdmin->email,
        ]);
        $editRes->assertStatus(403);

        // Cannot modify Super Admin role permissions
        $roleEditRes = $this->actingAs($this->limitedAdmin)->postJson(route('roles.update', $superAdminRole->id), [
            'name'        => 'Super Administrator',
            'permissions' => [],
        ]);
        $roleEditRes->assertStatus(403);
    }

    public function test_student_cannot_authenticate_through_admin_login()
    {
        $response = $this->post(route('login.submit'), [
            'email'    => $this->student->email,
            'password' => 'Secret@123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_public_enrollment_prevents_case_duplicate_bypass_and_does_not_mutate_existing_user()
    {
        Mail::fake();
        $workshop = Workshop::where('is_active', true)->firstOrFail();

        // Guest registers with an existing admin email -> should NOT attach student role or mutate profile
        $hadStudentRole = $this->superAdmin->hasRole('student');
        $originalPhone = $this->superAdmin->phone;

        $firstRes = $this->postJson(route('public.workshops.enroll'), [
            'workshop_id'   => $workshop->id,
            'student_name'  => 'Spoofed Name',
            'student_email' => 'ADMIN@ICRW.NET',
            'student_phone' => '03999999999',
            'student_education' => 'Spoof Education',
        ]);

        $firstRes->assertStatus(200);
        $firstRes->assertJson(['success' => true, 'is_new_account' => false]);

        $this->superAdmin->refresh();
        $this->assertEquals($hadStudentRole, $this->superAdmin->hasRole('student'));
        $this->assertEquals($originalPhone, $this->superAdmin->phone);

        // Case-variant duplicate email MUST be blocked
        $dupRes = $this->postJson(route('public.workshops.enroll'), [
            'workshop_id'   => $workshop->id,
            'student_name'  => 'Duplicate Attempt',
            'student_email' => 'admin@icrw.net',
            'student_phone' => '03111111111',
        ]);
        $dupRes->assertStatus(422);
        $dupRes->assertJson(['is_already_enrolled' => true]);
    }

    public function test_seo_noindex_on_demo_and_student_and_dynamic_meta_on_workshop_details_and_sitemap()
    {
        // Demo staging subfolder must emit noindex, nofollow
        $demoRes = $this->get('/demo');
        $demoRes->assertStatus(200);
        $demoRes->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        // Student dashboard must emit noindex, nofollow
        $dashRes = $this->actingAs($this->student)->get(route('student.dashboard'));
        $dashRes->assertStatus(200);
        $dashRes->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        // Workshop details must emit dynamic title for requested topic
        $topic = CurriculumTopic::where('is_active', true)->firstOrFail();
        $wsRes = $this->get(route('workshop.details', ['id' => $topic->code ?: $topic->slug]));
        $wsRes->assertStatus(200);
        $wsRes->assertSee('<title inertia>' . e($topic->title) . ' | ICRW Masterclass</title>', false);

        // Sitemap must include curriculum detail URLs
        $sitemapRes = $this->get(route('sitemap'));
        $sitemapRes->assertStatus(200);
        $sitemapRes->assertSee('workshop-details?id=' . urlencode($topic->code ?: $topic->slug), false);
    }
}
