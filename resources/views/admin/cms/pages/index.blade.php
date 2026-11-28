@extends('admin.layouts')
@section('title', 'CMS Pages & SEO')
@section('content')

<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        <div class="layout-page">
            <div class="container-fluid flex-grow-1 px-4 py-4">

                <!-- Header Banner -->
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
                    <div>
                        <h4 class="fw-bold text-dark mb-1">
                            <i class="bx bx-book-content text-primary me-1"></i> Content Management — Pages &amp; SEO
                        </h4>
                        <p class="text-muted mb-0 small">
                            Create pages, manage unique sections for each page, and optimize per-page SEO, Open Graph &amp; Schema metadata.
                        </p>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        @can_perm('settings.view')
                            <a href="{{ route('cms.settings.index') }}" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1">
                                <i class="bx bx-cog"></i> Global Settings &amp; SEO
                            </a>
                        @endcan_perm
                        @can_perm('cms.create')
                            <button type="button" id="addPageBtn" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 px-3" data-bs-toggle="modal" data-bs-target="#pageModal">
                                <i class="bx bx-plus"></i> Add New Page
                            </button>
                        @endcan_perm
                    </div>
                </div>

                <!-- KPI Strip -->
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-3">
                        <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                            <div class="card-body p-3">
                                <small class="text-muted text-uppercase fw-bold">Total Pages</small>
                                <h3 class="fw-bold text-dark mb-0 mt-1" id="statTotalPages">{{ $stats['total_pages'] }}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                            <div class="card-body p-3">
                                <small class="text-muted text-uppercase fw-bold">Published Active</small>
                                <h3 class="fw-bold text-success mb-0 mt-1" id="statActivePages">{{ $stats['active_pages'] }}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                            <div class="card-body p-3">
                                <small class="text-muted text-uppercase fw-bold">Total Sections</small>
                                <h3 class="fw-bold text-primary mb-0 mt-1" id="statTotalSections">{{ $stats['total_sections'] }}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                            <div class="card-body p-3">
                                <small class="text-muted text-uppercase fw-bold">Avg. SEO Health</small>
                                <h3 class="fw-bold mb-0 mt-1" style="color: #5f8170;" id="statAvgSeo">{{ $stats['avg_seo'] }}%</h3>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pages DataTable Card -->
                <div class="card shadow-sm border-0" style="border-radius: 14px;">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center bg-light border-bottom py-3 gap-2">
                        <h5 class="card-title mb-0 fw-bold text-dark">Website Pages Directory</h5>
                        <div class="d-flex align-items-center gap-2">
                            <select id="statusFilter" class="form-select form-select-sm" style="width: 150px;">
                                <option value="">All Status</option>
                                <option value="active">Active Only</option>
                                <option value="inactive">Inactive Only</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive p-3">
                        <table class="table table-hover align-middle border-top w-100 mb-0" id="cmsPagesTable">
                            <thead class="table-light">
                                <tr class="text-muted text-uppercase small">
                                    <th style="width: 55px;" class="text-center">#</th>
                                    <th>Page Title &amp; Slug</th>
                                    <th>SEO Readiness</th>
                                    <th>Robots</th>
                                    <th class="text-center">Status</th>
                                    <th>Last Updated</th>
                                    <th class="text-center" style="width: 230px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- Add / Edit Page + SEO Modal -->
<div class="modal fade" id="pageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form id="pageForm" class="no-ajax" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" id="page_id" value="">

                <div class="modal-header border-bottom py-3">
                    <h5 class="modal-title fw-bold" id="pageModalLabel">Create New Page</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4">
                    <!-- Nav Tabs -->
                    <ul class="nav nav-pills mb-4 gap-2" role="tablist">
                        <li class="nav-item">
                            <button type="button" class="nav-link active fw-semibold" data-bs-toggle="pill" data-bs-target="#tabPageGeneral">
                                <i class="bx bx-file me-1"></i> Page Details
                            </button>
                        </li>
                        <li class="nav-item">
                            <button type="button" class="nav-link fw-semibold" data-bs-toggle="pill" data-bs-target="#tabPageSeo">
                                <i class="bx bx-search-alt me-1"></i> SEO, Open Graph &amp; Schema
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content p-0">
                        <!-- TAB 1: General -->
                        <div class="tab-pane fade show active" id="tabPageGeneral">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Page Title <span class="text-danger">*</span></label>
                                    <input type="text" name="title" id="page_title" class="form-control" placeholder="e.g. Home, About Us, Programs" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">URL Slug <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text">/</span>
                                        <input type="text" name="slug" id="page_slug" class="form-control font-monospace" placeholder="e.g. home or about-us" required>
                                    </div>
                                    <small class="text-muted">Unique URL identifier. Core system page slugs are locked.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Template Layout</label>
                                    <select name="template" id="page_template" class="form-select">
                                        <option value="default">Dynamic Section Page (Default)</option>
                                        <option value="home">Home Institutional Landing</option>
                                        <option value="faculty">Faculty &amp; Leadership</option>
                                        <option value="workshop-details">Workshop Details</option>
                                    </select>
                                </div>
                                <div class="col-md-6 d-flex align-items-end">
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="page_is_active" value="1" checked>
                                        <label class="form-check-label fw-semibold" for="page_is_active">Published &amp; Publicly Accessible</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 2: SEO & Social -->
                        <div class="tab-pane fade" id="tabPageSeo">
                            <!-- Live Google SERP Preview -->
                            <div class="p-3 rounded-3 border mb-4" style="background: #f8fafc;">
                                <div class="small text-uppercase fw-bold text-muted mb-2">
                                    <i class="bx bxl-google text-primary"></i> Live Google Search Preview
                                </div>
                                <div style="font-family: Arial, sans-serif;">
                                    <div class="small text-muted" id="serpUrlPreview">{{ url('/') }}</div>
                                    <div style="color: #1a0dab; font-size: 18px; font-weight: 500;" id="serpTitlePreview">Page Meta Title Preview</div>
                                    <div style="color: #4d5156; font-size: 13px; max-width: 680px;" id="serpDescPreview">Your SEO meta description will appear here in Google search results...</div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-8">
                                    <div class="d-flex justify-content-between">
                                        <label class="form-label fw-semibold">Meta Title (SEO Title)</label>
                                        <small id="metaTitleCounter" class="text-muted">0 / 60 chars</small>
                                    </div>
                                    <input type="text" name="meta_title" id="page_meta_title" class="form-control" maxlength="255" placeholder="Ideal length: 50-60 characters">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Search Robots</label>
                                    <select name="robots" id="page_robots" class="form-select">
                                        @foreach($robotsOptions as $val => $label)
                                            <option value="{{ $val }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-12">
                                    <div class="d-flex justify-content-between">
                                        <label class="form-label fw-semibold">Meta Description</label>
                                        <small id="metaDescCounter" class="text-muted">0 / 160 chars</small>
                                    </div>
                                    <textarea name="meta_description" id="page_meta_description" class="form-control" rows="2" maxlength="500" placeholder="Compelling summary for Google search snippets (140-160 characters ideal)"></textarea>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Meta Keywords (Comma Separated)</label>
                                    <input type="text" name="meta_keywords" id="page_meta_keywords" class="form-control" placeholder="e.g. ICRW, creative writing, research workshops">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Canonical URL <small class="text-muted">(Leave blank for auto)</small></label>
                                    <input type="url" name="canonical_url" id="page_canonical_url" class="form-control" placeholder="https://icrw.net/...">
                                </div>

                                <hr class="my-2">

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Open Graph Title (WhatsApp / LinkedIn / FB)</label>
                                    <input type="text" name="og_title" id="page_og_title" class="form-control" placeholder="Defaults to Meta Title if empty">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Schema.org Structured Data Type</label>
                                    <select name="schema_type" id="page_schema_type" class="form-select">
                                        @foreach($schemaTypes as $val => $label)
                                            <option value="{{ $val }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-7">
                                    <label class="form-label fw-semibold">Open Graph Description</label>
                                    <textarea name="og_description" id="page_og_description" class="form-control" rows="2" placeholder="Defaults to Meta Description if empty"></textarea>
                                </div>

                                <div class="col-md-5">
                                    <label class="form-label fw-semibold">Social Share Image (OG Image 1200×630)</label>
                                    <input type="file" name="og_image_file" id="page_og_image_file" class="form-control" accept="image/*">
                                    <div id="ogPreviewWrap" class="mt-2 d-none">
                                        <img id="ogImagePreview" src="" alt="OG Preview" class="rounded border" style="max-height: 75px; object-fit: cover;">
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-semibold">Custom JSON-LD Schema Override <small class="text-muted">(Optional advanced JSON)</small></label>
                                    <textarea name="custom_schema_json" id="page_custom_schema_json" class="form-control font-monospace" rows="3" placeholder='Leave blank to auto-generate rich EducationalOrganization / WebPage schema'></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top py-3">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4" id="savePageBtn">
                        <i class="bx bx-save me-1"></i> Save Page &amp; SEO
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
$(document).ready(function () {
    const baseUrl = "{{ url('/') }}";

    const table = $('#cmsPagesTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('cms.pages.index') }}",
            data: function (d) {
                d.status = $('#statusFilter').val();
            }
        },
        columns: [
            { data: 'sr_no', className: 'text-center', orderable: false, searchable: false },
            { data: 'title_html', orderable: false },
            { data: 'seo_html', orderable: false },
            { data: 'robots', orderable: false },
            { data: 'status', className: 'text-center', orderable: false, searchable: false },
            { data: 'updated_at', orderable: false },
            { data: 'actions', className: 'text-center', orderable: false, searchable: false }
        ],
        pageLength: 10,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        ordering: false
    });

    $('#statusFilter').on('change', function () {
        table.ajax.reload();
    });

    function updateSerpPreview() {
        const title = $('#page_meta_title').val() || $('#page_title').val() || 'Page Meta Title Preview';
        const desc = $('#page_meta_description').val() || 'Your SEO meta description will appear here in Google search results...';
        const slug = $('#page_slug').val();
        const url = slug === 'home' || !slug ? baseUrl : baseUrl + '/' + slug;

        $('#serpTitlePreview').text(title);
        $('#serpDescPreview').text(desc);
        $('#serpUrlPreview').text(url);

        const tLen = ($('#page_meta_title').val() || '').length;
        const dLen = ($('#page_meta_description').val() || '').length;
        $('#metaTitleCounter').text(tLen + ' / 60 chars').toggleClass('text-danger', tLen > 65).toggleClass('text-success', tLen >= 30 && tLen <= 65);
        $('#metaDescCounter').text(dLen + ' / 160 chars').toggleClass('text-danger', dLen > 165).toggleClass('text-success', dLen >= 80 && dLen <= 165);
    }

    $('#page_title').on('input', function () {
        if (!$('#page_id').val() && !$('#page_slug').prop('readonly')) {
            const slug = $(this).val().toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
            $('#page_slug').val(slug);
        }
        updateSerpPreview();
    });

    $('#page_meta_title, #page_meta_description, #page_slug').on('input', updateSerpPreview);

    $('#addPageBtn').on('click', function () {
        $('#pageForm')[0].reset();
        $('#page_id').val('');
        $('#page_slug').prop('readonly', false);
        $('#pageModalLabel').text('Create New CMS Page');
        $('#ogPreviewWrap').addClass('d-none');
        $('#page_is_active').prop('checked', true);
        updateSerpPreview();
    });

    $(document).on('click', '.edit-page-btn', function () {
        const id = $(this).data('id');
        $.get("{{ url('admin/cms/pages') }}/" + id, function (res) {
            if (!res.status) return;
            const p = res.page;
            $('#page_id').val(p.id);
            $('#page_title').val(p.title);
            $('#page_slug').val(p.slug).prop('readonly', !!p.is_system);
            $('#page_template').val(p.template || 'default');
            $('#page_is_active').prop('checked', !!p.is_active);
            $('#page_meta_title').val(p.meta_title || '');
            $('#page_meta_description').val(p.meta_description || '');
            $('#page_meta_keywords').val(p.meta_keywords || '');
            $('#page_canonical_url').val(p.canonical_url || '');
            $('#page_robots').val(p.robots || 'index, follow');
            $('#page_og_title').val(p.og_title || '');
            $('#page_og_description').val(p.og_description || '');
            $('#page_schema_type').val(p.schema_type || 'WebPage');
            $('#page_custom_schema_json').val(p.custom_schema_json || '');
            $('#page_og_image_file').val('');

            if (p.og_image_url) {
                $('#ogImagePreview').attr('src', p.og_image_url);
                $('#ogPreviewWrap').removeClass('d-none');
            } else {
                $('#ogPreviewWrap').addClass('d-none');
            }

            $('#pageModalLabel').text('Edit Page & SEO — ' + p.title);
            updateSerpPreview();
            $('#pageModal').modal('show');
        });
    });

    function syncStats(stats) {
        if (!stats) return;
        $('#statTotalPages').text(stats.total_pages);
        $('#statActivePages').text(stats.active_pages);
        $('#statTotalSections').text(stats.total_sections);
        $('#statAvgSeo').text(stats.avg_seo + '%');
    }

    $('#pageForm').on('submit', function (e) {
        e.preventDefault();
        const id = $('#page_id').val();
        const url = id ? "{{ url('admin/cms/pages') }}/" + id : "{{ route('cms.pages.store') }}";
        const formData = new FormData(this);
        if (!$('#page_is_active').is(':checked')) {
            formData.set('is_active', '0');
        }

        $('#savePageBtn').prop('disabled', true);
        $.ajax({
            url: url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (res) {
                $('#pageModal').modal('hide');
                toastr.success(res.message || 'Page saved successfully.');
                syncStats(res.stats);
                table.ajax.reload(null, false);
            },
            error: function (xhr) {
                const msg = xhr.responseJSON?.message || 'Validation failed. Please check fields.';
                toastr.error(msg);
            },
            complete: function () {
                $('#savePageBtn').prop('disabled', false);
            }
        });
    });

    $(document).on('change', '.toggle-page-status', function () {
        const cb = $(this);
        const id = cb.data('id');
        cb.prop('disabled', true);
        $.ajax({
            url: "{{ url('admin/cms/pages') }}/" + id + "/toggle-status",
            type: 'PATCH',
            data: { _token: "{{ csrf_token() }}" },
            success: function (res) {
                toastr.success(res.message);
                syncStats(res.stats);
                if ($('#statusFilter').val()) {
                    table.ajax.reload(null, false);
                }
            },
            error: function (xhr) {
                cb.prop('checked', !cb.prop('checked'));
                toastr.error(xhr.responseJSON?.message || 'Unable to update status.');
            },
            complete: function () {
                cb.prop('disabled', false);
            }
        });
    });

    $(document).on('click', '.delete-page-btn', function () {
        const id = $(this).data('id');
        const title = $(this).data('title');
        Swal.fire({
            title: 'Delete Page?',
            text: `Are you sure you want to delete "${title}" and all its sections?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, Delete',
            customClass: { confirmButton: 'btn btn-danger', cancelButton: 'btn btn-outline-secondary' },
            buttonsStyling: false
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('admin/cms/pages') }}/" + id + "/delete",
                    type: 'DELETE',
                    data: { _token: "{{ csrf_token() }}" },
                    success: function (res) {
                        toastr.success(res.message);
                        syncStats(res.stats);
                        table.ajax.reload(null, false);
                    },
                    error: function (xhr) {
                        toastr.error(xhr.responseJSON?.message || 'Delete failed.');
                    }
                });
            }
        });
    });
});
</script>
@endpush
