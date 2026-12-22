@extends('admin.layouts')
@section('title', ($isEdit ? 'Edit Section: ' . $section->name : 'Add Section') . ' — ' . $page->title)
@section('content')

@php
    $data = old('data', $section->data ?? []);
    $selectedType = old('section_type', $section->section_type ?? 'custom_content');
    $formAction = $isEdit
        ? route('cms.sections.update', [$page->id, $section->id])
        : route('cms.sections.store', $page->id);
@endphp

<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        <div class="layout-page">
            <div class="container-fluid flex-grow-1 px-4 py-4">

                <!-- Header -->
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
                    <div>
                        <nav aria-label="breadcrumb" class="mb-1">
                            <ol class="breadcrumb small mb-0">
                                <li class="breadcrumb-item"><a href="{{ route('cms.pages.index') }}">CMS Pages</a></li>
                                <li class="breadcrumb-item"><a href="{{ route('cms.sections.index', $page->id) }}">{{ $page->title }}</a></li>
                                <li class="breadcrumb-item active fw-semibold">{{ $isEdit ? 'Edit Section' : 'Create Section' }}</li>
                            </ol>
                        </nav>
                        <h4 class="fw-bold text-dark mb-0">
                            <i class="bx {{ $isEdit ? 'bx-edit-alt' : 'bx-plus-circle' }} text-primary me-1"></i>
                            {{ $isEdit ? 'Edit Section: ' . $section->name : 'Create New Section for ' . $page->title }}
                        </h4>
                    </div>
                    <a href="{{ route('cms.sections.index', $page->id) }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
                        <i class="bx bx-arrow-back"></i> Back to Sections
                    </a>
                </div>

                @if($errors->any())
                    <div class="alert alert-danger">
                        <div class="fw-bold mb-1">Please fix the following errors:</div>
                        <ul class="mb-0 small">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ $formAction }}" method="POST" enctype="multipart/form-data" id="sectionBuilderForm">
                    @csrf
                    @if($isEdit)
                        @method('PUT')
                    @endif

                    <div class="row g-4">
                        <!-- LEFT MAIN CONTENT COLUMN -->
                        <div class="col-lg-8">

                            <!-- Card 1: Core Copy & Headings -->
                            <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
                                <div class="card-header bg-light border-bottom py-3">
                                    <h6 class="fw-bold text-dark mb-0"><i class="bx bx-text text-primary me-1"></i> Section Content &amp; Headings</h6>
                                </div>
                                <div class="card-body p-4">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Badge / Eyebrow Label</label>
                                            <input type="text" name="badge_text" class="form-control" value="{{ old('badge_text', $section->badge_text) }}" placeholder="e.g. Academic Divisions, About The Institute">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Main Section Heading</label>
                                            <input type="text" name="title" class="form-control" value="{{ old('title', $section->title) }}" placeholder="Primary heading displayed on frontend">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label fw-semibold">Subtitle / Lead Paragraph</label>
                                            <textarea name="subtitle" class="form-control" rows="2" placeholder="Concise lead line below heading">{{ old('subtitle', $section->subtitle) }}</textarea>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label fw-semibold">Full Description / Body Content</label>
                                            <textarea name="description" id="section_description" class="form-control" rows="4" placeholder="Detailed section narrative text">{{ old('description', $section->description) }}</textarea>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Primary Button Text</label>
                                            <input type="text" name="button_text" class="form-control" value="{{ old('button_text', $section->button_text) }}" placeholder="e.g. Register, Explore Programs">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Primary Button Link / Action</label>
                                            <input type="text" name="button_link" class="form-control" value="{{ old('button_link', $section->button_link) }}" placeholder="e.g. #register or /faculty">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Secondary Button Text</label>
                                            <input type="text" name="secondary_button_text" class="form-control" value="{{ old('secondary_button_text', $section->secondary_button_text) }}" placeholder="Optional secondary CTA">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Secondary Button Link</label>
                                            <input type="text" name="secondary_button_link" class="form-control" value="{{ old('secondary_button_link', $section->secondary_button_link) }}" placeholder="e.g. #disclaimer or mailto:...">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Card 2: Type-Specific Structured Content (PostgreSQL JSONB) -->
                            <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
                                <div class="card-header bg-light border-bottom py-3 d-flex justify-content-between align-items-center">
                                    <h6 class="fw-bold text-dark mb-0"><i class="bx bx-customize text-primary me-1"></i> Section-Specific Dynamic Blocks</h6>
                                    <span class="badge bg-label-primary" id="activeTypeBadge">{{ $sectionTypes[$selectedType]['label'] ?? 'Custom' }}</span>
                                </div>
                                <div class="card-body p-4">

                                    {{-- PANEL: HERO --}}
                                    <div class="type-panel" data-type="hero">
                                        @php
                                            $heroProfiles = $masterFacultyProfiles ?? [];
                                            $savedHeroAnchor = $data['founder_anchor'] ?? '';
                                            if ($savedHeroAnchor === '' && !empty($data['founder_name'])) {
                                                foreach ($heroProfiles as $hp) {
                                                    if (strtolower($hp['name']) === strtolower($data['founder_name'])) {
                                                        $savedHeroAnchor = $hp['anchor'];
                                                        break;
                                                    }
                                                }
                                            }
                                        @endphp
                                        <div class="row g-3">
                                            <div class="col-12">
                                                <label class="form-label fw-semibold">Highlighted Phrase (Typewriter Gold Accent)</label>
                                                <input type="text" name="data[highlight_phrase]" class="form-control" value="{{ $data['highlight_phrase'] ?? '' }}" placeholder="e.g. Live Interactive Workshops">
                                                <small class="text-muted">Any exact phrase inside the Main Heading that should be highlighted in gold.</small>
                                            </div>
                                            <div class="col-12">
                                                <div class="p-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                                        <label class="form-label fw-bold text-dark mb-0 small">
                                                            <i class="bx bx-user-check text-primary me-1"></i>
                                                            Spotlight Faculty Member (Synced from Faculty Directory)
                                                        </label>
                                                        @if(!empty($facultyProfilesSection) && $facultyProfilesSection->page)
                                                            <a href="{{ route('cms.sections.edit', [$facultyProfilesSection->page->id, $facultyProfilesSection->id]) }}" class="btn btn-xs btn-outline-primary">
                                                                <i class="bx bx-edit-alt me-1"></i> Manage Faculty
                                                            </a>
                                                        @endif
                                                    </div>
                                                    <select name="data[founder_anchor]" id="heroFounderSelect" class="form-select form-select-sm mb-2">
                                                        <option value="custom" {{ $savedHeroAnchor === 'custom' || $savedHeroAnchor === '' ? 'selected' : '' }}>-- Custom / Manual Entry --</option>
                                                        @foreach($heroProfiles as $hp)
                                                            <option value="{{ $hp['anchor'] }}"
                                                                data-name="{{ $hp['name'] }}"
                                                                data-role="{{ $hp['role'] ?? '' }}"
                                                                {{ $savedHeroAnchor === $hp['anchor'] ? 'selected' : '' }}>
                                                                {{ $hp['name'] }} — {{ $hp['role'] ?? 'Faculty' }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <small class="text-muted d-block" style="font-size: 11.5px;">
                                                        Selecting a faculty member automatically keeps the Hero badge name, role, and dossier popup in sync whenever you update their profile on the Faculty page.
                                                    </small>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Floating Founder Card — Name</label>
                                                <input type="text" name="data[founder_name]" id="heroFounderName" class="form-control" value="{{ $data['founder_name'] ?? '' }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Floating Founder Card — Role</label>
                                                <input type="text" name="data[founder_role]" id="heroFounderRole" class="form-control" value="{{ $data['founder_role'] ?? '' }}">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-semibold">Award Badge Label</label>
                                                <input type="text" name="data[award_badge]" class="form-control" value="{{ $data['award_badge'] ?? 'Winner' }}">
                                            </div>
                                            <div class="col-md-8">
                                                <label class="form-label fw-semibold">Award Card Title</label>
                                                <input type="text" name="data[award_title]" class="form-control" value="{{ $data['award_title'] ?? '' }}">
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fw-semibold">Award Card Subtitle</label>
                                                <input type="text" name="data[award_subtitle]" class="form-control" value="{{ $data['award_subtitle'] ?? '' }}">
                                            </div>
                                        </div>
                                    </div>

                                    {{-- PANEL: ACADEMIC STREAMS --}}
                                    <div class="type-panel" data-type="academic_streams">
                                        @php $streamsList = $academicStreams ?? collect(); @endphp
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <span class="small text-muted">Link each stream circle to an official Academic Stream so catalog &amp; workshops open accurately.</span>
                                            <button type="button" class="btn btn-sm btn-outline-primary" id="addStreamBtn"><i class="bx bx-plus"></i> Add Stream</button>
                                        </div>
                                        <div id="streamsContainer" class="d-flex flex-column gap-3">
                                            @foreach(($data['items'] ?? []) as $i => $item)
                                                @php $curKey = $item['key'] ?? ''; @endphp
                                                <div class="p-3 border rounded-3 bg-light repeater-row">
                                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                                        <strong class="small text-primary">Stream #{{ $i + 1 }}</strong>
                                                        <button type="button" class="btn btn-sm btn-link text-danger p-0 remove-row-btn"><i class="bx bx-trash"></i> Remove</button>
                                                    </div>
                                                    <div class="row g-2">
                                                        <div class="col-md-4">
                                                            <label class="form-label small fw-semibold">Academic Stream</label>
                                                            <select name="data[items][{{ $i }}][key]" class="form-select form-select-sm stream-key-select">
                                                                <option value="">-- Select Stream --</option>
                                                                @foreach($streamsList as $stCat)
                                                                    <option value="{{ $stCat->slug }}" data-name="{{ $stCat->name }}" {{ $curKey === $stCat->slug ? 'selected' : '' }}>
                                                                        {{ $stCat->name }} ({{ $stCat->slug }})
                                                                    </option>
                                                                @endforeach
                                                                @if($curKey && !$streamsList->contains('slug', $curKey))
                                                                    <option value="{{ $curKey }}" selected>{{ $curKey }}</option>
                                                                @endif
                                                            </select>
                                                        </div>
                                                        <div class="col-md-8">
                                                            <label class="form-label small fw-semibold">Stream Display Title</label>
                                                            <input type="text" name="data[items][{{ $i }}][title]" class="form-control form-control-sm stream-title-input" value="{{ $item['title'] ?? '' }}">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label small fw-semibold">FontAwesome Icon</label>
                                                            <input type="text" name="data[items][{{ $i }}][icon]" class="form-control form-control-sm" value="{{ $item['icon'] ?? 'fa-solid fa-feather-pointed' }}">
                                                            <input type="hidden" name="data[items][{{ $i }}][icon_class]" class="stream-icon-class-input" value="{{ $item['icon_class'] ?? 'stream-icon-creative' }}">
                                                            <input type="hidden" name="data[items][{{ $i }}][pill_class]" class="stream-pill-class-input" value="{{ $item['pill_class'] ?? 'stream-pill-creative' }}">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label small fw-semibold">Replace Image</label>
                                                            <input type="file" name="data_files[items][{{ $i }}][image]" class="form-control form-control-sm" accept="image/*">
                                                            <input type="hidden" name="data[items][{{ $i }}][existing_image]" value="{{ $item['image'] ?? '' }}">
                                                            @if(!empty($item['image']))
                                                                <img src="{{ cms_image($item['image']) }}" alt="" class="mt-1 rounded border" style="height: 36px; object-fit: cover;">
                                                            @endif
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label small fw-semibold">Image Alt (SEO)</label>
                                                            <input type="text" name="data[items][{{ $i }}][image_alt]" class="form-control form-control-sm" value="{{ $item['image_alt'] ?? '' }}">
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    {{-- PANEL: ABOUT FEATURES --}}
                                    <div class="type-panel" data-type="about">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <span class="small text-muted">Feature highlight cards displayed beneath the About paragraph.</span>
                                            <button type="button" class="btn btn-sm btn-outline-primary" id="addAboutFeatureBtn"><i class="bx bx-plus"></i> Add Feature</button>
                                        </div>
                                        <div id="aboutFeaturesContainer" class="d-flex flex-column gap-3">
                                            @foreach(($data['features'] ?? []) as $i => $feat)
                                                <div class="p-3 border rounded-3 bg-light repeater-row">
                                                    <div class="d-flex justify-content-between mb-2">
                                                        <strong class="small text-primary">Feature Card #{{ $i + 1 }}</strong>
                                                        <button type="button" class="btn btn-sm btn-link text-danger p-0 remove-row-btn"><i class="bx bx-trash"></i> Remove</button>
                                                    </div>
                                                    <div class="row g-2">
                                                        <div class="col-md-4">
                                                            <input type="text" name="data[features][{{ $i }}][title]" class="form-control form-control-sm" value="{{ $feat['title'] ?? '' }}" placeholder="Feature Title">
                                                        </div>
                                                        <div class="col-md-5">
                                                            <input type="text" name="data[features][{{ $i }}][desc]" class="form-control form-control-sm" value="{{ $feat['desc'] ?? '' }}" placeholder="Short Description">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <input type="text" name="data[features][{{ $i }}][icon]" class="form-control form-control-sm" value="{{ $feat['icon'] ?? 'fa-solid fa-comments' }}" placeholder="FA Icon Class">
                                                            <input type="hidden" name="data[features][{{ $i }}][icon_class]" value="{{ $feat['icon_class'] ?? 'icon-critique' }}">
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    {{-- PANEL: WORKSHOP SPOTLIGHT — CHECKBOX PICKER FROM LIVE WORKSHOPS --}}
                                    <div class="type-panel" data-type="workshop_spotlight">
                                        @php
                                            $allLiveWorkshops = $liveWorkshops ?? collect();
                                            $featuredCount = $allLiveWorkshops->where('is_featured', true)->count();
                                        @endphp

                                        <input type="hidden" name="data[selection_mode]" value="workshops">

                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 p-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                            <div>
                                                <div class="fw-bold text-dark small">
                                                    <i class="bx bx-calendar-star text-primary me-1"></i>
                                                    Select Live Workshops to Feature on Home Page Spotlight
                                                </div>
                                                <span class="text-muted" style="font-size: 12px;">
                                                    All details (schedule, fee, instructor, Zoom link) sync automatically from <strong>Live Workshops (Zoom)</strong>. Selecting 2+ in the same stream enables a carousel.
                                                </span>
                                            </div>
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <span class="badge bg-label-primary fw-bold" id="wsSelectedCountBadge">
                                                    {{ $featuredCount }} of {{ $allLiveWorkshops->count() }} Featured
                                                </span>
                                                <button type="button" class="btn btn-xs btn-outline-primary" id="selectAllWsBtn">Select All</button>
                                                <button type="button" class="btn btn-xs btn-outline-secondary" id="clearAllWsBtn">Clear</button>
                                                <a href="{{ route('workshops.index') }}" class="btn btn-xs btn-primary">
                                                    <i class="bx bx-calendar-plus me-1"></i> Manage Live Workshops
                                                </a>
                                            </div>
                                        </div>

                                        @if($allLiveWorkshops->isEmpty())
                                            <div class="alert alert-warning border-0 rounded-3 mb-0 small">
                                                <i class="bx bx-info-circle me-1"></i>
                                                No active Live Workshops found yet. Add workshops under <strong>Live Workshops (Zoom)</strong> first, and they will appear here automatically as selectable checkboxes.
                                            </div>
                                        @else
                                            <style>
                                                .ws-pick-card {
                                                    display: flex;
                                                    align-items: flex-start;
                                                    gap: 12px;
                                                    padding: 13px 14px;
                                                    border: 1.5px solid #e2e8f0;
                                                    border-radius: 12px;
                                                    background: #ffffff;
                                                    cursor: pointer;
                                                    transition: all 0.18s ease;
                                                    height: 100%;
                                                }
                                                .ws-pick-card:hover {
                                                    border-color: #94a3b8;
                                                    background: #f8fafc;
                                                }
                                                .ws-pick-card.is-selected {
                                                    border-color: #092145;
                                                    background: #f0f7ff;
                                                    box-shadow: 0 4px 12px rgba(9, 33, 69, 0.08);
                                                }
                                                .ws-pick-card input[type="checkbox"] {
                                                    width: 18px;
                                                    height: 18px;
                                                    margin-top: 2px;
                                                    cursor: pointer;
                                                    flex-shrink: 0;
                                                }
                                            </style>
                                            <div class="row g-3" id="workshopSpotlightGrid">
                                                @foreach($allLiveWorkshops as $lw)
                                                    @php $isFeaturedWs = (bool) $lw->is_featured; @endphp
                                                    <div class="col-md-6">
                                                        <label class="ws-pick-card {{ $isFeaturedWs ? 'is-selected' : '' }}">
                                                            <input type="checkbox"
                                                                class="form-check-input ws-pick-checkbox"
                                                                name="data[featured_workshop_ids][]"
                                                                value="{{ $lw->id }}"
                                                                {{ $isFeaturedWs ? 'checked' : '' }}>
                                                            <div class="flex-grow-1 min-w-0">
                                                                <div class="d-flex flex-wrap align-items-center gap-1.5 mb-1">
                                                                    <span class="badge bg-label-primary" style="font-size: 10px;">{{ $lw->category->name ?? 'Stream' }}</span>
                                                                    <span class="badge bg-label-secondary font-monospace" style="font-size: 10px;">{{ $lw->code }}</span>
                                                                </div>
                                                                <div class="fw-bold text-dark" style="font-size: 13.5px; line-height: 1.3;">{{ $lw->title }}</div>
                                                                <div class="text-muted mt-1" style="font-size: 11.5px;">
                                                                    <i class="bx bx-user me-0.5"></i> {{ $lw->instructor_name ?: ($lw->creator->name ?? 'Faculty') }}
                                                                    &bull; <i class="bx bx-time-five me-0.5"></i> {{ $lw->schedule_time }}
                                                                </div>
                                                                <div class="text-success fw-semibold mt-1" style="font-size: 11.5px;">
                                                                    PKR {{ number_format($lw->fee, 0) }} &bull; {{ $lw->enrolled_count }} Enrolled
                                                                </div>
                                                            </div>
                                                        </label>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>

                                    {{-- PANEL: FACULTY SHOWCASE (HOME) — CHECKBOX PICKER FROM MASTER FACULTY DIRECTORY --}}
                                    <div class="type-panel" data-type="faculty_showcase">
                                        @php
                                            $allMasterFaculty = $masterFacultyProfiles ?? [];
                                            if (array_key_exists('selected_faculty_anchors', $data)) {
                                                $checkedAnchors = is_array($data['selected_faculty_anchors']) ? $data['selected_faculty_anchors'] : [];
                                            } elseif (!empty($data['members']) && is_array($data['members'])) {
                                                $checkedAnchors = array_values(array_filter(array_map(
                                                    fn($m) => !empty($m['anchor']) ? $m['anchor'] : \Illuminate\Support\Str::slug($m['name'] ?? ''),
                                                    $data['members']
                                                )));
                                            } else {
                                                $checkedAnchors = array_column($allMasterFaculty, 'anchor');
                                            }
                                        @endphp

                                        <input type="hidden" name="data[selection_mode]" value="directory">

                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 p-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                            <div>
                                                <div class="fw-bold text-dark small">
                                                    <i class="bx bx-check-square text-primary me-1"></i>
                                                    Select Faculty Members to Display on Home Page
                                                </div>
                                                <span class="text-muted" style="font-size: 12px;">
                                                    All details (photo, bio, role, affiliation) sync automatically from the <strong>Faculty &amp; Leadership</strong> page.
                                                </span>
                                            </div>
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <span class="badge bg-label-primary fw-bold" id="facultySelectedCountBadge">
                                                    {{ count(array_intersect(array_column($allMasterFaculty, 'anchor'), $checkedAnchors)) }} of {{ count($allMasterFaculty) }} Selected
                                                </span>
                                                <button type="button" class="btn btn-xs btn-outline-primary" id="selectAllFacultyBtn">Select All</button>
                                                <button type="button" class="btn btn-xs btn-outline-secondary" id="clearAllFacultyBtn">Clear</button>
                                                @if(!empty($facultyProfilesSection) && $facultyProfilesSection->page)
                                                    <a href="{{ route('cms.sections.edit', [$facultyProfilesSection->page->id, $facultyProfilesSection->id]) }}" class="btn btn-xs btn-primary">
                                                        <i class="bx bx-user-plus me-1"></i> Manage Faculty Profiles
                                                    </a>
                                                @endif
                                            </div>
                                        </div>

                                        @if(empty($allMasterFaculty))
                                            <div class="alert alert-warning border-0 rounded-3 mb-0 small">
                                                <i class="bx bx-info-circle me-1"></i>
                                                No faculty profiles found yet. Please add faculty members on the <strong>Faculty &amp; Leadership</strong> page first, and they will appear here automatically as selectable checkboxes.
                                            </div>
                                        @else
                                            <style>
                                                .faculty-pick-card {
                                                    display: flex;
                                                    align-items: flex-start;
                                                    gap: 12px;
                                                    padding: 14px 16px;
                                                    border: 1.5px solid #e2e8f0;
                                                    border-radius: 12px;
                                                    background: #ffffff;
                                                    cursor: pointer;
                                                    transition: all 0.18s ease;
                                                    height: 100%;
                                                }
                                                .faculty-pick-card:hover {
                                                    border-color: #94a3b8;
                                                    background: #f8fafc;
                                                }
                                                .faculty-pick-card.is-selected {
                                                    border-color: #092145;
                                                    background: rgba(9, 33, 69, 0.035);
                                                    box-shadow: 0 4px 14px rgba(9, 33, 69, 0.08);
                                                }
                                                .faculty-pick-avatar {
                                                    width: 52px;
                                                    height: 52px;
                                                    border-radius: 50%;
                                                    object-fit: cover;
                                                    border: 2px solid #e2e8f0;
                                                    flex-shrink: 0;
                                                }
                                                .faculty-pick-card.is-selected .faculty-pick-avatar {
                                                    border-color: #092145;
                                                }
                                            </style>

                                            <div class="row g-3" id="facultyCheckboxGrid">
                                                @foreach($allMasterFaculty as $fp)
                                                    @php
                                                        $fpAnchor = $fp['anchor'] ?? \Illuminate\Support\Str::slug($fp['name'] ?? '');
                                                        $isChecked = in_array($fpAnchor, $checkedAnchors, true);
                                                    @endphp
                                                    <div class="col-md-6">
                                                        <label class="faculty-pick-card {{ $isChecked ? 'is-selected' : '' }}">
                                                            <input type="checkbox"
                                                                   name="data[selected_faculty_anchors][]"
                                                                   value="{{ $fpAnchor }}"
                                                                   class="form-check-input mt-1 faculty-pick-checkbox"
                                                                   {{ $isChecked ? 'checked' : '' }}>
                                                            <img src="{{ cms_image($fp['image'] ?? null, 'index/assets/faculty_syrrina.jpg') }}"
                                                                 alt="{{ $fp['name'] ?? '' }}"
                                                                 class="faculty-pick-avatar">
                                                            <div style="min-width: 0; flex: 1;">
                                                                <div class="fw-bold text-dark" style="font-size: 13.5px; line-height: 1.3;">
                                                                    {{ $fp['name'] ?? 'Faculty Member' }}
                                                                </div>
                                                                @if(!empty($fp['role']))
                                                                    <div class="mt-1">
                                                                        <span class="badge bg-label-primary text-wrap text-start" style="font-size: 10.5px;">
                                                                            {{ $fp['role'] }}
                                                                        </span>
                                                                    </div>
                                                                @endif
                                                                @if(!empty($fp['position_heading']))
                                                                    <div class="small text-muted mt-1 text-truncate" style="font-size: 11.5px;" title="{{ $fp['position_heading'] }}">
                                                                        {{ $fp['position_heading'] }}
                                                                    </div>
                                                                @endif
                                                            </div>
                                                        </label>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>

                                    {{-- PANEL: FACULTY DETAILED PROFILES --}}
                                    <div class="type-panel" data-type="faculty_profiles">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <span class="small text-muted">Full academic dossiers rendered on the Faculty page (and selectable via checkbox on Home page).</span>
                                            <button type="button" class="btn btn-sm btn-outline-primary" id="addFacultyProfileBtn"><i class="bx bx-plus"></i> Add Full Profile</button>
                                        </div>
                                        <div id="facultyProfilesContainer" class="d-flex flex-column gap-3">
                                            @foreach(($data['profiles'] ?? []) as $i => $p)
                                                <div class="p-3 border rounded-3 bg-light repeater-row">
                                                    <div class="d-flex justify-content-between mb-2">
                                                        <strong class="small text-primary">Profile #{{ $i + 1 }}</strong>
                                                        <button type="button" class="btn btn-sm btn-link text-danger p-0 remove-row-btn"><i class="bx bx-trash"></i> Remove</button>
                                                    </div>
                                                    <div class="row g-2">
                                                        <div class="col-md-5">
                                                            <label class="form-label small fw-semibold">Name</label>
                                                            <input type="text" name="data[profiles][{{ $i }}][name]" class="form-control form-control-sm" value="{{ $p['name'] ?? '' }}">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label small fw-semibold">Role Badge</label>
                                                            <input type="text" name="data[profiles][{{ $i }}][role]" class="form-control form-control-sm" value="{{ $p['role'] ?? '' }}">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-semibold">Anchor ID</label>
                                                            <input type="text" name="data[profiles][{{ $i }}][anchor]" class="form-control form-control-sm" value="{{ $p['anchor'] ?? '' }}">
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label small fw-semibold">Position Heading</label>
                                                            <input type="text" name="data[profiles][{{ $i }}][position_heading]" class="form-control form-control-sm" value="{{ $p['position_heading'] ?? '' }}">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-semibold">Portrait Photo</label>
                                                            <input type="file" name="data_files[profiles][{{ $i }}][image]" class="form-control form-control-sm" accept="image/*">
                                                            <input type="hidden" name="data[profiles][{{ $i }}][existing_image]" value="{{ $p['image'] ?? '' }}">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-semibold">Photo Alt (SEO)</label>
                                                            <input type="text" name="data[profiles][{{ $i }}][image_alt]" class="form-control form-control-sm" value="{{ $p['image_alt'] ?? '' }}">
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label small fw-semibold">Affiliations Line</label>
                                                            <textarea name="data[profiles][{{ $i }}][affiliations]" class="form-control form-control-sm" rows="2">{{ $p['affiliations'] ?? '' }}</textarea>
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label small fw-semibold">Biography (Separate paragraphs with blank lines)</label>
                                                            <textarea name="data[profiles][{{ $i }}][bio]" class="form-control form-control-sm" rows="4">{{ $p['bio'] ?? '' }}</textarea>
                                                        </div>
                                                        <div class="col-md-7">
                                                            <label class="form-label small fw-semibold">Home Card Quote / Statement <span class="text-muted fw-normal">(Optional)</span></label>
                                                            <input type="text" name="data[profiles][{{ $i }}][quote]" class="form-control form-control-sm" value="{{ $p['quote'] ?? '' }}" placeholder="Auto-filled from biography if left blank">
                                                        </div>
                                                        <div class="col-md-5">
                                                            <label class="form-label small fw-semibold">Home Card Highlights <span class="text-muted fw-normal">(Comma separated, Optional)</span></label>
                                                            <input type="text" name="data[profiles][{{ $i }}][highlights_text]" class="form-control form-control-sm" value="{{ is_array($p['highlights'] ?? null) ? implode(', ', $p['highlights']) : ($p['highlights_text'] ?? '') }}" placeholder="Award 1, Fellowship, Publisher">
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label small fw-semibold">Publications / Credentials Heading</label>
                                                            <input type="text" name="data[profiles][{{ $i }}][list_heading]" class="form-control form-control-sm" value="{{ $p['list_heading'] ?? 'Published Books & Literary Works:' }}">
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label small fw-semibold">Publications / Qualifications (One item per line)</label>
                                                            <textarea name="data[profiles][{{ $i }}][publications_text]" class="form-control form-control-sm" rows="4">{{ is_array($p['publications'] ?? null) ? implode("\n", $p['publications']) : ($p['publications_text'] ?? '') }}</textarea>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    {{-- PANEL: CERTIFICATION --}}
                                    <div class="type-panel" data-type="certification">
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Verification Input Label</label>
                                                <input type="text" name="data[input_label]" class="form-control" value="{{ $data['input_label'] ?? 'Enter Certificate Verification ID:' }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Input Placeholder</label>
                                                <input type="text" name="data[placeholder]" class="form-control" value="{{ $data['placeholder'] ?? 'e.g. ICRW-2026-CW01' }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Sample Codes (Comma Separated)</label>
                                                <input type="text" name="data[sample_codes_text]" class="form-control" value="{{ is_array($data['sample_codes'] ?? null) ? implode(', ', $data['sample_codes']) : ($data['sample_codes_text'] ?? '') }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Certificate Specimen Caption</label>
                                                <input type="text" name="data[image_caption]" class="form-control" value="{{ $data['image_caption'] ?? '' }}">
                                            </div>
                                        </div>
                                    </div>

                                    {{-- PANEL: PORTAL & E-LIBRARY --}}
                                    <div class="type-panel" data-type="portal_elibrary">
                                        <h6 class="fw-bold small text-uppercase text-primary mb-2">Portal Feature Highlights</h6>
                                        <div id="portalFeaturesContainer" class="d-flex flex-column gap-2 mb-4">
                                            @foreach(($data['portal_features'] ?? []) as $i => $pf)
                                                <div class="row g-2 p-2 border rounded bg-light repeater-row">
                                                    <div class="col-md-4"><input type="text" name="data[portal_features][{{ $i }}][title]" class="form-control form-control-sm" value="{{ $pf['title'] ?? '' }}" placeholder="Feature Title"></div>
                                                    <div class="col-md-5"><input type="text" name="data[portal_features][{{ $i }}][desc]" class="form-control form-control-sm" value="{{ $pf['desc'] ?? '' }}" placeholder="Description"></div>
                                                    <div class="col-md-3"><input type="text" name="data[portal_features][{{ $i }}][icon]" class="form-control form-control-sm" value="{{ $pf['icon'] ?? 'fa fa-check-circle text-success' }}" placeholder="FA Icon"></div>
                                                </div>
                                            @endforeach
                                        </div>

                                        <h6 class="fw-bold small text-uppercase text-primary mb-2">Digital E-Library Box</h6>
                                        <div class="row g-2 mb-3">
                                            <div class="col-md-4"><input type="text" name="data[elibrary_badge]" class="form-control form-control-sm" value="{{ $data['elibrary_badge'] ?? '' }}" placeholder="E-Library Badge"></div>
                                            <div class="col-md-4"><input type="text" name="data[elibrary_title]" class="form-control form-control-sm" value="{{ $data['elibrary_title'] ?? '' }}" placeholder="E-Library Title"></div>
                                            <div class="col-md-4"><input type="text" name="data[elibrary_button]" class="form-control form-control-sm" value="{{ $data['elibrary_button'] ?? '' }}" placeholder="Download Button"></div>
                                            <div class="col-12"><textarea name="data[elibrary_description]" class="form-control form-control-sm" rows="2" placeholder="E-Library Description">{{ $data['elibrary_description'] ?? '' }}</textarea></div>
                                        </div>

                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h6 class="fw-bold small text-uppercase text-primary mb-0">E-Library Downloadable Resources</h6>
                                            <button type="button" class="btn btn-sm btn-outline-primary" id="addElibBtn"><i class="bx bx-plus"></i> Add Resource</button>
                                        </div>
                                        <div id="elibItemsContainer" class="d-flex flex-column gap-2">
                                            @foreach(($data['elibrary_items'] ?? []) as $i => $el)
                                                <div class="row g-2 p-2 border rounded bg-light repeater-row align-items-center">
                                                    <div class="col-md-6"><input type="text" name="data[elibrary_items][{{ $i }}][title]" class="form-control form-control-sm" value="{{ $el['title'] ?? '' }}" placeholder="Resource Title"></div>
                                                    <div class="col-md-3"><input type="text" name="data[elibrary_items][{{ $i }}][type]" class="form-control form-control-sm" value="{{ $el['type'] ?? 'PDF Guide' }}" placeholder="Type"></div>
                                                    <div class="col-md-2"><input type="text" name="data[elibrary_items][{{ $i }}][size]" class="form-control form-control-sm" value="{{ $el['size'] ?? '1.0 MB' }}" placeholder="Size"></div>
                                                    <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-link text-danger p-0 remove-row-btn"><i class="bx bx-trash"></i></button></div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    {{-- PANEL: CUSTOM / SIMPLE --}}
                                    <div class="type-panel" data-type="custom_content disclaimer faculty_hero visiting_faculty">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="small text-muted">Optional repeatable cards/points for this section.</span>
                                            <button type="button" class="btn btn-sm btn-outline-primary" id="addCustomItemBtn"><i class="bx bx-plus"></i> Add Item</button>
                                        </div>
                                        <div id="customItemsContainer" class="d-flex flex-column gap-2">
                                            @foreach(($data['custom_items'] ?? []) as $i => $ci)
                                                <div class="row g-2 p-2 border rounded bg-light repeater-row align-items-center">
                                                    <div class="col-md-4"><input type="text" name="data[custom_items][{{ $i }}][title]" class="form-control form-control-sm" value="{{ $ci['title'] ?? '' }}" placeholder="Item Title"></div>
                                                    <div class="col-md-5"><input type="text" name="data[custom_items][{{ $i }}][body]" class="form-control form-control-sm" value="{{ $ci['body'] ?? '' }}" placeholder="Item Description"></div>
                                                    <div class="col-md-2"><input type="text" name="data[custom_items][{{ $i }}][icon]" class="form-control form-control-sm" value="{{ $ci['icon'] ?? 'fa-solid fa-star' }}" placeholder="Icon"></div>
                                                    <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-link text-danger p-0 remove-row-btn"><i class="bx bx-trash"></i></button></div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>

                        <!-- RIGHT SIDEBAR COLUMN (Identity, Type, Image & SEO Alt) -->
                        <div class="col-lg-4">

                            <!-- Section Identity -->
                            <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
                                <div class="card-header bg-light border-bottom py-3">
                                    <h6 class="fw-bold text-dark mb-0"><i class="bx bx-key text-primary me-1"></i> Section Identification</h6>
                                </div>
                                <div class="card-body p-4">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Section Name <span class="text-danger">*</span></label>
                                        <input type="text" name="name" id="sec_name" class="form-control" value="{{ old('name', $section->name) }}" placeholder="e.g. Hero Banner" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Unique Section Key <span class="text-danger">*</span></label>
                                        <input type="text" name="section_key" id="sec_key" class="form-control font-monospace" value="{{ old('section_key', $section->section_key) }}" placeholder="e.g. hero_banner" required>
                                        <small class="text-muted">Must be unique within <strong>{{ $page->title }}</strong>.</small>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Section Type <span class="text-danger">*</span></label>
                                        <select name="section_type" id="sec_type" class="form-select" required>
                                            @foreach($sectionTypes as $tKey => $tMeta)
                                                <option value="{{ $tKey }}" {{ $selectedType === $tKey ? 'selected' : '' }}>
                                                    {{ $tMeta['label'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <small class="text-muted d-block mt-1" id="secTypeDesc">{{ $sectionTypes[$selectedType]['desc'] ?? '' }}</small>
                                    </div>
                                    <div class="row g-2 align-items-center">
                                        <div class="col-5">
                                            <label class="form-label fw-semibold">Sort Order</label>
                                            <input type="number" name="sort_order" class="form-control" min="0" value="{{ old('sort_order', $section->sort_order ?? 1) }}">
                                        </div>
                                        <div class="col-7 pt-3">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="is_active" id="sec_active" value="1" {{ old('is_active', $section->is_active ?? true) ? 'checked' : '' }}>
                                                <label class="form-check-label fw-semibold" for="sec_active">Visible on Site</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Featured Media + SEO Alt Text -->
                            <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
                                <div class="card-header bg-light border-bottom py-3">
                                    <h6 class="fw-bold text-dark mb-0"><i class="bx bx-image text-primary me-1"></i> Section Image &amp; SEO Alt</h6>
                                </div>
                                <div class="card-body p-4">
                                    @if($section->imageUrl())
                                        <div class="mb-3 text-center p-2 border rounded bg-light">
                                            <img src="{{ $section->imageUrl() }}" id="mainImagePreview" alt="{{ $section->image_alt }}" class="img-fluid rounded" style="max-height: 170px; object-fit: cover;">
                                            <div class="form-check mt-2 text-start">
                                                <input class="form-check-input" type="checkbox" name="remove_image" id="remove_image" value="1">
                                                <label class="form-check-label small text-danger" for="remove_image">Remove current image</label>
                                            </div>
                                        </div>
                                    @else
                                        <div class="mb-3 text-center p-3 border rounded bg-light d-none" id="newImagePreviewWrap">
                                            <img src="" id="mainImagePreview" alt="Preview" class="img-fluid rounded" style="max-height: 170px; object-fit: cover;">
                                        </div>
                                    @endif

                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Upload Image</label>
                                        <input type="file" name="image_file" id="image_file" class="form-control" accept="image/*">
                                        <small class="text-muted">Recommended: WebP / JPG / PNG (Max 5MB)</small>
                                    </div>

                                    <div class="mb-0">
                                        <label class="form-label fw-semibold">
                                            Image Alt Text <span class="badge bg-success ms-1" style="font-size: 10px;">SEO</span>
                                        </label>
                                        <input type="text" name="image_alt" class="form-control" value="{{ old('image_alt', $section->image_alt) }}" placeholder="Descriptive alt text for Google & Accessibility">
                                    </div>
                                </div>
                            </div>

                            <!-- Save CTA -->
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary py-2 fw-bold">
                                    <i class="bx bx-save me-1"></i> {{ $isEdit ? 'Save Section Changes' : 'Create Section' }}
                                </button>
                                <a href="{{ route('cms.sections.index', $page->id) }}" class="btn btn-outline-secondary">Cancel</a>
                            </div>

                        </div>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
$(document).ready(function () {
    const typeMeta = @json($sectionTypes);

    function syncTypePanels() {
        const selected = $('#sec_type').val();
        $('#activeTypeBadge').text(typeMeta[selected]?.label || selected);
        $('#secTypeDesc').text(typeMeta[selected]?.desc || '');

        $('.type-panel').each(function () {
            const types = ($(this).data('type') || '').split(' ');
            const visible = types.includes(selected);
            $(this).toggle(visible);
            $(this).find('input, textarea, select').prop('disabled', !visible);
        });
    }

    $('#sec_type').on('change', syncTypePanels);
    syncTypePanels();

    // Auto-generate section_key on create
    @if(!$isEdit)
    $('#sec_name').on('input', function () {
        const k = $(this).val().toLowerCase().trim().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
        $('#sec_key').val(k);
    });
    @endif

    // Live main image preview
    $('#image_file').on('change', function (e) {
        const file = e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
            $('#mainImagePreview').attr('src', ev.target.result);
            $('#newImagePreviewWrap').removeClass('d-none');
        };
        reader.readAsDataURL(file);
    });

    // Remove repeater row
    $(document).on('click', '.remove-row-btn', function () {
        $(this).closest('.repeater-row').remove();
    });

    // Hero Spotlight Faculty Dropdown -> auto-populate Name & Role
    $('#heroFounderSelect').on('change', function () {
        const $opt = $(this).find(':selected');
        const val = $(this).val();
        if (val && val !== 'custom') {
            $('#heroFounderName').val($opt.data('name') || '');
            $('#heroFounderRole').val($opt.data('role') || '');
        }
    });

    // Academic Stream Dropdown -> auto-populate Title & styling classes
    $(document).on('change', '.stream-key-select', function () {
        const $row = $(this).closest('.repeater-row');
        const slug = $(this).val();
        const name = $(this).find(':selected').data('name');
        if (name && !$row.find('.stream-title-input').val().trim()) {
            $row.find('.stream-title-input').val(name);
        }
        if (slug) {
            $row.find('.stream-icon-class-input').val('stream-icon-' + slug);
            $row.find('.stream-pill-class-input').val('stream-pill-' + slug);
        }
    });

    // Workshop Spotlight Checkbox Picker Helpers
    function updateWorkshopPickerUI() {
        const total = $('.ws-pick-checkbox').length;
        const checked = $('.ws-pick-checkbox:checked').length;
        $('#wsSelectedCountBadge').text(checked + ' of ' + total + ' Featured');
        $('.ws-pick-checkbox').each(function () {
            $(this).closest('.ws-pick-card').toggleClass('is-selected', $(this).is(':checked'));
        });
    }
    $(document).on('change', '.ws-pick-checkbox', updateWorkshopPickerUI);
    $('#selectAllWsBtn').on('click', function () {
        $('.ws-pick-checkbox').prop('checked', true);
        updateWorkshopPickerUI();
    });
    $('#clearAllWsBtn').on('click', function () {
        $('.ws-pick-checkbox').prop('checked', false);
        updateWorkshopPickerUI();
    });

    // Add Academic Stream Row
    let streamIdx = {{ count($data['items'] ?? []) }};
    const streamOptionsHtml = `@foreach(($academicStreams ?? collect()) as $stCat)<option value="{{ $stCat->slug }}" data-name="{{ e($stCat->name) }}">{{ e($stCat->name) }} ({{ $stCat->slug }})</option>@endforeach`;
    $('#addStreamBtn').on('click', function () {
        const i = streamIdx++;
        $('#streamsContainer').append(`
            <div class="p-3 border rounded-3 bg-light repeater-row">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong class="small text-primary">New Stream</strong>
                    <button type="button" class="btn btn-sm btn-link text-danger p-0 remove-row-btn"><i class="bx bx-trash"></i> Remove</button>
                </div>
                <div class="row g-2">
                    <div class="col-md-4">
                        <select name="data[items][${i}][key]" class="form-select form-select-sm stream-key-select">
                            <option value="">-- Select Stream --</option>
                            ${streamOptionsHtml}
                        </select>
                    </div>
                    <div class="col-md-8"><input type="text" name="data[items][${i}][title]" class="form-control form-control-sm stream-title-input" placeholder="Stream Display Title"></div>
                    <div class="col-md-4"><input type="text" name="data[items][${i}][icon]" class="form-control form-control-sm" value="fa-solid fa-feather-pointed"><input type="hidden" name="data[items][${i}][icon_class]" class="stream-icon-class-input" value="stream-icon-creative"><input type="hidden" name="data[items][${i}][pill_class]" class="stream-pill-class-input" value="stream-pill-creative"></div>
                    <div class="col-md-4"><input type="file" name="data_files[items][${i}][image]" class="form-control form-control-sm" accept="image/*"></div>
                    <div class="col-md-4"><input type="text" name="data[items][${i}][image_alt]" class="form-control form-control-sm" placeholder="Image Alt (SEO)"></div>
                </div>
            </div>`);
    });

    // Add About Feature
    let aboutIdx = {{ count($data['features'] ?? []) }};
    $('#addAboutFeatureBtn').on('click', function () {
        const i = aboutIdx++;
        $('#aboutFeaturesContainer').append(`
            <div class="p-3 border rounded-3 bg-light repeater-row">
                <div class="d-flex justify-content-between mb-2">
                    <strong class="small text-primary">New Feature Card</strong>
                    <button type="button" class="btn btn-sm btn-link text-danger p-0 remove-row-btn"><i class="bx bx-trash"></i> Remove</button>
                </div>
                <div class="row g-2">
                    <div class="col-md-4"><input type="text" name="data[features][${i}][title]" class="form-control form-control-sm" placeholder="Title"></div>
                    <div class="col-md-5"><input type="text" name="data[features][${i}][desc]" class="form-control form-control-sm" placeholder="Short Description"></div>
                    <div class="col-md-3"><input type="text" name="data[features][${i}][icon]" class="form-control form-control-sm" value="fa-solid fa-comments"><input type="hidden" name="data[features][${i}][icon_class]" value="icon-critique"></div>
                </div>
            </div>`);
    });

    // Add E-Library Item
    let elibIdx = {{ count($data['elibrary_items'] ?? []) }};
    $('#addElibBtn').on('click', function () {
        const i = elibIdx++;
        $('#elibItemsContainer').append(`
            <div class="row g-2 p-2 border rounded bg-light repeater-row align-items-center">
                <div class="col-md-6"><input type="text" name="data[elibrary_items][${i}][title]" class="form-control form-control-sm" placeholder="Resource Title"></div>
                <div class="col-md-3"><input type="text" name="data[elibrary_items][${i}][type]" class="form-control form-control-sm" value="PDF Guide"></div>
                <div class="col-md-2"><input type="text" name="data[elibrary_items][${i}][size]" class="form-control form-control-sm" value="1.2 MB"></div>
                <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-link text-danger p-0 remove-row-btn"><i class="bx bx-trash"></i></button></div>
            </div>`);
    });

    // Add Custom Content Item
    let customIdx = {{ count($data['custom_items'] ?? []) }};
    $('#addCustomItemBtn').on('click', function () {
        const i = customIdx++;
        $('#customItemsContainer').append(`
            <div class="row g-2 p-2 border rounded bg-light repeater-row align-items-center">
                <div class="col-md-4"><input type="text" name="data[custom_items][${i}][title]" class="form-control form-control-sm" placeholder="Item Title"></div>
                <div class="col-md-5"><input type="text" name="data[custom_items][${i}][body]" class="form-control form-control-sm" placeholder="Item Description"></div>
                <div class="col-md-2"><input type="text" name="data[custom_items][${i}][icon]" class="form-control form-control-sm" value="fa-solid fa-star"></div>
                <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-link text-danger p-0 remove-row-btn"><i class="bx bx-trash"></i></button></div>
            </div>`);
    });

    // Faculty Showcase Checkbox Picker Helpers (Select All / Clear / Live Selected Count)
    function updateFacultyPickerUI() {
        const total = $('.faculty-pick-checkbox').length;
        const checked = $('.faculty-pick-checkbox:checked').length;
        $('#facultySelectedCountBadge').text(checked + ' of ' + total + ' Selected');
        $('.faculty-pick-checkbox').each(function () {
            $(this).closest('.faculty-pick-card').toggleClass('is-selected', $(this).is(':checked'));
        });
    }
    $(document).on('change', '.faculty-pick-checkbox', updateFacultyPickerUI);
    $('#selectAllFacultyBtn').on('click', function () {
        $('.faculty-pick-checkbox').prop('checked', true);
        updateFacultyPickerUI();
    });
    $('#clearAllFacultyBtn').on('click', function () {
        $('.faculty-pick-checkbox').prop('checked', false);
        updateFacultyPickerUI();
    });

    // Add Full Faculty Profile
    let profIdx = {{ count($data['profiles'] ?? []) }};
    $('#addFacultyProfileBtn').on('click', function () {
        const i = profIdx++;
        $('#facultyProfilesContainer').append(`
            <div class="p-3 border rounded-3 bg-light repeater-row">
                <div class="d-flex justify-content-between mb-2">
                    <strong class="small text-primary">New Faculty Profile</strong>
                    <button type="button" class="btn btn-sm btn-link text-danger p-0 remove-row-btn"><i class="bx bx-trash"></i> Remove</button>
                </div>
                <div class="row g-2">
                    <div class="col-md-5"><input type="text" name="data[profiles][${i}][name]" class="form-control form-control-sm" placeholder="Name"></div>
                    <div class="col-md-4"><input type="text" name="data[profiles][${i}][role]" class="form-control form-control-sm" placeholder="Role"></div>
                    <div class="col-md-3"><input type="text" name="data[profiles][${i}][anchor]" class="form-control form-control-sm" placeholder="anchor-id"></div>
                    <div class="col-md-6"><input type="text" name="data[profiles][${i}][position_heading]" class="form-control form-control-sm" placeholder="Position Heading"></div>
                    <div class="col-md-3"><input type="file" name="data_files[profiles][${i}][image]" class="form-control form-control-sm" accept="image/*"></div>
                    <div class="col-md-3"><input type="text" name="data[profiles][${i}][image_alt]" class="form-control form-control-sm" placeholder="Photo Alt"></div>
                    <div class="col-12"><textarea name="data[profiles][${i}][affiliations]" class="form-control form-control-sm" rows="2" placeholder="Affiliations"></textarea></div>
                    <div class="col-12"><textarea name="data[profiles][${i}][bio]" class="form-control form-control-sm" rows="3" placeholder="Biography"></textarea></div>
                    <div class="col-md-7"><input type="text" name="data[profiles][${i}][quote]" class="form-control form-control-sm" placeholder="Home Card Quote / Statement (Optional)"></div>
                    <div class="col-md-5"><input type="text" name="data[profiles][${i}][highlights_text]" class="form-control form-control-sm" placeholder="Home Highlights: Award 1, Fellowship (Optional)"></div>
                    <div class="col-12"><input type="text" name="data[profiles][${i}][list_heading]" class="form-control form-control-sm" value="Published Books & Credentials:"></div>
                    <div class="col-12"><textarea name="data[profiles][${i}][publications_text]" class="form-control form-control-sm" rows="3" placeholder="One publication or credential per line"></textarea></div>
                </div>
            </div>`);
    });
});
</script>
<script src="https://cdn.ckeditor.com/ckeditor5/39.0.1/classic/ckeditor.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof ClassicEditor !== 'undefined' && document.querySelector('#section_description')) {
        ClassicEditor.create(document.querySelector('#section_description'), {
            toolbar: ['heading', '|', 'bold', 'italic', '|', 'bulletedList', 'numberedList', '|', 'link', 'blockQuote', '|', 'undo', 'redo'],
            placeholder: 'Detailed section narrative text...'
        }).then(ed => {
            ed.model.document.on('change:data', () => {
                $('#section_description').val(ed.getData());
            });
            $('#sectionBuilderForm').on('submit', () => {
                $('#section_description').val(ed.getData());
            });
        }).catch(e => console.warn(e));
    }
});
</script>
@endpush
