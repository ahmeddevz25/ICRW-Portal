<?php

namespace App\Http\Controllers;

use App\Models\CmsPage;
use App\Models\CurriculumTopic;
use App\Models\Workshop;
use App\Models\WorkshopCategory;
use App\Services\CmsService;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Display the Home page with dynamic CMS sections, curriculum topics, and featured live workshops.
     */
    public function index()
    {
        $cms = CmsService::getPageWithSections('home');

        if ($cms['is_deactivated']) {
            return response()->view('index.page-unavailable', ['cmsPage' => $cms['page']], 503);
        }

        // 1. Permanent Curriculum Topics / Academic Services (for Directory Modal)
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
                'seats'    => $topic->seats_label,
                'desc'     => $topic->lead_summary,
                'img'      => asset($topic->cover_image ?: 'index/images/custom/track_creative.jpg'),
                'url'      => route('workshop.details') . '?id=' . urlencode($topic->code ?: $topic->slug),
            ];
        })->values()->toArray();

        // 2. Featured Upcoming Live Workshops on Zoom (for Home Page Spotlight)
        $featuredWorkshops = Workshop::with(['category', 'creator'])
            ->where('is_active', true)
            ->where('is_featured', true)
            ->orderBy('id')
            ->get();

        $userEnrolledWorkshopIds = [];
        if (auth()->check()) {
            $userEnrolledWorkshopIds = \App\Models\WorkshopRegistration::where(function ($q) {
                $q->where('user_id', auth()->id())
                  ->orWhere('student_email', strtolower(auth()->user()->email));
            })->pluck('workshop_id')->toArray();
        }

        $spotlightByStream = [];
        foreach ($featuredWorkshops as $fw) {
            $catSlug = $fw->category->slug ?? 'creative';
            $isEnrolled = in_array($fw->id, $userEnrolledWorkshopIds);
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
                'seats'             => "Only {$fw->available_seats} of {$fw->total_seats} Seats Left",
                'seatPercent'       => $fw->seat_progress_percent ?: '70%',
                'instructor_name'   => $fw->instructor_name ?: ($fw->creator->name ?? 'Dr. Syrrina Ahsan Ali Haque'),
                'instructor_title'  => $fw->instructor_title ?: 'CEO & Founder • Postdoc Fellow (USA)',
                'instructor_avatar' => asset($fw->instructor_avatar ?: 'index/assets/faculty_syrrina.jpg'),
                'takeaways'         => is_array($fw->takeaways) && count($fw->takeaways) > 0 ? $fw->takeaways : [
                    'Intensive craft training & live critique',
                    'Downloadable templates & prompt matrix',
                    'Direct feedback from distinguished faculty',
                    'Official verifiable ICRW Certificate',
                ],
                'p1'                => $fw->takeaways[0] ?? 'Intensive craft training & live critique',
                'p2'                => $fw->takeaways[1] ?? 'Downloadable templates & prompt matrix',
                'p3'                => $fw->takeaways[2] ?? 'Direct feedback from distinguished faculty',
                'p4'                => $fw->takeaways[3] ?? 'Official verifiable ICRW Certificate',
                'workshop_id'       => $fw->id,
                'workshop_code'     => $fw->code,
                'is_enrolled'       => $isEnrolled,
                'fee'               => (float) $fw->fee,
                'fee_formatted'     => 'PKR ' . number_format($fw->fee, 0),
                'waMsg'             => "Hello ICRW Admissions, I would like to register for the live masterclass: {$fw->title} ({$fw->schedule_time})",
            ];
        }

        return view('index.index', [
            'cmsPage'              => $cms['page'],
            'sections'             => $cms['sections'],
            'curriculumTopics'     => $curriculumTopics,
            'curriculumTopicsJson' => $curriculumTopicsJson,
            'featuredWorkshops'    => $featuredWorkshops,
            'spotlightByStream'    => $spotlightByStream,
        ]);
    }

    /**
     * Display the Faculty & Leadership page with cached CMS sections & SEO metadata.
     */
    public function faculty()
    {
        $cms = CmsService::getPageWithSections('faculty');

        if ($cms['is_deactivated']) {
            return response()->view('index.page-unavailable', ['cmsPage' => $cms['page']], 503);
        }

        return view('index.faculty', [
            'cmsPage'  => $cms['page'],
            'sections' => $cms['sections'],
        ]);
    }

    /**
     * Display the Curriculum Topic / Workshop Details page with syllabus modules.
     */
    public function workshopDetails(Request $request)
    {
        $cms = CmsService::getPageWithSections('workshop-details');

        if ($cms['is_deactivated']) {
            return response()->view('index.page-unavailable', ['cmsPage' => $cms['page']], 503);
        }

        $allTopics = CurriculumTopic::with('category')->where('is_active', true)->orderBy('sort_order')->get();

        $requestedId = $request->input('id');
        $currentTopic = null;
        if ($requestedId) {
            $currentTopic = $allTopics->first(function ($t) use ($requestedId) {
                return strtolower($t->code) === strtolower($requestedId) || strtolower($t->slug) === strtolower($requestedId);
            });
        }
        if (!$currentTopic) {
            $currentTopic = $allTopics->first();
        }

        $topicsDataDict = [];
        foreach ($allTopics as $t) {
            $key = $t->code ?: $t->slug;
            $topicsDataDict[$key] = [
                'id'              => $t->code ?: $t->slug,
                'db_id'           => $t->id,
                'track'           => $t->category->slug ?? 'creative',
                'trackName'       => $t->category->name ?? 'Creative Writing & Poetics',
                'badgeClass'      => 'ws-stream-badge-pill ' . ($t->category && $t->category->slug === 'academic' ? 'ws-badge-academic' : ($t->category && $t->category->slug === 'professional' ? 'ws-badge-professional' : '')),
                'streamIcon'      => $t->category->icon ?? 'fa-feather-pointed',
                'type'            => $t->topic_type,
                'title'           => $t->title,
                'duration'        => $t->duration_label,
                'schedule'        => $t->schedule_label,
                'seats'           => $t->seats_label,
                'coverImg'        => asset($t->cover_image ?: 'index/images/custom/track_creative.jpg'),
                'lead'            => $t->lead_summary,
                'overview'        => $t->overview,
                'modules'         => $t->modules ?: [],
                'outcomes'        => $t->outcomes ?: [],
                'audience'        => $t->audience,
            ];
        }

        // Active upcoming scheduled live workshops for the sticky sidebar enrollment
        $upcomingWorkshops = Workshop::with(['category', 'creator'])
            ->where('is_active', true)
            ->where('status', 'upcoming')
            ->orderBy('id')
            ->get();

        $userEnrolledWorkshopIds = [];
        if (auth()->check()) {
            $userEnrolledWorkshopIds = \App\Models\WorkshopRegistration::where(function ($q) {
                $q->where('user_id', auth()->id())
                  ->orWhere('student_email', strtolower(auth()->user()->email));
            })->pluck('workshop_id')->toArray();
        }

        return view('index.workshop-details', [
            'cmsPage'                 => $cms['page'],
            'sections'                => $cms['sections'],
            'currentTopic'            => $currentTopic,
            'allTopics'               => $allTopics,
            'workshopsDataDict'       => $topicsDataDict,
            'upcomingWorkshops'       => $upcomingWorkshops,
            'userEnrolledWorkshopIds' => $userEnrolledWorkshopIds,
        ]);
    }

    /**
     * Display any dynamically created CMS page at /page/{slug}.
     */
    public function customPage(string $slug)
    {
        $cms = CmsService::getPageWithSections($slug);

        if ($cms['is_deactivated']) {
            return response()->view('index.page-unavailable', ['cmsPage' => $cms['page']], 503);
        }

        return view('index.custom-page', [
            'cmsPage'  => $cms['page'],
            'sections' => $cms['sections'],
        ]);
    }
}
