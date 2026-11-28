@extends('admin.layouts')
@section('title', $page->title . ' — Sections')
@section('content')

<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        <div class="layout-page">
            <div class="container-fluid flex-grow-1 px-4 py-4">

                <!-- Breadcrumb & Header -->
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
                    <div>
                        <nav aria-label="breadcrumb" class="mb-1">
                            <ol class="breadcrumb small mb-0">
                                <li class="breadcrumb-item"><a href="{{ route('cms.pages.index') }}">CMS Pages</a></li>
                                <li class="breadcrumb-item active fw-semibold">{{ $page->title }}</li>
                                <li class="breadcrumb-item active">Sections</li>
                            </ol>
                        </nav>
                        <h4 class="fw-bold text-dark mb-1">
                            <i class="bx bx-layer text-primary me-1"></i> {{ $page->title }} — Page Sections
                        </h4>
                        <p class="text-muted small mb-0">
                            Every section has a unique <code>section_key</code> and <code>section_type</code> so you can easily identify, reorder, hide, or edit any content or image.
                        </p>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="{{ route('cms.pages.index') }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
                            <i class="bx bx-arrow-back"></i> Back to Pages
                        </a>
                        <a href="{{ $page->publicUrl() }}" target="_blank" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1">
                            <i class="bx bx-link-external"></i> Preview Live Page
                        </a>
                        @can_perm('cms.create')
                            <a href="{{ route('cms.sections.create', $page->id) }}" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 px-3">
                                <i class="bx bx-plus"></i> Add New Section
                            </a>
                        @endcan_perm
                    </div>
                </div>

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bx bx-check-circle me-1"></i> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <!-- Page Quick Summary Banner -->
                <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px; background: linear-gradient(135deg, #06162e 0%, #092145 70%, #153452 100%); color: #fff;">
                    <div class="card-body p-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 46px; height: 46px; background: rgba(197, 168, 105, 0.2); border: 1px solid rgba(197, 168, 105, 0.4);">
                                <i class="bx bx-layout fs-4" style="color: #c5a869;"></i>
                            </div>
                            <div>
                                <div class="small text-uppercase fw-bold" style="color: #c5a869; letter-spacing: 0.8px;">Active Page Container</div>
                                <div class="fw-bold fs-5 text-white">{{ $page->title }} <span class="badge bg-white text-dark ms-2 font-monospace" style="font-size: 11px;">/{{ $page->slug === 'home' ? '' : $page->slug }}</span></div>
                            </div>
                        </div>
                        <div class="d-flex gap-4 text-center">
                            <div>
                                <div class="fs-4 fw-bold text-white">{{ $sections->count() }}</div>
                                <div class="small" style="color: #cbd5e1;">Sections</div>
                            </div>
                            <div>
                                <div class="fs-4 fw-bold" style="color: #c5a869;">{{ $page->seoScore() }}%</div>
                                <div class="small" style="color: #cbd5e1;">SEO Score</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sections Table -->
                <div class="card border-0 shadow-sm" style="border-radius: 14px;">
                    <div class="card-header bg-light border-bottom d-flex justify-content-between align-items-center py-3">
                        <h5 class="card-title mb-0 fw-bold text-dark">Configured Sections (Ordered Top ➔ Bottom)</h5>
                        <span class="badge bg-label-primary">{{ $sections->count() }} Total</span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="sectionsTable">
                            <thead class="table-light">
                                <tr class="text-muted text-uppercase small">
                                    <th style="width: 90px;" class="text-center">Order</th>
                                    <th style="width: 72px;">Media</th>
                                    <th>Section Name &amp; Unique Key</th>
                                    <th>Section Type</th>
                                    <th>Headline / Content Preview</th>
                                    <th class="text-center">Visible</th>
                                    <th class="text-center" style="width: 140px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="sectionsListBody">
                                @forelse($sections as $section)
                                    @php
                                        $meta = $section->typeMeta();
                                        $imgUrl = $section->imageUrl();
                                    @endphp
                                    <tr data-id="{{ $section->id }}">
                                        <td class="text-center">
                                            <div class="d-inline-flex align-items-center gap-1">
                                                <span class="badge bg-light text-dark border fw-bold px-2">{{ $section->sort_order }}</span>
                                                @can_perm('cms.edit')
                                                    <div class="btn-group-vertical btn-group-sm">
                                                        <button type="button" class="btn btn-link p-0 text-muted move-up-btn" title="Move Up" style="line-height: 1;"><i class="bx bx-chevron-up"></i></button>
                                                        <button type="button" class="btn btn-link p-0 text-muted move-down-btn" title="Move Down" style="line-height: 1;"><i class="bx bx-chevron-down"></i></button>
                                                    </div>
                                                @endcan_perm
                                            </div>
                                        </td>
                                        <td>
                                            @if($imgUrl)
                                                <img src="{{ $imgUrl }}" alt="{{ $section->image_alt ?? $section->name }}" class="rounded border" style="width: 54px; height: 42px; object-fit: cover;">
                                            @else
                                                <div class="rounded border d-flex align-items-center justify-content-center bg-light text-muted" style="width: 54px; height: 42px;">
                                                    <i class="bx {{ $meta['icon'] }} fs-5"></i>
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark">{{ $section->name }}</div>
                                            <span class="badge bg-light text-primary border font-monospace mt-1" style="font-size: 11px;">
                                                key: {{ $section->section_key }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-{{ $meta['color'] }} d-inline-flex align-items-center gap-1 px-2 py-1">
                                                <i class="bx {{ $meta['icon'] }}"></i> {{ $meta['label'] }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="text-dark fw-medium text-truncate" style="max-width: 280px;">
                                                {{ $section->title ?: ($section->subtitle ?: '—') }}
                                            </div>
                                            @if($imgUrl)
                                                @if(!empty($section->image_alt))
                                                    <small class="text-success"><i class="bx bx-check-shield"></i> Alt SEO OK</small>
                                                @else
                                                    <small class="text-warning"><i class="bx bx-error-circle"></i> Missing Image Alt</small>
                                                @endif
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @can_perm('cms.edit')
                                                <div class="form-check form-switch d-inline-block">
                                                    <input class="form-check-input toggle-section-status" type="checkbox"
                                                        data-id="{{ $section->id }}" {{ $section->is_active ? 'checked' : '' }}>
                                                </div>
                                            @else
                                                <span class="badge {{ $section->is_active ? 'bg-success' : 'bg-danger' }}">
                                                    {{ $section->is_active ? 'Visible' : 'Hidden' }}
                                                </span>
                                            @endcan_perm
                                        </td>
                                        <td class="text-center">
                                            <div class="table-actions">
                                                @can_perm('cms.edit')
                                                    <a href="{{ route('cms.sections.edit', [$page->id, $section->id]) }}"
                                                       class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1 px-2 py-1" title="Edit Section">
                                                        <i class="bx bx-edit-alt"></i> Edit
                                                    </a>
                                                @endcan_perm
                                                @can_perm('cms.delete')
                                                    <button type="button" class="action-btn action-btn-delete delete-section-btn"
                                                        data-id="{{ $section->id }}" data-name="{{ $section->name }}" title="Delete Section">
                                                        <i class="bx bx-trash"></i>
                                                    </button>
                                                @endcan_perm
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <i class="bx bx-layer fs-1 d-block mb-2 opacity-50"></i>
                                            No sections created yet for <strong>{{ $page->title }}</strong>.
                                            <div class="mt-3">
                                                <a href="{{ route('cms.sections.create', $page->id) }}" class="btn btn-primary btn-sm">
                                                    <i class="bx bx-plus"></i> Create First Section
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
$(document).ready(function () {
    const pageId = {{ $page->id }};

    // Toggle Section Visibility
    $(document).on('change', '.toggle-section-status', function () {
        const cb = $(this);
        const id = cb.data('id');
        $.ajax({
            url: `{{ url('admin/cms/pages') }}/${pageId}/sections/${id}/toggle-status`,
            type: 'PATCH',
            data: { _token: "{{ csrf_token() }}" },
            success: function (res) {
                toastr.success(res.message);
            },
            error: function () {
                cb.prop('checked', !cb.prop('checked'));
                toastr.error('Failed to update section visibility.');
            }
        });
    });

    // Save Reorder
    function saveOrder() {
        const order = [];
        $('#sectionsListBody tr[data-id]').each(function (idx) {
            order.push($(this).data('id'));
            $(this).find('.badge.bg-light').first().text(idx + 1);
        });

        $.post(`{{ url('admin/cms/pages') }}/${pageId}/sections/reorder`, {
            _token: "{{ csrf_token() }}",
            order: order
        }, function (res) {
            toastr.success(res.message);
        });
    }

    $(document).on('click', '.move-up-btn', function () {
        const row = $(this).closest('tr');
        const prev = row.prev('tr');
        if (prev.length) {
            row.insertBefore(prev);
            saveOrder();
        }
    });

    $(document).on('click', '.move-down-btn', function () {
        const row = $(this).closest('tr');
        const next = row.next('tr');
        if (next.length) {
            row.insertAfter(next);
            saveOrder();
        }
    });

    // Delete Section
    $(document).on('click', '.delete-section-btn', function () {
        const id = $(this).data('id');
        const name = $(this).data('name');
        Swal.fire({
            title: 'Delete Section?',
            text: `Are you sure you want to delete "${name}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, Delete',
            customClass: { confirmButton: 'btn btn-danger', cancelButton: 'btn btn-outline-secondary' },
            buttonsStyling: false
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `{{ url('admin/cms/pages') }}/${pageId}/sections/${id}/delete`,
                    type: 'DELETE',
                    data: { _token: "{{ csrf_token() }}" },
                    success: function (res) {
                        toastr.success(res.message);
                        location.reload();
                    },
                    error: function () {
                        toastr.error('Failed to delete section.');
                    }
                });
            }
        });
    });
});
</script>
@endpush
