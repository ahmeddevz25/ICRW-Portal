@extends('admin.layouts')
@section('title', 'Roles Management')
@section('content')

    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <div class="layout-page">
                <div class="card mt-4 shadow-sm rounded" style="margin: 24px;">
                    <div class="card-header d-flex justify-content-between align-items-center bg-light border-bottom">
                        <h5 class="card-title mb-0 text-md-start text-center fw-bold text-dark">Roles Management</h5>
                        @can_perm('roles.create')
                            <button class="btn btn-primary d-flex align-items-center gap-2" data-bs-toggle="modal"
                                data-bs-target="#addRoleModal" onclick="resetRoleForm()">
                                <i class="bx bx-plus icon-sm"></i>
                                <span class="d-none d-sm-inline-block">Add Role</span>
                            </button>
                        @endcan_perm
                    </div>

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible mx-3 mt-3 mb-0" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible mx-3 mt-3 mb-0" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <!-- Roles Table (Server-Side AJAX) -->
                    <div class="table-responsive p-3">
                        <table class="table table-hover align-middle table-striped border-top w-100 mb-0" id="rolesTable">
                            <thead class="table-light">
                                <tr class="text-muted text-uppercase small">
                                    <th style="width: 50px;" class="text-center">Sr. No</th>
                                    <th>Role Name</th>
                                    <th>Permissions</th>
                                    <th class="text-center" style="width: 120px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                {{-- Dynamically populated via DataTables Server-Side AJAX --}}
                            </tbody>
                        </table>
                    </div>

                    <!-- Add / Edit Role Modal -->
                    <div class="modal fade" id="addRoleModal" tabindex="-1" aria-labelledby="addRoleModalLabel"
                        aria-hidden="true">
                        <div class="modal-dialog modal-lg modal-dialog-centered">
                            <div class="modal-content">
                                <form id="roleForm" action="{{ route('roles.store') }}" method="POST">
                                    @csrf
                                    <div class="modal-header border-bottom py-3">
                                        <h5 class="modal-title fw-bold" id="addRoleModalLabel">Add New Role</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>

                                    <div class="modal-body">
                                        {{-- Role Name --}}
                                        <div class="mb-3">
                                            <label class="form-label">Role Name</label>
                                            <input type="text" name="name" id="roleNameInput" class="form-control" required>
                                        </div>

                                        {{-- Permissions --}}
                                        <div class="mb-3">
                                            <label class="form-label">Assign Permissions</label>

                                            <!-- Select All Permissions -->
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="checkbox" id="select_all_permissions">
                                                <label class="form-check-label fw-bold" for="select_all_permissions">
                                                    Select All Permissions
                                                </label>
                                            </div>

                                            <!-- Permissions Group -->
                                            <div class="row">
                                                @foreach ($groupedPermissions as $group => $perms)
                                                    @php
                                                        $groupKey = Str::slug($group, '_');
                                                        $groupLabel = Str::headline($group);
                                                        $actions = $perms;
                                                        $childIds = $actions
                                                            ->pluck('id')
                                                            ->map(fn($id) => "perm_$id")
                                                            ->implode(',');
                                                        $actionsChecked = $actions
                                                            ->filter(
                                                                fn($p) => in_array($p->id, old('permissions', [])) || in_array($p->name, old('permissions', [])),
                                                            )
                                                            ->count();
                                                        $parentChecked =
                                                            $actions->count() > 0 &&
                                                            $actionsChecked === $actions->count();
                                                    @endphp

                                                    <div class="col-12 mb-2">
                                                        <div class="border rounded p-3">
                                                            <div class="row align-items-center">
                                                                {{-- Parent Permission Group --}}
                                                                <div class="col-md-3 col-sm-4">
                                                                    <div class="form-check">
                                                                        <input type="checkbox"
                                                                            class="form-check-input group-parent"
                                                                            id="group_{{ $groupKey }}"
                                                                            data-group="{{ $groupKey }}"
                                                                            data-children="{{ $childIds }}"
                                                                            name="module_groups[]" value="{{ $group }}"
                                                                            @checked($parentChecked)>
                                                                        <label class="form-check-label fw-bold text-dark text-uppercase small"
                                                                            for="group_{{ $groupKey }}">
                                                                            <i class="bx bx-folder me-1 text-primary"></i>{{ $groupLabel }}
                                                                        </label>
                                                                    </div>
                                                                </div>

                                                                {{-- Children Permissions --}}
                                                                <div class="col-md-9 col-sm-8">
                                                                    <div class="d-flex flex-wrap gap-3">
                                                                        @foreach ($actions as $permission)
                                                                            <div class="form-check">
                                                                                <input type="checkbox" name="permissions[]"
                                                                                    value="{{ $permission->id }}"
                                                                                    class="form-check-input permission-checkbox"
                                                                                    id="perm_{{ $permission->id }}"
                                                                                    data-id="{{ $permission->id }}"
                                                                                    data-name="{{ $permission->name }}"
                                                                                    data-group="{{ $groupKey }}"
                                                                                    @checked(in_array($permission->id, old('permissions', [])) || in_array($permission->name, old('permissions', [])))>
                                                                                <label class="form-check-label small"
                                                                                    for="perm_{{ $permission->id }}" title="{{ $permission->slug }}">
                                                                                    {{ $permission->name }}
                                                                                </label>
                                                                            </div>
                                                                        @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>

                                    <div class="modal-footer border-top py-3">
                                        <button type="button" class="btn btn-outline-secondary px-4"
                                            data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" id="submitBtn" class="btn btn-primary px-4">Create Role</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- View Role Permissions Modal -->
                    <div class="modal fade" id="viewRolePermissionsModal" tabindex="-1" aria-labelledby="viewRolePermissionsModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                            <div class="modal-content">
                                <div class="modal-header border-bottom py-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="avatar bg-label-primary rounded p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                            <i class="bx bx-shield-quarter text-primary fs-4"></i>
                                        </div>
                                        <div>
                                            <h5 class="modal-title fw-bold text-dark mb-0" id="viewRolePermissionsModalLabel">
                                                Role: <span id="viewModalRoleName" class="text-primary"></span>
                                            </h5>
                                            <small class="text-muted">Assigned module permissions</small>
                                        </div>
                                        <span id="viewModalPermissionCount" class="badge bg-label-success text-dark fw-bold ms-2 px-2.5 py-1"></span>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>

                                <div class="modal-body p-4">
                                    <div class="mb-3">
                                        <div class="input-group">
                                            <span class="input-group-text bg-light text-dark border-end-0">
                                                <i class="bx bx-search"></i>
                                            </span>
                                            <input type="text" id="permissionSearchInput" class="form-control border-start-0 ps-0 text-dark" placeholder="Filter permissions (e.g. food, purchase, store, user)...">
                                        </div>
                                    </div>

                                    <div id="viewPermissionsContainer" style="min-height: 120px;">
                                        <!-- Dynamically loaded via JS -->
                                    </div>
                                </div>

                                <div class="modal-footer border-top py-3">
                                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Close</button>
                                </div>
                            </div>
                        </div>
                    </div>





                </div>
            </div>
        </div>
    </div>

    </div>
    </div>
    <div class="layout-overlay layout-menu-toggle"></div>
@push('scripts')
    <script>
        $(document).ready(function() {
            // Roles DataTable (Server-Side AJAX)
            const dataTable = $('#rolesTable').DataTable({
                processing: true,
                serverSide: true,
                searchDelay: 300,
                ordering: false,
                autoWidth: false,
                pageLength: 10,
                ajax: {
                    url: window.location.href,
                    type: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    error: function(xhr, error, code) {
                        console.error('Roles DataTable Error:', error, xhr.responseText);
                    }
                },
                dom: 'lfrtip',
                columns: [
                    { data: 'index', name: 'index', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'name', name: 'name' },
                    { data: 'permissions', name: 'permissions' },
                    { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-center' }
                ],
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search roles...",
                    lengthMenu: "Show _MENU_ entries",
                    processing: '<div class="d-flex justify-content-center align-items-center py-2 text-primary"><div class="spinner-border spinner-border-sm me-2" role="status"></div> Loading roles...</div>',
                    emptyTable: '<div class="text-center text-muted py-4"><i class="bx bx-shield fs-2 d-block mb-1"></i> No roles found</div>',
                    zeroRecords: '<div class="text-center text-muted py-4"><i class="bx bx-search-alt fs-2 d-block mb-1"></i> No matching roles found</div>',
                    info: "Showing _START_ to _END_ of _TOTAL_ roles",
                    infoEmpty: "Showing 0 to 0 of 0 roles",
                    infoFiltered: "(filtered from _MAX_ total roles)"
                }
            });
            const selectAll = document.getElementById('select_all_permissions');
            const childChecks = Array.from(document.querySelectorAll('.permission-checkbox')); // sirf children
            const groupParents = Array.from(document.querySelectorAll('.group-parent')); // base/parent

            function updateSelectAll() {
                const total = childChecks.length;
                const checked = childChecks.filter(c => c.checked).length;
                selectAll.checked = (total > 0 && checked === total);
                selectAll.indeterminate = (checked > 0 && checked < total);
            }

            function updateGroupParent(groupKey) {
                const kids = childChecks.filter(c => c.dataset.group === groupKey);
                const parent = document.querySelector(`.group-parent[data-group="${groupKey}"]`);
                if (!parent) return;

                const total = kids.length;
                const checked = kids.filter(c => c.checked).length;

                if (checked === total && total > 0) {
                    parent.checked = true;
                    parent.indeterminate = false;
                } else if (checked > 0) {
                    parent.checked = false;
                    parent.indeterminate = true;
                } else {
                    parent.checked = false;
                    parent.indeterminate = false;
                }
            }

            // Select All
            selectAll.addEventListener('change', () => {
                childChecks.forEach(cb => cb.checked = selectAll.checked);
                groupParents.forEach(p => {
                    p.checked = selectAll.checked;
                    p.indeterminate = false;
                });
            });

            // Parent → children
            groupParents.forEach(parent => {
                parent.addEventListener('change', () => {
                    const ids = (parent.dataset.children || '').split(',').filter(Boolean);
                    ids.forEach(id => {
                        const cb = document.getElementById(id);
                        if (cb) cb.checked = parent.checked;
                    });
                    parent.indeterminate = false;
                    updateSelectAll();
                });
            });

            // Child → parent & global
            childChecks.forEach(cb => {
                cb.addEventListener('change', () => {
                    updateGroupParent(cb.dataset.group);
                    updateSelectAll();
                });
            });
            // Add new logic for modal Add and Edit actions
            const roleForm = document.getElementById('roleForm');
            const modalTitle = document.getElementById('addRoleModalLabel');
            const submitBtn = document.getElementById('submitBtn');
            const roleNameInput = document.getElementById('roleNameInput');
            const storeRoute = "{{ route('roles.store') }}";
            const updateRouteBase = "{{ url('roles') }}";

            window.resetRoleForm = function() {
                roleForm.action = storeRoute;
                modalTitle.textContent = 'Add New Role';
                submitBtn.textContent = 'Create Role';
                roleNameInput.value = '';
                
                // uncheck all permissions
                childChecks.forEach(cb => cb.checked = false);
                groupParents.forEach(p => {
                    p.checked = false;
                    p.indeterminate = false;
                });
                selectAll.checked = false;
                selectAll.indeterminate = false;
            };

            // Delegated Edit Role Modal Handler
            $(document).on('click', '.edit-role-btn', function() {
                const id = $(this).data('id');
                const name = $(this).data('name');
                let perms = [];
                try {
                    perms = typeof $(this).data('permissions') === 'string' ? JSON.parse($(this).data('permissions')) : $(this).data('permissions');
                } catch(e) {
                    perms = [];
                }

                // Update form action for editing
                roleForm.action = `${updateRouteBase}/${id}/update`;
                modalTitle.textContent = 'Edit Role';
                submitBtn.textContent = 'Update Role';
                roleNameInput.value = name;

                // Uncheck all first
                childChecks.forEach(cb => cb.checked = false);
                groupParents.forEach(p => {
                    p.checked = false;
                    p.indeterminate = false;
                });

                // Check assigned permissions
                perms.forEach(pVal => {
                    const cb = document.querySelector(`.permission-checkbox[value="${pVal}"]`) || document.querySelector(`.permission-checkbox[data-name="${pVal}"]`);
                    if(cb) cb.checked = true;
                });

                // Trigger update to fix parents and select all checkboxes
                groupParents.forEach(p => updateGroupParent(p.dataset.group));
                updateSelectAll();
            });

            // AJAX Form Submit for Create & Edit Role
            $('#roleForm').on('submit', function(e) {
                e.preventDefault();
                const $form = $(this);
                const $btn = $('#submitBtn');
                const originalText = $btn.text();

                $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Saving...');

                $.ajax({
                    url: $form.attr('action'),
                    type: 'POST',
                    data: $form.serialize(),
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    success: function(res) {
                        $('#addRoleModal').modal('hide');
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: res.message || 'Role saved successfully.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                        dataTable.ajax.reload(null, false);
                    },
                    error: function(xhr) {
                        let msg = 'Failed to save role.';
                        if (xhr.responseJSON?.message) {
                            msg = xhr.responseJSON.message;
                        } else if (xhr.responseJSON?.errors) {
                            msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            html: msg
                        });
                    },
                    complete: function() {
                        $btn.prop('disabled', false).text(originalText);
                    }
                });
            });

            // View Role Permissions Modal event delegation (works with DataTables pagination)
            document.addEventListener('click', function(e) {
                const btn = e.target.closest('.view-permissions-modal-btn');
                if (!btn) return;
                btn.blur();

                const roleName = btn.dataset.role || '';
                let permissions = [];
                try {
                    permissions = JSON.parse(btn.dataset.permissions || '[]');
                } catch(err) {
                    permissions = [];
                }

                document.getElementById('viewModalRoleName').textContent = roleName;
                document.getElementById('viewModalPermissionCount').textContent = permissions.length + ' Total';

                const container = document.getElementById('viewPermissionsContainer');
                const searchInput = document.getElementById('permissionSearchInput');
                searchInput.value = '';

                function renderBadges(filterText = '') {
                    container.innerHTML = '';
                    const query = filterText.toLowerCase().trim();
                    const filtered = permissions.filter(p => p.toLowerCase().includes(query));

                    if (filtered.length === 0) {
                        container.innerHTML = `
                            <div class="text-center py-4">
                                <i class="bx bx-info-circle fs-2 text-muted d-block mb-1"></i>
                                <span class="text-dark fw-semibold">No matching permissions found.</span>
                            </div>
                        `;
                        return;
                    }

                    const badgesHtml = filtered.map(p => `
                        <span class="badge bg-label-primary text-dark border px-3 py-2 fw-bold text-uppercase d-inline-flex align-items-center" style="font-size: 12px; letter-spacing: 0.3px; border-radius: 6px;">
                            <i class="bx bx-check text-success me-1 fs-6"></i>${p}
                        </span>
                    `).join('');

                    container.innerHTML = `<div class="d-flex flex-wrap gap-2">${badgesHtml}</div>`;
                }

                renderBadges();

                searchInput.oninput = function() {
                    renderBadges(this.value);
                };
            });

            $('#viewRolePermissionsModal').on('hidden.bs.modal', function () {
                if (document.activeElement) {
                    document.activeElement.blur();
                }
            });

            // Delegated AJAX Delete Role
            $(document).on('click', '.delete-role-ajax-btn', function(e) {
                e.preventDefault();
                const url = $(this).data('url');
                const name = $(this).data('name') || 'this role';

                Swal.fire({
                    title: 'Delete Role?',
                    text: `Are you sure you want to delete role "${name}"? You won't be able to revert this!`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: url,
                            type: 'POST',
                            data: {
                                _token: $('meta[name="csrf-token"]').attr('content'),
                                _method: 'DELETE'
                            },
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            },
                            success: function(res) {
                                Swal.fire('Deleted!', res.message || 'Role has been deleted.', 'success');
                                dataTable.ajax.reload(null, false);
                            },
                            error: function(xhr) {
                                Swal.fire('Error!', xhr.responseJSON?.message || 'Failed to delete role.', 'error');
                            }
                        });
                    }
                });
            });

        });
    </script>
@endpush
@endsection
