<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Models\Workshop;
use App\Models\CurriculumTopic;
use App\Models\WorkshopCategory;
use App\Models\WorkshopRegistration;
use App\Mail\WorkshopRegistrationMail;
use App\Mail\WorkshopPaymentVerifiedMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Database\Seeders\AdminRbacSeeder;
use Database\Seeders\CmsContentSeeder;
use Database\Seeders\WorkshopContentSeeder;
use Tests\TestCase;

class WorkshopSystemTest extends TestCase
{
    use RefreshDatabase;

    protected $superAdmin;
    protected $category;
    protected $faculty1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AdminRbacSeeder::class);
        $this->seed(CmsContentSeeder::class);
        $this->seed(WorkshopContentSeeder::class);

        $this->superAdmin = User::where('email', 'admin@icrw.net')->firstOrFail();
        $this->faculty1   = User::where('email', 'syrrina@icrw.net')->firstOrFail();
        $this->category   = WorkshopCategory::where('slug', 'creative')->firstOrFail();
    }

    public function test_admin_can_view_and_manage_curriculum_topics()
    {
        // View Curriculum Topics index
        $response = $this->actingAs($this->superAdmin)->get(route('curriculum.index'));
        $response->assertStatus(200);
        $response->assertSee('Curriculum &amp; Academic Services', false);

        // Test DataTables AJAX
        $ajaxResponse = $this->actingAs($this->superAdmin)
            ->getJson(route('curriculum.index'), ['X-Requested-With' => 'XMLHttpRequest']);
        $ajaxResponse->assertStatus(200);
        $ajaxResponse->assertJsonStructure(['recordsTotal', 'recordsFiltered', 'data']);

        // Create new curriculum topic
        $createPayload = [
            'category_id'    => $this->category->id,
            'code'           => 'WS-CW99',
            'title'          => 'Test Creative Memoir Writing',
            'topic_type'     => 'Memoir Workshop',
            'lead_summary'   => 'Crafting life experiences into narrative arcs.',
            'overview'       => '<p>In-depth exploration of memoir techniques.</p>',
            'schedule_label' => 'Thursday • 6:00 PM PKT',
            'duration_label' => '2-Hour Live Masterclass',
            'seats_label'    => 'Limited to 20 Seats',
            'modules'        => [
                ['num' => 'Module 01', 'title' => 'Memory vs Truth', 'desc' => 'Dramatizing personal truth without fiction.'],
                ['num' => 'Module 02', 'title' => 'Voice & Persona', 'desc' => 'Finding the narrator voice.'],
            ],
            'outcomes'       => ['Mastery of memoir pacing', 'Finished 2000-word chapter draft'],
            'audience'       => 'Emerging memoirists and autobiographers',
        ];

        $storeResponse = $this->actingAs($this->superAdmin)
            ->postJson(route('curriculum.store'), $createPayload);

        $storeResponse->assertStatus(200);
        $storeResponse->assertJson(['success' => true]);

        $this->assertDatabaseHas('curriculum_topics', [
            'code'  => 'WS-CW99',
            'title' => 'Test Creative Memoir Writing',
        ]);
    }

    public function test_admin_can_create_upcoming_workshop_with_faculty_selection()
    {
        $payload = [
            'category_id'      => $this->category->id,
            'created_by'       => $this->faculty1->id,
            'instructor_name'  => 'Dr. Syrrina Ahsan Ali Haque',
            'instructor_title' => 'CEO & Founder • Postdoc Fellow (USA)',
            'title'            => 'Live Advanced Poetics & Sonnets',
            'code'             => 'WS-LIVE-TEST01',
            'workshop_type'    => 'Poetry Intensive Clinic',
            'lead_summary'     => 'Live line-by-line critique and classical lyric meters.',
            'schedule_time'    => 'Saturday • 7:00 PM PKT',
            'duration'         => '120-Min Live Intensive',
            'fee'              => 3500,
            'total_seats'      => 25,
            'zoom_link'        => 'https://zoom.us/j/1122334455',
            'zoom_passcode'    => 'ICRW-POET26',
            'is_featured'      => 1,
            'is_active'        => 1,
            'status'           => 'upcoming',
            'takeaways'        => [
                'Classical Meter Mastery',
                'Live Line-by-Line Mentor Critique',
                'Template Matrix',
                'Verifiable ICRW Certificate',
                '1-on-1 Interactive Q&A Session',
            ],
        ];

        $response = $this->actingAs($this->superAdmin)
            ->postJson(route('workshops.store'), $payload);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('workshops', [
            'code'            => 'WS-LIVE-TEST01',
            'title'           => 'Live Advanced Poetics & Sonnets',
            'instructor_name' => 'Dr. Syrrina Ahsan Ali Haque',
            'is_featured'     => true,
            'fee'             => 3500,
        ]);

        $createdWs = Workshop::where('code', 'WS-LIVE-TEST01')->first();
        $this->assertNotNull($createdWs);
        $this->assertCount(5, $createdWs->takeaways);
        $this->assertEquals('1-on-1 Interactive Q&A Session', $createdWs->takeaways[4]);
    }

    public function test_admin_can_auto_generate_meeting_link()
    {
        // Zoom generation endpoint check (handles unconfigured keys gracefully without fake links)
        $zoomRes = $this->actingAs($this->superAdmin)
            ->postJson(route('workshops.generate-meeting'), [
                'title'    => 'Auto Test Meeting',
                'platform' => 'zoom',
                'duration' => 120,
            ]);

        $zoomRes->assertStatus(200);
        $this->assertArrayHasKey('success', $zoomRes->json());
        $this->assertArrayHasKey('message', $zoomRes->json());
    }

    public function test_student_can_register_and_login_successfully()
    {
        // 1. Student Registration
        $regPayload = [
            'name'     => 'Zainab Qasim',
            'email'    => 'zainab.qasim@example.com',
            'phone'    => '03011234567',
            'city'     => 'Lahore',
            'password' => 'Secret@123',
        ];

        $regResponse = $this->postJson(route('student.register'), $regPayload);
        $regResponse->assertStatus(200);
        $regResponse->assertJson(['success' => true]);

        $this->assertDatabaseHas('users', [
            'email' => 'zainab.qasim@example.com',
            'name'  => 'Zainab Qasim',
            'city'  => 'Lahore',
        ]);

        $user = User::where('email', 'zainab.qasim@example.com')->first();
        $this->assertTrue($user->hasRole('student'));

        // 2. Student Logout
        $logoutResponse = $this->actingAs($user)->post(route('student.logout'));
        $logoutResponse->assertRedirect(route('home'));

        // 3. Student Login
        $loginResponse = $this->postJson(route('student.login'), [
            'email'    => 'zainab.qasim@example.com',
            'password' => 'Secret@123',
        ]);
        $loginResponse->assertStatus(200);
        $loginResponse->assertJson(['success' => true, 'redirect' => route('student.dashboard')]);
    }

    public function test_authenticated_student_can_view_dashboard_with_enrolled_workshops()
    {
        $student = User::create([
            'name'      => 'Ali Raza',
            'email'     => 'ali.raza@example.com',
            'phone'     => '03221234567',
            'city'      => 'Karachi',
            'password'  => bcrypt('Secret@123'),
            'is_active' => true,
        ]);
        $studentRole = Role::firstOrCreate(['slug' => 'student'], ['name' => 'Student']);
        $student->roles()->sync([$studentRole->id]);

        $workshop = Workshop::where('is_active', true)->first();

        // Create a verified registration for this student
        $reg = WorkshopRegistration::create([
            'user_id'           => $student->id,
            'workshop_id'       => $workshop->id,
            'student_name'      => $student->name,
            'student_email'     => $student->email,
            'student_phone'     => $student->phone,
            'payment_method'    => 'easypaisa',
            'payment_amount'    => $workshop->fee,
            'payment_status'    => 'verified',
            'enrollment_status' => 'confirmed',
        ]);

        $response = $this->actingAs($student)->get(route('student.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Student Virtual Campus');
        $response->assertSee('Ali Raza');
        $response->assertSee($workshop->title);
        $response->assertSee('Live Zoom Classroom Credentials Active');
    }

    public function test_public_user_can_fetch_workshop_info_via_api()
    {
        $workshop = Workshop::first();

        $response = $this->getJson("/api/workshops/{$workshop->id}/info");
        $response->assertStatus(200);
        $response->assertJson([
            'id'    => $workshop->id,
            'title' => $workshop->title,
        ]);
        $response->assertJsonStructure(['payment' => ['bank_name', 'account_number', 'easypaisa_number', 'jazzcash_number']]);
    }

    public function test_public_student_can_register_and_receives_automated_email()
    {
        Mail::fake();

        $workshop = Workshop::where('is_active', true)->first();

        $payload = [
            'workshop_id'    => $workshop->id,
            'student_name'   => 'Fatima Zahra',
            'student_email'  => 'fatima.zahra@example.com',
            'student_phone'  => '03009876543',
            'student_city'   => 'Islamabad',
            'payment_method' => 'easypaisa',
            'transaction_id' => 'EP-987654321',
        ];

        $response = $this->postJson(route('public.workshops.enroll'), $payload);

        $response->assertStatus(200);
        $response->assertJson(['success' => true, 'is_new_account' => true]);

        // Verify Student Account Created in users table with student role
        $this->assertDatabaseHas('users', [
            'email' => 'fatima.zahra@example.com',
            'name'  => 'Fatima Zahra',
            'phone' => '03009876543',
            'city'  => 'Islamabad',
        ]);

        $user = User::where('email', 'fatima.zahra@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('student'));
        $this->assertNotNull($user->temp_password);
        $this->assertMatchesRegularExpression('/^fatima\d{3}$/', $user->temp_password);

        // Verify Student Dashboard displays the temporary password marquee notice
        $dashResponse = $this->actingAs($user)->get(route('student.dashboard'));
        $dashResponse->assertStatus(200);
        $dashResponse->assertSee('Password Notice');
        $dashResponse->assertSee($user->temp_password);

        // Verify Student can change password directly without typing current_password
        $updateResponse = $this->actingAs($user)->post(route('student.profile.update'), [
            'name'                      => 'Fatima Zahra',
            'phone'                     => '03009876543',
            'city'                      => 'Islamabad',
            'new_password'              => 'MyNewPass123',
            'new_password_confirmation' => 'MyNewPass123',
        ]);
        $updateResponse->assertRedirect();
        $updateResponse->assertSessionHas('success');

        $user->refresh();
        $this->assertNull($user->temp_password);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('MyNewPass123', $user->password));

        // Verify marquee disappears after changing password
        $dashAfter = $this->actingAs($user)->get(route('student.dashboard'));
        $dashAfter->assertStatus(200);
        $dashAfter->assertDontSee('Password Notice');

        $this->assertDatabaseHas('workshop_registrations', [
            'user_id'        => $user->id,
            'student_email'  => 'fatima.zahra@example.com',
            'payment_status' => 'pending',
            'payment_method' => 'easypaisa',
        ]);

        Mail::assertSent(WorkshopRegistrationMail::class, function ($mail) {
            return $mail->hasTo('fatima.zahra@example.com');
        });
    }

    public function test_admin_can_view_registration_desk_and_verify_payment()
    {
        Mail::fake();

        $workshop = Workshop::where('is_active', true)->first();
        $reg = WorkshopRegistration::create([
            'workshop_id'       => $workshop->id,
            'student_name'      => 'Bilal Khan',
            'student_email'     => 'bilal.khan@example.com',
            'student_phone'     => '03211234567',
            'student_city'      => 'Lahore',
            'payment_method'    => 'bank_transfer',
            'payment_amount'    => $workshop->fee,
            'transaction_id'    => 'MB-55443322',
            'payment_status'    => 'pending',
            'enrollment_status' => 'registered',
        ]);

        // Access registrations view and verify All Statuses is default + sidebar badge renders
        $viewResponse = $this->actingAs($this->superAdmin)->get(route('registrations.index'));
        $viewResponse->assertStatus(200);
        $viewResponse->assertSee('<option value="" selected>All Statuses</option>', false);
        $viewResponse->assertSee('sidebarPendingRegBadge');

        // Verify live-poll endpoint returns pending count & newly registered student
        $pollInitial = $this->actingAs($this->superAdmin)
            ->getJson(route('registrations.live-poll', ['last_id' => 0]));
        $pollInitial->assertStatus(200);
        $pollInitial->assertJson([
            'latest_id'     => $reg->id,
            'pending_count' => 1,
        ]);

        // Simulate a brand new registration arriving after last_id
        $newReg = WorkshopRegistration::create([
            'workshop_id'       => $workshop->id,
            'student_name'      => 'Sana Tariq',
            'student_email'     => 'sana.tariq@example.com',
            'student_phone'     => '03001112233',
            'student_city'      => 'Karachi',
            'payment_method'    => 'bank_transfer',
            'payment_amount'    => $workshop->fee,
            'payment_status'    => 'pending',
            'enrollment_status' => 'registered',
        ]);

        $pollAfter = $this->actingAs($this->superAdmin)
            ->getJson(route('registrations.live-poll', ['last_id' => $reg->id]));
        $pollAfter->assertStatus(200);
        $pollAfter->assertJson([
            'latest_id'     => $newReg->id,
            'pending_count' => 2,
        ]);
        $pollAfter->assertJsonPath('new_registrations.0.student_name', 'Sana Tariq');

        // Verify payment
        $verifyResponse = $this->actingAs($this->superAdmin)
            ->postJson(route('registrations.verify', $reg->id), [
                'admin_notes' => 'Meezan Bank statement verified.',
            ]);

        $verifyResponse->assertStatus(200);
        $verifyResponse->assertJson(['success' => true]);

        $reg->refresh();
        $this->assertEquals('verified', $reg->payment_status);
        $this->assertEquals('confirmed', $reg->enrollment_status);

        Mail::assertSent(WorkshopPaymentVerifiedMail::class, function ($mail) use ($reg) {
            return $mail->hasTo($reg->student_email);
        });
    }

    public function test_public_frontend_renders_curriculum_directory_and_home_spotlight()
    {
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee('UPCOMING LIVE MASTERCLASS SPOTLIGHT');
        $homeResponse->assertSee('Systematic Literature Review &amp; Synthesis Matrices', false);
        $homeResponse->assertSee('Dr. Syrrina Ahsan Ali Haque');

        // Test workshop details page
        $detailsResponse = $this->get(route('workshop.details'));
        $detailsResponse->assertStatus(200);
        $detailsResponse->assertSee('Drama and Screenplaywriting');
    }

    public function test_same_category_multiple_featured_workshops_enable_carousel_on_home()
    {
        // Add a second featured workshop in the same 'creative' category
        Workshop::create([
            'category_id'   => $this->category->id,
            'created_by'    => $this->faculty1->id,
            'title'         => 'Second Creative Carousel Masterclass',
            'slug'          => 'second-creative-carousel-masterclass',
            'code'          => 'WS-LIVE-CAROUSEL2',
            'workshop_type' => 'Creative Clinic',
            'lead_summary'  => 'Second live workshop in creative category for carousel.',
            'schedule_time' => 'Friday • 8:00 PM PKT',
            'duration'      => '90-Min Live',
            'fee'           => 3000,
            'total_seats'   => 20,
            'is_featured'   => true,
            'is_active'     => true,
            'status'        => 'upcoming',
        ]);

        $homeResponse = $this->get(route('home'));
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee('Second Creative Carousel Masterclass');
        $homeResponse->assertSee('spotlight-tab-count');
        $homeResponse->assertSee('swCarouselControls');
    }
}
