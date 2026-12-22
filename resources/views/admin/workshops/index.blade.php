@extends('admin.layouts')
@section('title', 'Workshops & Masterclasses Management')

@section('content')
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        <div class="layout-page">
            <div class="container-xxl flex-grow-1 container-p-y" style="padding-top: 1.5rem;">

                {{-- Page Header --}}
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                    <div>
                        <h4 class="fw-bold mb-1 text-dark d-flex align-items-center gap-2">
                            <i class="bx bx-calendar-event text-primary fs-3"></i>
                            Live Workshops &amp; Masterclasses (Zoom)
                        </h4>
                        <p class="text-muted small mb-0">Create and schedule live Zoom workshops featured directly on the website's Home page spotlight.</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('home') }}#single-workshop" target="_blank" class="btn btn-outline-secondary d-flex align-items-center gap-1.5">
                            <i class="bx bx-link-external"></i>
                            <span>View Home Spotlight</span>
                        </a>
                        @can_perm('workshops.create')
                            <button type="button" class="btn btn-primary d-flex align-items-center gap-1.5" id="openAddWorkshopModalBtn">
                                <i class="bx bx-plus"></i>
                                <span>Add Live Masterclass</span>
                            </button>
                        @endcan_perm
                    </div>
                </div>

                {{-- Clarifying Notice Banner --}}
                <div class="alert alert-primary border-0 shadow-sm rounded-3 mb-4 d-flex align-items-center gap-3" style="background: #eef2ff; border-left: 4px solid #4f46e5 !important;">
                    <i class="bx bx-calendar-star fs-3 text-primary"></i>
                    <div>
                        <strong class="d-block text-dark mb-0.5" style="font-size: 13.5px;">Live Interactive Masterclasses &amp; Workshops:</strong>
                        <span class="small text-muted">Manage scheduled live sessions featured on the website home spotlight. Assign lead faculty speakers, configure enrollment fees, and sync authentic Zoom credentials.</span>
                    </div>
                </div>

                {{-- KPI Summary Cards --}}
                <div class="row g-3 mb-4">
                    <div class="col-sm-6 col-xl-3">
                        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                            <div class="card-body d-flex align-items-center justify-content-between p-3">
                                <div>
                                    <span class="text-muted small fw-semibold text-uppercase">Total Workshops</span>
                                    <h3 class="mb-0 fw-bold text-dark mt-1" id="kpiTotal">{{ $kpis['total'] }}</h3>
                                </div>
                                <div class="avatar avatar-md bg-label-primary rounded-3 p-2 d-flex align-items-center justify-content-center">
                                    <i class="bx bx-calendar-event fs-3"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                            <div class="card-body d-flex align-items-center justify-content-between p-3">
                                <div>
                                    <span class="text-muted small fw-semibold text-uppercase">Active &amp; Published</span>
                                    <h3 class="mb-0 fw-bold text-success mt-1" id="kpiActive">{{ $kpis['active'] }}</h3>
                                </div>
                                <div class="avatar avatar-md bg-label-success rounded-3 p-2 d-flex align-items-center justify-content-center">
                                    <i class="bx bx-check-circle fs-3"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                            <div class="card-body d-flex align-items-center justify-content-between p-3">
                                <div>
                                    <span class="text-muted small fw-semibold text-uppercase">Featured on Home</span>
                                    <h3 class="mb-0 fw-bold text-warning mt-1" id="kpiFeatured">{{ $kpis['featured'] }}</h3>
                                </div>
                                <div class="avatar avatar-md bg-label-warning rounded-3 p-2 d-flex align-items-center justify-content-center">
                                    <i class="bx bxs-star fs-3"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                            <div class="card-body d-flex align-items-center justify-content-between p-3">
                                <div>
                                    <span class="text-muted small fw-semibold text-uppercase">Total Enrollments</span>
                                    <h3 class="mb-0 fw-bold text-info mt-1" id="kpiSeats">{{ $kpis['total_enrollments'] ?? 0 }}</h3>
                                </div>
                                <div class="avatar avatar-md bg-label-info rounded-3 p-2 d-flex align-items-center justify-content-center">
                                    <i class="bx bx-group fs-3"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Workshops Table Card --}}
                <div class="card border-0 shadow-sm" style="border-radius: 14px;">
                    <div class="card-header bg-white border-bottom py-3">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-6">
                                <h5 class="mb-0 fw-bold text-dark">Masterclasses Directory</h5>
                                <small class="text-muted">Manage syllabus modules, schedules, fees, and featured status</small>
                            </div>
                            <div class="col-md-6 d-flex justify-content-md-end gap-2">
                                <select id="filterCategory" class="form-select form-select-sm" style="max-width: 220px;">
                                    <option value="">All Academic Streams</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                                <select id="filterStatus" class="form-select form-select-sm" style="max-width: 140px;">
                                    <option value="">All Statuses</option>
                                    <option value="upcoming">Upcoming</option>
                                    <option value="ongoing">Ongoing</option>
                                    <option value="completed">Completed</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive p-3">
                        <table class="table table-hover align-middle table-striped border-top w-100 mb-0" id="workshopsTable">
                            <thead class="table-light">
                                <tr class="text-muted text-uppercase small">
                                    <th style="width: 45px;" class="text-center">#</th>
                                    <th>Title &amp; Schedule</th>
                                    <th>Category &amp; Type</th>
                                    <th>Author</th>
                                    <th>Fee &amp; Enrolled</th>
                                    <th class="text-center" style="width: 90px;">Featured</th>
                                    <th class="text-center" style="width: 90px;">Active</th>
                                    <th class="text-center" style="width: 120px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                {{-- Loaded via DataTables AJAX --}}
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

{{-- Add / Edit Workshop Modal --}}
<div class="modal fade" id="workshopModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg position-relative" style="border-radius: 16px; overflow: hidden;">
            {{-- Processing Loader Overlay --}}
            <div id="workshopModalLoader" class="d-none position-absolute top-0 start-0 w-100 h-100 d-flex flex-column align-items-center justify-content-center" style="background: rgba(255, 255, 255, 0.92); backdrop-filter: blur(5px); z-index: 1060; border-radius: 16px;">
                <div class="text-center p-4">
                    <div class="spinner-border text-primary mb-3" style="width: 3.5rem; height: 3.5rem; border-width: 0.35rem;" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <h5 class="fw-bold text-dark mb-1" id="workshopLoaderTitle">Processing Zoom Request...</h5>
                    <p class="text-muted small mb-0 font-monospace" id="workshopLoaderSubtitle">Connecting securely to Zoom Cloud servers...</p>
                    <div class="mt-3">
                        <span class="badge bg-label-primary px-3 py-1.5" style="font-size: 11px;">
                            <i class="bx bx-sync bx-spin me-1"></i> Syncing credentials &amp; schedule
                        </span>
                    </div>
                </div>
            </div>

            <form id="workshopForm" method="POST" class="no-ajax" data-no-ajax="true">
                @csrf
                <div id="workshopFormMethod"></div>
                <input type="hidden" id="workshop_id" name="workshop_id">

                <div class="modal-header border-bottom py-3 bg-light">
                    <div class="d-flex align-items-center gap-2">
                        <div class="avatar avatar-sm bg-label-primary rounded p-2 d-flex align-items-center justify-content-center">
                            <i class="bx bx-calendar-event fs-4"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-dark mb-0" id="workshopModalTitle">Add New Masterclass</h5>
                            <small class="text-muted">Configure workshop overview, syllabus modules, schedule &amp; enrollment fee</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-4" style="max-height: calc(85vh - 120px); overflow-y: auto;">
                    {{-- 1. Masterclass & Speaker Attribution --}}
                    <div class="mb-4 p-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                                <i class="bx bx-video-recording text-primary"></i> 1. Live Workshop &amp; Faculty Lead
                            </h6>
                            @if(!empty($curriculumTopics) && $curriculumTopics->count() > 0)
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <label for="ws_curriculum_preset" class="small fw-semibold text-primary mb-0">
                                        <i class="bx bx-magic-wand me-0.5"></i> Load from Curriculum:
                                    </label>
                                    <select id="ws_curriculum_preset" class="form-select form-select-sm" style="max-width: 290px;">
                                        <option value="">-- Optional: Pre-fill from Curriculum Topic --</option>
                                        @foreach($curriculumTopics->groupBy(fn($t) => $t->category->name ?? 'General') as $groupName => $groupItems)
                                            <optgroup label="{{ $groupName }}">
                                                @foreach($groupItems as $ct)
                                                    <option value="{{ $ct->id }}">{{ $ct->title }} ({{ $ct->code }})</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                        </div>
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label fw-semibold">Masterclass Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" id="ws_title" class="form-control" placeholder="e.g. Systematic Literature Review &amp; Synthesis Matrices" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Unique Code <small class="text-muted fw-normal">(Course ID &bull; Auto-generated if blank)</small></label>
                                <input type="text" name="code" id="ws_code" class="form-control font-monospace" placeholder="Auto-generated (e.g. WS-LIVE-AR01)">
                                <small class="text-muted d-block mt-0.5" style="font-size: 11px;">System course identifier for receipts &amp; enrollments. You can leave this blank.</small>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Academic Stream <span class="text-danger">*</span></label>
                                <select name="category_id" id="ws_category_id" class="form-select" required>
                                    <option value="">Select Stream...</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Workshop Type / Subtitle <span class="text-danger">*</span></label>
                                <input type="text" name="workshop_type" id="ws_type" class="form-control" placeholder="e.g. Academic Research Clinic • Live via Zoom" required>
                            </div>
                            <div class="col-md-4">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-semibold mb-0">Faculty Lead / Speaker <span class="text-danger">*</span></label>
                                    @if(!empty($facultyProfilesSection) && $facultyProfilesSection->page)
                                        <a href="{{ route('cms.sections.edit', [$facultyProfilesSection->page->id, $facultyProfilesSection->id]) }}" target="_blank" class="small text-primary text-decoration-none" style="font-size: 11px;">
                                            <i class="bx bx-user-plus"></i> Manage Faculty
                                        </a>
                                    @endif
                                </div>
                                <select name="faculty_anchor" id="ws_faculty_anchor" class="form-select" required>
                                    <option value="">-- Select Faculty Speaker --</option>
                                    @foreach(($facultyProfiles ?? []) as $fp)
                                        <option value="{{ $fp['anchor'] }}" data-name="{{ $fp['name'] }}">
                                            {{ $fp['name'] }}{{ !empty($fp['role']) ? ' — ' . \Illuminate\Support\Str::limit($fp['role'], 36) : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted d-block mt-0.5" style="font-size: 11px;">Synced live from the Faculty &amp; Leadership directory.</small>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Schedule, Fees & Live Zoom Credentials --}}
                    <div class="mb-4 p-3 rounded-3" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
                        <h6 class="fw-bold text-dark mb-3 d-flex align-items-center gap-2">
                            <i class="bx bx-time-five text-success"></i> 2. Schedule, Fee &amp; Zoom Credentials
                        </h6>
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label fw-semibold">Live Schedule Date &amp; Time <span class="text-danger">*</span></label>
                                <input type="text" name="schedule_time" id="ws_schedule" class="form-control" placeholder="Sunday • 3:00 PM – 5:00 PM PKT" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Duration <span class="text-danger">*</span></label>
                                <input type="text" name="duration" id="ws_duration" class="form-control" placeholder="120-Min Live Intensive" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Fee (PKR) <span class="text-danger">*</span></label>
                                <input type="number" step="100" min="0" name="fee" id="ws_fee" class="form-control" placeholder="3500" required>
                            </div>

                            {{-- Automatic Schedule Update Email Toggle (Shown when editing an existing workshop) --}}
                            <div class="col-12 d-none" id="ws_schedule_notify_box">
                                <div class="p-2.5 px-3 rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: #fffbeb; border: 1px solid #fde68a;">
                                    <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                                        <input type="hidden" name="notify_schedule_change" id="ws_notify_schedule_change_val" value="1">
                                        <input class="form-check-input mt-0" type="checkbox" id="ws_notify_schedule_change" checked>
                                        <label class="form-check-label small fw-semibold text-dark" for="ws_notify_schedule_change">
                                            <i class="bx bx-envelope text-warning me-1"></i>
                                            Email enrolled students automatically if schedule time or duration changes
                                        </label>
                                    </div>
                                    <span class="badge bg-label-warning d-none fw-bold" id="ws_schedule_changed_pill" style="font-size: 11px;">
                                        <i class="bx bx-mail-send me-1"></i> Timing changed &mdash; students will be emailed
                                    </span>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <label class="form-label fw-semibold mb-0">Live Meeting Link <span class="badge bg-label-primary font-monospace" style="font-size: 10px;">Zoom / Google Meet</span></label>
                                    <div class="dropdown">
                                        <button class="btn btn-xs btn-primary dropdown-toggle py-0.5 px-2 text-white fw-semibold" type="button" data-bs-toggle="dropdown" aria-expanded="false" id="autoGenerateBtn" style="font-size: 11px; background: #092145; border-color: #092145;">
                                            <i class="bx bx-bolt-circle me-1 text-warning"></i> Meeting Helpers
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0" style="font-size: 12.5px; border-radius: 10px;">
                                            <li><a class="dropdown-item generate-link-option d-flex align-items-center gap-2 py-2" href="javascript:void(0)" data-type="1" data-platform="zoom"><i class="bx bx-bolt-circle text-warning fs-5"></i> <span>Generate Instant Zoom Room (On-The-Spot)</span></a></li>
                                            <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="javascript:void(0)" id="openSchedulerPanelBtn"><i class="bx bx-calendar-event text-primary fs-5"></i> <span>Schedule Meeting via Date &amp; Time Picker</span></a></li>
                                            <li><hr class="dropdown-divider my-1"></li>
                                            <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="https://meet.google.com/new" target="_blank" id="openMeetDirectBtn"><i class="bx bxl-google text-danger fs-5"></i> <span>Launch Google Meet (meet.google.com/new)</span></a></li>
                                            <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="https://zoom.us/meeting/schedule" target="_blank"><i class="bx bx-calendar text-info fs-5"></i> <span>Open Zoom Web Scheduler</span></a></li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="input-group">
                                    <span class="input-group-text bg-white"><i class="bx bx-link-alt text-primary"></i></span>
                                    <input type="url" name="zoom_link" id="ws_zoom_link" class="form-control" placeholder="https://zoom.us/j/... or https://meet.google.com/...">
                                    <button type="button" class="btn btn-outline-secondary" id="testMeetingLinkBtn" title="Test if link opens in new tab" style="font-size: 12px;">
                                        <i class="bx bx-link-external"></i> Test
                                    </button>
                                </div>
                                <small class="text-muted d-block mt-1" style="font-size: 11px;">Authentic link provided by teacher/admin or Zoom API. Unlocked on student dashboard once payment is verified.</small>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Zoom Passcode</label>
                                <input type="text" name="zoom_passcode" id="ws_zoom_passcode" class="form-control font-monospace" placeholder="ICRW-2026">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Lifecycle Status</label>
                                <select name="status" id="ws_status" class="form-select">
                                    <option value="upcoming" selected>Upcoming</option>
                                    <option value="ongoing">Ongoing</option>
                                    <option value="completed">Completed</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>

                            {{-- Integrated Interactive Date & Time Meeting Scheduler Panel --}}
                            <div class="col-12 d-none" id="meetingSchedulerPanel">
                                <div class="p-3 rounded-3 shadow-sm border mt-1" style="background: #ffffff; border: 1.5px solid #6366f1 !important;">
                                    <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge bg-label-primary p-1.5 rounded"><i class="bx bx-calendar-event fs-5"></i></span>
                                            <div>
                                                <h6 class="fw-bold text-dark mb-0" style="font-size: 13.5px;">Schedule Live Meeting via Date &amp; Time Picker</h6>
                                                <small class="text-muted" style="font-size: 11px;">Zoom will officially schedule the session on cloud servers, generate authentic credentials, and sync date/time.</small>
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-circle" id="closeSchedulerPanelBtn" title="Close Panel" style="width: 26px; height: 26px; padding: 0;">
                                            <i class="bx bx-x"></i>
                                        </button>
                                    </div>
                                    <div class="row g-2 align-items-end">
                                        <div class="col-md-3">
                                            <label class="form-label small fw-semibold mb-1">Session Date <span class="text-danger">*</span></label>
                                            <input type="date" id="sched_date" class="form-control form-control-sm" min="{{ date('Y-m-d') }}" value="{{ date('Y-m-d', strtotime('+3 days')) }}">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small fw-semibold mb-1">Start Time (PKT) <span class="text-danger">*</span></label>
                                            <input type="time" id="sched_time" class="form-control form-control-sm" value="19:00">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small fw-semibold mb-1">Duration</label>
                                            <select id="sched_duration" class="form-select form-select-sm">
                                                <option value="60">60 Minutes (1 Hour)</option>
                                                <option value="90">90 Minutes (1.5 Hours)</option>
                                                <option value="120" selected>120 Minutes (2 Hours)</option>
                                                <option value="180">180 Minutes (3 Hours)</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small fw-semibold mb-1">Platform</label>
                                            <select id="sched_platform" class="form-select form-select-sm">
                                                <option value="zoom" selected>Zoom Official Cloud API</option>
                                                <option value="meet">Google Meet (Manual Link Helper)</option>
                                            </select>
                                        </div>
                                        <div class="col-12 mt-2">
                                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 rounded-2" style="background: #f8fafc; border: 1px dashed #cbd5e1;">
                                                <div class="small text-dark">
                                                    <i class="bx bx-calendar-check text-primary me-1"></i>
                                                    <strong>Calculated Schedule:</strong>
                                                    <span id="schedPreviewBadge" class="badge bg-label-info font-monospace ms-1" style="font-size: 11px;">Loading preview...</span>
                                                </div>
                                                <button type="button" class="btn btn-sm btn-primary fw-semibold px-3" id="executeScheduleBtn" style="background: #092145; border-color: #092145;">
                                                    <i class="bx bx-bolt-circle me-1 text-warning"></i> Schedule on Zoom &amp; Sync Form
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 3. Home Spotlight Key Highlights (Dynamic Repeater) --}}
                    <div class="mb-4 p-3 rounded-3" style="background: #fffbeb; border: 1px solid #fde68a;">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <div>
                                <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                                    <i class="bx bx-star text-warning"></i> 3. Home Spotlight Key Highlights (Green Checkmarks)
                                </h6>
                                <small class="text-muted">These bullet points appear on the website Home page in the Featured Masterclass card. You can add as many as you need or remove any point.</small>
                            </div>
                            <button type="button" class="btn btn-sm btn-warning text-dark fw-bold d-flex align-items-center gap-1 shadow-sm" id="addTakeawayBtn">
                                <i class="bx bx-plus"></i>
                                <span>Add Point</span>
                            </button>
                        </div>
                        <div id="takeawaysContainer" class="row g-2 mt-1">
                            {{-- Dynamic bullet point rows --}}
                        </div>
                    </div>

                    {{-- 4. Summary & Display Controls --}}
                    <div class="p-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                        <h6 class="fw-bold text-dark mb-2 d-flex align-items-center gap-2">
                            <i class="bx bx-text text-secondary"></i> 4. Summary &amp; Home Display
                        </h6>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Lead Summary <span class="text-danger">*</span></label>
                            <textarea name="lead_summary" id="ws_lead" class="form-control" rows="2" placeholder="Brief 1-2 sentence compelling summary for website spotlight and cards..." required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Detailed Masterclass Syllabus &amp; Academic Overview (Public Details Page)</label>
                            <textarea name="overview" id="ws_overview" class="form-control" rows="4" placeholder="Comprehensive curriculum description and syllabus outline displayed on the public workshop details page..."></textarea>
                        </div>
                        <div class="d-flex align-items-center gap-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_featured" id="ws_is_featured" value="1">
                                <label class="form-check-label fw-semibold" for="ws_is_featured">Featured on Home Spotlight</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="ws_is_active" value="1" checked>
                                <label class="form-check-label fw-semibold" for="ws_is_active">Active &amp; Accepting Students</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top py-3 bg-light">
                    <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 fw-bold" id="saveWorkshopBtn">
                        <i class="bx bx-check me-1"></i> Save Masterclass
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.ckeditor.com/ckeditor5/39.0.1/classic/ckeditor.js"></script>
<style>
    /* CKEditor 5 Theme Styling inside Modal */
    :root {
        --ck-z-default: 1060;
        --ck-z-modal: 1070;
    }
    .ck.ck-balloon-panel {
        z-index: 1080 !important;
    }
    .ck-editor__editable_inline {
        min-height: 180px !important;
        max-height: 320px !important;
        overflow-y: auto !important;
        font-size: 14px !important;
        line-height: 1.6 !important;
        color: #1e293b !important;
        background: #ffffff !important;
        border-bottom-left-radius: 8px !important;
        border-bottom-right-radius: 8px !important;
    }
    .ck-toolbar {
        background: #f8fafc !important;
        border-color: #cbd5e1 !important;
        border-top-left-radius: 8px !important;
        border-top-right-radius: 8px !important;
    }
    .ck.ck-editor__editable.ck-focused:not(.ck-editor__nested-editable) {
        border-color: #092145 !important;
        box-shadow: 0 0 0 2px rgba(9, 33, 69, 0.15) !important;
    }
</style>
<script>
$(document).ready(function() {
    // CKEditor 5 instance for workshop overview
    let workshopOverviewEditor = null;
    function initWorkshopEditor() {
        if (typeof ClassicEditor === 'undefined') return;
        const el = document.querySelector('#ws_overview');
        if (!el || workshopOverviewEditor) return;

        ClassicEditor
            .create(el, {
                toolbar: [
                    'heading', '|',
                    'bold', 'italic', '|',
                    'bulletedList', 'numberedList', '|',
                    'link', 'blockQuote', '|',
                    'undo', 'redo'
                ],
                placeholder: 'Comprehensive curriculum description and syllabus outline displayed on the public workshop details page...'
            })
            .then(editor => {
                workshopOverviewEditor = editor;
                editor.model.document.on('change:data', () => {
                    $('#ws_overview').val(editor.getData());
                });
            })
            .catch(err => {
                console.error('Workshop CKEditor Error:', err);
            });
    }

    initWorkshopEditor();

    $('#workshopModal').on('shown.bs.modal', function() {
        if (!workshopOverviewEditor) {
            initWorkshopEditor();
        }
    });

    // Real-Time Seats Breakdown & Remaining Calculation
    let currentWorkshopEnrolled = 0;
    function updateSeatsBreakdown() {
        const total = parseInt($('#ws_seats').val()) || 0;
        const enrolled = currentWorkshopEnrolled;
        const remaining = Math.max(0, total - enrolled);

        $('#ws_seats_total_label').text(total);
        $('#ws_seats_enrolled_label').text(enrolled);
        $('#ws_seats_remaining_label').text(remaining);

        const $badge = $('#ws_seats_badge');
        if (total <= 0) {
            $badge.attr('class', 'badge bg-label-secondary px-3 py-1.5 fw-bold')
                  .html('<i class="bx bx-info-circle me-1"></i> Specify Total Seats');
        } else if (remaining === 0) {
            $badge.attr('class', 'badge bg-label-danger px-3 py-1.5 fw-bold')
                  .html('<i class="bx bx-x-circle me-1"></i> Sold Out (' + enrolled + ' / ' + total + ' Booked)');
        } else if (remaining <= 5) {
            $badge.attr('class', 'badge bg-label-warning px-3 py-1.5 fw-bold')
                  .html('<i class="bx bx-alarm-exclamation me-1"></i> Only ' + remaining + ' of ' + total + ' Seats Left');
        } else {
            $badge.attr('class', 'badge bg-label-success px-3 py-1.5 fw-bold')
                  .html('<i class="bx bx-check-double me-1"></i> ' + remaining + ' of ' + total + ' Seats Remaining');
        }
    }

    $(document).on('input change keyup', '#ws_seats', updateSeatsBreakdown);
    const dataTable = $('#workshopsTable').DataTable({
        processing: true,
        serverSide: true,
        searchDelay: 350,
        ordering: false,
        autoWidth: false,
        pageLength: 10,
        ajax: {
            url: "{{ route('workshops.index') }}",
            type: 'GET',
            data: function(d) {
                d.category_id = $('#filterCategory').val();
                d.status = $('#filterStatus').val();
            },
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        },
        dom: 'lfrtip',
        columns: [
            { data: 'index', name: 'index', className: 'text-center' },
            { data: 'title', name: 'title' },
            { data: 'category', name: 'category' },
            { data: 'author', name: 'author' },
            { data: 'fee_seats', name: 'fee_seats' },
            { data: 'is_featured', name: 'is_featured', className: 'text-center' },
            { data: 'is_active', name: 'is_active', className: 'text-center' },
            { data: 'actions', name: 'actions', className: 'text-center' }
        ],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search masterclasses...",
            lengthMenu: "Show _MENU_ entries"
        }
    });

    // Filter Listeners
    $('#filterCategory, #filterStatus').on('change', function() {
        dataTable.ajax.reload();
    });

    // =========================================================
    // DYNAMIC TAKEAWAYS / HIGHLIGHTS REPEATER CONTROLLER
    // =========================================================
    function escapeHtml(text) {
        if (!text) return '';
        return $('<div>').text(text).html();
    }

    function addTakeawayRow(val = '') {
        const container = $('#takeawaysContainer');
        const count = container.children('.takeaway-row').length + 1;
        const rowHtml = `
            <div class="col-md-6 takeaway-row">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bx bx-check-circle text-success"></i></span>
                    <input type="text" name="takeaways[]" class="form-control takeaway-input" placeholder="Highlight Point (e.g. Critical Research Matrix)" value="${escapeHtml(val)}">
                    <button type="button" class="btn btn-outline-danger remove-takeaway-btn" title="Remove point">
                        <i class="bx bx-trash"></i>
                    </button>
                </div>
            </div>
        `;
        container.append(rowHtml);
    }

    function renderTakeaways(items) {
        const container = $('#takeawaysContainer');
        container.empty();

        const defaultPoints = [
            'PRISMA-Compliant Search Protocols',
            'Live Review of Draft Synthesis Tables',
            'Excel Synthesis & Thematic Templates',
            'Verifiable ICRW Completion Certificate'
        ];

        const list = (Array.isArray(items) && items.length > 0) ? items : defaultPoints;

        list.forEach(function(val) {
            addTakeawayRow(val);
        });
    }

    // Add Point Button Listener
    $(document).on('click', '#addTakeawayBtn', function() {
        addTakeawayRow('');
        $('#takeawaysContainer .takeaway-input').last().focus();
    });

    // Remove Point Button Listener
    $(document).on('click', '.remove-takeaway-btn', function() {
        const total = $('#takeawaysContainer .takeaway-row').length;
        if (total <= 1) {
            // Keep at least one row, just clear value
            $(this).closest('.takeaway-row').find('.takeaway-input').val('');
        } else {
            $(this).closest('.takeaway-row').remove();
        }
    });

    // Modal processing loader helpers
    function showModalLoader(title, subtitle) {
        $('#workshopLoaderTitle').text(title || 'Processing Zoom API Request...');
        $('#workshopLoaderSubtitle').text(subtitle || 'Connecting securely to Zoom Cloud servers...');
        $('#workshopModalLoader').removeClass('d-none').hide().fadeIn(150);
    }

    function hideModalLoader() {
        $('#workshopModalLoader').fadeOut(150, function() {
            $(this).addClass('d-none');
        });
    }

    // Helper: update live schedule preview string in scheduler panel
    function updateSchedulerPreview() {
        const dateVal = $('#sched_date').val();
        const timeVal = $('#sched_time').val();
        const dur = parseInt($('#sched_duration').val()) || 120;
        if (!dateVal || !timeVal) {
            $('#schedPreviewBadge').text('Please select date & time');
            return null;
        }
        const dt = new Date(dateVal + 'T' + timeVal + ':00');
        if (isNaN(dt.getTime())) return null;

        const optionsDate = { weekday: 'long', month: 'short', day: 'numeric' };
        const dateStr = dt.toLocaleDateString('en-US', optionsDate);

        let hours = dt.getHours();
        let mins = dt.getMinutes();
        const ampm = hours >= 12 ? 'PM' : 'AM';
        hours = hours % 12 || 12;
        const startTimeStr = hours + ':' + (mins < 10 ? '0' : '') + mins + ' ' + ampm;

        const endDt = new Date(dt.getTime() + dur * 60000);
        let endHours = endDt.getHours();
        let endMins = endDt.getMinutes();
        const endAmpm = endHours >= 12 ? 'PM' : 'AM';
        endHours = endHours % 12 || 12;
        const endTimeStr = endHours + ':' + (endMins < 10 ? '0' : '') + endMins + ' ' + endAmpm;

        const fullStr = `${dateStr} • ${startTimeStr} – ${endTimeStr} PKT`;
        $('#schedPreviewBadge').text(`${fullStr} (${dur} Mins)`);
        return fullStr;
    }

    // Toggle Meeting Scheduler Panel
    $(document).on('click', '#openSchedulerPanelBtn', function() {
        $('#meetingSchedulerPanel').removeClass('d-none').hide().slideDown(250);
        updateSchedulerPreview();
    });
    $(document).on('click', '#closeSchedulerPanelBtn', function() {
        $('#meetingSchedulerPanel').slideUp(200, function() { $(this).addClass('d-none'); });
    });

    // Listeners for live schedule calculation
    $(document).on('change input', '#sched_date, #sched_time, #sched_duration', function() {
        updateSchedulerPreview();
    });

    // Execute Scheduled Meeting Generation & Sync
    $(document).on('click', '#executeScheduleBtn', function() {
        const platform = $('#sched_platform').val();
        const dateVal = $('#sched_date').val();
        const timeVal = $('#sched_time').val();
        const dur = parseInt($('#sched_duration').val()) || 120;
        const title = $('#ws_title').val() || 'ICRW Live Masterclass';

        if (!dateVal || !timeVal) {
            Swal.fire('Missing Date / Time', 'Please select both session date and start time.', 'warning');
            return;
        }

        const calculatedSchedule = updateSchedulerPreview();
        const startTime = dateVal + ' ' + timeVal + ':00';

        // Immediately sync the schedule fields in the workshop form
        if (calculatedSchedule) {
            $('#ws_schedule').val(calculatedSchedule);
        }
        $('#ws_duration').val(`${dur}-Min Live Intensive`);
        $('#meetingSchedulerPanel').slideUp(200, function() { $(this).addClass('d-none'); });

        if (platform === 'meet') {
            window.open('https://meet.google.com/new', '_blank');
            Swal.fire({
                icon: 'info',
                title: 'Google Meet Opened & Schedule Synced',
                text: 'Google Meet tab launched. Workshop schedule date & duration have been synced. Copy the meeting URL from Google and paste it into the Meeting Link field.',
                confirmButtonColor: '#092145'
            });
            return;
        }

        const $btn = $(this);
        const origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Scheduling on Zoom...');
        showModalLoader('Scheduling Live Zoom Masterclass...', 'Registering session date & time on Zoom Cloud...');

        $.ajax({
            url: "{{ route('workshops.generate-meeting') }}",
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                title: title,
                platform: 'zoom',
                duration: dur,
                start_time: startTime,
                meeting_type: 2
            },
            headers: { 'Accept': 'application/json' },
            success: function(res) {
                if (res.success && res.link) {
                    $('#ws_zoom_link').val(res.link);
                    if (res.passcode) {
                        $('#ws_zoom_passcode').val(res.passcode);
                    }
                    if (res.formatted_schedule || calculatedSchedule) {
                        $('#ws_schedule').val(res.formatted_schedule || calculatedSchedule);
                    }
                    $('#ws_duration').val(`${dur}-Min Live Intensive`);
                    refreshScheduleChangeNotice();

                    Swal.fire({
                        icon: 'success',
                        title: 'Zoom Meeting Scheduled & Synced!',
                        html: `
                            <div class="text-start small">
                                <p class="mb-1"><strong>Meeting URL:</strong> <a href="${res.link}" target="_blank" class="font-monospace text-primary text-break">${res.link}</a></p>
                                <p class="mb-1"><strong>Passcode:</strong> <code class="fw-bold">${res.passcode}</code></p>
                                <p class="mb-2"><strong>Synced Schedule:</strong> <span class="badge bg-label-success">${res.formatted_schedule || calculatedSchedule}</span></p>
                                <div class="alert alert-success py-2 mb-0" style="font-size: 11.5px;">
                                    <i class="bx bx-check-circle me-1"></i> Officially scheduled on Zoom cloud servers and synced to workshop form.
                                </div>
                            </div>
                        `,
                        confirmButtonColor: '#092145'
                    });
                } else if (res.needs_keys) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Zoom Server API Setup',
                        html: `
                            <div class="text-start small">
                                <p class="mb-2">To schedule authentic Zoom meetings automatically, add your Zoom credentials into <code>.env</code>:</p>
                                <pre class="bg-light p-2 rounded text-dark font-monospace mb-2" style="font-size: 11px;">ZOOM_ACCOUNT_ID=...\nZOOM_CLIENT_ID=...\nZOOM_CLIENT_SECRET=...</pre>
                            </div>
                        `,
                        confirmButtonColor: '#092145'
                    });
                } else {
                    Swal.fire('API Notice', res.message || 'Unable to schedule meeting automatically.', 'warning');
                }
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Failed to connect to Zoom API.', 'error');
            },
            complete: function() {
                hideModalLoader();
                $btn.prop('disabled', false).html(origHtml);
            }
        });
    });

    // Auto-Schedule Meeting via Zoom API (Instant Room)
    $(document).on('click', '.generate-link-option', function() {
        const platform = $(this).data('platform') || 'zoom';
        const mType = $(this).data('type') || 1;
        const title = $('#ws_title').val() || 'ICRW Live Masterclass';
        const duration = $('#ws_duration').val() || 120;
        const $btn = $('#autoGenerateBtn');
        const origHtml = $btn.html();

        // Immediately set the schedule and status to Instant Masterclass in the form
        $('#ws_schedule').val('Today • Live Instant Masterclass');
        $('#ws_duration').val('Live Interactive Intensive');
        $('#ws_status').val('ongoing');

        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Generating Instant...');
        showModalLoader('Creating Instant Zoom Room...', 'Connecting securely to Zoom Cloud servers...');

        $.ajax({
            url: "{{ route('workshops.generate-meeting') }}",
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                title: title,
                platform: platform,
                duration: duration,
                meeting_type: mType
            },
            headers: { 'Accept': 'application/json' },
            success: function(res) {
                if (res.success && res.link) {
                    $('#ws_zoom_link').val(res.link);
                    if (res.passcode) {
                        $('#ws_zoom_passcode').val(res.passcode);
                    }
                    $('#ws_schedule').val('Today • Live Instant Masterclass');
                    $('#ws_duration').val('Live Interactive Intensive');
                    $('#ws_status').val('ongoing');
                    refreshScheduleChangeNotice();

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Instant Zoom Room Created!',
                            html: `
                                <div class="text-start small">
                                    <p class="mb-1"><strong>Meeting URL:</strong> <a href="${res.link}" target="_blank" class="font-monospace text-primary text-break">${res.link}</a></p>
                                    <p class="mb-2"><strong>Passcode:</strong> <code class="fw-bold">${res.passcode}</code></p>
                                    <div class="alert alert-success py-2 mb-0" style="font-size: 11.5px;">
                                        <i class="bx bx-check-circle me-1"></i> Live instant room created on Zoom servers.
                                    </div>
                                </div>
                            `,
                            confirmButtonColor: '#092145'
                        });
                    }
                } else if (res.needs_keys) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'info',
                            title: 'Zoom Server API Setup',
                            html: `
                                <div class="text-start small">
                                    <p class="mb-2">To schedule authentic Zoom meetings automatically with 1-click, add your Zoom Server-to-Server OAuth credentials into <code>.env</code>:</p>
                                    <pre class="bg-light p-2 rounded text-dark font-monospace mb-2" style="font-size: 11px;">ZOOM_ACCOUNT_ID=your_account_id
ZOOM_CLIENT_ID=your_client_id
ZOOM_CLIENT_SECRET=your_client_secret</pre>
                                    <p class="text-muted mb-3" style="font-size: 11px;">Without API keys, simply paste your real Zoom or Google Meet meeting link directly into the field.</p>
                                    <a href="https://zoom.us/meeting/schedule" target="_blank" class="btn btn-sm btn-primary w-100 text-white">
                                        <i class="bx bx-calendar me-1"></i> Open Zoom Web Scheduler
                                    </a>
                                </div>
                            `,
                            confirmButtonText: 'Understood',
                            confirmButtonColor: '#092145'
                        });
                    }
                } else {
                    Swal.fire('API Notice', res.message || 'Unable to schedule meeting automatically.', 'info');
                }
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Failed to connect to meeting service.', 'error');
            },
            complete: function() {
                hideModalLoader();
                $btn.prop('disabled', false).html(origHtml);
            }
        });
    });

    // Test Meeting Link Button
    $(document).on('click', '#testMeetingLinkBtn', function() {
        const url = ($('#ws_zoom_link').val() || '').trim();
        if (!url) {
            Swal.fire('No Link Entered', 'Please enter or paste a meeting link first.', 'info');
            return;
        }
        window.open(url, '_blank');
    });

    // Direct Google Meet notification
    $(document).on('click', '#openMeetDirectBtn', function() {
        toastr?.info ? toastr.info('Google Meet tab opened! Copy the meeting URL from Google and paste it here.') : null;
    });

    // Curriculum Topic One-Click Pre-fill Map
    @php
        $curriculumPresetsMap = ($curriculumTopics ?? collect())->keyBy('id')->map(function ($t) {
            return [
                'category_id'   => $t->category_id,
                'title'         => $t->title,
                'workshop_type' => $t->topic_type,
                'duration'      => $t->duration_label ?: '120-Min Live Intensive',
                'lead_summary'  => $t->lead_summary,
                'overview'      => $t->overview ?: '',
                'outcomes'      => is_array($t->outcomes) ? $t->outcomes : [],
            ];
        });
    @endphp
    const curriculumPresets = @json($curriculumPresetsMap);

    $('#ws_curriculum_preset').on('change', function() {
        const topicId = $(this).val();
        const preset = curriculumPresets[topicId];
        if (!preset) return;

        $('#ws_title').val(preset.title || '');
        if (preset.category_id) $('#ws_category_id').val(preset.category_id);
        if (preset.workshop_type) $('#ws_type').val(preset.workshop_type);
        if (preset.duration) $('#ws_duration').val(preset.duration);
        if (preset.lead_summary) $('#ws_lead').val(preset.lead_summary);
        if (workshopOverviewEditor) {
            workshopOverviewEditor.setData(preset.overview || '');
        } else {
            $('#ws_overview').val(preset.overview || '');
        }
        if (Array.isArray(preset.outcomes) && preset.outcomes.length > 0) {
            renderTakeaways(preset.outcomes);
        }
        if (typeof toastr !== 'undefined') {
            toastr.success('Workshop fields pre-filled from Curriculum Directory.');
        }
    });

    let originalWorkshopSchedule = '';
    let originalWorkshopDuration = '';

    function refreshScheduleChangeNotice() {
        const isEditing = !!$('#workshop_id').val();
        if (!isEditing) {
            $('#ws_schedule_notify_box').addClass('d-none');
            $('#ws_schedule_changed_pill').addClass('d-none');
            return;
        }
        $('#ws_schedule_notify_box').removeClass('d-none');
        const curSchedule = ($('#ws_schedule').val() || '').trim();
        const curDuration = ($('#ws_duration').val() || '').trim();
        const changed = (curSchedule !== originalWorkshopSchedule) || (curDuration !== originalWorkshopDuration);
        const notifyOn = $('#ws_notify_schedule_change').is(':checked');
        $('#ws_notify_schedule_change_val').val(notifyOn ? '1' : '0');

        if (changed && notifyOn && currentWorkshopEnrolled > 0) {
            const label = currentWorkshopEnrolled === 1 ? 'enrolled student' : 'enrolled students';
            $('#ws_schedule_changed_pill')
                .html(`<i class="bx bx-mail-send me-1"></i> Timing updated &mdash; ${currentWorkshopEnrolled} ${label} will be emailed`)
                .removeClass('d-none');
        } else {
            $('#ws_schedule_changed_pill').addClass('d-none');
        }
    }

    $('#ws_schedule, #ws_duration, #ws_notify_schedule_change').on('input change', refreshScheduleChangeNotice);

    // Reset Form for New Workshop
    $('#openAddWorkshopModalBtn').on('click', function() {
        $('#workshopForm')[0].reset();
        $('#ws_curriculum_preset').val('');
        $('#workshopFormMethod').html('');
        $('#workshop_id').val('');
        $('#workshopModalTitle').text('Add New Live Masterclass');
        $('#saveWorkshopBtn').html('<i class="bx bx-check me-1"></i> Create Masterclass');
        $('#workshopForm').attr('action', "{{ route('workshops.store') }}");

        // Pre-select first faculty member as convenient default
        const firstFacultyVal = $('#ws_faculty_anchor option[value!=""]').first().val();
        if (firstFacultyVal) $('#ws_faculty_anchor').val(firstFacultyVal);

        // Set sensible defaults
        $('#ws_fee').val(3500);
        $('#ws_duration').val('120-Min Live Intensive');
        $('#ws_is_active').prop('checked', true);
        $('#ws_is_featured').prop('checked', true);
        $('#ws_notify_schedule_change').prop('checked', true);
        $('#ws_status').val('upcoming');

        currentWorkshopEnrolled = 0;
        originalWorkshopSchedule = '';
        originalWorkshopDuration = '';
        refreshScheduleChangeNotice();
        if (workshopOverviewEditor) {
            workshopOverviewEditor.setData('');
        }
        $('#ws_overview').val('');

        // Render default 4 takeaways
        renderTakeaways([]);

        $('#workshopModal').modal('show');
    });

    // Edit Workshop (Fetch via AJAX & Populate)
    $(document).on('click', '.edit-workshop-btn', function() {
        const id = $(this).data('id');
        const fetchUrl = "{{ url('admin/workshops') }}/" + id;

        $.ajax({
            url: fetchUrl,
            type: 'GET',
            headers: { 'Accept': 'application/json' },
            success: function(ws) {
                $('#workshopForm')[0].reset();
                $('#ws_curriculum_preset').val('');
                $('#workshopFormMethod').html('{!! method_field("PUT") !!}');
                $('#workshop_id').val(ws.id);
                $('#workshopModalTitle').text('Edit Masterclass: ' + ws.title);
                $('#saveWorkshopBtn').html('<i class="bx bx-check me-1"></i> Update Masterclass');
                $('#workshopForm').attr('action', "{{ url('admin/workshops') }}/" + ws.id);

                $('#ws_title').val(ws.title);
                $('#ws_code').val(ws.code);
                $('#ws_category_id').val(ws.category_id);
                $('#ws_type').val(ws.workshop_type);

                // Match Faculty Lead dropdown by instructor_name
                const instName = (ws.instructor_name || '').trim().toLowerCase();
                let matchedAnchor = '';
                $('#ws_faculty_anchor option').each(function() {
                    const optName = String($(this).data('name') || '').trim().toLowerCase();
                    if (instName && optName && (optName === instName || optName.includes(instName) || instName.includes(optName))) {
                        matchedAnchor = $(this).val();
                        return false;
                    }
                });
                $('#ws_faculty_anchor').val(matchedAnchor);
                $('#ws_fee').val(ws.fee);
                $('#ws_duration').val(ws.duration);
                $('#ws_schedule').val(ws.schedule_time);
                $('#ws_zoom_link').val(ws.zoom_link);
                $('#ws_zoom_passcode').val(ws.zoom_passcode);
                $('#ws_status').val(ws.status);
                $('#ws_lead').val(ws.lead_summary);
                $('#ws_is_featured').prop('checked', !!ws.is_featured);
                $('#ws_is_active').prop('checked', !!ws.is_active);
                $('#ws_notify_schedule_change').prop('checked', true);

                currentWorkshopEnrolled = ws.enrolled_count || 0;
                originalWorkshopSchedule = (ws.schedule_time || '').trim();
                originalWorkshopDuration = (ws.duration || '').trim();
                refreshScheduleChangeNotice();

                if (workshopOverviewEditor) {
                    workshopOverviewEditor.setData(ws.overview || '');
                } else {
                    $('#ws_overview').val(ws.overview || '');
                }

                // Populate Dynamic Takeaways (Supports 3, 4, 5, 6, etc.)
                renderTakeaways(ws.takeaways || []);

                $('#workshopModal').modal('show');
            },
            error: function(xhr) {
                Swal.fire('Error', 'Failed to fetch workshop details.', 'error');
            }
        });
    });

    // Form Submit via AJAX
    $('#workshopForm').on('submit', function(e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $('#saveWorkshopBtn');
        const origText = $btn.html();

        if (workshopOverviewEditor) {
            $('#ws_overview').val(workshopOverviewEditor.getData());
        }
        $('#ws_notify_schedule_change_val').val($('#ws_notify_schedule_change').is(':checked') ? '1' : '0');

        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');

        $.ajax({
            url: $form.attr('action'),
            type: 'POST',
            data: $form.serialize(),
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(res) {
                $('#workshopModal').modal('hide');
                const emailedStudents = (res.notified_count || 0) > 0;
                Swal.fire({
                    icon: 'success',
                    title: emailedStudents ? 'Updated & Students Notified!' : 'Saved!',
                    text: res.message,
                    timer: emailedStudents ? 3800 : 2000,
                    showConfirmButton: emailedStudents
                });
                dataTable.ajax.reload(null, false);
            },
            error: function(xhr) {
                let msg = 'Failed to save masterclass.';
                if (xhr.responseJSON?.message) {
                    msg = xhr.responseJSON.message;
                } else if (xhr.responseJSON?.errors) {
                    msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                }
                Swal.fire('Error', msg, 'error');
            },
            complete: function() {
                $btn.prop('disabled', false).html(origText);
            }
        });
    });

    // Toggle Featured Switch
    $(document).on('change', '.toggle-featured-btn', function() {
        const id = $(this).data('id');
        const toggleUrl = "{{ url('admin/workshops') }}/" + id + "/toggle-featured";

        $.ajax({
            url: toggleUrl,
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                _method: 'PATCH'
            },
            headers: { 'Accept': 'application/json' },
            success: function(res) {
                toastr?.success ? toastr.success(res.message) : Swal.fire({ icon: 'success', title: 'Updated', text: res.message, timer: 1500, showConfirmButton: false });
                dataTable.ajax.reload(null, false);
            },
            error: function() {
                Swal.fire('Error', 'Failed to toggle featured state.', 'error');
                dataTable.ajax.reload(null, false);
            }
        });
    });

    // Toggle Active Switch
    $(document).on('change', '.toggle-active-btn', function() {
        const id = $(this).data('id');
        const toggleUrl = "{{ url('admin/workshops') }}/" + id + "/toggle-active";

        $.ajax({
            url: toggleUrl,
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                _method: 'PATCH'
            },
            headers: { 'Accept': 'application/json' },
            success: function(res) {
                toastr?.success ? toastr.success(res.message) : Swal.fire({ icon: 'success', title: 'Updated', text: res.message, timer: 1500, showConfirmButton: false });
                dataTable.ajax.reload(null, false);
            },
            error: function() {
                Swal.fire('Error', 'Failed to toggle active state.', 'error');
                dataTable.ajax.reload(null, false);
            }
        });
    });

    // Delete Workshop
    $(document).on('click', '.delete-workshop-btn', function() {
        const id = $(this).data('id');
        const title = $(this).data('title');
        const deleteUrl = "{{ url('admin/workshops') }}/" + id + "/delete";

        Swal.fire({
            title: 'Delete Masterclass?',
            text: `Are you sure you want to delete "${title}"? This cannot be undone if students are enrolled.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: deleteUrl,
                    type: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        _method: 'DELETE'
                    },
                    headers: { 'Accept': 'application/json' },
                    success: function(res) {
                        Swal.fire('Deleted!', res.message, 'success');
                        dataTable.ajax.reload(null, false);
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message || 'Cannot delete masterclass.', 'error');
                    }
                });
            }
        });
    });
});
</script>
@endpush
