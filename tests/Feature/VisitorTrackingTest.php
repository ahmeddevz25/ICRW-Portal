<?php

namespace Tests\Feature;

use App\Models\SiteVisit;
use App\Models\User;
use Database\Seeders\AdminRbacSeeder;
use Database\Seeders\CmsContentSeeder;
use Database\Seeders\WorkshopContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VisitorTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AdminRbacSeeder::class);
        $this->seed(CmsContentSeeder::class);
        $this->seed(WorkshopContentSeeder::class);

        $this->superAdmin = User::where('email', 'admin@icrw.net')->firstOrFail();
    }

    public function test_public_human_visits_are_tracked_with_device_and_source_and_deduplicated()
    {
        $mobileUa = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';

        $res1 = $this->withHeaders([
            'User-Agent' => $mobileUa,
            'Referer'    => 'https://www.google.com/search?q=icrw',
        ])->get(route('home'));
        $res1->assertStatus(200);

        $this->assertDatabaseCount('site_visits', 1);
        $visit = SiteVisit::first();
        $this->assertEquals('Home Page', $visit->page_title);
        $this->assertEquals('Mobile', $visit->device_type);
        $this->assertEquals('Safari', $visit->browser);
        $this->assertEquals('iOS', $visit->os);
        $this->assertEquals('Google', $visit->referrer_source);

        // Rapid refresh on same exact page within 60s should NOT duplicate
        $this->withHeaders(['User-Agent' => $mobileUa])->get(route('home'))->assertStatus(200);
        $this->assertDatabaseCount('site_visits', 1);

        // Visiting a different public page SHOULD record a new visit
        $this->withHeaders(['User-Agent' => $mobileUa])->get(route('faculty'))->assertStatus(200);
        $this->assertDatabaseCount('site_visits', 2);
    }

    public function test_search_bots_and_admin_pages_are_not_tracked()
    {
        // Googlebot should be skipped
        $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
        ])->get(route('home'))->assertStatus(200);

        // Admin dashboard visit should not create a public site_visits record
        $this->actingAs($this->superAdmin)->get(route('dashboard'))->assertStatus(200);

        $this->assertDatabaseCount('site_visits', 0);
    }

    public function test_admin_can_view_visitor_analytics_datatable_and_dashboard_widget()
    {
        $desktopUa = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36';
        $this->withHeaders([
            'User-Agent' => $desktopUa,
            'Referer'    => 'https://l.facebook.com/',
        ])->get(route('home'))->assertStatus(200);

        // Dashboard renders Public Website Traffic widget props
        $dash = $this->actingAs($this->superAdmin)->get(route('dashboard'));
        $dash->assertStatus(200);
        $dash->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->has('visitorStats')
        );

        // Dedicated Website Visitors page renders
        $page = $this->actingAs($this->superAdmin)->get(route('visitors.index'));
        $page->assertStatus(200);
        $page->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Visitors/Index')
            ->has('kpis')
        );

        // AJAX DataTable returns the recorded visit
        $ajax = $this->actingAs($this->superAdmin)
            ->getJson(route('visitors.index', ['range' => 'today']), ['X-Requested-With' => 'XMLHttpRequest']);
        $ajax->assertStatus(200);
        $ajax->assertJson(['recordsTotal' => 1, 'recordsFiltered' => 1]);

        // CSV Export works
        $export = $this->actingAs($this->superAdmin)->get(route('visitors.export', ['range' => 'today']));
        $export->assertStatus(200);
    }
}
