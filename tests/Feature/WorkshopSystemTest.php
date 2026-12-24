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
use Inertia\Testing\AssertableInertia as Assert;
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
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Curriculum/Index')
            ->has('categories')
        );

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
            'name'      => 'Zainab Qasim',
            'email'     => 'zainab.qasim@example.com',
            'phone'     => '03011234567',
            'education' => 'BS English',
            'password'  => 'Secret@123',
        ];

        $regResponse = $this->postJson(route('student.register'), $regPayload);
        $regResponse->assertStatus(200);
        $regResponse->assertJson(['success' => true]);

        $this->assertDatabaseHas('users', [
            'email'     => 'zainab.qasim@example.com',
            'name'      => 'Zainab Qasim',
            'education' => 'BS English',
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
            'education' => 'MPhil Literature',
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
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Student/Dashboard')
            ->where('student.name', 'Ali Raza')
            ->where('registrations.0.workshop_title', $workshop->title)
            ->where('registrations.0.payment_status', 'verified')
        );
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
            'student_phone'     => '03009876543',
            'student_education' => 'MPhil English',
            'payment_method'    => 'easypaisa',
            'transaction_id' => 'EP-987654321',
        ];

        $response = $this->postJson(route('public.workshops.enroll'), $payload);

        $response->assertStatus(200);
        $response->assertJson(['success' => true, 'is_new_account' => true]);

        // Verify Student Account Created in users table with student role
        $this->assertDatabaseHas('users', [
            'email'     => 'fatima.zahra@example.com',
            'name'      => 'Fatima Zahra',
            'phone'     => '03009876543',
            'education' => 'MPhil English',
        ]);

        $user = User::where('email', 'fatima.zahra@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('student'));
        $this->assertNotNull($user->temp_password);
        $this->assertMatchesRegularExpression('/^fatima\d{3}$/', $user->temp_password);

        // Verify Student Dashboard delivers tempPassword prop for marquee notice
        $dashResponse = $this->actingAs($user)->get(route('student.dashboard'));
        $dashResponse->assertStatus(200);
        $dashResponse->assertInertia(fn (Assert $page) => $page
            ->component('Student/Dashboard')
            ->where('tempPassword', $user->temp_password)
        );

        // Verify Student can change password directly without typing current_password
        $updateResponse = $this->actingAs($user)->post(route('student.profile.update'), [
            'name'                      => 'Fatima Zahra',
            'phone'                     => '03009876543',
            'education'                 => 'MPhil English',
            'new_password'              => 'MyNewPass123',
            'new_password_confirmation' => 'MyNewPass123',
        ]);
        $updateResponse->assertRedirect();
        $updateResponse->assertSessionHas('success');

        $user->refresh();
        $this->assertNull($user->temp_password);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('MyNewPass123', $user->password));

        // Verify marquee disappears after changing password (tempPassword becomes null)
        $dashAfter = $this->actingAs($user)->get(route('student.dashboard'));
        $dashAfter->assertStatus(200);
        $dashAfter->assertInertia(fn (Assert $page) => $page
            ->component('Student/Dashboard')
            ->where('tempPassword', null)
        );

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
            'student_education' => 'BSCS',
            'payment_method'    => 'bank_transfer',
            'payment_amount'    => $workshop->fee,
            'transaction_id'    => 'MB-55443322',
            'payment_status'    => 'pending',
            'enrollment_status' => 'registered',
        ]);

        // Access registrations view and verify Inertia component + live pending badge prop
        $viewResponse = $this->actingAs($this->superAdmin)->get(route('registrations.index'));
        $viewResponse->assertStatus(200);
        $viewResponse->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Registrations/Index')
            ->where('nav.pendingRegistrationsCount', 1)
            ->has('kpis')
        );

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
            'student_education' => 'BA English',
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
        $homeResponse->assertInertia(fn (Assert $page) => $page
            ->component('Public/Home')
            ->has('spotlightByStream')
            ->has('curriculumTopics')
            ->where('spotlightByStream.academic.0.title', 'Systematic Literature Review & Synthesis Matrices')
        );
        $homeResponse->assertSee('Dr. Syrrina Ahsan Ali Haque');

        // Test workshop details page
        $detailsResponse = $this->get(route('workshop.details'));
        $detailsResponse->assertStatus(200);
        $detailsResponse->assertInertia(fn (Assert $page) => $page
            ->component('Public/WorkshopDetails')
            ->where('topic.title', 'Drama and Screenplaywriting')
        );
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
        $homeResponse->assertInertia(fn (Assert $page) => $page
            ->component('Public/Home')
            ->has('spotlightByStream.creative', 2)
        );
        $homeResponse->assertSee('Second Creative Carousel Masterclass');
    }

    public function test_live_workshop_selects_faculty_lead_from_master_faculty_directory()
    {
        // 1. Add a new faculty member in the Faculty & Leadership master directory
        $facultySec = \App\Services\CmsService::getFacultyProfilesSection();
        $this->assertNotNull($facultySec);

        $data = $facultySec->data ?? [];
        $data['profiles'][] = [
            'anchor'           => 'dr-bilal',
            'name'             => 'Dr. Bilal Qureshi',
            'role'             => 'Director of Academic Editing • UK',
            'image'            => 'index/assets/faculty_syrrina.jpg',
            'position_heading' => 'Senior Editor, London Literary Review',
            'bio'              => 'Specializes in scholarly manuscript editing and journal peer review.',
        ];
        $facultySec->update(['data' => $data]);

        // 2. Open Live Workshops page -> new faculty member & curriculum topics passed as Inertia props
        $indexRes = $this->actingAs($this->superAdmin)->get(route('workshops.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Workshops/Index')
            ->has('curriculumTopics')
            ->has('facultyProfiles')
        );
        $indexRes->assertSee('Dr. Bilal Qureshi');

        // 3. Create Live Workshop using only faculty_anchor -> instructor details auto-sync
        $createRes = $this->actingAs($this->superAdmin)
            ->postJson(route('workshops.store'), [
                'category_id'    => $this->category->id,
                'faculty_anchor' => 'dr-bilal',
                'title'          => 'Scholarly Peer Review Masterclass',
                'code'           => 'WS-LIVE-BILAL01',
                'workshop_type'  => 'Editorial Clinic',
                'lead_summary'   => 'Master peer-review response letters and revisions.',
                'schedule_time'  => 'Sunday • 6:00 PM PKT',
                'duration'       => '120-Min Live Intensive',
                'fee'            => 4000,
                'total_seats'    => 20,
                'is_featured'    => 1,
                'is_active'      => 1,
            ]);

        $createRes->assertStatus(200)->assertJson(['success' => true]);

        $this->assertDatabaseHas('workshops', [
            'code'             => 'WS-LIVE-BILAL01',
            'instructor_name'  => 'Dr. Bilal Qureshi',
            'instructor_title' => 'Director of Academic Editing • UK',
        ]);
    }

    public function test_changing_workshop_schedule_emails_enrolled_students_with_proper_access_control()
    {
        Mail::fake();

        $workshop = Workshop::where('is_active', true)->firstOrFail();
        $oldSchedule = $workshop->schedule_time;
        $newSchedule = 'Sunday, Dec 6 • 7:30 PM – 9:30 PM PKT';

        // Seed 3 registrations: 1 verified, 1 pending, 1 rejected
        WorkshopRegistration::create([
            'workshop_id'       => $workshop->id,
            'student_name'      => 'Verified Student',
            'student_email'     => 'verified.student@example.com',
            'student_phone'     => '03001111111',
            'payment_method'    => 'easypaisa',
            'payment_amount'    => $workshop->fee,
            'payment_status'    => 'verified',
            'enrollment_status' => 'confirmed',
        ]);

        WorkshopRegistration::create([
            'workshop_id'       => $workshop->id,
            'student_name'      => 'Pending Student',
            'student_email'     => 'pending.student@example.com',
            'student_phone'     => '03002222222',
            'payment_method'    => 'jazzcash',
            'payment_amount'    => $workshop->fee,
            'payment_status'    => 'pending',
            'enrollment_status' => 'pending',
        ]);

        WorkshopRegistration::create([
            'workshop_id'       => $workshop->id,
            'student_name'      => 'Rejected Student',
            'student_email'     => 'rejected.student@example.com',
            'student_phone'     => '03003333333',
            'payment_method'    => 'bank_transfer',
            'payment_amount'    => $workshop->fee,
            'payment_status'    => 'rejected',
            'enrollment_status' => 'cancelled',
        ]);

        $basePayload = [
            'category_id'   => $workshop->category_id,
            'title'         => $workshop->title,
            'workshop_type' => $workshop->workshop_type,
            'fee'           => $workshop->fee,
            'total_seats'   => $workshop->total_seats,
            'duration'      => $workshop->duration,
            'schedule_time' => $oldSchedule,
            'zoom_link'     => 'https://zoom.us/j/9988776655',
            'zoom_passcode' => 'SECRET-99',
            'lead_summary'  => $workshop->lead_summary,
            'is_featured'   => 1,
            'is_active'     => 1,
        ];

        // 1. Updating WITHOUT changing schedule/duration sends ZERO emails
        $noChangeRes = $this->actingAs($this->superAdmin)
            ->putJson(route('workshops.update', $workshop->id), $basePayload);
        $noChangeRes->assertStatus(200)->assertJson([
            'success'          => true,
            'schedule_changed' => false,
            'notified_count'   => 0,
        ]);
        Mail::assertNothingSent();

        // 2. Updating schedule_time emails Verified & Pending students, skips Rejected
        $changePayload = array_merge($basePayload, [
            'schedule_time'          => $newSchedule,
            'notify_schedule_change' => 1,
        ]);

        $changeRes = $this->actingAs($this->superAdmin)
            ->putJson(route('workshops.update', $workshop->id), $changePayload);

        $changeRes->assertStatus(200)->assertJson([
            'success'          => true,
            'schedule_changed' => true,
            'notified_count'   => 2,
        ]);

        Mail::assertSent(\App\Mail\WorkshopScheduleChangedMail::class, 2);

        // Verified student email includes old/new schedule AND Zoom link/passcode
        Mail::assertSent(\App\Mail\WorkshopScheduleChangedMail::class, function ($mail) use ($oldSchedule, $newSchedule) {
            if (!$mail->hasTo('verified.student@example.com')) {
                return false;
            }
            $html = $mail->render();
            return str_contains($html, $oldSchedule)
                && str_contains($html, $newSchedule)
                && str_contains($html, 'https://zoom.us/j/9988776655')
                && str_contains($html, 'SECRET-99');
        });

        // Pending student email includes old/new schedule but does NOT leak Zoom link/passcode
        Mail::assertSent(\App\Mail\WorkshopScheduleChangedMail::class, function ($mail) use ($oldSchedule, $newSchedule) {
            if (!$mail->hasTo('pending.student@example.com')) {
                return false;
            }
            $html = $mail->render();
            return str_contains($html, $oldSchedule)
                && str_contains($html, $newSchedule)
                && !str_contains($html, 'https://zoom.us/j/9988776655')
                && !str_contains($html, 'SECRET-99');
        });

        // Rejected/cancelled student is NOT emailed
        Mail::assertNotSent(\App\Mail\WorkshopScheduleChangedMail::class, function ($mail) {
            return $mail->hasTo('rejected.student@example.com');
        });

        // 3. Changing schedule again with notify_schedule_change=0 sends NO additional emails
        $silentPayload = array_merge($basePayload, [
            'schedule_time'          => 'Monday, Dec 7 • 8:00 PM PKT',
            'notify_schedule_change' => 0,
        ]);
        $silentRes = $this->actingAs($this->superAdmin)
            ->putJson(route('workshops.update', $workshop->id), $silentPayload);
        $silentRes->assertStatus(200)->assertJson([
            'success'          => true,
            'schedule_changed' => true,
            'notified_count'   => 0,
        ]);
        Mail::assertSent(\App\Mail\WorkshopScheduleChangedMail::class, 2);
    }

    public function test_inactive_student_cannot_login_access_dashboard_or_enroll_and_workshops_have_no_seat_cap()
    {
        // 1. Create active student
        $student = User::create([
            'name'      => 'Hassan Raza',
            'email'     => 'hassan.raza@example.com',
            'phone'     => '03005556677',
            'education' => 'BS English',
            'password'  => bcrypt('Secret@123'),
            'is_active' => true,
        ]);
        $studentRole = Role::firstOrCreate(['slug' => 'student'], ['name' => 'Student']);
        $student->roles()->sync([$studentRole->id]);

        // 2. Admin deactivates student via 1-click toggleStatus
        $toggleRes = $this->actingAs($this->superAdmin)
            ->patchJson(route('users.toggle-status', $student->id));
        $toggleRes->assertStatus(200)->assertJson(['success' => true, 'is_active' => false]);
        $this->assertFalse((bool) $student->fresh()->is_active);

        // 3. Deactivated student CANNOT log in via student login
        auth()->logout();
        $loginRes = $this->postJson(route('student.login'), [
            'email'    => 'hassan.raza@example.com',
            'password' => 'Secret@123',
        ]);
        $loginRes->assertStatus(403)
            ->assertJson(['success' => false])
            ->assertJsonFragment(['message' => 'Your student account has been deactivated by the administration. Please contact the Admissions Desk for assistance.']);
        $this->assertGuest();

        // 4. Even if student had an existing session, Student Dashboard immediately logs them out
        $dashRes = $this->actingAs($student->fresh())->get(route('student.dashboard'));
        $dashRes->assertRedirect(route('home'));
        $this->assertGuest();

        // 5. Deactivated student CANNOT enroll in a workshop
        $workshop = Workshop::where('is_active', true)->firstOrFail();
        $enrollRes = $this->postJson(route('public.workshops.enroll'), [
            'workshop_id'   => $workshop->id,
            'student_name'  => 'Hassan Raza',
            'student_email' => 'hassan.raza@example.com',
            'student_phone' => '03005556677',
        ]);
        $enrollRes->assertStatus(403)->assertJson(['success' => false]);

        // 6. Admin reactivates student -> student can now log in again
        $this->actingAs($this->superAdmin)
            ->patchJson(route('users.toggle-status', $student->id))
            ->assertStatus(200)
            ->assertJson(['success' => true, 'is_active' => true]);

        $this->postJson(route('student.login'), [
            'email'    => 'hassan.raza@example.com',
            'password' => 'Secret@123',
        ])->assertStatus(200)->assertJson(['success' => true]);

        // 7. Workshops can be created without total_seats and never block as sold out
        $wsRes = $this->actingAs($this->superAdmin)->postJson(route('workshops.store'), [
            'category_id'   => $this->category->id,
            'title'         => 'Unlimited Capacity Writing Clinic',
            'workshop_type' => 'Live Clinic',
            'lead_summary'  => 'Open enrollment workshop without seat limits.',
            'schedule_time' => 'Friday • 8:00 PM PKT',
            'duration'      => '90-Min Live',
            'fee'           => 2500,
            'is_active'     => 1,
        ]);
        $wsRes->assertStatus(200)->assertJson(['success' => true]);
        $this->assertFalse(Workshop::where('title', 'Unlimited Capacity Writing Clinic')->first()->is_sold_out);
    }

    public function test_expired_workshop_automatically_disables_hides_from_home_and_blocks_enrollment()
    {
        $tz = config('app.timezone', 'Asia/Karachi');

        $expiredWs = Workshop::create([
            'category_id'   => $this->category->id,
            'created_by'    => $this->faculty1->id,
            'title'         => 'Past Expired Masterclass',
            'slug'          => 'past-expired-masterclass',
            'code'          => 'WS-LIVE-EXPIRED1',
            'workshop_type' => 'Live Clinic',
            'lead_summary'  => 'Workshop whose date and time already passed.',
            'schedule_time' => 'Yesterday • 7:00 PM PKT',
            'scheduled_at'  => now($tz)->subHours(2)->format('Y-m-d H:i:s'),
            'duration'      => '120-Min Live',
            'fee'           => 3000,
            'total_seats'   => 9999,
            'is_featured'   => true,
            'is_active'     => true,
            'status'        => 'upcoming',
        ]);

        $futureWs = Workshop::create([
            'category_id'   => $this->category->id,
            'created_by'    => $this->faculty1->id,
            'title'         => 'Upcoming Future Masterclass',
            'slug'          => 'upcoming-future-masterclass',
            'code'          => 'WS-LIVE-FUTURE1',
            'workshop_type' => 'Live Clinic',
            'lead_summary'  => 'Workshop scheduled in the future.',
            'schedule_time' => 'Next Week • 7:00 PM PKT',
            'scheduled_at'  => now($tz)->addDays(5)->format('Y-m-d H:i:s'),
            'duration'      => '120-Min Live',
            'fee'           => 3500,
            'total_seats'   => 9999,
            'is_featured'   => true,
            'is_active'     => true,
            'status'        => 'upcoming',
        ]);

        // 1. Visiting Home automatically expires the past workshop and hides it while showing the future one
        $homeRes = $this->get(route('home'));
        $homeRes->assertStatus(200);
        $homeRes->assertDontSee('Past Expired Masterclass');
        $homeRes->assertSee('Upcoming Future Masterclass');

        $expiredWs->refresh();
        $this->assertFalse($expiredWs->is_active);
        $this->assertFalse($expiredWs->is_featured);
        $this->assertSame('completed', $expiredWs->status);
        $this->assertTrue($expiredWs->is_expired);

        // 2. Public enrollment API rejects expired workshop
        $infoRes = $this->getJson(route('public.workshops.info', $expiredWs->id));
        $infoRes->assertStatus(422)->assertJson(['success' => false]);

        $enrollRes = $this->postJson(route('public.workshops.enroll'), [
            'workshop_id'   => $expiredWs->id,
            'student_name'  => 'Late Applicant',
            'student_email' => 'late.applicant@example.com',
            'student_phone' => '03001112233',
        ]);
        $enrollRes->assertStatus(422)->assertJson(['success' => false]);

        // 3. Admin cannot toggle expired workshop back ON without updating to a future date
        $this->actingAs($this->superAdmin)
            ->patchJson(route('workshops.toggle-active', $expiredWs->id))
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->actingAs($this->superAdmin)
            ->patchJson(route('workshops.toggle-featured', $expiredWs->id))
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // 4. Updating scheduled_at to a future date re-enables status as upcoming
        $rescheduleRes = $this->actingAs($this->superAdmin)->putJson(route('workshops.update', $expiredWs->id), [
            'category_id'   => $this->category->id,
            'title'         => 'Past Expired Masterclass',
            'workshop_type' => 'Live Clinic',
            'lead_summary'  => 'Rescheduled to future date.',
            'schedule_time' => 'Next Month • 7:00 PM PKT',
            'scheduled_at'  => now($tz)->addDays(10)->format('Y-m-d\TH:i'),
            'duration'      => '120-Min Live',
            'fee'           => 3000,
            'is_active'     => 1,
            'is_featured'   => 1,
            'status'        => 'completed',
        ]);
        $rescheduleRes->assertStatus(200)->assertJson(['success' => true]);

        $expiredWs->refresh();
        $this->assertTrue($expiredWs->is_active);
        $this->assertTrue($expiredWs->is_featured);
        $this->assertSame('upcoming', $expiredWs->status);
        $this->assertFalse($expiredWs->is_expired);
    }
}
