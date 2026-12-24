<?php

namespace App\Http\Middleware;

use App\Models\SiteVisit;
use App\Models\WorkshopRegistration;
use App\Services\CmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default across all Inertia Vue pages.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $authUser = null;

        if ($user) {
            $user->loadMissing('roles.permissions');
            $isSuperAdmin = $user->isSuperAdmin();
            $roleSlugs = $user->roles->pluck('slug')->values()->all();
            $primaryRole = $user->roles->first();

            $permissions = $isSuperAdmin
                ? ['*']
                : $user->roles->flatMap(fn ($r) => $r->permissions->pluck('slug'))->unique()->values()->all();

            $hasAdminRole = $isSuperAdmin
                || $user->roles->contains(fn ($r) => $r->slug !== 'student');

            $authUser = [
                'id'             => $user->id,
                'name'           => $user->name,
                'email'          => $user->email,
                'phone'          => $user->phone,
                'education'      => $user->education,
                'avatar'         => $user->avatar ? cms_image($user->avatar) : null,
                'is_active'      => (bool) $user->is_active,
                'is_super_admin' => $isSuperAdmin,
                'is_admin'       => $hasAdminRole,
                'role_name'      => $primaryRole?->name ?? 'Member',
                'roles'          => $roleSlugs,
                'permissions'    => $permissions,
            ];
        }

        $isAdminContext = $request->is('admin*')
            || $request->is('users*')
            || $request->is('roles*')
            || $request->is('permissions*')
            || $request->is('logs*')
            || $request->is('visitors*')
            || $request->is('demo/admin*')
            || $request->is('demo/users*')
            || $request->is('demo/roles*')
            || $request->is('demo/permissions*')
            || $request->is('demo/logs*')
            || $request->is('demo/visitors*');

        $pendingRegistrationsCount = 0;
        $todayVisitorsCount = 0;
        if ($isAdminContext && $user) {
            if (Schema::hasTable('workshop_registrations')) {
                $pendingRegistrationsCount = WorkshopRegistration::where('payment_status', 'pending')->count();
            }
            if (Schema::hasTable('site_visits')) {
                $todayDate = now()->timezone(config('app.timezone', 'Asia/Karachi'))->toDateString();
                $todayVisitorsCount = SiteVisit::whereDate('visited_date', $todayDate)
                    ->distinct('visitor_hash')
                    ->count('visitor_hash');
            }
        }

        $showHome = cms_page_active('home');
        $customNavPages = collect(cms_custom_nav_pages())->map(fn ($p) => [
            'id'    => $p->id,
            'title' => $p->title,
            'slug'  => $p->slug,
            'url'   => route('cms.page.show', $p->slug),
        ])->values()->all();

        $facultyDossiers = [];
        if (!$isAdminContext) {
            foreach (CmsService::getFacultyProfiles() as $fp) {
                $anchorKey = $fp['anchor'] ?? \Illuminate\Support\Str::slug($fp['name'] ?? 'faculty');
                $firstPara = trim((string) (preg_split('/\r\n\r\n|\n\n/', trim((string) ($fp['bio'] ?? '')))[0] ?? ''));
                $entry = [
                    'anchor'   => $anchorKey,
                    'name'     => $fp['name'] ?? '',
                    'role'     => $fp['role'] ?? '',
                    'subtitle' => $fp['position_heading'] ?? ($fp['affiliations'] ?? ''),
                    'image'    => cms_image($fp['image'] ?? null, 'index/assets/faculty_syrrina.jpg'),
                    'bio'      => \Illuminate\Support\Str::limit($firstPara, 340),
                    'link'     => route('faculty') . '#' . $anchorKey,
                ];
                $facultyDossiers[$anchorKey] = $entry;
                if (str_contains($anchorKey, 'syrrina')) {
                    $facultyDossiers['syrrina'] = $entry;
                }
                if (str_contains($anchorKey, 'amber')) {
                    $facultyDossiers['amber'] = $entry;
                }
            }
        }

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $authUser,
            ],
            'facultyDossiers' => $facultyDossiers,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error'   => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'info'    => fn () => $request->session()->get('info'),
            ],
            'csrfToken'   => csrf_token(),
            'appUrl'      => rtrim(url('/'), '/'),
            'assetBase'   => rtrim(asset(''), '/'),
            'currentPath' => $request->getPathInfo(),
            'siteSettings' => [
                'site_name'                  => cms_setting('site_name', 'Institute of Creative and Research Writing (ICRW)'),
                'brand_line_1'               => cms_setting('brand_line_1', 'Institute of Creative'),
                'brand_line_2'               => cms_setting('brand_line_2', 'and Research Writing'),
                'brand_motto'                => cms_setting('brand_motto', 'Where Ideas become Words'),
                'site_logo'                  => cms_image(cms_setting('site_logo'), 'index/welcome/logo.png'),
                'footer_about'               => cms_setting('footer_about', 'An online educational platform dedicated to nurturing creativity, strengthening research skills, and connecting minds across borders.'),
                'footer_copyright'           => cms_setting('footer_copyright', 'Institute of Creative and Research Writing (ICRW). All Rights Reserved.'),
                'contact_email'              => cms_setting('contact_email', 'admissions@icrw.net'),
                'contact_phone'              => cms_setting('contact_phone', '+92 (300) 123-4279'),
                'contact_address'            => cms_setting('contact_address', 'Lahore, Pakistan'),
                'whatsapp_number'            => cms_setting('whatsapp_number', '923001234279'),
                'website_display'            => cms_setting('website_display', 'www.icrw.net'),
                'social_facebook'            => cms_setting('social_facebook', ''),
                'social_instagram'           => cms_setting('social_instagram', ''),
                'social_linkedin'            => cms_setting('social_linkedin', ''),
                'admin_idle_timeout_minutes' => max(1, (int) cms_setting('admin_idle_timeout_minutes', 15)),
            ],
            'nav' => [
                'showHome'                  => $showHome,
                'showFaculty'               => cms_page_active('faculty'),
                'showAbout'                 => $showHome && cms_section_active('home', 'about_institute'),
                'showElibrary'              => $showHome && cms_section_active('home', 'portal_simulator'),
                'showVerification'          => $showHome && cms_section_active('home', 'certification'),
                'showWorkshopCta'           => $showHome && cms_section_active('home', 'workshop_spotlight'),
                'customNavPages'            => $customNavPages,
                'pendingRegistrationsCount' => $pendingRegistrationsCount,
                'todayVisitorsCount'        => $todayVisitorsCount,
            ],
        ]);
    }
}
