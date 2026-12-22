@extends('admin.layouts')
@section('title', 'Student Registrations & Payment Audit Desk')

@section('content')
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        <div class="layout-page">
            <div class="container-xxl flex-grow-1 container-p-y" style="padding-top: 1.5rem;">

                {{-- Page Header --}}
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                    <div>
                        <h4 class="fw-bold mb-1 text-dark d-flex align-items-center gap-2">
                            <i class="bx bx-receipt text-primary fs-3"></i>
                            Student Registrations &amp; Payment Audit Desk
                        </h4>
                        <p class="text-muted small mb-0">Track attendee enrollments, verify bank/easypaisa payment slips, and activate live Zoom links for students.</p>
                    </div>
                    <div class="d-flex gap-2">
                        @can_perm('registrations.export')
                            <a href="{{ route('registrations.export') }}" id="exportCsvBtn" class="btn btn-outline-success d-flex align-items-center gap-1.5">
                                <i class="bx bx-download"></i>
                                <span>Export Attendees CSV</span>
                            </a>
                        @endcan_perm
                    </div>
                </div>

                {{-- Clarifying Notice Banner --}}
                <div class="alert alert-success border-0 shadow-sm rounded-3 mb-4 d-flex align-items-center gap-3" style="background: #f0fdf4; border-left: 4px solid #16a34a !important;">
                    <i class="bx bx-check-shield fs-3 text-success"></i>
                    <div>
                        <strong class="d-block text-dark mb-0.5" style="font-size: 13.5px;">Enrollment Desk &amp; Fee Verification:</strong>
                        <span class="small text-muted">Review student payment receipts and bank transaction proofs. Verifying enrollment immediately unlocks meeting credentials and passes on the student portal.</span>
                    </div>
                </div>

                {{-- KPI Summary Cards --}}
                <div class="row g-3 mb-4">
                    <div class="col-sm-6 col-xl-3">
                        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                            <div class="card-body d-flex align-items-center justify-content-between p-3">
                                <div>
                                    <span class="text-muted small fw-semibold text-uppercase">Total Applications</span>
                                    <h3 class="mb-0 fw-bold text-dark mt-1" id="kpiTotalApps">{{ $kpis['total'] }}</h3>
                                </div>
                                <div class="avatar avatar-md bg-label-primary rounded-3 p-2 d-flex align-items-center justify-content-center">
                                    <i class="bx bx-user-pin fs-3"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                            <div class="card-body d-flex align-items-center justify-content-between p-3">
                                <div>
                                    <span class="text-muted small fw-semibold text-uppercase">Pending Verification</span>
                                    <h3 class="mb-0 fw-bold text-warning mt-1" id="kpiPendingApps">{{ $kpis['pending'] }}</h3>
                                </div>
                                <div class="avatar avatar-md bg-label-warning rounded-3 p-2 d-flex align-items-center justify-content-center">
                                    <i class="bx bx-time-five fs-3"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                            <div class="card-body d-flex align-items-center justify-content-between p-3">
                                <div>
                                    <span class="text-muted small fw-semibold text-uppercase">Verified Students</span>
                                    <h3 class="mb-0 fw-bold text-success mt-1" id="kpiVerifiedApps">{{ $kpis['verified'] }}</h3>
                                </div>
                                <div class="avatar avatar-md bg-label-success rounded-3 p-2 d-flex align-items-center justify-content-center">
                                    <i class="bx bx-badge-check fs-3"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                            <div class="card-body d-flex align-items-center justify-content-between p-3">
                                <div>
                                    <span class="text-muted small fw-semibold text-uppercase">Gross Verified Collection</span>
                                    <h3 class="mb-0 fw-bold text-info mt-1" id="kpiTotalRevenue">PKR {{ number_format($kpis['revenue'], 0) }}</h3>
                                </div>
                                <div class="avatar avatar-md bg-label-info rounded-3 p-2 d-flex align-items-center justify-content-center">
                                    <i class="bx bx-wallet fs-3"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Registrations Table Card --}}
                <div class="card border-0 shadow-sm" style="border-radius: 14px;">
                    <div class="card-header bg-white border-bottom py-3">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-5">
                                <h5 class="mb-0 fw-bold text-dark">Enrollment &amp; Payment Roster</h5>
                                <small class="text-muted">Review payment transaction IDs, slips, and approve seats</small>
                            </div>
                            <div class="col-md-7 d-flex justify-content-md-end gap-2">
                                <select id="filterWorkshop" class="form-select form-select-sm" style="max-width: 280px;">
                                    <option value="">All Masterclasses</option>
                                    @foreach($workshops as $ws)
                                        <option value="{{ $ws->id }}">{{ $ws->title }} ({{ $ws->code }})</option>
                                    @endforeach
                                </select>
                                <select id="filterPaymentStatus" class="form-select form-select-sm" style="max-width: 160px;">
                                    <option value="" selected>All Statuses</option>
                                    <option value="pending">Pending Review</option>
                                    <option value="verified">Verified / Paid</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive p-3">
                        <table class="table table-hover align-middle table-striped border-top w-100 mb-0" id="registrationsTable">
                            <thead class="table-light">
                                <tr class="text-muted text-uppercase small">
                                    <th style="width: 45px;" class="text-center">#</th>
                                    <th>Reg Code &amp; Date</th>
                                    <th>Student Details</th>
                                    <th>Masterclass &amp; Author</th>
                                    <th>Payment Info</th>
                                    <th class="text-center" style="width: 100px;">Status</th>
                                    <th class="text-center" style="width: 130px;">Actions</th>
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

{{-- View Details & Verification Modal --}}
<div class="modal fade" id="regDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header border-bottom py-3 bg-light">
                <div class="d-flex align-items-center gap-2">
                    <div class="avatar avatar-sm bg-label-primary rounded p-2 d-flex align-items-center justify-content-center">
                        <i class="bx bx-receipt fs-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0">Enrollment &amp; Payment Audit</h5>
                        <small class="text-muted" id="modalRegCode">ICRW Registration Details</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <div class="row g-3">
                    {{-- Student Information --}}
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded border h-100">
                            <h6 class="fw-bold text-dark mb-2 border-bottom pb-1">
                                <i class="bx bx-user me-1 text-primary"></i> Participant Information
                            </h6>
                            <div class="small mb-1"><strong>Name:</strong> <span id="dtlStudentName">-</span></div>
                            <div class="small mb-1"><strong>Email:</strong> <span id="dtlStudentEmail">-</span></div>
                            <div class="small mb-1"><strong>WhatsApp:</strong> <span id="dtlStudentPhone">-</span></div>
                            <div class="small mb-1"><strong>Education:</strong> <span id="dtlStudentEducation">-</span></div>
                            <div class="small mb-0"><strong>Registered On:</strong> <span id="dtlRegisteredAt">-</span></div>
                        </div>
                    </div>

                    {{-- Workshop Information --}}
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded border h-100">
                            <h6 class="fw-bold text-dark mb-2 border-bottom pb-1">
                                <i class="bx bx-book-open me-1 text-primary"></i> Masterclass Details
                            </h6>
                            <div class="small mb-1"><strong>Title:</strong> <span id="dtlWorkshopTitle" class="fw-bold text-primary">-</span></div>
                            <div class="small mb-1"><strong>Stream:</strong> <span id="dtlWorkshopStream">-</span></div>
                            <div class="small mb-1"><strong>Author / Creator:</strong> <span id="dtlWorkshopAuthor" class="fw-semibold text-dark">-</span></div>
                            <div class="small mb-1"><strong>Schedule:</strong> <span id="dtlWorkshopSchedule">-</span></div>
                            <div class="small mb-0"><strong>Format:</strong> <span id="dtlWorkshopVenue">-</span></div>
                        </div>
                    </div>

                    {{-- Payment Audit --}}
                    <div class="col-12">
                        <div class="p-3 rounded border" style="background: #f8fafc;">
                            <h6 class="fw-bold text-dark mb-2 border-bottom pb-1">
                                <i class="bx bx-wallet me-1 text-success"></i> Payment Transaction &amp; Proof
                            </h6>
                            <div class="row g-2">
                                <div class="col-md-4 small">
                                    <strong>Fee Amount:</strong> <span id="dtlAmount" class="fw-bold fs-6 text-dark">PKR 0</span>
                                </div>
                                <div class="col-md-4 small">
                                    <strong>Payment Mode:</strong> <span id="dtlMethod" class="badge bg-label-info">-</span>
                                </div>
                                <div class="col-md-4 small">
                                    <strong>Transaction ID (TID):</strong> <span id="dtlTid" class="font-monospace fw-bold text-dark">-</span>
                                </div>
                                <div class="col-12 mt-2">
                                    <strong>Payment Status:</strong> <span id="dtlStatusBadge">-</span>
                                    <span id="dtlVerifiedInfo" class="text-muted small ms-2"></span>
                                </div>
                            </div>

                            {{-- Payment Proof Receipt Image Preview --}}
                            <div id="proofContainer" class="mt-3 text-center d-none">
                                <span class="d-block small text-muted mb-1 fw-semibold">Uploaded Payment Slip / Receipt:</span>
                                <a id="proofLink" href="#" target="_blank" class="d-inline-block border p-1 bg-white rounded shadow-sm">
                                    <img id="proofImg" src="" alt="Payment Proof" style="max-height: 220px; max-width: 100%; object-fit: contain;">
                                </a>
                                <small class="d-block text-muted mt-1">Click image to inspect full size in new tab</small>
                            </div>
                        </div>
                    </div>

                    {{-- Admin Notes --}}
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Internal Audit Notes</label>
                        <textarea id="dtlAdminNotes" class="form-control form-control-sm" rows="2" placeholder="Audit remarks or notes about this student's payment..."></textarea>
                    </div>
                </div>
            </div>

            <div class="modal-footer border-top py-3 bg-light d-flex justify-content-between">
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-danger btn-sm" id="modalRejectBtn">
                        <i class="bx bx-x me-1"></i> Reject Payment
                    </button>
                    <button type="button" class="btn btn-success btn-sm fw-bold" id="modalVerifyBtn">
                        <i class="bx bx-check-circle me-1"></i> Verify &amp; Confirm Seat
                    </button>
                </div>
                <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    let currentRegId = null;

    const dataTable = $('#registrationsTable').DataTable({
        processing: true,
        serverSide: true,
        searchDelay: 350,
        ordering: false,
        autoWidth: false,
        pageLength: 10,
        ajax: {
            url: "{{ route('registrations.index') }}",
            type: 'GET',
            data: function(d) {
                d.workshop_id = $('#filterWorkshop').val();
                d.payment_status = $('#filterPaymentStatus').val();
            },
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        },
        dom: 'lfrtip',
        columns: [
            { data: 'index', name: 'index', className: 'text-center' },
            { data: 'code', name: 'code' },
            { data: 'student', name: 'student' },
            { data: 'workshop', name: 'workshop' },
            { data: 'payment', name: 'payment' },
            { data: 'status', name: 'status', className: 'text-center' },
            { data: 'actions', name: 'actions', className: 'text-center' }
        ],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search student, email, TID, code...",
            lengthMenu: "Show _MENU_ entries"
        }
    });

    // Filters
    $('#filterWorkshop, #filterPaymentStatus').on('change', function() {
        dataTable.ajax.reload();
        // Update export URL with active filter
        const wsId = $('#filterWorkshop').val();
        $('#exportCsvBtn').attr('href', "{{ route('registrations.export') }}" + (wsId ? '?workshop_id=' + wsId : ''));
    });

    // Open Details Modal
    $(document).on('click', '.view-details-btn', function() {
        const id = $(this).data('id');
        openDetailsModal(id);
    });

    function openDetailsModal(id) {
        currentRegId = id;
        $.ajax({
            url: "{{ url('admin/registrations') }}/" + id,
            type: 'GET',
            headers: { 'Accept': 'application/json' },
            success: function(reg) {
                $('#modalRegCode').text('Registration ID: ' + reg.registration_code);
                $('#dtlStudentName').text(reg.student_name);
                $('#dtlStudentEmail').text(reg.student_email);
                $('#dtlStudentPhone').text(reg.student_phone);
                $('#dtlStudentEducation').text(reg.student_education || 'Not Provided');
                $('#dtlRegisteredAt').text(new Date(reg.created_at).toLocaleString());

                $('#dtlWorkshopTitle').text(reg.workshop ? reg.workshop.title : 'Deleted Workshop');
                $('#dtlWorkshopStream').text(reg.workshop && reg.workshop.category ? reg.workshop.category.name : '-');
                $('#dtlWorkshopAuthor').text(reg.workshop && reg.workshop.creator ? reg.workshop.creator.name : 'System Admin');
                $('#dtlWorkshopSchedule').text(reg.workshop ? reg.workshop.schedule_time : '-');
                $('#dtlWorkshopVenue').text(reg.workshop ? reg.workshop.venue_or_link : '-');

                $('#dtlAmount').text('PKR ' + Number(reg.payment_amount).toLocaleString());
                $('#dtlMethod').text(reg.payment_method.toUpperCase());
                $('#dtlTid').text(reg.transaction_id || 'None Provided');
                $('#dtlAdminNotes').val(reg.admin_notes || '');

                // Status Badge
                let badgeClass = reg.payment_status === 'verified' ? 'bg-label-success' : (reg.payment_status === 'rejected' ? 'bg-label-danger' : 'bg-label-warning');
                $('#dtlStatusBadge').html('<span class="badge ' + badgeClass + ' text-uppercase">' + reg.payment_status + '</span>');

                if (reg.verified_at && reg.verifier) {
                    $('#dtlVerifiedInfo').text('Verified by ' + reg.verifier.name + ' on ' + new Date(reg.verified_at).toLocaleDateString());
                } else {
                    $('#dtlVerifiedInfo').text('');
                }

                // Payment Proof
                if (reg.payment_proof) {
                    const proofUrl = "{{ asset('') }}" + reg.payment_proof;
                    $('#proofImg').attr('src', proofUrl);
                    $('#proofLink').attr('href', proofUrl);
                    $('#proofContainer').removeClass('d-none');
                } else {
                    $('#proofContainer').addClass('d-none');
                }

                // Toggle action buttons based on status
                if (reg.payment_status === 'verified') {
                    $('#modalVerifyBtn').prop('disabled', true).addClass('opacity-50');
                    $('#modalRejectBtn').prop('disabled', false).removeClass('opacity-50');
                } else if (reg.payment_status === 'rejected') {
                    $('#modalVerifyBtn').prop('disabled', false).removeClass('opacity-50');
                    $('#modalRejectBtn').prop('disabled', true).addClass('opacity-50');
                } else {
                    $('#modalVerifyBtn').prop('disabled', false).removeClass('opacity-50');
                    $('#modalRejectBtn').prop('disabled', false).removeClass('opacity-50');
                }

                $('#regDetailsModal').modal('show');
            },
            error: function() {
                Swal.fire('Error', 'Failed to fetch registration audit details.', 'error');
            }
        });
    }

    // Direct Verify from Table
    $(document).on('click', '.verify-payment-btn', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        executeVerify(id, name);
    });

    // Verify from Modal
    $('#modalVerifyBtn').on('click', function() {
        if (!currentRegId) return;
        const name = $('#dtlStudentName').text();
        const notes = $('#dtlAdminNotes').val();
        executeVerify(currentRegId, name, notes);
    });

    function executeVerify(id, name, notes = '') {
        Swal.fire({
            title: 'Verify Payment?',
            text: `Confirm fee payment for participant "${name}"? This will confirm the seat and automatically dispatch the Zoom credentials email.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, Verify & Dispatch Email'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({ title: 'Processing Verification...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

                $.ajax({
                    url: "{{ url('admin/registrations') }}/" + id + "/verify",
                    type: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        admin_notes: notes
                    },
                    headers: { 'Accept': 'application/json' },
                    success: function(res) {
                        Swal.close();
                        $('#regDetailsModal').modal('hide');
                        if (typeof toastr !== 'undefined') {
                            toastr.success(res.message, 'Payment Verified');
                        } else {
                            Swal.fire('Verified!', res.message, 'success');
                        }
                        dataTable.ajax.reload(null, false);
                        if (typeof window.refreshAdminRegLiveStatus === 'function') {
                            window.refreshAdminRegLiveStatus();
                        }
                    },
                    error: function(xhr) {
                        Swal.close();
                        if (typeof toastr !== 'undefined') {
                            toastr.error(xhr.responseJSON?.message || 'Verification failed.', 'Error');
                        } else {
                            Swal.fire('Error', xhr.responseJSON?.message || 'Verification failed.', 'error');
                        }
                    }
                });
            }
        });
    }

    // Direct Reject from Table
    $(document).on('click', '.reject-payment-btn', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        executeReject(id, name);
    });

    // Reject from Modal
    $('#modalRejectBtn').on('click', function() {
        if (!currentRegId) return;
        const name = $('#dtlStudentName').text();
        executeReject(currentRegId, name);
    });

    function executeReject(id, name) {
        Swal.fire({
            title: 'Reject Registration / Payment?',
            text: `Specify the reason for rejecting payment for "${name}":`,
            input: 'text',
            inputPlaceholder: 'e.g. Invalid Transaction ID, Unmatched Deposit Slip',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Reject Payment',
            inputValidator: (value) => {
                if (!value) {
                    return 'Please enter a rejection reason!';
                }
            }
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('admin/registrations') }}/" + id + "/reject",
                    type: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        reason: result.value
                    },
                    headers: { 'Accept': 'application/json' },
                    success: function(res) {
                        $('#regDetailsModal').modal('hide');
                        if (typeof toastr !== 'undefined') {
                            toastr.warning(res.message, 'Payment Rejected');
                        } else {
                            Swal.fire('Rejected', res.message, 'info');
                        }
                        dataTable.ajax.reload(null, false);
                        if (typeof window.refreshAdminRegLiveStatus === 'function') {
                            window.refreshAdminRegLiveStatus();
                        }
                    },
                    error: function(xhr) {
                        if (typeof toastr !== 'undefined') {
                            toastr.error(xhr.responseJSON?.message || 'Failed to reject payment.', 'Error');
                        } else {
                            Swal.fire('Error', xhr.responseJSON?.message || 'Failed to reject payment.', 'error');
                        }
                    }
                });
            }
        });
    }

    // Listen to global live registration updates to refresh KPI cards & DataTable automatically
    window.addEventListener('icrw:registrations-updated', function(e) {
        const data = e.detail;
        if (!data) return;

        if (data.kpis) {
            $('#kpiTotalApps').text(data.kpis.total);
            $('#kpiPendingApps').text(data.kpis.pending);
            $('#kpiVerifiedApps').text(data.kpis.verified);
            $('#kpiTotalRevenue').text(data.kpis.revenue_formatted);
        }

        if (Array.isArray(data.new_registrations) && data.new_registrations.length > 0) {
            dataTable.ajax.reload(null, false);
        }
    });
});
</script>
@endpush
