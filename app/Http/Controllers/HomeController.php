<?php

namespace App\Http\Controllers;

use App\Models\CmsPage;
use App\Models\CurriculumTopic;
use App\Models\Workshop;
use App\Models\WorkshopRegistration;
use App\Services\CmsService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class HomeController extends Controller
{
    /**
     * Display the Home page via Inertia Vue 3 with full server-rendered SEO tags.
     */
    public function index()
    {
        $cms = CmsService::getPageWithSections('home');

        if ($cms['is_deactivated']) {
            return Inertia::render('Public/PageUnavailable', [
                'pageTitle' => $cms['page']?->title ?? 'Home',
            ])->withViewData(['cmsPage' => $cms['page']])->toResponse(request())->setStatusCode(503);
        }

        $sectionsCollection = $cms['sections'] ?? collect();
        $sectionsMap = [];
        foreach ($sectionsCollection as $key => $sec) {
            $sectionsMap[$key] = [
                'id'                    => $sec->id,
                'section_key'           => $sec->section_key,
                'section_type'          => $sec->section_type,
                'name'                  => $sec->name,
                'badge_text'            => $sec->badge_text,
                'title'                 => $sec->title,
                'subtitle'              => $sec->subtitle,
                'description'           => $sec->description,
                'image'                 => $sec->image,
                'image_url'             => $sec->imageUrl(),
                'image_alt'             => $sec->image_alt,
                'button_text'           => $sec->button_text,
                'button_link'           => $sec->button_link,
                'secondary_button_text' => $sec->secondary_button_text,
                'secondary_button_link' => $sec->secondary_button_link,
                'data'                  => is_array($sec->data) ? $sec->data : [],
            ];
        }

        $heroSec = $sectionsCollection->get('hero_banner');
        $facultySec = $sectionsCollection->get('faculty_leadership');

        $heroFaculty = CmsService::resolveHeroFaculty($heroSec);
        $facultyMembers = CmsService::resolveHomeFacultyMembers($facultySec);
        $facultyMembers = array_map(function ($m) {
            $m['image_url'] = cms_image($m['image'] ?? null, 'index/assets/faculty_syrrina.jpg');
            return $m;
        }, $facultyMembers);

        // 1. Curriculum Topics (for Catalog Modal)
        $curriculumTopics = CurriculumTopic::with('category')->where('is_active', true)->orderBy('sort_order')->get();
        $curriculumTopicsJson = $curriculumTopics->map(function ($topic) {
            return [
                'id'       => $topic->code ?: $topic->slug,
                'db_id'    => $topic->id,
                'track'    => $topic->category->slug ?? 'creative',
                'type'     => $topic->topic_type,
                'title'    => $topic->title,
                'duration' => $topic->duration_label,
                'schedule' => $topic->schedule_label,
                'desc'     => $topic->lead_summary,
                'img'      => asset($topic->cover_image ?: 'index/images/custom/track_creative.jpg'),
                'url'      => route('workshop.details') . '?id=' . urlencode($topic->code ?: $topic->slug),
            ];
        })->values()->all();

        // 2. Auto-expire past workshops, then load active Featured Live Workshops for Home Spotlight
        Workshop::syncExpiredWorkshops();

        $featuredWorkshops = Workshop::with(['category', 'creator'])
            ->where('is_active', true)
            ->where('is_featured', true)
            ->notExpired()
            ->orderBy('id')
            ->get();

        $userEnrolledWorkshopIds = [];
        if (auth()->check()) {
            $userEnrolledWorkshopIds = WorkshopRegistration::where(function ($q) {
                $q->where('user_id', auth()->id())
                  ->orWhere('student_email', strtolower(auth()->user()->email));
            })->pluck('workshop_id')->toArray();
        }

        $spotlightByStream = [];
        foreach ($featuredWorkshops as $fw) {
            $catSlug = $fw->category->slug ?? 'creative';
            $spotlightByStream[$catSlug][] = [
                'tab_label'         => $fw->category->name ?? 'Live Workshop',
                'badge'             => 'Stream • ' . ($fw->category->name ?? 'Live Masterclass'),
                'badgeClass'        => $catSlug === 'academic' ? 'stream-pill-academic' : ($catSlug === 'professional' ? 'stream-pill-professional' : 'stream-pill-creative'),
                'trackTag'          => $fw->workshop_type,
                'title'             => $fw->title,
                'desc'              => $fw->lead_summary,
                'img'               => asset($fw->cover_image ?: 'index/images/custom/track_creative.jpg'),
                'schedule'          => $fw->schedule_time,
                'duration'          => $fw->duration,
                'instructor_name'   => $fw->instructor_name ?: ($fw->creator->name ?? 'Dr. Syrrina Ahsan Ali Haque'),
                'instructor_title'  => $fw->instructor_title ?: 'ICRW Faculty',
                'instructor_avatar' => cms_image($fw->instructor_avatar, 'index/assets/faculty_syrrina.jpg'),
                'takeaways'         => is_array($fw->takeaways) && count($fw->takeaways) > 0 ? $fw->takeaways : [
                    'Intensive craft training & live critique',
                    'Downloadable templates & prompt matrix',
                    'Direct feedback from distinguished faculty',
                    'Official verifiable ICRW Certificate',
                ],
                'workshop_id'       => $fw->id,
                'workshop_code'     => $fw->code,
                'is_enrolled'       => in_array($fw->id, $userEnrolledWorkshopIds),
                'fee'               => (float) $fw->fee,
                'fee_formatted'     => 'PKR ' . number_format($fw->fee, 0),
                'details_url'       => route('workshop.details') . '?id=' . urlencode($fw->code ?: $fw->slug),
            ];
        }

        return Inertia::render('Public/Home', [
            'sections'          => $sectionsMap,
            'heroFaculty'       => $heroFaculty,
            'facultyMembers'    => $facultyMembers,
            'curriculumTopics'  => $curriculumTopicsJson,
            'spotlightByStream' => $spotlightByStream,
        ])->withViewData(['cmsPage' => $cms['page']]);
    }

    /**
     * Display the Faculty & Leadership page via Inertia Vue 3.
     */
    public function faculty()
    {
        $cms = CmsService::getPageWithSections('faculty');

        if ($cms['is_deactivated']) {
            return Inertia::render('Public/PageUnavailable', [
                'pageTitle' => $cms['page']?->title ?? 'Faculty & Leadership',
            ])->withViewData(['cmsPage' => $cms['page']])->toResponse(request())->setStatusCode(503);
        }

        $sectionsCollection = $cms['sections'] ?? collect();
        $heroSec = $sectionsCollection->get('faculty_hero');
        $profilesSec = $sectionsCollection->get('faculty_profiles');
        $visitingSec = $sectionsCollection->get('visiting_faculty');

        $profiles = array_map(function ($p) {
            $p['image_url'] = cms_image($p['image'] ?? null, 'index/assets/faculty_syrrina.jpg');
            return $p;
        }, CmsService::getFacultyProfiles());

        return Inertia::render('Public/Faculty', [
            'hero' => $heroSec ? [
                'badge_text'  => $heroSec->badge_text,
                'title'       => $heroSec->title,
                'subtitle'    => $heroSec->subtitle,
                'description' => $heroSec->description,
            ] : null,
            'profilesHeading' => $profilesSec?->title ?: 'Core Academic Leadership',
            'profiles'        => $profiles,
            'visiting'        => $visitingSec ? [
                'badge_text'            => $visitingSec->badge_text,
                'title'                 => $visitingSec->title,
                'description'           => $visitingSec->description,
                'button_text'           => $visitingSec->button_text,
                'button_link'           => $visitingSec->button_link,
                'secondary_button_text' => $visitingSec->secondary_button_text,
                'secondary_button_link' => $visitingSec->secondary_button_link,
                'items'                 => $visitingSec->data['custom_items'] ?? [],
            ] : null,
        ])->withViewData(['cmsPage' => $cms['page']]);
    }

    /**
     * Display the Curriculum Topic / Workshop Details page via Inertia Vue 3 with dynamic SEO.
     */
    public function workshopDetails(Request $request)
    {
        $cms = CmsService::getPageWithSections('workshop-details');

        if ($cms['is_deactivated']) {
            return Inertia::render('Public/PageUnavailable', [
                'pageTitle' => $cms['page']?->title ?? 'Workshop Details',
            ])->withViewData(['cmsPage' => $cms['page']])->toResponse(request())->setStatusCode(503);
        }

        $allTopics = CurriculumTopic::with('category')->where('is_active', true)->orderBy('sort_order')->get();
        $requestedId = $request->input('id');

        $currentTopic = null;
        if ($requestedId) {
            $currentTopic = $allTopics->first(function ($t) use ($requestedId) {
                return strtolower((string) $t->code) === strtolower((string) $requestedId)
                    || strtolower((string) $t->slug) === strtolower((string) $requestedId);
            });
        }
        if (!$currentTopic) {
            $currentTopic = $allTopics->first();
        }

        $mapTopic = fn ($t) => [
            'id'         => $t->code ?: $t->slug,
            'db_id'      => $t->id,
            'track'      => $t->category->slug ?? 'creative',
            'trackName'  => $t->category->name ?? 'Creative Writing & Poetics',
            'type'       => $t->topic_type,
            'title'      => $t->title,
            'duration'   => $t->duration_label,
            'schedule'   => $t->schedule_label,
            'coverImg'   => asset($t->cover_image ?: 'index/images/custom/track_creative.jpg'),
            'lead'       => $t->lead_summary,
            'overview'   => $t->overview,
            'modules'    => $t->modules ?: [],
            'outcomes'   => $t->outcomes ?: [],
            'audience'   => $t->audience,
            'url'        => route('workshop.details') . '?id=' . urlencode($t->code ?: $t->slug),
        ];

        $topicData = $currentTopic ? $mapTopic($currentTopic) : null;
        $relatedTopics = $currentTopic
            ? $allTopics->filter(fn ($t) => $t->category_id === $currentTopic->category_id && $t->id !== $currentTopic->id)
                ->take(4)->map($mapTopic)->values()->all()
            : [];

        $seo = $currentTopic ? [
            'title'       => "{$currentTopic->title} | ICRW Masterclass",
            'description' => $currentTopic->lead_summary ?: 'Explore comprehensive syllabus modules and learning outcomes at ICRW.',
            'canonical'   => route('workshop.details') . '?id=' . urlencode($currentTopic->code ?: $currentTopic->slug),
        ] : [];

        return Inertia::render('Public/WorkshopDetails', [
            'topic'         => $topicData,
            'relatedTopics' => $relatedTopics,
        ])->withViewData(['cmsPage' => $cms['page'], 'seo' => $seo]);
    }

    /**
     * Display any dynamically created CMS page at /page/{slug}.
     */
    public function customPage(string $slug)
    {
        $cms = CmsService::getPageWithSections($slug);

        if ($cms['is_deactivated']) {
            return Inertia::render('Public/PageUnavailable', [
                'pageTitle' => $cms['page']?->title ?? 'Page Unavailable',
            ])->withViewData(['cmsPage' => $cms['page']])->toResponse(request())->setStatusCode(503);
        }

        if (!$cms['page']) {
            abort(404);
        }

        $sectionsList = ($cms['sections'] ?? collect())->values()->map(fn ($s) => [
            'id'                    => $s->id,
            'name'                  => $s->name,
            'section_type'          => $s->section_type,
            'badge_text'            => $s->badge_text,
            'title'                 => $s->title,
            'subtitle'              => $s->subtitle,
            'description'           => $s->description,
            'image_url'             => $s->imageUrl(),
            'image_alt'             => $s->image_alt,
            'button_text'           => $s->button_text,
            'button_link'           => $s->button_link,
            'data'                  => is_array($s->data) ? $s->data : [],
        ])->all();

        return Inertia::render('Public/CustomPage', [
            'page'     => [
                'title'            => $cms['page']->title,
                'slug'             => $cms['page']->slug,
                'meta_description' => $cms['page']->meta_description,
            ],
            'sections' => $sectionsList,
        ])->withViewData(['cmsPage' => $cms['page']]);
    }
}
