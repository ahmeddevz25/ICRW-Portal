<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\WorkshopScheduleChangedMail;
use App\Models\CurriculumTopic;
use App\Models\Workshop;
use App\Models\WorkshopCategory;
use App\Models\User;
use App\Services\CmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use App\Helpers\ActivityLogger;
use Inertia\Inertia;

class WorkshopController extends Controller
{
    public function index(Request $request)
    {
        Workshop::syncExpiredWorkshops();

        if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
            $query = Workshop::with(['category', 'creator', 'registrations']);

            // Filter by Category
            if ($request->filled('category_id')) {
                $query->where('category_id', $request->input('category_id'));
            }

            // Filter by Status
            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }

            // Search
            $search = $request->input('search.value');
            if (!empty($search)) {
                $like = config('database.default') === 'pgsql' ? 'ilike' : 'like';
                $query->where(function ($q) use ($search, $like) {
                    $q->where('title', $like, "%{$search}%")
                      ->orWhere('code', $like, "%{$search}%")
                      ->orWhere('workshop_type', $like, "%{$search}%")
                      ->orWhere('instructor_name', $like, "%{$search}%")
                      ->orWhereHas('category', fn($cq) => $cq->where('name', $like, "%{$search}%"))
                      ->orWhereHas('creator', fn($uq) => $uq->where('name', $like, "%{$search}%"));
                });
            }

            $totalRecords = Workshop::count();
            $filteredRecords = $query->count();

            $start = (int) $request->input('start', 0);
            $length = (int) $request->input('length', 10);
            $workshops = $query->skip($start)->take($length)->latest('id')->get();

            $data = [];
            foreach ($workshops as $i => $ws) {
                // Title and Code
                $titleHtml = '
                    <div>
                        <div class="d-flex align-items-center gap-1">
                            <span class="fw-bold text-dark fs-6">' . e($ws->title) . '</span>
                            ' . ($ws->is_featured ? '<span class="badge bg-label-warning px-1.5 py-0.5" style="font-size:10px;"><i class="bx bxs-star me-0.5"></i>Featured</span>' : '') . '
                        </div>
                        <div class="d-flex align-items-center gap-2 mt-1" style="font-size: 11px;">
                            <span class="badge bg-label-secondary font-monospace">' . e($ws->code) . '</span>
                            <span class="text-muted"><i class="bx bx-time-five me-0.5"></i>' . e($ws->schedule_time) . '</span>
                        </div>
                    </div>';

                // Category
                $catBadge = '
                    <span class="badge bg-label-primary px-2.5 py-1 text-uppercase" style="font-size: 11px; letter-spacing: 0.3px;">
                        ' . e($ws->category->name ?? 'General') . '
                    </span>
                    <small class="text-muted d-block mt-0.5" style="font-size: 11px;">' . e($ws->workshop_type) . '</small>';

                // Faculty Lead / Instructor
                $displayInstructor = $ws->instructor_name ?: ($ws->creator->name ?? 'System Admin');
                $avatarHtml = !empty($ws->instructor_avatar)
                    ? '<img src="' . e(cms_image($ws->instructor_avatar)) . '" alt="" class="rounded-circle border" style="width:28px; height:28px; object-fit:cover;">'
                    : '<div class="avatar avatar-xs bg-label-dark rounded-circle d-flex align-items-center justify-content-center" style="width:28px; height:28px; font-size:11px; font-weight:700;">' . strtoupper(substr($displayInstructor, 0, 1)) . '</div>';
                $authorHtml = '
                    <div class="d-flex align-items-center gap-2">
                        ' . $avatarHtml . '
                        <div>
                            <span class="small fw-semibold text-dark d-block" style="line-height:1.2;">' . e($displayInstructor) . '</span>
                            ' . (!empty($ws->instructor_title) ? '<span class="text-muted d-block" style="font-size:10.5px; line-height:1.2;">' . e(Str::limit($ws->instructor_title, 34)) . '</span>' : '') . '
                        </div>
                    </div>';

                // Fee & Enrolled
                $feeHtml = '
                    <div>
                        <span class="fw-bold text-dark">PKR ' . number_format($ws->fee, 0) . '</span>
                        <div class="small text-muted" style="font-size: 11px;">
                            Enrolled: <strong class="text-primary">' . $ws->enrolled_count . '</strong>
                        </div>
                    </div>';

                // Featured Switch
                $featuredChecked = $ws->is_featured ? 'checked' : '';
                $featuredToggle = '
                    <div class="form-check form-switch d-flex justify-content-center">
                        <input class="form-check-input toggle-featured-btn" type="checkbox" role="switch"
                            data-id="' . $ws->id . '" ' . $featuredChecked . ' title="Toggle Featured on Home">
                    </div>';

                // Active Status Switch
                $activeChecked = $ws->is_active ? 'checked' : '';
                $activeToggle = '
                    <div class="form-check form-switch d-flex justify-content-center">
                        <input class="form-check-input toggle-active-btn" type="checkbox" role="switch"
                            data-id="' . $ws->id . '" ' . $activeChecked . ' title="Toggle Active / Draft">
                    </div>';

                // Actions
                $previewUrl = route('workshop.details') . '?id=' . urlencode($ws->code ?: $ws->slug);
                $actions = '
                    <div class="d-flex justify-content-center align-items-center" style="gap: 8px;">
                        <a href="' . $previewUrl . '" target="_blank" class="btn btn-sm btn-icon btn-outline-info" title="Preview Public Page">
                            <i class="bx bx-link-external"></i>
                        </a>
                        <button type="button" class="btn btn-sm btn-icon btn-outline-primary edit-workshop-btn"
                            data-id="' . $ws->id . '" title="Edit Workshop & Syllabus">
                            <i class="bx bx-edit"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-icon btn-outline-danger delete-workshop-btn"
                            data-id="' . $ws->id . '" data-title="' . e($ws->title) . '" title="Delete Workshop">
                            <i class="bx bx-trash"></i>
                        </button>
                    </div>';

                $data[] = [
                    'index'        => $start + $i + 1,
                    'title'        => $titleHtml,
                    'category'     => $catBadge,
                    'author'       => $authorHtml,
                    'fee_seats'    => $feeHtml,
                    'is_featured'  => $featuredToggle,
                    'is_active'    => $activeToggle,
                    'actions'      => $actions,
                ];
            }

            return response()->json([
                'draw'            => (int) $request->input('draw'),
                'recordsTotal'    => $totalRecords,
                'recordsFiltered' => $filteredRecords,
                'data'            => $data,
            ]);
        }

        $categories = WorkshopCategory::where('is_active', true)->orderBy('sort_order')->get();
        $authors = User::whereHas('roles', fn($q) => $q->whereIn('slug', ['super-admin', 'academic-admin']))->get();
        if ($authors->isEmpty()) {
            $authors = User::take(5)->get();
        }
        $facultyProfiles = CmsService::getFacultyProfiles();
        $facultyProfilesSection = CmsService::getFacultyProfilesSection();
        $curriculumTopics = CurriculumTopic::with('category')
            ->where('is_active', true)
            ->orderBy('category_id')
            ->orderBy('sort_order')
            ->get();

        $kpis = [
            'total'             => Workshop::count(),
            'active'            => Workshop::where('is_active', true)->count(),
            'featured'          => Workshop::where('is_featured', true)->count(),
            'total_enrollments' => \App\Models\WorkshopRegistration::where('payment_status', '!=', 'rejected')->count(),
        ];

        $workshopsList = Workshop::with(['category', 'creator', 'registrations'])
            ->latest('id')
            ->get()
            ->map(fn ($ws) => [
                'id'                => $ws->id,
                'category_id'       => $ws->category_id,
                'category_name'     => $ws->category?->name ?? 'General',
                'code'              => $ws->code,
                'slug'              => $ws->slug,
                'title'             => $ws->title,
                'workshop_type'     => $ws->workshop_type,
                'instructor_name'   => $ws->instructor_name ?: ($ws->creator?->name ?? 'ICRW Faculty'),
                'instructor_title'  => $ws->instructor_title ?: '',
                'instructor_avatar' => $ws->instructor_avatar ? cms_image($ws->instructor_avatar) : null,
                'schedule_time'        => $ws->schedule_time,
                'scheduled_at'         => $ws->scheduled_at ? Carbon::parse($ws->getRawOriginal('scheduled_at'), config('app.timezone', 'Asia/Karachi'))->format('Y-m-d\TH:i') : '',
                'scheduled_at_display' => $ws->scheduled_at ? Carbon::parse($ws->getRawOriginal('scheduled_at'), config('app.timezone', 'Asia/Karachi'))->format('d M Y, h:i A') . ' PKT' : '',
                'is_expired'           => (bool) $ws->is_expired,
                'duration'             => $ws->duration,
                'fee'               => (float) $ws->fee,
                'zoom_link'         => $ws->zoom_link,
                'zoom_passcode'     => $ws->zoom_passcode,
                'lead_summary'      => $ws->lead_summary,
                'overview'          => $ws->overview,
                'takeaways'         => is_array($ws->takeaways) ? $ws->takeaways : [],
                'is_featured'       => (bool) $ws->is_featured,
                'is_active'         => (bool) $ws->is_active,
                'status'            => $ws->status ?: 'upcoming',
                'enrolled_count'    => $ws->enrolled_count,
                'preview_url'       => route('workshop.details') . '?id=' . urlencode($ws->code ?: $ws->slug),
            ])->values();

        return Inertia::render('Admin/Workshops/Index', [
            'workshops'              => $workshopsList,
            'categories'             => $categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'slug' => $c->slug])->values(),
            'facultyProfiles'        => $facultyProfiles,
            'facultyManageUrl'       => ($facultyProfilesSection && $facultyProfilesSection->page)
                ? route('cms.sections.edit', [$facultyProfilesSection->page->id, $facultyProfilesSection->id])
                : null,
            'curriculumTopics'       => $curriculumTopics->map(fn ($t) => [
                'id'            => $t->id,
                'category_id'   => $t->category_id,
                'category_name' => $t->category?->name ?? 'General',
                'code'          => $t->code,
                'title'         => $t->title,
                'topic_type'    => $t->topic_type,
                'duration'      => $t->duration_label ?: '120-Min Live Intensive',
                'lead_summary'  => $t->lead_summary,
                'overview'      => $t->overview ?: '',
                'outcomes'      => is_array($t->outcomes) ? $t->outcomes : [],
            ])->values(),
            'kpis'                   => $kpis,
        ]);
    }

    public function show($id)
    {
        $workshop = Workshop::with(['category', 'creator', 'registrations'])->findOrFail($id);
        $data = $workshop->toArray();
        $data['enrolled_count'] = $workshop->enrolled_count;
        $data['available_seats'] = $workshop->available_seats;
        $data['is_sold_out'] = $workshop->is_sold_out;
        return response()->json($data);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id'      => ['required', 'exists:workshop_categories,id'],
            'created_by'       => ['nullable', 'exists:users,id'],
            'faculty_anchor'   => ['nullable', 'string', 'max:150'],
            'instructor_name'  => ['nullable', 'string', 'max:255'],
            'instructor_title' => ['nullable', 'string', 'max:255'],
            'instructor_avatar'=> ['nullable', 'string', 'max:255'],
            'title'         => ['required', 'string', 'max:255'],
            'workshop_type' => ['required', 'string', 'max:100'],
            'code'          => ['nullable', 'string', 'max:50'],
            'fee'           => ['required', 'numeric', 'min:0'],
            'total_seats'   => ['nullable', 'integer', 'min:1'],
            'duration'      => ['required', 'string', 'max:100'],
            'schedule_time' => ['required', 'string', 'max:150'],
            'scheduled_at'  => ['nullable', 'date'],
            'venue_or_link' => ['nullable', 'string', 'max:255'],
            'zoom_link'     => ['nullable', 'string', 'max:255'],
            'zoom_passcode' => ['nullable', 'string', 'max:100'],
            'lead_summary'  => ['required', 'string'],
            'overview'      => ['nullable', 'string'],
            'audience'      => ['nullable', 'string'],
            'is_featured'   => ['nullable', 'boolean'],
            'is_active'     => ['nullable', 'boolean'],
            'status'        => ['nullable', 'string'],
            'modules'       => ['nullable', 'array'],
            'outcomes'      => ['nullable', 'array'],
            'takeaways'     => ['nullable', 'array'],
        ]);

        $slug = Str::slug($validated['title']);
        if (Workshop::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::random(4);
        }

        $category = WorkshopCategory::findOrFail($validated['category_id']);
        $catCodePrefix = match($category->slug) {
            'creative'     => 'WS-LIVE-CW',
            'academic'     => 'WS-LIVE-AR',
            'professional' => 'WS-LIVE-PD',
            default        => 'WS-LIVE',
        };

        if (empty($validated['code'])) {
            $count = Workshop::where('category_id', $category->id)->count() + 1;
            $code = sprintf("%s%02d", $catCodePrefix, $count);
        } else {
            $code = $validated['code'];
        }

        $defaultCover = match($category->slug) {
            'academic'     => 'index/images/custom/track_academic.jpg',
            'professional' => 'index/images/custom/track_professional.jpg',
            default        => 'index/images/custom/track_creative.jpg',
        };

        // Resolve Instructor details: Master Faculty Directory (faculty_anchor) -> explicit fields -> creator user
        $facultyProfile = !empty($validated['faculty_anchor'])
            ? CmsService::getFacultyProfileByAnchor($validated['faculty_anchor'])
            : null;
        $creatorUser = !empty($validated['created_by']) ? User::find($validated['created_by']) : null;

        if ($facultyProfile) {
            $instructorName = $facultyProfile['name'];
            $instructorTitle = !empty($facultyProfile['role']) ? $facultyProfile['role'] : 'ICRW Faculty';
            $instructorAvatar = !empty($facultyProfile['image']) ? $facultyProfile['image'] : 'index/assets/faculty_syrrina.jpg';
        } else {
            $instructorName = !empty($validated['instructor_name']) ? $validated['instructor_name'] : ($creatorUser?->name ?? 'Dr. Syrrina Ahsan Ali Haque');
            $matchedByName = CmsService::getFacultyProfileByAnchor($instructorName);
            $instructorTitle = !empty($validated['instructor_title']) ? $validated['instructor_title'] : ($matchedByName['role'] ?? 'ICRW Faculty');
            $instructorAvatar = !empty($validated['instructor_avatar']) ? $validated['instructor_avatar'] : ($matchedByName['image'] ?? ($creatorUser?->avatar ?: 'index/assets/faculty_syrrina.jpg'));
        }

        $tz = config('app.timezone', 'Asia/Karachi');
        $scheduledAt = null;
        $isPastSchedule = false;
        if (!empty($validated['scheduled_at'])) {
            $parsedScheduled = Carbon::parse($validated['scheduled_at'], $tz);
            $scheduledAt = $parsedScheduled->format('Y-m-d H:i:s');
            $isPastSchedule = Carbon::now($tz)->greaterThanOrEqualTo($parsedScheduled);
        }

        $createPayload = [
            'category_id'       => $validated['category_id'],
            'created_by'        => $validated['created_by'] ?? auth()->id(),
            'instructor_name'   => $instructorName,
            'instructor_title'  => $instructorTitle,
            'instructor_avatar' => $instructorAvatar,
            'code'              => $code,
            'title'             => $validated['title'],
            'slug'              => $slug,
            'workshop_type'     => $validated['workshop_type'],
            'lead_summary'      => $validated['lead_summary'],
            'overview'          => $validated['overview'] ?? null,
            'cover_image'       => $defaultCover,
            'schedule_time'     => $validated['schedule_time'],
            'duration'          => $validated['duration'],
            'fee'               => $validated['fee'],
            'total_seats'       => (int) ($validated['total_seats'] ?? 9999),
            'venue_or_link'     => $validated['venue_or_link'] ?? 'Live Interactive Zoom Room',
            'zoom_link'         => $validated['zoom_link'] ?? 'https://zoom.us/j/9876543210',
            'zoom_passcode'     => $validated['zoom_passcode'] ?? 'ICRW-2026',
            'modules'           => $validated['modules'] ?? [],
            'outcomes'          => $validated['outcomes'] ?? [],
            'takeaways'         => array_values(array_filter($validated['takeaways'] ?? [])),
            'audience'          => $validated['audience'] ?? null,
            'is_featured'       => $isPastSchedule ? false : $request->boolean('is_featured', false),
            'is_active'         => $isPastSchedule ? false : $request->boolean('is_active', true),
            'status'            => $isPastSchedule ? 'completed' : ($validated['status'] ?? 'upcoming'),
        ];

        if (Workshop::hasScheduledAtColumn()) {
            $createPayload['scheduled_at'] = $scheduledAt;
        }

        $workshop = Workshop::create($createPayload);

        ActivityLogger::log('Workshops', 'CREATE', "Created masterclass: {$workshop->title} ({$workshop->code})");

        return response()->json([
            'success' => true,
            'message' => "Masterclass '{$workshop->title}' successfully created and scheduled.",
            'data'    => $workshop,
        ]);
    }

    public function update(Request $request, $id)
    {
        $workshop = Workshop::findOrFail($id);
        $oldSchedule = trim((string) $workshop->schedule_time);
        $oldDuration = trim((string) $workshop->duration);

        $validated = $request->validate([
            'category_id'            => ['required', 'exists:workshop_categories,id'],
            'created_by'             => ['nullable', 'exists:users,id'],
            'faculty_anchor'         => ['nullable', 'string', 'max:150'],
            'instructor_name'        => ['nullable', 'string', 'max:255'],
            'instructor_title'       => ['nullable', 'string', 'max:255'],
            'instructor_avatar'      => ['nullable', 'string', 'max:255'],
            'title'                  => ['required', 'string', 'max:255'],
            'workshop_type'          => ['required', 'string', 'max:100'],
            'code'                   => ['nullable', 'string', 'max:50'],
            'fee'                    => ['required', 'numeric', 'min:0'],
            'total_seats'            => ['nullable', 'integer', 'min:1'],
            'duration'               => ['required', 'string', 'max:100'],
            'schedule_time'          => ['required', 'string', 'max:150'],
            'scheduled_at'           => ['nullable', 'date'],
            'venue_or_link'          => ['nullable', 'string', 'max:255'],
            'zoom_link'              => ['nullable', 'string', 'max:255'],
            'zoom_passcode'          => ['nullable', 'string', 'max:100'],
            'lead_summary'           => ['required', 'string'],
            'overview'               => ['nullable', 'string'],
            'audience'               => ['nullable', 'string'],
            'is_featured'            => ['nullable', 'boolean'],
            'is_active'              => ['nullable', 'boolean'],
            'notify_schedule_change' => ['nullable', 'boolean'],
            'status'                 => ['nullable', 'string'],
            'modules'                => ['nullable', 'array'],
            'outcomes'               => ['nullable', 'array'],
            'takeaways'              => ['nullable', 'array'],
        ]);

        $tz = config('app.timezone', 'Asia/Karachi');
        $hasScheduledCol = Workshop::hasScheduledAtColumn();
        $scheduledAt = $hasScheduledCol ? $workshop->getRawOriginal('scheduled_at') : null;
        $isPastSchedule = false;
        $isFutureSchedule = false;

        if ($request->has('scheduled_at')) {
            if (!empty($validated['scheduled_at'])) {
                $parsedScheduled = Carbon::parse($validated['scheduled_at'], $tz);
                $scheduledAt = $parsedScheduled->format('Y-m-d H:i:s');
                $isPastSchedule = Carbon::now($tz)->greaterThanOrEqualTo($parsedScheduled);
                $isFutureSchedule = !$isPastSchedule;
            } else {
                $scheduledAt = null;
            }
        } elseif ($scheduledAt) {
            $isPastSchedule = Carbon::now($tz)->greaterThanOrEqualTo(Carbon::parse($scheduledAt, $tz));
        }

        $nextStatus = $validated['status'] ?? $workshop->status;
        if ($isPastSchedule) {
            $nextStatus = 'completed';
        } elseif ($isFutureSchedule && $nextStatus === 'completed') {
            $nextStatus = 'upcoming';
        }

        $updateData = [
            'category_id'   => $validated['category_id'],
            'title'         => $validated['title'],
            'workshop_type' => $validated['workshop_type'],
            'lead_summary'  => $validated['lead_summary'],
            'overview'      => $validated['overview'] ?? $workshop->overview,
            'schedule_time' => $validated['schedule_time'],
            'duration'      => $validated['duration'],
            'fee'           => $validated['fee'],
            'total_seats'   => (int) ($validated['total_seats'] ?? $workshop->total_seats ?? 9999),
            'venue_or_link' => $validated['venue_or_link'] ?? $workshop->venue_or_link,
            'zoom_link'     => $validated['zoom_link'] ?? $workshop->zoom_link,
            'zoom_passcode' => $validated['zoom_passcode'] ?? $workshop->zoom_passcode,
            'modules'       => $validated['modules'] ?? $workshop->modules,
            'outcomes'      => $validated['outcomes'] ?? $workshop->outcomes,
            'takeaways'     => isset($validated['takeaways']) ? array_values(array_filter($validated['takeaways'])) : $workshop->takeaways,
            'audience'      => $validated['audience'] ?? $workshop->audience,
            'is_featured'   => $isPastSchedule ? false : $request->boolean('is_featured', false),
            'is_active'     => $isPastSchedule ? false : $request->boolean('is_active', true),
            'status'        => $nextStatus,
        ];

        if ($hasScheduledCol) {
            $updateData['scheduled_at'] = $scheduledAt;
        }

        if (!empty($validated['faculty_anchor'])) {
            $facultyProfile = CmsService::getFacultyProfileByAnchor($validated['faculty_anchor']);
            if ($facultyProfile) {
                $updateData['instructor_name'] = $facultyProfile['name'];
                $updateData['instructor_title'] = !empty($facultyProfile['role']) ? $facultyProfile['role'] : 'ICRW Faculty';
                $updateData['instructor_avatar'] = !empty($facultyProfile['image']) ? $facultyProfile['image'] : ($workshop->instructor_avatar ?: 'index/assets/faculty_syrrina.jpg');
            }
        } elseif (!empty($validated['created_by'])) {
            $creatorUser = User::find($validated['created_by']);
            $updateData['created_by'] = $validated['created_by'];
            if (empty($validated['instructor_name']) && $creatorUser) {
                $matchedProfile = CmsService::getFacultyProfileByAnchor($creatorUser->name);
                $updateData['instructor_name'] = $creatorUser->name;
                $updateData['instructor_avatar'] = $matchedProfile['image'] ?? ($creatorUser->avatar ?: 'index/assets/faculty_syrrina.jpg');
                $updateData['instructor_title'] = $matchedProfile['role'] ?? 'ICRW Faculty';
            }
        }

        if (!empty($validated['instructor_name'])) {
            $updateData['instructor_name'] = $validated['instructor_name'];
        }
        if (!empty($validated['instructor_title'])) {
            $updateData['instructor_title'] = $validated['instructor_title'];
        }
        if (!empty($validated['instructor_avatar'])) {
            $updateData['instructor_avatar'] = $validated['instructor_avatar'];
        }

        if (!empty($validated['code'])) {
            $updateData['code'] = $validated['code'];
        }

        $workshop->update($updateData);
        $workshop->refresh();

        $newSchedule = trim((string) $workshop->schedule_time);
        $newDuration = trim((string) $workshop->duration);
        $scheduleChanged = ($oldSchedule !== $newSchedule) || ($oldDuration !== $newDuration);
        $shouldNotify = $request->has('notify_schedule_change')
            ? $request->boolean('notify_schedule_change')
            : true;

        $notifiedCount = 0;
        $failedCount = 0;

        if ($scheduleChanged && $shouldNotify) {
            $registrations = $workshop->registrations()
                ->where(function ($q) {
                    $q->whereNull('payment_status')
                      ->orWhere('payment_status', '!=', 'rejected');
                })
                ->where(function ($q) {
                    $q->whereNull('enrollment_status')
                      ->orWhere('enrollment_status', '!=', 'cancelled');
                })
                ->get()
                ->filter(fn($reg) => !empty($reg->student_email))
                ->unique(fn($reg) => strtolower(trim((string) $reg->student_email)));

            foreach ($registrations as $registration) {
                try {
                    Mail::to(trim((string) $registration->student_email))->send(
                        new WorkshopScheduleChangedMail($registration, $oldSchedule, $newSchedule, $oldDuration)
                    );
                    $notifiedCount++;
                } catch (\Throwable $e) {
                    $failedCount++;
                    Log::warning('Failed to send workshop schedule update email', [
                        'workshop_id'     => $workshop->id,
                        'registration_id' => $registration->id,
                        'email'           => $registration->student_email,
                        'error'           => $e->getMessage(),
                    ]);
                }
            }

            if ($notifiedCount > 0) {
                ActivityLogger::log(
                    'Workshops',
                    'NOTIFY',
                    "Sent schedule update email for '{$workshop->title}' ({$oldSchedule} -> {$newSchedule}) to {$notifiedCount} enrolled student(s)."
                );
            }
        }

        Log::info('Workshop update schedule check', [
            'workshop_id'      => $workshop->id,
            'old_schedule'     => $oldSchedule,
            'new_schedule'     => $newSchedule,
            'schedule_changed' => $scheduleChanged,
            'should_notify'    => $shouldNotify,
            'notified_count'   => $notifiedCount,
            'failed_count'     => $failedCount,
        ]);

        ActivityLogger::log('Workshops', 'UPDATE', "Updated masterclass and syllabus for: {$workshop->title}");

        $message = "Masterclass '{$workshop->title}' successfully updated.";
        if ($notifiedCount > 0) {
            $studentLabel = $notifiedCount === 1 ? 'enrolled student' : 'enrolled students';
            $message .= " Schedule update email sent to {$notifiedCount} {$studentLabel}.";
            if ($failedCount > 0) {
                $message .= " ({$failedCount} email(s) could not be delivered.)";
            }
        } elseif ($scheduleChanged && $shouldNotify && $failedCount > 0) {
            $message .= " Schedule changed, but email delivery failed for {$failedCount} student(s).";
        }

        return response()->json([
            'success'          => true,
            'message'          => $message,
            'schedule_changed' => $scheduleChanged,
            'notified_count'   => $notifiedCount,
            'failed_count'     => $failedCount,
            'data'             => $workshop,
        ]);
    }

    public function toggleFeatured(Request $request, $id)
    {
        $workshop = Workshop::findOrFail($id);
        if (!$workshop->is_featured && $workshop->is_expired) {
            return response()->json([
                'success' => false,
                'message' => "Cannot feature '{$workshop->title}' because its scheduled date and time have already passed. Edit the workshop and set a future date/time first.",
            ], 422);
        }

        $workshop->is_featured = !$workshop->is_featured;
        $workshop->save();

        ActivityLogger::log('Workshops', 'UPDATE', "Toggled featured state for: {$workshop->title} to " . ($workshop->is_featured ? 'Featured' : 'Standard'));

        return response()->json([
            'success'     => true,
            'is_featured' => $workshop->is_featured,
            'message'     => $workshop->is_featured ? "Masterclass '{$workshop->title}' is now Featured on Home page." : "Masterclass '{$workshop->title}' removed from Featured.",
        ]);
    }

    public function toggleActive(Request $request, $id)
    {
        $workshop = Workshop::findOrFail($id);
        if (!$workshop->is_active && $workshop->is_expired) {
            return response()->json([
                'success' => false,
                'message' => "Cannot activate '{$workshop->title}' because its scheduled date and time have already passed. Edit the workshop and set a future date/time first.",
            ], 422);
        }

        $workshop->is_active = !$workshop->is_active;
        $workshop->save();

        ActivityLogger::log('Workshops', 'UPDATE', "Toggled active state for: {$workshop->title} to " . ($workshop->is_active ? 'Active' : 'Inactive'));

        return response()->json([
            'success'   => true,
            'is_active' => $workshop->is_active,
            'message'   => $workshop->is_active ? "Masterclass '{$workshop->title}' is now Active & Visible." : "Masterclass '{$workshop->title}' deactivated.",
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $workshop = Workshop::findOrFail($id);
        $title = $workshop->title;

        // Check if has active registrations
        if ($workshop->registrations()->whereIn('payment_status', ['verified', 'confirmed'])->exists()) {
            return response()->json([
                'success' => false,
                'message' => "Cannot delete masterclass '{$title}' because it has active verified student enrollments.",
            ], 422);
        }

        $workshop->delete();

        ActivityLogger::log('Workshops', 'DELETE', "Deleted masterclass: {$title}");

        return response()->json([
            'success' => true,
            'message' => "Masterclass '{$title}' has been deleted.",
        ]);
    }

    /**
     * Auto-generate Zoom or Google Meet credentials via API or smart generator.
     * Supports both Instant (type=1) and Scheduled (type=2 with start_time) meetings.
     */
    public function generateMeeting(Request $request)
    {
        $topic = $request->input('title') ?: 'ICRW Live Masterclass';
        $platform = $request->input('platform', 'zoom');
        $duration = (int) ($request->input('duration', 120));
        $startTime = $request->input('start_time');
        $meetingType = (int) ($request->input('meeting_type', 2));

        $result = \App\Services\ZoomMeetingService::createMeeting($topic, $duration, $platform, $startTime, $meetingType);

        return response()->json($result);
    }
}
