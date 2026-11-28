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
                                        <div class="row g-3">
                                            <div class="col-12">
                                                <label class="form-label fw-semibold">Highlighted Phrase (Typewriter Gold Accent)</label>
                                                <input type="text" name="data[highlight_phrase]" class="form-control" value="{{ $data['highlight_phrase'] ?? '' }}" placeholder="e.g. Live Interactive Workshops">
                                                <small class="text-muted">Any exact phrase inside the Main Heading that should be highlighted in gold.</small>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Floating Founder Card — Name</label>
                                                <input type="text" name="data[founder_name]" class="form-control" value="{{ $data['founder_name'] ?? '' }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Floating Founder Card — Role</label>
                                                <input type="text" name="data[founder_role]" class="form-control" value="{{ $data['founder_role'] ?? '' }}">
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
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <span class="small text-muted">Manage the academic stream circles (Title, Icon, Image &amp; SEO Alt Text).</span>
                                            <button type="button" class="btn btn-sm btn-outline-primary" id="addStreamBtn"><i class="bx bx-plus"></i> Add Stream</button>
                                        </div>
                                        <div id="streamsContainer" class="d-flex flex-column gap-3">
                                            @foreach(($data['items'] ?? []) as $i => $item)
                                                <div class="p-3 border rounded-3 bg-light repeater-row">
                                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                                        <strong class="small text-primary">Stream #{{ $i + 1 }}</strong>
                                                        <button type="button" class="btn btn-sm btn-link text-danger p-0 remove-row-btn"><i class="bx bx-trash"></i> Remove</button>
                                                    </div>
                                                    <div class="row g-2">
                                                        <div class="col-md-4">
                                                            <label class="form-label small fw-semibold">Stream Key</label>
                                                            <input type="text" name="data[items][{{ $i }}][key]" class="form-control form-control-sm" value="{{ $item['key'] ?? '' }}" placeholder="creative">
                                                        </div>
                                                        <div class="col-md-8">
                                                            <label class="form-label small fw-semibold">Stream Title</label>
                                                            <input type="text" name="data[items][{{ $i }}][title]" class="form-control form-control-sm" value="{{ $item['title'] ?? '' }}">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label small fw-semibold">FontAwesome Icon</label>
                                                            <input type="text" name="data[items][{{ $i }}][icon]" class="form-control form-control-sm" value="{{ $item['icon'] ?? 'fa-solid fa-feather-pointed' }}">
                                                            <input type="hidden" name="data[items][{{ $i }}][icon_class]" value="{{ $item['icon_class'] ?? 'stream-icon-creative' }}">
                                                            <input type="hidden" name="data[items][{{ $i }}][pill_class]" value="{{ $item['pill_class'] ?? 'stream-pill-creative' }}">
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

                                    {{-- PANEL: WORKSHOP SPOTLIGHT --}}
                                    <div class="type-panel" data-type="workshop_spotlight">
                                        @php $workshops = $data['workshops'] ?? []; @endphp
                                        <div class="accordion" id="wsAccordion">
                                            @foreach(['creative' => 'Creative Writing', 'academic' => 'Academic & Research', 'professional' => 'Professional & Digital'] as $sKey => $sLabel)
                                                @php $ws = $workshops[$sKey] ?? ['tab_label' => $sLabel]; @endphp
                                                <div class="accordion-item border mb-2 rounded">
                                                    <h2 class="accordion-header">
                                                        <button class="accordion-button {{ $loop->first ? '' : 'collapsed' }} fw-bold py-2" type="button" data-bs-toggle="collapse" data-bs-target="#ws_{{ $sKey }}">
                                                            Track: {{ $ws['tab_label'] ?? $sLabel }} — {{ $ws['title'] ?? 'Configure Workshop' }}
                                                        </button>
                                                    </h2>
                                                    <div id="ws_{{ $sKey }}" class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}" data-bs-parent="#wsAccordion">
                                                        <div class="accordion-body">
                                                            <div class="row g-2">
                                                                <div class="col-md-4">
                                                                    <label class="form-label small fw-semibold">Tab Label</label>
                                                                    <input type="text" name="data[workshops][{{ $sKey }}][tab_label]" class="form-control form-control-sm" value="{{ $ws['tab_label'] ?? $sLabel }}">
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label class="form-label small fw-semibold">Track Pill Tag</label>
                                                                    <input type="text" name="data[workshops][{{ $sKey }}][trackTag]" class="form-control form-control-sm" value="{{ $ws['trackTag'] ?? '' }}">
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label class="form-label small fw-semibold">Duration</label>
                                                                    <input type="text" name="data[workshops][{{ $sKey }}][duration]" class="form-control form-control-sm" value="{{ $ws['duration'] ?? '' }}">
                                                                </div>
                                                                <div class="col-12">
                                                                    <label class="form-label small fw-semibold">Workshop Title</label>
                                                                    <input type="text" name="data[workshops][{{ $sKey }}][title]" class="form-control form-control-sm" value="{{ $ws['title'] ?? '' }}">
                                                                </div>
                                                                <div class="col-12">
                                                                    <label class="form-label small fw-semibold">Description</label>
                                                                    <textarea name="data[workshops][{{ $sKey }}][desc]" class="form-control form-control-sm" rows="2">{{ $ws['desc'] ?? '' }}</textarea>
                                                                </div>
                                                                <div class="col-md-5">
                                                                    <label class="form-label small fw-semibold">Schedule</label>
                                                                    <input type="text" name="data[workshops][{{ $sKey }}][schedule]" class="form-control form-control-sm" value="{{ $ws['schedule'] ?? '' }}">
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label class="form-label small fw-semibold">Seats Status</label>
                                                                    <input type="text" name="data[workshops][{{ $sKey }}][seats]" class="form-control form-control-sm" value="{{ $ws['seats'] ?? '' }}">
                                                                </div>
                                                                <div class="col-md-3">
                                                                    <label class="form-label small fw-semibold">Progress %</label>
                                                                    <input type="text" name="data[workshops][{{ $sKey }}][seatPercent]" class="form-control form-control-sm" value="{{ $ws['seatPercent'] ?? '70%' }}">
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <label class="form-label small fw-semibold">Takeaway 1</label>
                                                                    <input type="text" name="data[workshops][{{ $sKey }}][p1]" class="form-control form-control-sm" value="{{ $ws['p1'] ?? '' }}">
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <label class="form-label small fw-semibold">Takeaway 2</label>
                                                                    <input type="text" name="data[workshops][{{ $sKey }}][p2]" class="form-control form-control-sm" value="{{ $ws['p2'] ?? '' }}">
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <label class="form-label small fw-semibold">Takeaway 3</label>
                                                                    <input type="text" name="data[workshops][{{ $sKey }}][p3]" class="form-control form-control-sm" value="{{ $ws['p3'] ?? '' }}">
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <label class="form-label small fw-semibold">Takeaway 4</label>
                                                                    <input type="text" name="data[workshops][{{ $sKey }}][p4]" class="form-control form-control-sm" value="{{ $ws['p4'] ?? '' }}">
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <label class="form-label small fw-semibold">Poster Image</label>
                                                                    <input type="file" name="data_files[workshops][{{ $sKey }}][img]" class="form-control form-control-sm" accept="image/*">
                                                                    <input type="hidden" name="data[workshops][{{ $sKey }}][existing_image]" value="{{ $ws['img'] ?? '' }}">
                                                                    <input type="hidden" name="data[workshops][{{ $sKey }}][badge]" value="{{ $ws['badge'] ?? '' }}">
                                                                    <input type="hidden" name="data[workshops][{{ $sKey }}][badgeClass]" value="{{ $ws['badgeClass'] ?? ('stream-pill-' . $sKey) }}">
                                                                </div>
                                                                <div class="col-md-6 d-flex align-items-end">
                                                                    @if(!empty($ws['img']))
                                                                        <img src="{{ cms_image($ws['img']) }}" alt="" class="rounded border" style="height: 48px; object-fit: cover;">
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    {{-- PANEL: FACULTY SHOWCASE (HOME) --}}
                                    <div class="type-panel" data-type="faculty_showcase">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <span class="small text-muted">Faculty summary cards shown on the Home page.</span>
                                            <button type="button" class="btn btn-sm btn-outline-primary" id="addFacultyMemberBtn"><i class="bx bx-plus"></i> Add Faculty Card</button>
                                        </div>
                                        <div id="facultyMembersContainer" class="d-flex flex-column gap-3">
                                            @foreach(($data['members'] ?? []) as $i => $m)
                                                <div class="p-3 border rounded-3 bg-light repeater-row">
                                                    <div class="d-flex justify-content-between mb-2">
                                                        <strong class="small text-primary">Faculty Member #{{ $i + 1 }}</strong>
                                                        <button type="button" class="btn btn-sm btn-link text-danger p-0 remove-row-btn"><i class="bx bx-trash"></i> Remove</button>
                                                    </div>
                                                    <div class="row g-2">
                                                        <div class="col-md-5">
                                                            <label class="form-label small fw-semibold">Full Name</label>
                                                            <input type="text" name="data[members][{{ $i }}][name]" class="form-control form-control-sm" value="{{ $m['name'] ?? '' }}">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label small fw-semibold">Role Badge</label>
                                                            <input type="text" name="data[members][{{ $i }}][role]" class="form-control form-control-sm" value="{{ $m['role'] ?? '' }}">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-semibold">Profile Anchor</label>
                                                            <input type="text" name="data[members][{{ $i }}][anchor]" class="form-control form-control-sm" value="{{ $m['anchor'] ?? '' }}" placeholder="dr-syrrina">
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label small fw-semibold">Institutional Affiliation</label>
                                                            <input type="text" name="data[members][{{ $i }}][affiliation]" class="form-control form-control-sm" value="{{ $m['affiliation'] ?? '' }}">
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label small fw-semibold">Quote / Statement</label>
                                                            <textarea name="data[members][{{ $i }}][quote]" class="form-control form-control-sm" rows="2">{{ $m['quote'] ?? '' }}</textarea>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label small fw-semibold">Highlights (Comma Separated)</label>
                                                            <input type="text" name="data[members][{{ $i }}][highlights_text]" class="form-control form-control-sm" value="{{ is_array($m['highlights'] ?? null) ? implode(', ', $m['highlights']) : ($m['highlights_text'] ?? '') }}">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-semibold">Photo</label>
                                                            <input type="file" name="data_files[members][{{ $i }}][image]" class="form-control form-control-sm" accept="image/*">
                                                            <input type="hidden" name="data[members][{{ $i }}][existing_image]" value="{{ $m['image'] ?? '' }}">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-semibold">Photo Alt (SEO)</label>
                                                            <input type="text" name="data[members][{{ $i }}][image_alt]" class="form-control form-control-sm" value="{{ $m['image_alt'] ?? '' }}">
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    {{-- PANEL: FACULTY DETAILED PROFILES --}}
                                    <div class="type-panel" data-type="faculty_profiles">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <span class="small text-muted">Full academic dossiers rendered on the Faculty page.</span>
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

    // Add Academic Stream Row
    let streamIdx = {{ count($data['items'] ?? []) }};
    $('#addStreamBtn').on('click', function () {
        const i = streamIdx++;
        $('#streamsContainer').append(`
            <div class="p-3 border rounded-3 bg-light repeater-row">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong class="small text-primary">New Stream</strong>
                    <button type="button" class="btn btn-sm btn-link text-danger p-0 remove-row-btn"><i class="bx bx-trash"></i> Remove</button>
                </div>
                <div class="row g-2">
                    <div class="col-md-4"><input type="text" name="data[items][${i}][key]" class="form-control form-control-sm" placeholder="key (e.g. creative)"></div>
                    <div class="col-md-8"><input type="text" name="data[items][${i}][title]" class="form-control form-control-sm" placeholder="Stream Title"></div>
                    <div class="col-md-4"><input type="text" name="data[items][${i}][icon]" class="form-control form-control-sm" value="fa-solid fa-feather-pointed"><input type="hidden" name="data[items][${i}][icon_class]" value="stream-icon-creative"><input type="hidden" name="data[items][${i}][pill_class]" value="stream-pill-creative"></div>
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

    // Add Home Faculty Member
    let facIdx = {{ count($data['members'] ?? []) }};
    $('#addFacultyMemberBtn').on('click', function () {
        const i = facIdx++;
        $('#facultyMembersContainer').append(`
            <div class="p-3 border rounded-3 bg-light repeater-row">
                <div class="d-flex justify-content-between mb-2">
                    <strong class="small text-primary">New Faculty Card</strong>
                    <button type="button" class="btn btn-sm btn-link text-danger p-0 remove-row-btn"><i class="bx bx-trash"></i> Remove</button>
                </div>
                <div class="row g-2">
                    <div class="col-md-5"><input type="text" name="data[members][${i}][name]" class="form-control form-control-sm" placeholder="Full Name"></div>
                    <div class="col-md-4"><input type="text" name="data[members][${i}][role]" class="form-control form-control-sm" placeholder="Role Badge"></div>
                    <div class="col-md-3"><input type="text" name="data[members][${i}][anchor]" class="form-control form-control-sm" placeholder="anchor-id"></div>
                    <div class="col-12"><input type="text" name="data[members][${i}][affiliation]" class="form-control form-control-sm" placeholder="Affiliation"></div>
                    <div class="col-12"><textarea name="data[members][${i}][quote]" class="form-control form-control-sm" rows="2" placeholder="Quote"></textarea></div>
                    <div class="col-md-6"><input type="text" name="data[members][${i}][highlights_text]" class="form-control form-control-sm" placeholder="Highlight 1, Highlight 2"></div>
                    <div class="col-md-3"><input type="file" name="data_files[members][${i}][image]" class="form-control form-control-sm" accept="image/*"></div>
                    <div class="col-md-3"><input type="text" name="data[members][${i}][image_alt]" class="form-control form-control-sm" placeholder="Photo Alt"></div>
                </div>
            </div>`);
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
