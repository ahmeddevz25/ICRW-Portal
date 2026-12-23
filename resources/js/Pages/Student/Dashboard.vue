<script setup>
import { ref, computed } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { useFormat } from '@/composables/useFormat';
import { useToast } from '@/composables/useToast';

const props = defineProps({
    student: { type: Object, required: true },
    tempPassword: { type: String, default: null },
    registrations: { type: Array, default: () => [] },
    upcomingWorkshops: { type: Array, default: () => [] },
    kpis: { type: Object, default: () => ({ total_enrolled: 0, verified: 0, pending: 0 }) },
});

const page = usePage();
const { appLink, formatPkr } = useFormat();
const toast = useToast();

const settings = computed(() => page.props.siteSettings || {});
const paymentWaDigits = computed(() => String(settings.value.payment_whatsapp_number || settings.value.whatsapp_number || '923001234279').replace(/[^0-9]/g, ''));

const editProfileOpen = ref(false);
const focusPasswordInput = ref(false);

const profileForm = useForm({
    name: props.student.name || '',
    phone: props.student.phone || '',
    education: props.student.education || '',
    current_password: props.tempPassword || '',
    new_password: '',
    new_password_confirmation: '',
});

function openEditProfile(focusPassword = false) {
    profileForm.name = props.student.name || '';
    profileForm.phone = props.student.phone || '';
    profileForm.education = props.student.education || '';
    profileForm.current_password = props.tempPassword || '';
    profileForm.new_password = '';
    profileForm.new_password_confirmation = '';
    profileForm.clearErrors();
    focusPasswordInput.value = focusPassword;
    editProfileOpen.value = true;
}

function submitProfile() {
    profileForm.post(appLink('/student/profile'), {
        preserveScroll: true,
        onSuccess: () => {
            editProfileOpen.value = false;
            profileForm.new_password = '';
            profileForm.new_password_confirmation = '';
        },
        onError: (errors) => {
            const firstErr = Object.values(errors)[0];
            if (firstErr) toast.error(firstErr, 'Validation Error');
        },
    });
}

function copyTempPassword(pass) {
    if (!pass) return;
    if (navigator.clipboard?.writeText) {
        navigator.clipboard.writeText(pass).then(() => {
            toast.info(`Temporary password "${pass}" copied to clipboard!`, 'Copied');
        });
    }
}

function logoutStudent() {
    router.post(appLink('/student/logout'));
}

function streamPillClass(slug) {
    if (slug === 'academic') return 'stream-pill-academic';
    if (slug === 'professional') return 'stream-pill-professional';
    return 'stream-pill-creative';
}

function waResolveLink(regCode, type = 'expedite') {
    const msg =
        type === 'resolve'
            ? `Hello ICRW Admissions, I need help verifying my registration: ${regCode}`
            : `Hello ICRW Admissions, sharing fee slip for registration: ${regCode}`;
    return `https://wa.me/${paymentWaDigits.value}?text=${encodeURIComponent(msg)}`;
}
</script>

<template>
    <PublicLayout v-slot="{ openJoin }" title="Student Virtual Campus & Portal | ICRW">
        <section class="student-portal-wrapper">
            <div class="auto-container">
                <!-- Temporary Password Security Marquee Ticker -->
                <div v-if="tempPassword" class="temp-pass-ticker-wrap" role="alert">
                    <span class="temp-pass-badge"><i class="fa-solid fa-key"></i> Password Notice</span>
                    <div class="temp-pass-marquee-viewport" title="Hover to pause">
                        <div class="temp-pass-marquee-track">
                            <span>
                                Your auto-generated login password is
                                <span class="temp-pass-code-pill">{{ tempPassword }}</span>
                                &mdash; Please update your password from <strong>Edit Profile</strong> so you can easily sign in anytime in the future!
                            </span>
                            <span aria-hidden="true">
                                Your auto-generated login password is
                                <span class="temp-pass-code-pill">{{ tempPassword }}</span>
                                &mdash; Please update your password from <strong>Edit Profile</strong> so you can easily sign in anytime in the future!
                            </span>
                        </div>
                    </div>
                    <div class="temp-pass-actions">
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-dark rounded-pill px-2.5 py-1 fw-semibold"
                            style="font-size: 11.5px; background: #ffffff;"
                            @click="copyTempPassword(tempPassword)"
                        >
                            <i class="fa-regular fa-copy me-1"></i> Copy
                        </button>
                        <button
                            type="button"
                            class="btn btn-sm rounded-pill px-3 py-1 text-white fw-bold"
                            style="background: #092145; font-size: 11.5px;"
                            @click="openEditProfile(true)"
                        >
                            <i class="fa-solid fa-lock me-1 text-warning"></i> Change Password
                        </button>
                    </div>
                </div>

                <!-- Hero Profile Card -->
                <div class="student-hero-card">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="student-avatar-circle">
                                {{ (student.name || 'S').charAt(0).toUpperCase() }}
                            </div>
                            <div>
                                <span class="badge text-uppercase mb-1" style="background: rgba(255,255,255,0.2); font-size: 11px; letter-spacing: 0.8px; color: #ffd700;">
                                    <i class="fa-solid fa-graduation-cap me-1"></i> ICRW Enrolled Scholar
                                </span>
                                <h2 class="fw-bold text-white mb-1" style="font-family: var(--font-serif, serif); letter-spacing: -0.5px;">
                                    {{ student.name }}
                                </h2>
                                <div class="d-flex flex-wrap align-items-center gap-3 text-white-50 small">
                                    <span><i class="fa-regular fa-envelope me-1 text-warning"></i> {{ student.email }}</span>
                                    <span v-if="student.phone"><i class="fa-brands fa-whatsapp me-1 text-success"></i> {{ student.phone }}</span>
                                    <span v-if="student.education"><i class="fa-solid fa-graduation-cap me-1 text-info"></i> {{ student.education }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-outline-light rounded-pill px-3 py-2 btn-sm" @click="openEditProfile(false)">
                                <i class="fa-solid fa-user-pen me-1"></i> Edit Profile
                            </button>
                            <button
                                type="button"
                                class="btn btn-sm rounded-pill px-3 py-2 text-white"
                                style="background: rgba(239, 68, 68, 0.3); border: 1px solid rgba(239, 68, 68, 0.5);"
                                @click="logoutStudent"
                            >
                                <i class="fa-solid fa-arrow-right-from-bracket me-1"></i> Sign Out
                            </button>
                        </div>
                    </div>
                </div>

                <!-- KPI Row -->
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="portal-kpi-card">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="text-muted small fw-bold text-uppercase" style="letter-spacing: 0.5px;">Enrolled Masterclasses</span>
                                <div class="rounded-circle p-2 bg-light text-primary"><i class="fa-solid fa-layer-group fs-5"></i></div>
                            </div>
                            <div class="portal-kpi-num">{{ kpis.total_enrolled }}</div>
                            <small class="text-muted">Total workshops joined via ICRW</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="portal-kpi-card">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="text-muted small fw-bold text-uppercase" style="letter-spacing: 0.5px;">Confirmed Live Sessions</span>
                                <div class="rounded-circle p-2" style="background: #ecfdf5; color: #059669;"><i class="fa-solid fa-circle-check fs-5"></i></div>
                            </div>
                            <div class="portal-kpi-num" style="color: #059669;">{{ kpis.verified }}</div>
                            <small class="text-success fw-semibold"><i class="fa-solid fa-video me-1"></i> Live Zoom links active</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="portal-kpi-card">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="text-muted small fw-bold text-uppercase" style="letter-spacing: 0.5px;">Under Payment Review</span>
                                <div class="rounded-circle p-2" style="background: #fffbeb; color: #d97706;"><i class="fa-solid fa-clock-rotate-left fs-5"></i></div>
                            </div>
                            <div class="portal-kpi-num" style="color: #d97706;">{{ kpis.pending }}</div>
                            <small class="text-muted">Awaiting fee verification statement</small>
                        </div>
                    </div>
                </div>

                <!-- Main Grid -->
                <div class="row g-4">
                    <!-- Left Column: My Enrolled Workshops -->
                    <div class="col-lg-8">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h4 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2" style="font-family: var(--font-serif, serif);">
                                <i class="fa-solid fa-chalkboard-user text-primary"></i> My Enrolled Workshops
                            </h4>
                            <span class="badge bg-light text-dark border px-3 py-1.5 rounded-pill">{{ registrations.length }} Registered</span>
                        </div>

                        <div v-if="!registrations.length" class="p-5 text-center bg-white rounded-4 border">
                            <div class="mb-3"><i class="fa-solid fa-graduation-cap text-muted" style="font-size: 50px;"></i></div>
                            <h5 class="fw-bold text-dark">No Workshops Enrolled Yet</h5>
                            <p class="text-muted small mx-auto" style="max-width: 440px;">
                                You have not enrolled in any live masterclass yet. Browse our scheduled workshops on the right and join directly.
                            </p>
                        </div>

                        <div v-for="reg in registrations" :key="reg.id" class="ws-enrolled-card">
                            <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1.5">
                                        <span class="badge px-2.5 py-1 text-uppercase" :class="streamPillClass(reg.workshop_stream_slug)" style="font-size: 10px;">
                                            {{ reg.workshop_stream }}
                                        </span>
                                        <span class="font-monospace text-muted small">Reg ID: <strong>{{ reg.registration_code }}</strong></span>
                                    </div>
                                    <h4 class="fw-bold text-dark mb-1" style="font-family: var(--font-serif, serif); font-size: 1.35rem;">
                                        {{ reg.workshop_title }}
                                    </h4>
                                    <div class="d-flex flex-wrap align-items-center gap-3 text-muted small">
                                        <span><i class="fa-regular fa-calendar-check text-warning me-1"></i> {{ reg.workshop_schedule }}</span>
                                        <span><i class="fa-regular fa-clock text-info me-1"></i> {{ reg.workshop_duration }}</span>
                                        <span><strong>{{ formatPkr(reg.payment_amount) }}</strong> ({{ reg.payment_method }})</span>
                                    </div>
                                </div>

                                <div>
                                    <span
                                        v-if="reg.payment_status === 'verified'"
                                        class="badge rounded-pill px-3 py-2 text-white"
                                        style="background: #059669; font-size: 12px; font-weight: 700;"
                                    >
                                        <i class="fa-solid fa-circle-check me-1"></i> Verified &amp; Confirmed
                                    </span>
                                    <span
                                        v-else-if="reg.payment_status === 'rejected'"
                                        class="badge rounded-pill px-3 py-2 bg-danger"
                                        style="font-size: 12px; font-weight: 700;"
                                    >
                                        <i class="fa-solid fa-circle-xmark me-1"></i> Verification Rejected
                                    </span>
                                    <span
                                        v-else
                                        class="badge rounded-pill px-3 py-2 text-dark"
                                        style="background: #fef08a; border: 1px solid #facc15; font-size: 12px; font-weight: 700;"
                                    >
                                        <i class="fa-solid fa-clock-rotate-left me-1 text-warning"></i> Payment Under Review
                                    </span>
                                </div>
                            </div>

                            <!-- Instructor -->
                            <div class="p-2 px-3 rounded-3 mb-3 d-flex align-items-center justify-content-between" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                <div class="d-flex align-items-center gap-2">
                                    <img :src="reg.instructor_avatar" alt="Instructor" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover;" />
                                    <div>
                                        <small class="text-muted d-block" style="font-size: 10px; text-transform: uppercase;">Lead Mentor</small>
                                        <strong class="text-dark" style="font-size: 13px;">{{ reg.instructor_name }}</strong>
                                    </div>
                                </div>
                                <span class="small text-muted">{{ reg.instructor_title || 'ICRW Faculty' }}</span>
                            </div>

                            <!-- Access Box -->
                            <div v-if="reg.payment_status === 'verified'" class="zoom-access-box d-flex flex-wrap align-items-center justify-content-between gap-3">
                                <div>
                                    <h6 class="fw-bold text-success mb-1 d-flex align-items-center gap-2">
                                        <i class="fa-solid fa-video"></i> Live Zoom Classroom Credentials Active
                                    </h6>
                                    <div class="small text-dark" style="font-size: 12px;">
                                        Meeting Link:
                                        <a :href="reg.zoom_link || 'https://zoom.us'" target="_blank" class="fw-bold text-primary">{{ reg.zoom_link || 'https://zoom.us' }}</a>
                                        <span v-if="reg.zoom_passcode" class="ms-2">
                                            Passcode: <code class="fw-bold bg-white px-2 py-0.5 rounded border text-dark">{{ reg.zoom_passcode }}</code>
                                        </span>
                                    </div>
                                </div>
                                <a :href="reg.zoom_link || 'https://zoom.us'" target="_blank" class="zoom-btn">
                                    <i class="fa-solid fa-arrow-up-right-from-square"></i> Join Live Session
                                </a>
                            </div>

                            <div v-else-if="reg.payment_status === 'rejected'" class="p-3 rounded-3 bg-light border border-danger">
                                <strong class="text-danger small d-block mb-1"><i class="fa-solid fa-circle-exclamation me-1"></i> Fee Verification Note:</strong>
                                <p class="small text-muted mb-2">
                                    {{ reg.admin_notes || 'Your payment transaction could not be verified against the official bank statement. Please contact our admissions hotline.' }}
                                </p>
                                <a :href="waResolveLink(reg.registration_code, 'resolve')" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill">
                                    <i class="fa-brands fa-whatsapp me-1"></i> Resolve via WhatsApp
                                </a>
                            </div>

                            <div v-else class="review-box d-flex flex-wrap align-items-center justify-content-between gap-3">
                                <div>
                                    <h6 class="fw-bold mb-1 d-flex align-items-center gap-2" style="color: #854d0e;">
                                        <i class="fa-solid fa-clock-rotate-left"></i> Payment Slip Verification in Progress
                                    </h6>
                                    <p class="small text-muted mb-0" style="font-size: 12px;">
                                        Our academic accounts desk is matching your payment reference with the bank statement. Once approved, live Zoom credentials will activate here.
                                    </p>
                                </div>
                                <a :href="waResolveLink(reg.registration_code, 'expedite')" target="_blank" class="btn btn-sm btn-outline-success rounded-pill px-3">
                                    <i class="fa-brands fa-whatsapp me-1"></i> Expedite on WhatsApp
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Scheduled Workshops -->
                    <div class="col-lg-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2" style="font-family: var(--font-serif, serif);">
                                <i class="fa-solid fa-calendar-check text-warning"></i> Scheduled Workshops
                            </h5>
                            <span class="badge bg-warning text-dark px-2.5 py-1 rounded-pill" style="font-size: 11px;">Live On Zoom</span>
                        </div>

                        <div v-for="uWs in upcomingWorkshops" :key="uWs.id" class="p-3 mb-3 bg-white rounded-4 border shadow-sm">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="badge text-uppercase" style="background: rgba(9, 33, 69, 0.08); color: #092145; font-size: 10px;">
                                    {{ uWs.stream }}
                                </span>
                                <span class="fw-bold text-dark" style="font-size: 13px;">{{ formatPkr(uWs.fee) }}</span>
                            </div>
                            <h6 class="fw-bold text-dark mb-1" style="font-family: var(--font-serif, serif); font-size: 1.05rem;">
                                {{ uWs.title }}
                            </h6>
                            <div class="small text-muted mb-2" style="font-size: 11px;">
                                <i class="fa-regular fa-clock me-1 text-warning"></i> {{ uWs.schedule_time }}
                            </div>
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <img :src="uWs.instructor_avatar" alt="Faculty" style="width: 24px; height: 24px; border-radius: 50%; object-fit: cover;" />
                                <span class="small text-muted" style="font-size: 11px;">{{ uWs.instructor_name }}</span>
                            </div>
                            <button v-if="uWs.is_enrolled" type="button" class="btn btn-sm btn-secondary w-100 rounded-pill" disabled>
                                <i class="fa-solid fa-circle-check me-1"></i> Already Enrolled
                            </button>
                            <button
                                v-else
                                type="button"
                                class="btn btn-sm w-100 rounded-pill text-white fw-bold"
                                style="background: #092145;"
                                @click="openJoin(uWs.id)"
                            >
                                <i class="fa-solid fa-graduation-cap me-1"></i> Register for Workshop
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Edit Profile & Change Password Modal (Teleported to body) -->
        <Teleport to="body">
        <div v-if="editProfileOpen" class="student-modal-backdrop" @click.self="editProfileOpen = false">
            <div class="student-modal-card shadow-lg">
                <div class="p-3 px-4 text-white d-flex align-items-center justify-content-between" style="background: linear-gradient(135deg, #092145 0%, #0d2e61 100%);">
                    <h5 class="fw-bold text-white mb-0" style="font-family: var(--font-serif, serif); font-size: 1.15rem;">
                        <i class="fa-solid fa-user-pen me-2 text-warning"></i> Update Student Profile
                    </h5>
                    <button type="button" class="btn-close btn-close-white" @click="editProfileOpen = false"></button>
                </div>

                <form @submit.prevent="submitProfile">
                    <div class="p-4" style="max-height: 70vh; overflow-y: auto;">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-dark">Full Name <span class="text-danger">*</span></label>
                            <input v-model="profileForm.name" type="text" class="form-control" required />
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-dark">WhatsApp / Mobile Number <span class="text-danger">*</span></label>
                            <input v-model="profileForm.phone" type="text" class="form-control" required />
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-dark">Your Education</label>
                            <input v-model="profileForm.education" type="text" class="form-control" placeholder="e.g. BS English, MPhil, O/A-Levels" />
                        </div>

                        <hr class="my-3 text-muted" />

                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="small fw-bold text-dark">
                                    <i class="fa-solid fa-lock me-1 text-primary"></i>
                                    Change Password {{ tempPassword ? '(Recommended)' : '(Optional)' }}
                                </span>
                                <span v-if="tempPassword" class="badge rounded-pill" style="background: #fef3c7; color: #b45309; border: 1px solid #f59e0b; font-size: 10.5px;">
                                    <i class="fa-solid fa-key me-1"></i> Temporary Password Active
                                </span>
                            </div>

                            <template v-if="tempPassword">
                                <div class="p-2.5 px-3 mb-2 rounded-3 small" style="background: #fffbeb; border: 1px solid #fde68a; color: #78350f; font-size: 12px;">
                                    <i class="fa-solid fa-circle-info me-1 text-warning"></i>
                                    Your auto-generated current password is shown below. Simply enter a <strong>New Password</strong> and save — no need to type your current password.
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small text-muted mb-1">Current Password (Auto-Generated)</label>
                                    <div class="input-group">
                                        <input
                                            v-model="profileForm.current_password"
                                            type="text"
                                            class="form-control font-monospace fw-bold"
                                            readonly
                                            style="background-color: #fffbeb; border-color: #f59e0b; color: #092145;"
                                        />
                                        <button type="button" class="btn btn-outline-secondary" @click="copyTempPassword(tempPassword)">
                                            <i class="fa-regular fa-copy"></i>
                                        </button>
                                    </div>
                                </div>
                            </template>
                            <div v-else class="mb-2">
                                <label class="form-label small text-muted">Current Password</label>
                                <input v-model="profileForm.current_password" type="password" class="form-control" placeholder="••••••••" />
                            </div>

                            <div class="row g-2">
                                <div class="col-sm-6">
                                    <label class="form-label small text-muted">New Password</label>
                                    <input v-model="profileForm.new_password" type="password" class="form-control" placeholder="Min 6 chars" :autofocus="focusPasswordInput" />
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label small text-muted">Confirm Password</label>
                                    <input v-model="profileForm.new_password_confirmation" type="password" class="form-control" placeholder="Repeat password" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 px-4 bg-light d-flex justify-content-between align-items-center border-top">
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" @click="editProfileOpen = false">
                            <i class="fa-solid fa-xmark me-1"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-sm rounded-pill px-4 text-white fw-bold" style="background: #092145;" :disabled="profileForm.processing">
                            <i class="fa-solid fa-floppy-disk me-1"></i>
                            {{ profileForm.processing ? 'Saving...' : 'Save Changes' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
        </Teleport>
    </PublicLayout>
</template>

<style scoped>
.student-portal-wrapper { background: #f8fafc; min-height: 85vh; padding: 50px 0 80px; }
.student-hero-card { background: linear-gradient(135deg, #092145 0%, #0d2e61 100%); border-radius: 20px; color: #ffffff; padding: 35px 40px; box-shadow: 0 10px 30px rgba(9, 33, 69, 0.15); margin-bottom: 35px; position: relative; overflow: hidden; }
.student-avatar-circle { width: 72px; height: 72px; border-radius: 50%; background: rgba(255, 255, 255, 0.15); border: 2px solid #ffd700; display: flex; align-items: center; justify-content: center; font-size: 28px; font-weight: 700; color: #ffd700; font-family: var(--font-serif, serif); flex-shrink: 0; }
.portal-kpi-card { background: #ffffff; border-radius: 16px; padding: 22px 24px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03); height: 100%; }
.portal-kpi-num { font-size: 2.2rem; font-weight: 800; font-family: var(--font-serif, serif); color: #092145; line-height: 1; margin-bottom: 4px; }
.ws-enrolled-card { background: #ffffff; border-radius: 18px; border: 1px solid #e2ece6; box-shadow: 0 4px 20px rgba(13, 35, 58, 0.04); padding: 26px 28px; margin-bottom: 22px; }
.zoom-access-box { background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 14px; padding: 16px 20px; }
.zoom-btn { background: #092145; color: #ffffff !important; font-weight: 700; border-radius: 999px; padding: 10px 24px; display: inline-flex; align-items: center; gap: 8px; text-decoration: none !important; }
.zoom-btn:hover { background: #0d2e61; color: #ffd700 !important; }
.review-box { background: #fffbeb; border: 1px solid #fde68a; border-radius: 14px; padding: 16px 20px; }
.temp-pass-ticker-wrap { background: linear-gradient(90deg, #fffbeb 0%, #fef3c7 100%); border: 1.5px solid #f59e0b; border-radius: 14px; padding: 10px 14px; margin-bottom: 24px; box-shadow: 0 6px 20px rgba(245, 158, 11, 0.14); display: flex; align-items: center; gap: 12px; overflow: hidden; }
.temp-pass-badge { background: #b45309; color: #ffffff; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; padding: 6px 12px; border-radius: 999px; white-space: nowrap; flex-shrink: 0; display: inline-flex; align-items: center; gap: 6px; }
.temp-pass-marquee-viewport { flex: 1; overflow: hidden; position: relative; min-width: 0; }
.temp-pass-marquee-track { display: inline-flex; align-items: center; white-space: nowrap; gap: 48px; animation: icrwMarqueeScroll 26s linear infinite; font-size: 13.5px; font-weight: 600; color: #78350f; }
.temp-pass-marquee-viewport:hover .temp-pass-marquee-track { animation-play-state: paused; }
@keyframes icrwMarqueeScroll { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }
.temp-pass-code-pill { background: #ffffff; color: #092145; border: 1px dashed #d97706; border-radius: 6px; padding: 2px 8px; font-family: monospace; font-weight: 800; }
.temp-pass-actions { display: flex; align-items: center; gap: 6px; flex-shrink: 0; }
.student-modal-backdrop { position: fixed; inset: 0; background: rgba(9, 24, 48, 0.72); backdrop-filter: blur(5px); z-index: 9999999; display: flex; align-items: center; justify-content: center; padding: 24px 16px; }
.student-modal-card { background: #fff; border-radius: 16px; width: 100%; max-width: 560px; max-height: 88vh; overflow: hidden; }
</style>
