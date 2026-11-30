{{-- Public Student Join / Enrollment Modal --}}
<div class="modal fade" id="studentJoinModal" tabindex="-1" aria-labelledby="studentJoinModalLabel" aria-hidden="true" data-bs-backdrop="true" data-bs-keyboard="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden; background: #ffffff;">
            {{-- Modal Header --}}
            <div class="modal-header border-0 text-white p-4" style="background: linear-gradient(135deg, #092145 0%, #0d2e61 100%);">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.25);">
                        <i class="fa-solid fa-graduation-cap fs-4" style="color: #ffd700;"></i>
                    </div>
                    <div>
                        <span id="joinModalStreamBadge" class="badge text-uppercase fw-bold mb-1" style="background: rgba(255,255,255,0.2); font-size: 10px; letter-spacing: 0.5px; color: #fff;">
                            Academic Masterclass
                        </span>
                        <h4 class="modal-title fw-bold text-white mb-0" id="joinModalWorkshopTitle" style="font-family: var(--font-serif, 'Playfair Display', serif); letter-spacing: -0.3px;">
                            Join Masterclass
                        </h4>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            {{-- Modal Body --}}
            <div class="modal-body p-4">
                <form id="publicJoinForm" action="{{ route('public.workshops.enroll') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="workshop_id" id="join_workshop_id">

                    {{-- Workshop Logistics Bar --}}
                    <div class="p-3 mb-4 rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fa-regular fa-clock text-primary"></i>
                            <span class="small text-muted" id="joinModalSchedule">Schedule</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <i class="fa-solid fa-users text-success"></i>
                            <span class="small text-muted" id="joinModalSeats">Seats Available</span>
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <span class="small text-muted">Enrollment Fee:</span>
                            <span class="fw-bold fs-5 text-dark" id="joinModalFee" style="color: #092145 !important;">PKR 3,500</span>
                        </div>
                    </div>

                    {{-- Student Information Fields --}}
                    <div class="mb-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2" style="font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">
                                <i class="fa-solid fa-user-pen text-primary"></i> Participant Information
                            </h6>
                            @auth
                                <span class="badge bg-label-success" style="font-size: 11px; color: #059669; background: #ecfdf5; padding: 4px 10px; border-radius: 999px;">
                                    <i class="fa-solid fa-circle-check me-1"></i> Signed in as {{ auth()->user()->name }}
                                </span>
                            @endauth
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="student_name" id="join_student_name" class="form-control" placeholder="e.g. Ayesha Malik" value="{{ auth()->user()->name ?? '' }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="student_email" id="join_student_email" class="form-control" placeholder="ayesha@example.com" value="{{ auth()->user()->email ?? '' }}" required>
                                <small class="text-muted" style="font-size: 11px;">Payment &amp; Zoom details will be sent here.</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">WhatsApp / Phone Number <span class="text-danger">*</span></label>
                                <input type="text" name="student_phone" id="join_student_phone" class="form-control" placeholder="e.g. 0300 1234567" value="{{ auth()->user()->phone ?? '' }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">City / University / Affiliation</label>
                                <input type="text" name="student_city" id="join_student_city" class="form-control" placeholder="e.g. Lahore / Punjab University" value="{{ auth()->user()->city ?? '' }}">
                            </div>
                        </div>
                    </div>

                    {{-- Notice: Payment Details Dispatched via Email --}}
                    <div class="mb-2 p-3 rounded-3 d-flex align-items-start gap-3" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; background: #dcfce7; color: #16a34a; font-size: 18px; margin-top: 2px;">
                            <i class="fa-solid fa-envelope-circle-check"></i>
                        </div>
                        <div style="font-size: 13px; line-height: 1.5;">
                            <div class="fw-bold mb-1" style="color: #166534; font-size: 13.5px;">
                                <i class="fa-solid fa-shield-halved me-1"></i> Official Fee Payment Details Dispatched via Email
                            </div>
                            <div style="color: #14532d; font-size: 12.5px;">
                                Official bank deposit accounts (Meezan Bank, IBAN, Easypaisa &amp; JazzCash) along with verification steps will be delivered directly to your registered email address upon submitting this form.
                            </div>
                        </div>
                    </div>

                    {{-- Modal Footer Buttons --}}
                    <div class="d-flex align-items-center justify-content-between pt-3 border-top mt-4">
                        <button type="button" class="btn btn-outline-secondary px-4 fw-semibold" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary px-4 py-2.5 fw-bold d-flex align-items-center gap-2" id="submitJoinBtn" style="background: #092145; border-color: #092145; border-radius: 8px;">
                            <i class="fa-solid fa-paper-plane"></i>
                            <span>Register &amp; Receive Fee Details</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Global Client-Side Join Modal Trigger & AJAX Handler --}}
<script>
window.openStudentJoinModal = function(workshopIdOrCode) {
    if (!workshopIdOrCode) return;

    // Fetch dynamic info from public endpoint
    fetch("{{ url('/api/workshops') }}/" + encodeURIComponent(workshopIdOrCode) + "/info")
        .then(response => {
            if (!response.ok) throw new Error('Workshop not found');
            return response.json();
        })
        .then(ws => {
            // Guard: If student is already enrolled, do not open registration modal
            if (ws.is_enrolled) {
                showToast(
                    'Aap pehle hi is masterclass (' + ws.title + ') mein registered hain (ID: ' + (ws.registration_code || '') + '). Connecting to dashboard...',
                    'info',
                    'Already Enrolled'
                );
                setTimeout(() => {
                    window.location.href = "{{ route('student.dashboard') }}";
                }, 1200);
                return;
            }

            document.getElementById('join_workshop_id').value = ws.id;
            document.getElementById('joinModalWorkshopTitle').innerText = ws.title;
            document.getElementById('joinModalStreamBadge').innerText = ws.category + ' • ' + ws.type;
            document.getElementById('joinModalSchedule').innerText = ws.schedule_time;
            document.getElementById('joinModalSeats').innerText = ws.is_sold_out ? 'Fully Booked' : ws.available_seats + ' of ' + ws.total_seats + ' Seats Left';
            document.getElementById('joinModalFee').innerText = ws.fee_formatted;

            if (ws.is_sold_out) {
                document.getElementById('submitJoinBtn').disabled = true;
                document.getElementById('submitJoinBtn').innerHTML = '<i class="fa-solid fa-ban"></i> All Seats Booked';
            } else {
                document.getElementById('submitJoinBtn').disabled = false;
                document.getElementById('submitJoinBtn').innerHTML = '<i class="fa-solid fa-paper-plane"></i> Register &amp; Receive Fee Details';
            }

            // Show bootstrap modal
            const modalEl = document.getElementById('studentJoinModal');
            const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        })
        .catch(err => {
            console.error('Failed to open join modal:', err);
            showToast('Unable to load masterclass details. Please try again.', 'error', 'Network Error');
        });
};

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('publicJoinForm');
    if (!form) return;

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const btn = document.getElementById('submitJoinBtn');
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Processing...';

        const formData = new FormData(form);

        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(async response => {
            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.message || 'Registration failed.');
            }
            return data;
        })
        .then(res => {
            const modalEl = document.getElementById('studentJoinModal');
            const modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();
            form.reset();

            if (res.is_new_account) {
                showToast(
                    'Student account created & signed in! Credentials & fee slip sent to ' + (res.user?.email || ''),
                    'success',
                    'Registration Received'
                );
                setTimeout(() => {
                    window.location.href = "{{ route('student.dashboard') }}";
                }, 1500);
            } else {
                showToast(
                    res.message || 'Registration submitted successfully! Official fee details have been emailed.',
                    'success',
                    'Registration Received'
                );
            }
        })
        .catch(err => {
            showToast(err.message || 'Please check your inputs and try again.', 'error', 'Registration Issue');
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        });
    });
});
</script>
