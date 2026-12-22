@extends('index.layout')

@section('title', 'Student Virtual Campus & Portal | ICRW')
@section('robots', 'noindex, nofollow')

@push('styles')
<style>
    .student-portal-wrapper {
        background: #f8fafc;
        min-height: 85vh;
        padding: 50px 0 80px;
    }
    .student-hero-card {
        background: linear-gradient(135deg, #092145 0%, #0d2e61 100%);
        border-radius: 20px;
        color: #ffffff;
        padding: 35px 40px;
        box-shadow: 0 10px 30px rgba(9, 33, 69, 0.15);
        margin-bottom: 35px;
        position: relative;
        overflow: hidden;
    }
    .student-hero-card::after {
        content: '';
        position: absolute;
        top: -60px;
        right: -60px;
        width: 220px;
        height: 220px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(212,175,55,0.2) 0%, rgba(212,175,55,0) 70%);
        pointer-events: none;
    }
    .student-avatar-circle {
        width: 72px;
        height: 72px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.15);
        border: 2px solid #ffd700;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        font-weight: 700;
        color: #ffd700;
        font-family: var(--font-serif, serif);
        flex-shrink: 0;
    }
    .portal-kpi-card {
        background: #ffffff;
        border-radius: 16px;
        padding: 22px 24px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
        transition: transform 0.2s, box-shadow 0.2s;
        height: 100%;
    }
    .portal-kpi-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(9, 33, 69, 0.08);
    }
    .portal-kpi-num {
        font-size: 2.2rem;
        font-weight: 800;
        font-family: var(--font-serif, serif);
        color: #092145;
        line-height: 1;
        margin-bottom: 4px;
    }
    .ws-enrolled-card {
        background: #ffffff;
        border-radius: 18px;
        border: 1px solid #e2ece6;
        box-shadow: 0 4px 20px rgba(13, 35, 58, 0.04);
        padding: 26px 28px;
        margin-bottom: 22px;
        transition: all 0.25s ease;
    }
    .ws-enrolled-card:hover {
        border-color: #5b7b68;
        box-shadow: 0 8px 30px rgba(91, 123, 104, 0.12);
    }
    .zoom-access-box {
        background: #f0fdf4;
        border: 1.5px solid #86efac;
        border-radius: 14px;
        padding: 16px 20px;
    }
    .zoom-btn {
        background: #092145;
        color: #ffffff !important;
        font-weight: 700;
        border-radius: 999px;
        padding: 10px 24px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none !important;
        transition: all 0.2s ease;
    }
    .zoom-btn:hover {
        background: #0d2e61;
        color: #ffd700 !important;
        transform: scale(1.02);
    }
    .review-box {
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-radius: 14px;
        padding: 16px 20px;
    }

    /* Temporary Password Security Marquee Ticker */
    .temp-pass-ticker-wrap {
        background: linear-gradient(90deg, #fffbeb 0%, #fef3c7 100%);
        border: 1.5px solid #f59e0b;
        border-radius: 14px;
        padding: 10px 14px;
        margin-bottom: 24px;
        box-shadow: 0 6px 20px rgba(245, 158, 11, 0.14);
        display: flex;
        align-items: center;
        gap: 12px;
        overflow: hidden;
    }
    .temp-pass-badge {
        background: #b45309;
        color: #ffffff;
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        padding: 6px 12px;
        border-radius: 999px;
        white-space: nowrap;
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        animation: icrwPulseBadge 2s infinite;
    }
    @keyframes icrwPulseBadge {
        0%, 100% { box-shadow: 0 0 0 0 rgba(180, 83, 9, 0.45); }
        50% { box-shadow: 0 0 0 7px rgba(180, 83, 9, 0); }
    }
    .temp-pass-marquee-viewport {
        flex: 1;
        overflow: hidden;
        position: relative;
        min-width: 0;
        mask-image: linear-gradient(to right, transparent 0%, black 3%, black 97%, transparent 100%);
        -webkit-mask-image: linear-gradient(to right, transparent 0%, black 3%, black 97%, transparent 100%);
    }
    .temp-pass-marquee-track {
        display: inline-flex;
        align-items: center;
        white-space: nowrap;
        gap: 48px;
        animation: icrwMarqueeScroll 26s linear infinite;
        font-size: 13.5px;
        font-weight: 600;
        color: #78350f;
    }
    .temp-pass-marquee-viewport:hover .temp-pass-marquee-track {
        animation-play-state: paused;
    }
    @keyframes icrwMarqueeScroll {
        0% { transform: translateX(0); }
        100% { transform: translateX(-50%); }
    }
    .temp-pass-code-pill {
        background: #ffffff;
        color: #092145;
        border: 1px dashed #d97706;
        border-radius: 6px;
        padding: 2px 8px;
        font-family: 'SFMono-Regular', Consolas, monospace;
        font-weight: 800;
        font-size: 13.5px;
        letter-spacing: 0.4px;
    }
    .temp-pass-actions {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
    }
    @media (max-width: 767px) {
        .temp-pass-ticker-wrap {
            flex-wrap: wrap;
        }
        .temp-pass-marquee-viewport {
            order: 3;
            flex-basis: 100%;
        }
        .temp-pass-actions {
            margin-left: auto;
        }
    }
</style>
@endpush

@section('content')
<section class="student-portal-wrapper">
    <div class="auto-container">

        {{-- Temporary Password Marquee Banner (Shown until student sets their own password) --}}
        @if(!empty($tempPassword))
            <div class="temp-pass-ticker-wrap" role="alert">
                <span class="temp-pass-badge">
                    <i class="fa-solid fa-key"></i> Password Notice
                </span>
                <div class="temp-pass-marquee-viewport" title="Hover to pause">
                    <div class="temp-pass-marquee-track">
                        <span>
                            Your auto-generated login password is
                            <span class="temp-pass-code-pill">{{ $tempPassword }}</span>
                            &mdash; Please update your password from <strong>Edit Profile</strong> so you can easily sign in anytime in the future!
                        </span>
                        <span aria-hidden="true">
                            Your auto-generated login password is
                            <span class="temp-pass-code-pill">{{ $tempPassword }}</span>
                            &mdash; Please update your password from <strong>Edit Profile</strong> so you can easily sign in anytime in the future!
                        </span>
                    </div>
                </div>
                <div class="temp-pass-actions">
                    <button type="button" onclick="copyTempPassword('{{ e($tempPassword) }}')" class="btn btn-sm btn-outline-dark rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 11.5px; background: #ffffff;" title="Copy Temporary Password">
                        <i class="fa-regular fa-copy me-1"></i> Copy
                    </button>
                    <button type="button" onclick="openChangePasswordModal()" class="btn btn-sm rounded-pill px-3 py-1 text-white fw-bold" style="background: #092145; font-size: 11.5px;">
                        <i class="fa-solid fa-lock me-1 text-warning"></i> Change Password
                    </button>
                </div>
            </div>
        @endif

        {{-- Hero Header Card --}}
        <div class="student-hero-card">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="student-avatar-circle">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                    <div>
                        <span class="badge text-uppercase mb-1" style="background: rgba(255,255,255,0.2); font-size: 11px; letter-spacing: 0.8px; color: #ffd700;">
                            <i class="fa-solid fa-graduation-cap me-1"></i> ICRW Enrolled Scholar
                        </span>
                        <h2 class="fw-bold text-white mb-1" style="font-family: var(--font-serif, serif); letter-spacing: -0.5px;">
                            {{ $user->name }}
                        </h2>
                        <div class="d-flex flex-wrap align-items-center gap-3 text-white-50 small">
                            <span><i class="fa-regular fa-envelope me-1 text-warning"></i> {{ $user->email }}</span>
                            @if($user->phone)
                                <span><i class="fa-brands fa-whatsapp me-1 text-success"></i> {{ $user->phone }}</span>
                            @endif
                            @if($user->education)
                                <span><i class="fa-solid fa-graduation-cap me-1 text-info"></i> {{ $user->education }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-light rounded-pill px-3 py-2 btn-sm" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                        <i class="fa-solid fa-user-pen me-1"></i> Edit Profile
                    </button>
                    <form action="{{ route('student.logout') }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm rounded-pill px-3 py-2 text-white" style="background: rgba(239, 68, 68, 0.3); border: 1px solid rgba(239, 68, 68, 0.5);">
                            <i class="fa-solid fa-arrow-right-from-bracket me-1"></i> Sign Out
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- KPI Cards Row --}}
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="portal-kpi-card">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-bold text-uppercase" style="letter-spacing: 0.5px;">Enrolled Masterclasses</span>
                        <div class="rounded-circle p-2 bg-light text-primary">
                            <i class="fa-solid fa-layer-group fs-5"></i>
                        </div>
                    </div>
                    <div class="portal-kpi-num">{{ $kpis['total_enrolled'] }}</div>
                    <small class="text-muted">Total workshops joined via ICRW</small>
                </div>
            </div>
            <div class="col-md-4">
                <div class="portal-kpi-card">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-bold text-uppercase" style="letter-spacing: 0.5px;">Confirmed Live Seats</span>
                        <div class="rounded-circle p-2" style="background: #ecfdf5; color: #059669;">
                            <i class="fa-solid fa-circle-check fs-5"></i>
                        </div>
                    </div>
                    <div class="portal-kpi-num" style="color: #059669;">{{ $kpis['verified'] }}</div>
                    <small class="text-success fw-semibold"><i class="fa-solid fa-video me-1"></i> Live Zoom links active</small>
                </div>
            </div>
            <div class="col-md-4">
                <div class="portal-kpi-card">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-bold text-uppercase" style="letter-spacing: 0.5px;">Under Payment Review</span>
                        <div class="rounded-circle p-2" style="background: #fffbeb; color: #d97706;">
                            <i class="fa-solid fa-clock-rotate-left fs-5"></i>
                        </div>
                    </div>
                    <div class="portal-kpi-num" style="color: #d97706;">{{ $kpis['pending'] }}</div>
                    <small class="text-muted">Awaiting fee verification statement</small>
                </div>
            </div>
        </div>

        {{-- Main Sections: Enrolled Workshops vs Upcoming Workshops --}}
        <div class="row g-4">
            
            {{-- Left Column: Enrolled Workshops --}}
            <div class="col-lg-8">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h4 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2" style="font-family: var(--font-serif, serif);">
                        <i class="fa-solid fa-chalkboard-user text-primary"></i> My Enrolled Workshops
                    </h4>
                    <span class="badge bg-light text-dark border px-3 py-1.5 rounded-pill">{{ $registrations->count() }} Registered</span>
                </div>

                @if($registrations->isEmpty())
                    <div class="p-5 text-center bg-white rounded-4 border">
                        <div class="mb-3">
                            <i class="fa-solid fa-graduation-cap text-muted" style="font-size: 50px;"></i>
                        </div>
                        <h5 class="fw-bold text-dark">No Workshops Enrolled Yet</h5>
                        <p class="text-muted small mx-auto" style="max-width: 440px;">
                            You have not enrolled in any live masterclass yet. Browse our scheduled workshops on the right and reserve your seat with direct mentor feedback.
                        </p>
                    </div>
                @else
                    @foreach($registrations as $reg)
                        @php
                            $ws = $reg->workshop;
                            $catSlug = $ws->category->slug ?? 'creative';
                            $streamPill = match($catSlug) {
                                'academic'     => 'stream-pill-academic',
                                'professional' => 'stream-pill-professional',
                                default        => 'stream-pill-creative',
                            };
                        @endphp
                        <div class="ws-enrolled-card">
                            <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1.5">
                                        <span class="badge {{ $streamPill }} px-2.5 py-1 text-uppercase" style="font-size: 10px;">
                                            {{ $ws->category->name ?? 'Masterclass' }}
                                        </span>
                                        <span class="font-monospace text-muted small">Reg ID: <strong>{{ $reg->registration_code }}</strong></span>
                                    </div>
                                    <h4 class="fw-bold text-dark mb-1" style="font-family: var(--font-serif, serif); font-size: 1.35rem;">
                                        {{ $ws->title ?? 'Masterclass' }}
                                    </h4>
                                    <div class="d-flex flex-wrap align-items-center gap-3 text-muted small">
                                        <span><i class="fa-regular fa-calendar-check text-warning me-1"></i> {{ $ws->schedule_time }}</span>
                                        <span><i class="fa-regular fa-clock text-info me-1"></i> {{ $ws->duration }}</span>
                                        <span><strong>PKR {{ number_format($reg->payment_amount, 0) }}</strong> ({{ ucfirst($reg->payment_method) }})</span>
                                    </div>
                                </div>

                                {{-- Payment Status Badge --}}
                                <div>
                                    @if($reg->payment_status === 'verified')
                                        <span class="badge rounded-pill px-3 py-2 text-white" style="background: #059669; font-size: 12px; font-weight: 700;">
                                            <i class="fa-solid fa-circle-check me-1"></i> Verified &amp; Confirmed
                                        </span>
                                    @elseif($reg->payment_status === 'rejected')
                                        <span class="badge rounded-pill px-3 py-2 bg-danger" style="font-size: 12px; font-weight: 700;">
                                            <i class="fa-solid fa-circle-xmark me-1"></i> Verification Rejected
                                        </span>
                                    @else
                                        <span class="badge rounded-pill px-3 py-2 text-dark" style="background: #fef08a; border: 1px solid #facc15; font-size: 12px; font-weight: 700;">
                                            <i class="fa-solid fa-clock-rotate-left me-1 text-warning"></i> Payment Under Review
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Instructor Attribution --}}
                            <div class="p-2 px-3 rounded-3 mb-3 d-flex align-items-center justify-content-between" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ asset($ws->instructor_avatar ?: 'index/assets/faculty_syrrina.jpg') }}" alt="Instructor" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover;">
                                    <div>
                                        <small class="text-muted d-block" style="font-size: 10px; text-transform: uppercase;">Lead Mentor</small>
                                        <strong class="text-dark" style="font-size: 13px;">{{ $ws->instructor_name ?: ($ws->creator->name ?? 'Dr. Syrrina Ahsan Ali Haque') }}</strong>
                                    </div>
                                </div>
                                <span class="small text-muted">{{ $ws->instructor_title ?: 'CEO & Founder • Postdoc Fellow (USA)' }}</span>
                            </div>

                            {{-- Live Access Box depending on Verification Status --}}
                            @if($reg->payment_status === 'verified')
                                <div class="zoom-access-box d-flex flex-wrap align-items-center justify-content-between gap-3">
                                    <div>
                                        <h6 class="fw-bold text-success mb-1 d-flex align-items-center gap-1.5">
                                            <i class="fa-solid fa-video"></i> Live Zoom Classroom Credentials Active
                                        </h6>
                                        <div class="small text-dark" style="font-size: 12px;">
                                            Meeting Link: <a href="{{ $ws->zoom_link ?: 'https://zoom.us' }}" target="_blank" class="fw-bold text-primary">{{ $ws->zoom_link ?: 'https://zoom.us' }}</a>
                                            @if($ws->zoom_passcode)
                                                <span class="ms-2">Passcode: <code class="fw-bold bg-white px-2 py-0.5 rounded border text-dark">{{ $ws->zoom_passcode }}</code></span>
                                            @endif
                                        </div>
                                    </div>
                                    <a href="{{ $ws->zoom_link ?: 'https://zoom.us' }}" target="_blank" class="zoom-btn">
                                        <i class="fa-solid fa-arrow-up-right-from-square"></i> Join Live Session
                                    </a>
                                </div>
                            @elseif($reg->payment_status === 'rejected')
                                <div class="p-3 rounded-3 bg-light border border-danger">
                                    <strong class="text-danger small d-block mb-1"><i class="fa-solid fa-circle-exclamation me-1"></i> Fee Verification Note:</strong>
                                    <p class="small text-muted mb-2">{{ $reg->admin_notes ?: 'Your payment transaction could not be verified against the official bank / Easypaisa statement. Please contact our admissions hotline.' }}</p>
                                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', cms_setting('payment_whatsapp_number', '923001234279')) }}?text={{ urlencode('Hello ICRW Admissions, I need help verifying my registration: ' . $reg->registration_code) }}" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill">
                                        <i class="fa-brands fa-whatsapp me-1"></i> Resolve via WhatsApp
                                    </a>
                                </div>
                            @else
                                <div class="review-box d-flex flex-wrap align-items-center justify-content-between gap-3">
                                    <div>
                                        <h6 class="fw-bold text-warning-emphasis mb-1 d-flex align-items-center gap-1.5" style="color: #854d0e;">
                                            <i class="fa-solid fa-clock-rotate-left"></i> Payment Slip Verification in Progress
                                        </h6>
                                        <p class="small text-muted mb-0" style="font-size: 12px;">
                                            Our academic accounts desk is matching your {{ ucfirst($reg->payment_method) }} reference with the bank statement. Once approved, live Zoom credentials will activate here.
                                        </p>
                                    </div>
                                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', cms_setting('payment_whatsapp_number', '923001234279')) }}?text={{ urlencode('Hello ICRW Admissions, sharing fee slip for registration: ' . $reg->registration_code) }}" target="_blank" class="btn btn-sm btn-outline-success rounded-pill px-3">
                                        <i class="fa-brands fa-whatsapp me-1"></i> Expedite on WhatsApp
                                    </a>
                                </div>
                            @endif

                        </div>
                    @endforeach
                @endif
            </div>

            {{-- Right Column: Browse & Join Upcoming Live Masterclasses --}}
            <div class="col-lg-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2" style="font-family: var(--font-serif, serif);">
                        <i class="fa-solid fa-calendar-star text-warning"></i> Scheduled Workshops
                    </h5>
                    <span class="badge bg-warning text-dark px-2.5 py-1 rounded-pill" style="font-size: 11px;">Live On Zoom</span>
                </div>

                @foreach($upcomingWorkshops as $uWs)
                    @php $isEnrolled = in_array($uWs->id, $enrolledWorkshopIds); @endphp
                    <div class="p-3 mb-3 bg-white rounded-4 border shadow-sm">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge text-uppercase" style="background: rgba(9, 33, 69, 0.08); color: #092145; font-size: 10px;">
                                {{ $uWs->category->name ?? 'Stream' }}
                            </span>
                            <span class="fw-bold text-dark" style="font-size: 13px;">PKR {{ number_format($uWs->fee, 0) }}</span>
                        </div>
                        <h6 class="fw-bold text-dark mb-1" style="font-family: var(--font-serif, serif); font-size: 1.05rem;">
                            {{ $uWs->title }}
                        </h6>
                        <div class="small text-muted mb-2" style="font-size: 11px;">
                            <i class="fa-regular fa-clock me-1 text-warning"></i> {{ $uWs->schedule_time }}
                        </div>
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <img src="{{ asset($uWs->instructor_avatar ?: 'index/assets/faculty_syrrina.jpg') }}" alt="Faculty" style="width: 24px; height: 24px; border-radius: 50%; object-fit: cover;">
                            <span class="small text-muted" style="font-size: 11px;">{{ $uWs->instructor_name ?: 'Dr. Syrrina Ahsan Ali Haque' }}</span>
                        </div>
                        @if($isEnrolled)
                            <button type="button" class="btn btn-sm btn-secondary w-100 rounded-pill" disabled>
                                <i class="fa-solid fa-circle-check me-1"></i> Already Enrolled
                            </button>
                        @else
                            <button type="button" onclick="openStudentJoinModal('{{ $uWs->id }}')" class="btn btn-sm w-100 rounded-pill text-white fw-bold" style="background: #092145;">
                                <i class="fa-solid fa-graduation-cap me-1"></i> Join &amp; Reserve Seat
                            </button>
                        @endif
                    </div>
                @endforeach
            </div>

        </div>

    </div>
</section>

@endsection

@push('modals')
{{-- Edit Profile Modal (Outside page-wrapper to prevent backdrop stacking trap) --}}
<div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileModalLabel" aria-hidden="true" data-bs-backdrop="true" data-bs-keyboard="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: 560px;">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <div class="modal-header text-white p-3 px-4 d-flex align-items-center justify-content-between" style="background: linear-gradient(135deg, #092145 0%, #0d2e61 100%);">
                <h5 class="modal-title fw-bold text-white mb-0" id="editProfileModalLabel" style="font-family: var(--font-serif, serif); font-size: 1.15rem;">
                    <i class="fa-solid fa-user-pen me-2 text-warning"></i> Update Student Profile
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('student.profile.update') }}" method="POST">
                @csrf
                <div class="modal-body p-4" style="max-height: calc(85vh - 130px); overflow-y: auto;">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">WhatsApp / Mobile Number <span class="text-danger">*</span></label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Your Education</label>
                        <input type="text" name="education" class="form-control" value="{{ old('education', $user->education) }}" placeholder="e.g. BS English, MPhil, O/A-Levels">
                    </div>
                    <hr class="my-3 text-muted">
                    <div id="studentPasswordSection">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="small fw-bold text-dark"><i class="fa-solid fa-lock me-1 text-primary"></i> Change Password {{ !empty($tempPassword) ? '(Recommended)' : '(Optional)' }}</span>
                            @if(!empty($tempPassword))
                                <span class="badge rounded-pill" style="background: #fef3c7; color: #b45309; border: 1px solid #f59e0b; font-size: 10.5px;">
                                    <i class="fa-solid fa-key me-1"></i> Temporary Password Active
                                </span>
                            @endif
                        </div>

                        @if(!empty($tempPassword))
                            <div class="p-2.5 px-3 mb-2 rounded-3 small" style="background: #fffbeb; border: 1px solid #fde68a; color: #78350f; font-size: 12px; line-height: 1.45;">
                                <i class="fa-solid fa-circle-info me-1 text-warning"></i>
                                Your auto-generated current password is shown below. Simply enter a <strong>New Password</strong> and save — no need to type your current password.
                            </div>
                            <div class="mb-2">
                                <label class="form-label small text-muted mb-1">Current Password (Auto-Generated)</label>
                                <div class="input-group">
                                    <input type="text" name="current_password" class="form-control font-monospace fw-bold" value="{{ $tempPassword }}" readonly style="background-color: #fffbeb; border-color: #f59e0b; color: #092145;">
                                    <button type="button" class="btn btn-outline-secondary" onclick="copyTempPassword('{{ e($tempPassword) }}')" title="Copy Password">
                                        <i class="fa-regular fa-copy"></i>
                                    </button>
                                </div>
                            </div>
                        @else
                            <div class="mb-2">
                                <label class="form-label small text-muted">Current Password</label>
                                <input type="password" name="current_password" class="form-control" placeholder="••••••••">
                            </div>
                        @endif

                        <div class="row g-2">
                            <div class="col-sm-6">
                                <label class="form-label small text-muted">New Password</label>
                                <input type="password" name="new_password" id="studentNewPasswordInput" class="form-control" placeholder="Min 6 chars">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small text-muted">Confirm Password</label>
                                <input type="password" name="new_password_confirmation" class="form-control" placeholder="Repeat password">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer p-3 px-4 bg-light d-flex justify-content-between align-items-center">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark me-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-4 text-white fw-bold" style="background: #092145; border-color: #092145; box-shadow: 0 4px 12px rgba(9, 33, 69, 0.25);">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endpush

@push('scripts')
<script>
    window.copyTempPassword = function(pass) {
        if (!pass) return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(pass).then(function() {
                if (typeof showToast === 'function') {
                    showToast('Temporary password "' + pass + '" copied to clipboard!', 'info', 'Copied');
                }
            });
        } else {
            const tmp = document.createElement('input');
            tmp.value = pass;
            document.body.appendChild(tmp);
            tmp.select();
            document.execCommand('copy');
            document.body.removeChild(tmp);
            if (typeof showToast === 'function') {
                showToast('Temporary password "' + pass + '" copied!', 'info', 'Copied');
            }
        }
    };

    window.openChangePasswordModal = function() {
        const modalEl = document.getElementById('editProfileModal');
        if (!modalEl) return;
        const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.show();
        modalEl.addEventListener('shown.bs.modal', function onShown() {
            const section = document.getElementById('studentPasswordSection');
            if (section) section.scrollIntoView({ behavior: 'smooth', block: 'center' });
            const newPassInput = document.getElementById('studentNewPasswordInput');
            if (newPassInput) newPassInput.focus();
            modalEl.removeEventListener('shown.bs.modal', onShown);
        });
    };

    document.addEventListener('DOMContentLoaded', function() {
        @if(session('success'))
            if (typeof showToast === 'function') {
                showToast(@json(session('success')), 'success', 'Profile Updated');
            }
        @endif

        @if($errors->any())
            @foreach($errors->all() as $error)
                if (typeof showToast === 'function') {
                    showToast(@json($error), 'error', 'Validation Error');
                }
            @endforeach
            const modalEl = document.getElementById('editProfileModal');
            if (modalEl && typeof bootstrap !== 'undefined') {
                const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modal.show();
            }
        @endif
    });
</script>
@endpush
