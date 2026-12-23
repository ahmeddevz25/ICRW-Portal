<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\CmsPage;
use App\Models\CmsSection;
use App\Models\User;
use Database\Seeders\AdminRbacSeeder;
use Database\Seeders\CmsContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CmsPortalTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AdminRbacSeeder::class);
        $this->seed(CmsContentSeeder::class);
        $this->admin = User::where('email', 'admin@icrw.net')->firstOrFail();
    }

    public function test_cms_pages_index_and_ajax_datatable_work(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/cms/pages');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Cms/Pages/Index')
            ->has('stats')
        );

        $ajax = $this->actingAs($this->admin)->getJson('/admin/cms/pages');
        $ajax->assertStatus(200);
        $ajax->assertJsonStructure(['data', 'recordsTotal', 'recordsFiltered']);
        $this->assertGreaterThanOrEqual(3, $ajax->json('recordsTotal'));
    }

    public function test_admin_can_create_page_with_seo_and_manage_sections(): void
    {
        // 1. Create a new CMS Page with full SEO
        $createPage = $this->actingAs($this->admin)->postJson('/admin/cms/pages', [
            'title'            => 'Admissions Policy',
            'slug'             => 'admissions-policy',
            'meta_title'       => 'Admissions Policy | ICRW Official',
            'meta_description' => 'Read the official admissions guidelines and scholarship criteria for ICRW live workshops.',
            'meta_keywords'    => 'ICRW admissions, writing scholarship',
            'robots'           => 'index, follow',
            'schema_type'      => 'WebPage',
            'is_active'        => '1',
        ]);

        $createPage->assertStatus(201);
        $page = CmsPage::where('slug', 'admissions-policy')->firstOrFail();

        // 2. Access Sections management screen for that page
        $sectionsPage = $this->actingAs($this->admin)->get("/admin/cms/pages/{$page->id}/sections");
        $sectionsPage->assertStatus(200);
        $sectionsPage->assertSee('Admissions Policy');

        // 3. Create a unique typed section under that page
        $storeSection = $this->actingAs($this->admin)->post("/admin/cms/pages/{$page->id}/sections", [
            'name'         => 'Eligibility Overview',
            'section_key'  => 'eligibility_overview',
            'section_type' => 'custom_content',
            'badge_text'   => 'Admissions 2026',
            'title'        => 'Who Can Apply to ICRW?',
            'description'  => 'Emerging storytellers, researchers, and academics from around the world.',
            'image_alt'    => 'ICRW Admissions Eligibility',
            'sort_order'   => 1,
            'is_active'    => '1',
        ]);

        $storeSection->assertRedirect("/admin/cms/pages/{$page->id}/sections");

        $this->assertDatabaseHas('cms_sections', [
            'page_id'      => $page->id,
            'section_key'  => 'eligibility_overview',
            'section_type' => 'custom_content',
        ]);

        // 4. Verify Activity Logs recorded both CmsPage and CmsSection creations
        $this->assertTrue(ActivityLog::where('module', 'CmsPage')->where('action', 'CREATE')->exists());
        $this->assertTrue(ActivityLog::where('module', 'CmsSection')->where('action', 'CREATE')->exists());

        // 5. Verify dynamic custom page renders publicly with SEO tags
        $publicView = $this->get('/page/admissions-policy');
        $publicView->assertStatus(200);
        $publicView->assertSee('Admissions Policy | ICRW Official');
        $publicView->assertSee('Who Can Apply to ICRW?');
        $publicView->assertSee('application/ld+json', false);
    }

    public function test_editing_home_hero_section_updates_live_frontend_and_seo(): void
    {
        $homePage = CmsPage::where('slug', 'home')->firstOrFail();
        $heroSection = CmsSection::where('page_id', $homePage->id)
            ->where('section_key', 'hero_banner')
            ->firstOrFail();

        $update = $this->actingAs($this->admin)->put("/admin/cms/pages/{$homePage->id}/sections/{$heroSection->id}", [
            'name'                  => 'Hero Banner',
            'section_key'           => 'hero_banner',
            'section_type'          => 'hero',
            'badge_text'            => 'Global Literary Excellence',
            'title'                 => 'Elevate Your Craft with Live ICRW Masterclasses',
            'subtitle'              => 'Dynamic CMS subtitle verified on PostgreSQL.',
            'image_alt'             => 'ICRW Founder Portrait SEO Alt',
            'button_text'           => 'Enroll Now',
            'secondary_button_text' => 'Speakers Policy',
            'sort_order'            => 1,
            'is_active'             => '1',
            'data'                  => [
                'highlight_phrase' => 'Live ICRW Masterclasses',
                'founder_name'     => 'Dr. Syrrina Ahsan Ali Haque',
                'founder_role'     => 'CEO & Founder',
            ],
        ]);

        $update->assertRedirect("/admin/cms/pages/{$homePage->id}/sections");

        // Verify live homepage reflects updated CMS text + SEO tags
        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('Dynamic CMS subtitle verified on PostgreSQL.');
        $home->assertSee('ICRW Founder Portrait SEO Alt');
        $home->assertSee('rel="canonical"', false);
        $home->assertSee('property="og:title"', false);
        $home->assertSee('EducationalOrganization', false);
    }

    public function test_site_settings_console_renders_and_updates(): void
    {
        $view = $this->actingAs($this->admin)->get('/admin/cms/settings');
        $view->assertStatus(200);
        $view->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Cms/Settings/Index')
            ->has('groupedSettings')
        );

        $post = $this->actingAs($this->admin)->post('/admin/cms/settings', [
            'settings' => [
                'brand_motto'              => 'Where Great Ideas Become Words',
                'google_site_verification' => 'test-gsc-token-123',
            ],
        ]);

        $post->assertRedirect('/admin/cms/settings');

        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertInertia(fn (Assert $page) => $page
            ->where('siteSettings.brand_motto', 'Where Great Ideas Become Words')
        );
        $home->assertSee('test-gsc-token-123');
    }

    public function test_dynamic_sitemap_xml_returns_valid_xml_with_active_pages(): void
    {
        $response = $this->get('/sitemap.xml');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/xml; charset=utf-8');
        $response->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', false);
        $response->assertSee('/faculty', false);
    }

    public function test_faculty_page_renders_dynamically_from_cms(): void
    {
        $response = $this->get('/faculty');
        $response->assertStatus(200);
        $response->assertSee('Dr. Syrrina Ahsan Ali Haque');
        $response->assertSee('Ms. Amber Arif');
        $response->assertSee('BreadcrumbList', false);
    }

    public function test_home_page_status_can_be_toggled_smoothly_via_ajax(): void
    {
        $homePage = CmsPage::where('slug', 'home')->firstOrFail();

        // Deactivate via AJAX
        $resOff = $this->actingAs($this->admin)->patchJson("/admin/cms/pages/{$homePage->id}/toggle-status");
        $resOff->assertStatus(200);
        $resOff->assertJson(['status' => true, 'is_active' => false]);
        $resOff->assertJsonStructure(['stats' => ['total_pages', 'active_pages', 'total_sections', 'avg_seo']]);

        // Public Home now shows clean branded unavailable view (503)
        $this->get('/')
            ->assertStatus(503)
            ->assertInertia(fn (Assert $page) => $page->component('Public/PageUnavailable'));

        // Re-activate via AJAX
        $resOn = $this->actingAs($this->admin)->patchJson("/admin/cms/pages/{$homePage->id}/toggle-status");
        $resOn->assertStatus(200);
        $resOn->assertJson(['status' => true, 'is_active' => true]);

        // Public Home is immediately live again
        $this->get('/')->assertStatus(200);
    }

    public function test_deactivating_faculty_hides_it_from_navbar_and_footer(): void
    {
        $facultyPage = CmsPage::where('slug', 'faculty')->firstOrFail();

        // Active by default -> shown in navbar
        $homeActive = $this->get('/');
        $homeActive->assertStatus(200);
        $homeActive->assertInertia(fn (Assert $page) => $page->where('nav.showFaculty', true));

        // Deactivate Faculty via AJAX
        $this->actingAs($this->admin)
            ->patchJson("/admin/cms/pages/{$facultyPage->id}/toggle-status")
            ->assertStatus(200)
            ->assertJson(['status' => true, 'is_active' => false]);

        // Navbar & Footer on Home immediately hide /faculty link
        $homeHidden = $this->get('/');
        $homeHidden->assertStatus(200);
        $homeHidden->assertInertia(fn (Assert $page) => $page->where('nav.showFaculty', false));

        // Direct visit to /faculty returns 503 unavailable
        $this->get('/faculty')->assertStatus(503);

        // Reactivate Faculty -> link reappears in navbar & page uses unified Home navbar (no styles.css)
        $this->actingAs($this->admin)
            ->patchJson("/admin/cms/pages/{$facultyPage->id}/toggle-status")
            ->assertStatus(200)
            ->assertJson(['status' => true, 'is_active' => true]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('nav.showFaculty', true));
        $this->get('/faculty')->assertStatus(200)->assertDontSee('index/styles.css', false);
    }

    public function test_faculty_directory_checkbox_selection_syncs_live_to_home_page(): void
    {
        $facultyPage = CmsPage::where('slug', 'faculty')->firstOrFail();
        $facultyProfilesSec = CmsSection::where('page_id', $facultyPage->id)
            ->where('section_type', 'faculty_profiles')
            ->firstOrFail();

        $homePage = CmsPage::where('slug', 'home')->firstOrFail();
        $homeFacultySec = CmsSection::where('page_id', $homePage->id)
            ->where('section_type', 'faculty_showcase')
            ->firstOrFail();

        // 1. Add a 3rd faculty member on the Faculty page
        $existingProfiles = $facultyProfilesSec->data['profiles'] ?? [];
        $profilesPayload = [];
        foreach ($existingProfiles as $p) {
            $profilesPayload[] = [
                'name'              => $p['name'],
                'role'              => $p['role'] ?? '',
                'anchor'            => $p['anchor'] ?? '',
                'position_heading'  => $p['position_heading'] ?? '',
                'affiliations'      => $p['affiliations'] ?? '',
                'bio'               => $p['bio'] ?? '',
                'quote'             => $p['quote'] ?? '',
                'highlights_text'   => implode(', ', $p['highlights'] ?? []),
                'list_heading'      => $p['list_heading'] ?? 'Published Works & Credentials:',
                'publications_text' => implode("\n", $p['publications'] ?? []),
                'existing_image'    => $p['image'] ?? '',
                'image_alt'         => $p['image_alt'] ?? '',
            ];
        }
        $profilesPayload[] = [
            'name'              => 'Dr. Tariq Mehmood',
            'role'              => 'Senior Research Fellow • Oxford',
            'anchor'            => 'dr-tariq',
            'position_heading'  => 'Professor of Comparative Literature',
            'affiliations'      => 'University of Oxford & ICRW Advisory Council',
            'bio'               => 'Dr. Tariq Mehmood leads international research seminars in comparative poetics and academic publishing.',
            'quote'             => 'Rigorous inquiry turns raw observation into enduring scholarship.',
            'highlights_text'   => 'Oxford Fellow, 40+ Peer-Reviewed Papers',
            'list_heading'      => 'Selected Publications:',
            'publications_text' => 'Comparative Poetics Today (2025)',
            'existing_image'    => '',
            'image_alt'         => 'Dr. Tariq Mehmood Portrait',
        ];

        $this->actingAs($this->admin)
            ->put("/admin/cms/pages/{$facultyPage->id}/sections/{$facultyProfilesSec->id}", [
                'name'         => $facultyProfilesSec->name,
                'section_key'  => $facultyProfilesSec->section_key,
                'section_type' => 'faculty_profiles',
                'title'        => $facultyProfilesSec->title,
                'sort_order'   => $facultyProfilesSec->sort_order,
                'is_active'    => '1',
                'data'         => ['profiles' => $profilesPayload],
            ])
            ->assertRedirect("/admin/cms/pages/{$facultyPage->id}/sections");

        // 2. Open Home page Faculty Showcase edit screen -> all 3 members appear as selectable master profiles
        $editScreen = $this->actingAs($this->admin)
            ->get("/admin/cms/pages/{$homePage->id}/sections/{$homeFacultySec->id}/edit");
        $editScreen->assertStatus(200);
        $editScreen->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Cms/Sections/Form')
            ->has('masterFacultyProfiles', 3)
        );
        $editScreen->assertSee('Dr. Syrrina Ahsan Ali Haque');
        $editScreen->assertSee('Ms. Amber Arif');
        $editScreen->assertSee('Dr. Tariq Mehmood');

        // 3. Select ONLY Dr. Syrrina and Dr. Tariq via checkboxes (uncheck Ms. Amber)
        $this->actingAs($this->admin)
            ->put("/admin/cms/pages/{$homePage->id}/sections/{$homeFacultySec->id}", [
                'name'         => $homeFacultySec->name,
                'section_key'  => $homeFacultySec->section_key,
                'section_type' => 'faculty_showcase',
                'badge_text'   => $homeFacultySec->badge_text,
                'title'        => $homeFacultySec->title,
                'subtitle'     => $homeFacultySec->subtitle,
                'sort_order'   => $homeFacultySec->sort_order,
                'is_active'    => '1',
                'data'         => [
                    'selection_mode'           => 'directory',
                    'selected_faculty_anchors' => ['dr-syrrina', 'dr-tariq'],
                ],
            ])
            ->assertRedirect("/admin/cms/pages/{$homePage->id}/sections");

        // 4. Verify Home page facultyMembers prop renders ONLY selected members & excludes unchecked member
        $homeRes = $this->get('/');
        $homeRes->assertStatus(200);
        $homeRes->assertInertia(fn (Assert $page) => $page
            ->component('Public/Home')
            ->has('facultyMembers', 2)
            ->where('facultyMembers.0.anchor', 'dr-syrrina')
            ->where('facultyMembers.1.anchor', 'dr-tariq')
            ->where('facultyMembers.1.name', 'Dr. Tariq Mehmood')
            ->where('facultyMembers.1.quote', 'Rigorous inquiry turns raw observation into enduring scholarship.')
        );

        // 5. Edit Dr. Tariq on the Faculty page ONLY -> Home page automatically reflects updated role & quote
        $profilesPayload[count($profilesPayload) - 1]['role'] = 'Chair of Research Methodology • ICRW';
        $profilesPayload[count($profilesPayload) - 1]['quote'] = 'Updated quote synced automatically from Faculty Directory.';

        $this->actingAs($this->admin)
            ->put("/admin/cms/pages/{$facultyPage->id}/sections/{$facultyProfilesSec->id}", [
                'name'         => $facultyProfilesSec->name,
                'section_key'  => $facultyProfilesSec->section_key,
                'section_type' => 'faculty_profiles',
                'title'        => $facultyProfilesSec->title,
                'sort_order'   => $facultyProfilesSec->sort_order,
                'is_active'    => '1',
                'data'         => ['profiles' => $profilesPayload],
            ])
            ->assertRedirect("/admin/cms/pages/{$facultyPage->id}/sections");

        $homeUpdated = $this->get('/');
        $homeUpdated->assertStatus(200);
        $homeUpdated->assertSee('Chair of Research Methodology');
        $homeUpdated->assertSee('Updated quote synced automatically from Faculty Directory.');
    }

    public function test_home_workshop_spotlight_checkboxes_and_hero_faculty_dropdown_sync_live(): void
    {
        $this->seed(\Database\Seeders\WorkshopContentSeeder::class);

        $homePage = CmsPage::where('slug', 'home')->firstOrFail();
        $spotlightSec = CmsSection::where('page_id', $homePage->id)
            ->where('section_type', 'workshop_spotlight')
            ->firstOrFail();
        $heroSec = CmsSection::where('page_id', $homePage->id)
            ->where('section_type', 'hero')
            ->firstOrFail();

        $allWorkshops = \App\Models\Workshop::where('is_active', true)->orderBy('id')->get();
        $this->assertGreaterThanOrEqual(2, $allWorkshops->count());
        $chosenWorkshop = $allWorkshops->first();
        $uncheckedWorkshop = $allWorkshops->last();

        // 1. Open Workshop Spotlight edit screen -> all live workshops passed for checkbox picker
        $editSpotlight = $this->actingAs($this->admin)
            ->get("/admin/cms/pages/{$homePage->id}/sections/{$spotlightSec->id}/edit");
        $editSpotlight->assertStatus(200);
        $editSpotlight->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Cms/Sections/Form')
            ->has('liveWorkshops')
        );
        $editSpotlight->assertSee($chosenWorkshop->title, false);

        // 2. Check ONLY the first workshop -> syncs is_featured directly in workshops table
        $this->actingAs($this->admin)
            ->put("/admin/cms/pages/{$homePage->id}/sections/{$spotlightSec->id}", [
                'name'         => $spotlightSec->name,
                'section_key'  => $spotlightSec->section_key,
                'section_type' => 'workshop_spotlight',
                'title'        => $spotlightSec->title,
                'sort_order'   => $spotlightSec->sort_order,
                'is_active'    => '1',
                'data'         => [
                    'selection_mode'        => 'workshops',
                    'featured_workshop_ids' => [$chosenWorkshop->id],
                ],
            ])
            ->assertRedirect("/admin/cms/pages/{$homePage->id}/sections");

        $this->assertTrue((bool) $chosenWorkshop->fresh()->is_featured);
        $this->assertFalse((bool) $uncheckedWorkshop->fresh()->is_featured);

        // 3. Select Ms. Amber in Hero Banner Spotlight Faculty dropdown -> syncs live on Home hero
        $this->actingAs($this->admin)
            ->put("/admin/cms/pages/{$homePage->id}/sections/{$heroSec->id}", [
                'name'         => $heroSec->name,
                'section_key'  => $heroSec->section_key,
                'section_type' => 'hero',
                'title'        => $heroSec->title,
                'sort_order'   => $heroSec->sort_order,
                'is_active'    => '1',
                'data'         => [
                    'highlight_phrase' => 'Live Interactive Workshops',
                    'founder_anchor'   => 'ms-amber',
                ],
            ])
            ->assertRedirect("/admin/cms/pages/{$homePage->id}/sections");

        $homeRes = $this->get('/');
        $homeRes->assertStatus(200);
        $homeRes->assertInertia(fn (Assert $page) => $page
            ->component('Public/Home')
            ->where('heroFaculty.anchor', 'ms-amber')
            ->where('heroFaculty.name', 'Ms. Amber Arif')
        );
    }
}
