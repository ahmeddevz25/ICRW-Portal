<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Workshop;
use App\Models\WorkshopCategory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Helpers\ActivityLogger;

class WorkshopController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax() || $request->wantsJson()) {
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

                // Author / Creator
                $authorHtml = '
                    <div class="d-flex align-items-center gap-1.5">
                        <div class="avatar avatar-xs bg-label-dark rounded-circle d-flex align-items-center justify-content-center" style="width:26px; height:26px; font-size:11px; font-weight:700;">
                            ' . strtoupper(substr($ws->creator->name ?? 'A', 0, 1)) . '
                        </div>
                        <span class="small fw-semibold text-dark">' . e($ws->creator->name ?? 'System Admin') . '</span>
                    </div>';

                // Fee & Seats
                $feeHtml = '
                    <div>
                        <span class="fw-bold text-dark">PKR ' . number_format($ws->fee, 0) . '</span>
                        <div class="small text-muted" style="font-size: 11px;">
                            Seats: <strong class="text-primary">' . $ws->enrolled_count . '</strong> / ' . $ws->total_seats . '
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

        $kpis = [
            'total'      => Workshop::count(),
            'active'     => Workshop::where('is_active', true)->count(),
            'featured'   => Workshop::where('is_featured', true)->count(),
            'total_seats'=> Workshop::sum('total_seats'),
        ];

        return view('admin.workshops.index', compact('categories', 'authors', 'kpis'));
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
            'category_id'   => ['required', 'exists:workshop_categories,id'],
            'created_by'    => ['nullable', 'exists:users,id'],
            'instructor_name'  => ['nullable', 'string', 'max:255'],
            'instructor_title' => ['nullable', 'string', 'max:255'],
            'instructor_avatar'=> ['nullable', 'string', 'max:255'],
            'title'         => ['required', 'string', 'max:255'],
            'workshop_type' => ['required', 'string', 'max:100'],
            'code'          => ['nullable', 'string', 'max:50'],
            'fee'           => ['required', 'numeric', 'min:0'],
            'total_seats'   => ['required', 'integer', 'min:1'],
            'duration'      => ['required', 'string', 'max:100'],
            'schedule_time' => ['required', 'string', 'max:150'],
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

        // Determine Instructor details if created_by is provided
        $creatorUser = !empty($validated['created_by']) ? User::find($validated['created_by']) : null;
        $instructorName = !empty($validated['instructor_name']) ? $validated['instructor_name'] : ($creatorUser?->name ?? 'Dr. Syrrina Ahsan Ali Haque');
        $instructorTitle = !empty($validated['instructor_title']) ? $validated['instructor_title'] : ($creatorUser?->id == 2 || str_contains(strtolower($instructorName), 'syrrina') ? 'CEO & Founder • Postdoc Fellow (USA)' : ($creatorUser?->id == 3 || str_contains(strtolower($instructorName), 'amber') ? 'Head of ICT, STEM & Assistive Tech • Canada' : 'ICRW Faculty'));
        $instructorAvatar = !empty($validated['instructor_avatar']) ? $validated['instructor_avatar'] : ($creatorUser?->avatar ?: (str_contains(strtolower($instructorName), 'amber') ? 'index/assets/faculty_amber.jpg' : 'index/assets/faculty_syrrina.jpg'));

        $workshop = Workshop::create([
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
            'total_seats'       => $validated['total_seats'],
            'venue_or_link'     => $validated['venue_or_link'] ?? 'Live Interactive Zoom Room',
            'zoom_link'         => $validated['zoom_link'] ?? 'https://zoom.us/j/9876543210',
            'zoom_passcode'     => $validated['zoom_passcode'] ?? 'ICRW-2026',
            'modules'           => $validated['modules'] ?? [],
            'outcomes'          => $validated['outcomes'] ?? [],
            'takeaways'         => array_values(array_filter($validated['takeaways'] ?? [])),
            'audience'          => $validated['audience'] ?? null,
            'is_featured'       => $request->boolean('is_featured', false),
            'is_active'         => $request->boolean('is_active', true),
            'status'            => $validated['status'] ?? 'upcoming',
        ]);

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

        $validated = $request->validate([
            'category_id'   => ['required', 'exists:workshop_categories,id'],
            'created_by'    => ['nullable', 'exists:users,id'],
            'instructor_name'  => ['nullable', 'string', 'max:255'],
            'instructor_title' => ['nullable', 'string', 'max:255'],
            'instructor_avatar'=> ['nullable', 'string', 'max:255'],
            'title'         => ['required', 'string', 'max:255'],
            'workshop_type' => ['required', 'string', 'max:100'],
            'code'          => ['nullable', 'string', 'max:50'],
            'fee'           => ['required', 'numeric', 'min:0'],
            'total_seats'   => ['required', 'integer', 'min:1'],
            'duration'      => ['required', 'string', 'max:100'],
            'schedule_time' => ['required', 'string', 'max:150'],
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

        $updateData = [
            'category_id'   => $validated['category_id'],
            'title'         => $validated['title'],
            'workshop_type' => $validated['workshop_type'],
            'lead_summary'  => $validated['lead_summary'],
            'overview'      => $validated['overview'] ?? $workshop->overview,
            'schedule_time' => $validated['schedule_time'],
            'duration'      => $validated['duration'],
            'fee'           => $validated['fee'],
            'total_seats'   => $validated['total_seats'],
            'venue_or_link' => $validated['venue_or_link'] ?? $workshop->venue_or_link,
            'zoom_link'     => $validated['zoom_link'] ?? $workshop->zoom_link,
            'zoom_passcode' => $validated['zoom_passcode'] ?? $workshop->zoom_passcode,
            'modules'       => $validated['modules'] ?? $workshop->modules,
            'outcomes'      => $validated['outcomes'] ?? $workshop->outcomes,
            'takeaways'     => isset($validated['takeaways']) ? array_values(array_filter($validated['takeaways'])) : $workshop->takeaways,
            'audience'      => $validated['audience'] ?? $workshop->audience,
            'is_featured'   => $request->boolean('is_featured', false),
            'is_active'     => $request->boolean('is_active', true),
            'status'        => $validated['status'] ?? $workshop->status,
        ];

        if (!empty($validated['created_by'])) {
            $creatorUser = User::find($validated['created_by']);
            $updateData['created_by'] = $validated['created_by'];
            if (empty($validated['instructor_name']) && $creatorUser) {
                $updateData['instructor_name'] = $creatorUser->name;
                $updateData['instructor_avatar'] = $creatorUser->avatar ?: 'index/assets/faculty_syrrina.jpg';
                $updateData['instructor_title'] = str_contains(strtolower($creatorUser->name), 'syrrina') ? 'CEO & Founder • Postdoc Fellow (USA)' : 'Head of ICT, STEM & Assistive Tech • Canada';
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

        ActivityLogger::log('Workshops', 'UPDATE', "Updated masterclass and syllabus for: {$workshop->title}");

        return response()->json([
            'success' => true,
            'message' => "Masterclass '{$workshop->title}' successfully updated.",
            'data'    => $workshop,
        ]);
    }

    public function toggleFeatured(Request $request, $id)
    {
        $workshop = Workshop::findOrFail($id);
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
