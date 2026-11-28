@extends('admin.layouts')

@section('title', 'Curriculum & Academic Topics | ICRW Admin')

@section('content')
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        <div class="layout-page">
            <div class="container-xxl flex-grow-1 container-p-y" style="padding-top: 1.5rem;">
    {{-- Page Header --}}
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h4 class="fw-bold py-1 mb-1 text-dark" style="font-family: var(--font-serif, serif);">
                <i class="bx bx-book-bookmark text-primary me-2"></i>Curriculum &amp; Academic Services
            </h4>
            <p class="text-muted mb-0 small">
                Manage ongoing curriculum offerings, 4-module syllabuses, and academic discipline topics displayed in the website directories.
            </p>
        </div>
        <button type="button" class="btn btn-primary" id="addNewTopicBtn">
            <i class="bx bx-plus me-1"></i> Add Curriculum Topic
        </button>
    </div>

    {{-- Clarifying Notice Banner --}}
    <div class="alert alert-info border-0 shadow-sm rounded-3 mb-4 d-flex align-items-center gap-3" style="background: #eff6ff; border-left: 4px solid #3b82f6 !important;">
        <i class="bx bx-info-circle fs-3 text-primary"></i>
        <div>
            <strong class="d-block text-dark mb-0.5" style="font-size: 13.5px;">Curriculum &amp; Academic Offerings Directory:</strong>
            <span class="small text-muted">Manage institutional course disciplines displayed in the public offerings directory modal. Configure 4-module syllabi, schedules, and learning outcomes for each topic.</span>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="avatar avatar-md bg-label-primary rounded-3 d-flex align-items-center justify-content-center">
                        <i class="bx bx-book-open fs-3"></i>
                    </div>
                    <div>
                        <span class="text-muted small fw-semibold">Total Curriculum Topics</span>
                        <h4 class="mb-0 fw-bold text-dark">{{ $totalTopics }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="avatar avatar-md bg-label-success rounded-3 d-flex align-items-center justify-content-center">
                        <i class="bx bx-check-circle fs-3"></i>
                    </div>
                    <div>
                        <span class="text-muted small fw-semibold">Active Syllabus Offerings</span>
                        <h4 class="mb-0 fw-bold text-success">{{ $activeTopics }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="avatar avatar-md bg-label-warning rounded-3 d-flex align-items-center justify-content-center">
                        <i class="bx bx-layer fs-3"></i>
                    </div>
                    <div>
                        <span class="text-muted small fw-semibold">Academic Streams</span>
                        <h4 class="mb-0 fw-bold text-dark">{{ $categories->count() }}</h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Main DataTable Card --}}
    <div class="card shadow-sm border-0">
        <div class="card-header border-bottom py-3">
            <div class="row g-3 align-items-center justify-content-between">
                <div class="col-sm-6 col-md-4">
                    <label class="form-label small fw-bold text-muted mb-1">Filter by Academic Stream</label>
                    <select id="filterCategory" class="form-select form-select-sm">
                        <option value="">All Academic Streams ({{ $categories->count() }})</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-md-3">
                    <label class="form-label small fw-bold text-muted mb-1">Filter by Status</label>
                    <select id="filterStatus" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="1">Active Only</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
                <div class="col-12 col-md-5 text-md-end">
                    <div class="d-inline-flex align-items-center gap-1.5 px-3 py-1.5 rounded-pill bg-label-info text-start" style="font-size: 11px; max-width: 100%; line-height: 1.4; border: 1px solid rgba(3, 195, 236, 0.25);">
                        <i class="bx bx-info-circle flex-shrink-0"></i>
                        <span>Populates Public Directory modal on Home &amp; Workshop pages</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-datatable table-responsive p-3">
            <table class="table table-hover border-top" id="curriculumTopicsTable" style="width:100%;">
                <thead class="table-light">
                    <tr>
                        <th style="width: 40px;">#</th>
                        <th>Curriculum Topic &amp; Code</th>
                        <th>Academic Stream</th>
                        <th>Syllabus Duration</th>
                        <th class="text-center">Status</th>
                        <th class="text-center" style="width: 120px;">Actions</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

{{-- Add/Edit Curriculum Topic Modal --}}
<div class="modal fade" id="topicModal" tabindex="-1" aria-labelledby="topicModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow" style="max-height: calc(100vh - 3.5rem); display: flex; flex-direction: column; overflow: hidden;">
            <div class="modal-header text-white p-3 px-4 flex-shrink-0" style="background: #092145 !important;">
                <h5 class="modal-title fw-bold text-white mb-0" id="topicModalLabel" style="color: #ffffff !important;">
                    <i class="bx bx-book-bookmark me-2 text-warning"></i> <span style="color: #ffffff !important;">Add Curriculum Topic</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="filter: invert(1) grayscale(100%) brightness(200%) !important; opacity: 0.9 !important;"></button>
            </div>
            <form id="topicForm" style="display: flex; flex-direction: column; flex: 1 1 auto; min-height: 0; overflow: hidden; margin-bottom: 0;">
                @csrf
                <input type="hidden" name="topic_id" id="topic_id">

                <div class="modal-body p-4" style="flex: 1 1 auto; max-height: calc(85vh - 140px); overflow-y: auto; -webkit-overflow-scrolling: touch;">
                    {{-- Nav Tabs inside modal --}}
                    <ul class="nav nav-pills mb-4 gap-2" role="tablist">
                        <li class="nav-item">
                            <button type="button" class="nav-link active" role="tab" data-bs-toggle="tab" data-bs-target="#tab-topic-meta">
                                <i class="bx bx-info-circle me-1"></i> Topic Overview
                            </button>
                        </li>
                        <li class="nav-item">
                            <button type="button" class="nav-link" role="tab" data-bs-toggle="tab" data-bs-target="#tab-topic-modules">
                                <i class="bx bx-list-check me-1"></i> 4-Module Syllabus
                            </button>
                        </li>
                        <li class="nav-item">
                            <button type="button" class="nav-link" role="tab" data-bs-toggle="tab" data-bs-target="#tab-topic-outcomes">
                                <i class="bx bx-target-lock me-1"></i> Outcomes &amp; Audience
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content border-0 p-0">
                        {{-- Tab 1: Meta --}}
                        <div class="tab-pane fade show active" id="tab-topic-meta">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Academic Stream <span class="text-danger">*</span></label>
                                    <select name="category_id" id="topic_category_id" class="form-select" required>
                                        <option value="">-- Select Stream --</option>
                                        @foreach($categories as $cat)
                                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Discipline Code <span class="text-danger">*</span></label>
                                    <input type="text" name="code" id="topic_code" class="form-control font-monospace" placeholder="e.g. WS-CW06" required>
                                    <small class="text-muted" style="font-size: 11px;">Serialized code used in URL &amp; references (e.g. WS-CW01).</small>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label small fw-bold">Topic Title <span class="text-danger">*</span></label>
                                    <input type="text" name="title" id="topic_title" class="form-control" placeholder="e.g. Advanced Memoir &amp; Personal Essay Writing" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">Topic Type / Badge <span class="text-danger">*</span></label>
                                    <input type="text" name="topic_type" id="topic_type" class="form-control" placeholder="e.g. Memoir Masterclass" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">Schedule Label</label>
                                    <input type="text" name="schedule_label" id="topic_schedule_label" class="form-control" placeholder="e.g. Tuesday • 7:00 PM PKT">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">Duration Label</label>
                                    <input type="text" name="duration_label" id="topic_duration_label" class="form-control" value="2-Hour Live Interactive Masterclass">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">Cohort Seats Label</label>
                                    <input type="text" name="seats_label" id="topic_seats_label" class="form-control" value="Limited to 20 Seats">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Lead Summary / One-liner <span class="text-danger">*</span></label>
                                    <textarea name="lead_summary" id="topic_lead_summary" class="form-control" rows="2" placeholder="Brief 1-2 sentence description shown in catalog cards." required></textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Detailed Academic Overview</label>
                                    <textarea name="overview" id="topic_overview" class="form-control" rows="4" placeholder="Comprehensive curriculum description for the Workshop Details syllabus page."></textarea>
                                </div>
                            </div>
                        </div>

                        {{-- Tab 2: Modules --}}
                        <div class="tab-pane fade" id="tab-topic-modules">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div>
                                    <h6 class="fw-bold text-dark mb-0">Curriculum Syllabus Modules</h6>
                                    <small class="text-muted">Standard 4-module curriculum breakdown.</small>
                                </div>
                            </div>
                            <div id="topicModulesContainer">
                                @for($m = 1; $m <= 4; $m++)
                                    <div class="card mb-3 border module-row">
                                        <div class="card-body p-3">
                                            <div class="row g-2">
                                                <div class="col-md-2">
                                                    <label class="form-label small fw-bold text-muted">Module #</label>
                                                    <input type="text" name="modules[{{ $m-1 }}][num]" class="form-control form-control-sm font-monospace fw-bold" value="Module 0{{ $m }}">
                                                </div>
                                                <div class="col-md-10">
                                                    <label class="form-label small fw-bold text-muted">Module Title</label>
                                                    <input type="text" name="modules[{{ $m-1 }}][title]" class="form-control form-control-sm module-title-input" placeholder="e.g. Narrative Voice &amp; Inciting Incident">
                                                </div>
                                                <div class="col-12 mt-2">
                                                    <label class="form-label small fw-bold text-muted">Module Description / Core Breakdown</label>
                                                    <textarea name="modules[{{ $m-1 }}][desc]" class="form-control form-control-sm module-desc-input" rows="2" placeholder="Specific craft elements dissected in this module."></textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endfor
                            </div>
                        </div>

                        {{-- Tab 3: Outcomes & Audience --}}
                        <div class="tab-pane fade" id="tab-topic-outcomes">
                            <div class="mb-4">
                                <label class="form-label small fw-bold text-dark">Key Learning Outcomes (One per line)</label>
                                <div id="topicOutcomesList">
                                    <input type="text" name="outcomes[]" class="form-control form-control-sm mb-2" placeholder="Outcome 1: Mastery of narrative structure">
                                    <input type="text" name="outcomes[]" class="form-control form-control-sm mb-2" placeholder="Outcome 2: Polished manuscript submission">
                                    <input type="text" name="outcomes[]" class="form-control form-control-sm mb-2" placeholder="Outcome 3: Fluency with international guidelines">
                                    <input type="text" name="outcomes[]" class="form-control form-control-sm mb-2" placeholder="Outcome 4: Peer review critique confidence">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-dark">Target Scholar Audience</label>
                                <textarea name="audience" id="topic_audience" class="form-control" rows="3" placeholder="e.g. Designed for postgraduate literature students, emerging novelists, and researchers."></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer p-3 bg-light">
                    <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4" id="saveTopicBtn" style="background: #092145; border-color: #092145;">
                        <i class="bx bx-save me-1"></i> Save Topic
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.ckeditor.com/ckeditor5/39.0.1/classic/ckeditor.js"></script>
<style>
    /* Crystal-Clear White Text for Navy Modal Header */
    #topicModal .modal-header,
    #topicModal .modal-header *,
    #topicModal .modal-header .modal-title,
    #topicModalLabel,
    #topicModalLabel * {
        color: #ffffff !important;
    }
    #topicModal .modal-header .btn-close {
        filter: invert(1) grayscale(100%) brightness(200%) !important;
        opacity: 0.9 !important;
    }
    #topicModal .modal-header .btn-close:hover {
        opacity: 1 !important;
    }

    /* Modal Flex Scrollable Architecture (Guarantees Smooth Scroll) */
    #topicModal .modal-dialog-scrollable .modal-content {
        max-height: calc(100vh - 3rem) !important;
        display: flex !important;
        flex-direction: column !important;
        overflow: hidden !important;
    }
    #topicModal form#topicForm {
        display: flex !important;
        flex-direction: column !important;
        flex: 1 1 auto !important;
        min-height: 0 !important;
        overflow: hidden !important;
    }
    #topicModal .modal-body {
        flex: 1 1 auto !important;
        max-height: calc(85vh - 140px) !important;
        overflow-y: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }
    #topicModal .modal-footer {
        flex-shrink: 0 !important;
    }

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
document.addEventListener('DOMContentLoaded', function () {
    function escapeHtml(text) {
        if (!text) return '';
        return $('<div>').text(text).html();
    }

    // CKEditor 5 Instance Handler
    let topicOverviewEditor = null;
    function initTopicEditor() {
        if (typeof ClassicEditor === 'undefined') return;
        const el = document.querySelector('#topic_overview');
        if (!el || topicOverviewEditor) return;

        ClassicEditor
            .create(el, {
                toolbar: [
                    'heading', '|',
                    'bold', 'italic', '|',
                    'bulletedList', 'numberedList', '|',
                    'link', 'blockQuote', '|',
                    'undo', 'redo'
                ],
                placeholder: 'Detailed curriculum description for the Workshop Details syllabus page...'
            })
            .then(editor => {
                topicOverviewEditor = editor;
                editor.model.document.on('change:data', () => {
                    $('#topic_overview').val(editor.getData());
                });
            })
            .catch(err => {
                console.error('CKEditor Init Error:', err);
            });
    }

    initTopicEditor();

    const tableEl = $('#curriculumTopicsTable');
    if (!tableEl.length) return;

    const dataTable = tableEl.DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('curriculum.index') }}",
            data: function (d) {
                d.category_id = $('#filterCategory').val();
                d.is_active = $('#filterStatus').val();
            }
        },
        columns: [
            { data: 'index', orderable: false, searchable: false, width: '40px', className: 'text-center' },
            { data: 'title', name: 'title' },
            { data: 'category', name: 'category.name' },
            { data: 'syllabus', orderable: false, searchable: false },
            { data: 'status', orderable: false, searchable: false, className: 'text-center', width: '80px' },
            { data: 'actions', orderable: false, searchable: false, className: 'text-center text-nowrap', width: '130px' }
        ],
        order: [[1, 'asc']],
        pageLength: 10,
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search curriculum topics..."
        }
    });

    $('#filterCategory, #filterStatus').on('change', function () {
        dataTable.draw();
    });

    const topicModalEl = document.getElementById('topicModal');
    const topicModal = new bootstrap.Modal(topicModalEl);
    const topicForm = document.getElementById('topicForm');

    topicModalEl.addEventListener('shown.bs.modal', function () {
        if (!topicOverviewEditor) {
            initTopicEditor();
        }
    });

    // Add New Topic
    $('#addNewTopicBtn').on('click', function () {
        topicForm.reset();
        $('#topic_id').val('');
        if (topicOverviewEditor) {
            topicOverviewEditor.setData('');
        }
        $('#topic_overview').val('');
        $('#topicModal .nav-link').first().tab('show');
        $('#topicModalLabel').html('<i class="bx bx-book-bookmark me-2 text-warning"></i> <span style="color: #ffffff !important;">Add Curriculum Topic</span>');
        topicModal.show();
    });

    // Edit Topic
    tableEl.on('click', '.edit-topic-btn', function () {
        const id = $(this).data('id');
        $.get("{{ url('admin/curriculum') }}/" + id, function (t) {
            topicForm.reset();
            $('#topic_id').val(t.id);
            $('#topic_category_id').val(t.category_id);
            $('#topic_code').val(t.code);
            $('#topic_title').val(t.title);
            $('#topic_type').val(t.topic_type);
            $('#topic_schedule_label').val(t.schedule_label);
            $('#topic_duration_label').val(t.duration_label);
            $('#topic_seats_label').val(t.seats_label);
            $('#topic_lead_summary').val(t.lead_summary);
            $('#topic_audience').val(t.audience);

            if (topicOverviewEditor) {
                topicOverviewEditor.setData(t.overview || '');
            } else {
                $('#topic_overview').val(t.overview || '');
            }

            // Populate Modules
            if (Array.isArray(t.modules)) {
                t.modules.forEach((m, idx) => {
                    $(`input[name="modules[${idx}][num]"]`).val(m.num || `Module 0${idx+1}`);
                    $(`input[name="modules[${idx}][title]"]`).val(m.title || '');
                    $(`textarea[name="modules[${idx}][desc]"]`).val(m.desc || '');
                });
            }

            // Populate Outcomes
            if (Array.isArray(t.outcomes)) {
                const inputs = $('#topicOutcomesList input');
                t.outcomes.forEach((o, idx) => {
                    if (inputs[idx]) $(inputs[idx]).val(o);
                });
            }

            $('#topicModal .nav-link').first().tab('show');
            $('#topicModalLabel').html('<i class="bx bx-edit me-2 text-warning"></i> <span style="color: #ffffff !important;">Edit Curriculum Topic: ' + escapeHtml(t.title) + '</span>');
            topicModal.show();
        });
    });

    // Save Topic Form
    topicForm.addEventListener('submit', function (e) {
        e.preventDefault();
        const id = $('#topic_id').val();
        const url = id ? "{{ url('admin/curriculum') }}/" + id : "{{ route('curriculum.store') }}";
        const method = id ? 'PUT' : 'POST';

        const btn = document.getElementById('saveTopicBtn');
        const origText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

        if (topicOverviewEditor) {
            $('#topic_overview').val(topicOverviewEditor.getData());
        }

        const formData = $(topicForm).serialize();

        $.ajax({
            url: url,
            method: method,
            data: formData,
            success: function (res) {
                topicModal.hide();
                dataTable.draw(false);
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'success', title: 'Saved!', text: res.message, timer: 2000, showConfirmButton: false });
                }
            },
            error: function (xhr) {
                const msg = xhr.responseJSON ? xhr.responseJSON.message : 'Failed to save curriculum topic.';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'Error', text: msg });
                } else {
                    alert(msg);
                }
            },
            complete: function () {
                btn.disabled = false;
                btn.innerHTML = origText;
            }
        });
    });

    // Toggle Active Switch
    tableEl.on('change', '.toggle-active-switch', function () {
        const id = $(this).data('id');
        $.post("{{ url('admin/curriculum') }}/" + id + "/toggle-active", {
            _token: "{{ csrf_token() }}"
        }, function (res) {
            dataTable.draw(false);
        });
    });

    // Delete Topic
    tableEl.on('click', '.delete-topic-btn', function () {
        const id = $(this).data('id');
        const title = $(this).data('title');

        const doDelete = () => {
            $.ajax({
                url: "{{ url('admin/curriculum') }}/" + id,
                method: 'DELETE',
                data: { _token: "{{ csrf_token() }}" },
                success: function (res) {
                    dataTable.draw(false);
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'success', title: 'Deleted', text: res.message, timer: 1800, showConfirmButton: false });
                    }
                }
            });
        };

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Archive Topic?',
                text: `Are you sure you want to remove "${title}" from the curriculum directory?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Yes, Delete Topic'
            }).then((result) => {
                if (result.isConfirmed) doDelete();
            });
        } else if (confirm(`Delete topic "${title}"?`)) {
            doDelete();
        }
    });
});
</script>
@endpush
