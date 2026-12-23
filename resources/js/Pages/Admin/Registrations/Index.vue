<script setup>
import { ref, computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useAuth } from '@/composables/useAuth';
import { useToast } from '@/composables/useToast';
import { useFormat } from '@/composables/useFormat';

const props = defineProps({
    registrations: { type: Array, required: true },
    workshops: { type: Array, required: true },
    kpis: { type: Object, required: true },
});

const page = usePage();
const { can } = useAuth();
const toast = useToast();
const { formatPkr, appLink } = useFormat();

const search = ref('');
const workshopFilter = ref('');
const statusFilter = ref('');
const inspecting = ref(null);
const adminNotes = ref('');
const actionBusy = ref(false);

const filteredRegs = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.registrations.filter((r) => {
        if (workshopFilter.value && String(r.workshop_id) !== String(workshopFilter.value)) return false;
        if (statusFilter.value && r.payment_status !== statusFilter.value) return false;
        if (!q) return true;
        return (
            (r.student_name || '').toLowerCase().includes(q) ||
            (r.student_email || '').toLowerCase().includes(q) ||
            (r.student_phone || '').toLowerCase().includes(q) ||
            (r.registration_code || '').toLowerCase().includes(q) ||
            (r.workshop_title || '').toLowerCase().includes(q)
        );
    });
});

function openDetail(reg) {
    inspecting.value = reg;
    adminNotes.value = reg.admin_notes || '';
}

async function verifyPayment(reg) {
    const ok = await toast.confirm({
        title: 'Verify & Confirm Payment?',
        text: `Confirm fee payment for "${reg.student_name}" (${reg.registration_code})? Official confirmation email & live Zoom access will be unlocked immediately.`,
        icon: 'question',
        confirmText: 'Yes, Verify & Unlock',
        confirmColor: '#059669',
    });
    if (!ok) return;
    actionBusy.value = true;
    try {
        const res = await fetch(appLink(`/admin/registrations/${reg.id}/verify`), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': page.props.csrfToken,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ admin_notes: adminNotes.value }),
        });
        const data = await res.json();
        if (res.ok && data.success) {
            inspecting.value = null;
            toast.success(data.message || 'Payment verified & email dispatched.');
            router.reload({ preserveScroll: true });
        } else {
            toast.error(data.message || 'Verification failed.');
        }
    } catch (e) {
        toast.error('Network error while verifying payment.');
    } finally {
        actionBusy.value = false;
    }
}

async function rejectPayment(reg) {
    let reason = adminNotes.value || '';
    if (typeof window !== 'undefined' && window.Swal) {
        const result = await window.Swal.fire({
            icon: 'warning',
            title: 'Reject Registration?',
            text: `Reject "${reg.registration_code}" for ${reg.student_name}?`,
            input: 'text',
            inputLabel: 'Rejection Reason (optional)',
            inputValue: reason,
            inputPlaceholder: 'e.g. Payment receipt could not be verified',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            confirmButtonText: 'Yes, Reject',
        });
        if (!result.isConfirmed) return;
        reason = result.value || '';
    } else if (!window.confirm(`Reject registration "${reg.registration_code}" for ${reg.student_name}?`)) {
        return;
    }

    actionBusy.value = true;
    try {
        const res = await fetch(appLink(`/admin/registrations/${reg.id}/reject`), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': page.props.csrfToken,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ admin_notes: reason }),
        });
        const data = await res.json();
        if (res.ok && data.success) {
            inspecting.value = null;
            toast.warning(data.message || 'Registration marked rejected.');
            router.reload({ preserveScroll: true });
        } else {
            toast.error(data.message || 'Rejection failed.');
        }
    } catch (e) {
        toast.error('Network error while rejecting registration.');
    } finally {
        actionBusy.value = false;
    }
}

function statusBadgeClass(status) {
    if (status === 'verified') return 'bg-label-success';
    if (status === 'rejected') return 'bg-label-danger';
    return 'bg-label-warning';
}
</script>

<template>
    <AdminLayout title="Registrations & Fee Approvals">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="fw-bold text-dark mb-1">Student Registrations Desk</h4>
                <small class="text-muted">Review enrollments, verify fee payments, unlock Zoom access, and export records</small>
            </div>
            <a :href="appLink('/admin/registrations/export/csv')" class="btn btn-sm btn-outline-primary">
                <i class="bx bx-download me-1"></i> Export CSV
            </a>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <small class="text-muted fw-semibold">TOTAL REGISTRATIONS</small>
                    <h3 class="fw-bold text-dark mb-0 mt-1">{{ kpis.total }}</h3>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <small class="text-muted fw-semibold">PENDING REVIEW</small>
                    <h3 class="fw-bold text-warning mb-0 mt-1">{{ kpis.pending }}</h3>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <small class="text-muted fw-semibold">VERIFIED ENROLLMENTS</small>
                    <h3 class="fw-bold text-success mb-0 mt-1">{{ kpis.verified }}</h3>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <small class="text-muted fw-semibold">VERIFIED REVENUE</small>
                    <h3 class="fw-bold text-primary mb-0 mt-1">{{ formatPkr(kpis.revenue) }}</h3>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex flex-wrap gap-2">
                    <select v-model="workshopFilter" class="form-select form-select-sm" style="width: 240px;">
                        <option value="">All Workshops</option>
                        <option v-for="w in workshops" :key="w.id" :value="w.id">{{ w.title }}</option>
                    </select>
                    <select v-model="statusFilter" class="form-select form-select-sm" style="width: 160px;">
                        <option value="">All Statuses</option>
                        <option value="pending">Pending Review</option>
                        <option value="verified">Verified</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
                <input v-model="search" type="search" class="form-control form-control-sm" style="width: 230px;" placeholder="Search student, email, ID..." />
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="text-muted text-uppercase small">
                            <th>Ref ID</th>
                            <th>Student &amp; Education</th>
                            <th>Workshop</th>
                            <th>Fee &amp; Method</th>
                            <th class="text-center">Status</th>
                            <th class="text-center" style="width: 140px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="filteredRegs.length === 0">
                            <td colspan="6" class="text-center text-muted py-5">No registrations matched your filters.</td>
                        </tr>
                        <tr v-for="r in filteredRegs" :key="r.id">
                            <td>
                                <span class="badge bg-label-secondary font-monospace">{{ r.registration_code }}</span>
                                <small class="text-muted d-block mt-0.5" style="font-size: 10.5px;">{{ r.created_at }}</small>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ r.student_name }}</div>
                                <div class="small text-muted">{{ r.student_email }}</div>
                                <div class="small text-muted">
                                    {{ r.student_phone }}
                                    <span v-if="r.student_education"> &bull; {{ r.student_education }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark small">{{ r.workshop_title }}</div>
                                <small class="text-muted">{{ r.workshop_schedule }}</small>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ formatPkr(r.payment_amount) }}</div>
                                <small class="text-muted text-uppercase">{{ r.payment_method }}</small>
                            </td>
                            <td class="text-center">
                                <span class="badge text-uppercase" :class="statusBadgeClass(r.payment_status)">{{ r.payment_status }}</span>
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-sm btn-icon btn-outline-primary" @click="openDetail(r)" title="Inspect Details">
                                        <i class="bx bx-show"></i>
                                    </button>
                                    <button
                                        v-if="can('registrations.verify') && r.payment_status === 'pending'"
                                        type="button"
                                        class="btn btn-sm btn-icon btn-outline-success"
                                        :disabled="actionBusy"
                                        @click="verifyPayment(r)"
                                        title="Verify &amp; Approve Payment"
                                    >
                                        <i class="bx bx-check"></i>
                                    </button>
                                    <button
                                        v-if="can('registrations.verify') && r.payment_status === 'pending'"
                                        type="button"
                                        class="btn btn-sm btn-icon btn-outline-danger"
                                        :disabled="actionBusy"
                                        @click="rejectPayment(r)"
                                        title="Reject Registration"
                                    >
                                        <i class="bx bx-x"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Registration Audit Modal -->
        <div v-if="inspecting" class="icrw-vue-modal-backdrop" @click.self="inspecting = null">
            <div class="icrw-vue-modal-card shadow-lg" style="max-width: 720px;">
                <div class="border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="fw-bold text-dark mb-0">Registration {{ inspecting.registration_code }}</h5>
                        <small class="text-muted">Submitted {{ inspecting.created_at }}</small>
                    </div>
                    <button type="button" class="btn-close" @click="inspecting = null"></button>
                </div>
                <div class="p-4" style="max-height: 75vh; overflow-y: auto;">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 bg-light border h-100 small">
                                <h6 class="fw-bold text-dark border-bottom pb-1 mb-2">Participant Information</h6>
                                <div class="mb-1"><strong>Name:</strong> {{ inspecting.student_name }}</div>
                                <div class="mb-1"><strong>Email:</strong> {{ inspecting.student_email }}</div>
                                <div class="mb-1"><strong>WhatsApp:</strong> {{ inspecting.student_phone }}</div>
                                <div><strong>Education:</strong> {{ inspecting.student_education || 'Not Provided' }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 bg-light border h-100 small">
                                <h6 class="fw-bold text-dark border-bottom pb-1 mb-2">Masterclass Details</h6>
                                <div class="mb-1"><strong>Title:</strong> {{ inspecting.workshop_title }}</div>
                                <div class="mb-1"><strong>Stream:</strong> {{ inspecting.workshop_stream }}</div>
                                <div class="mb-1"><strong>Instructor:</strong> {{ inspecting.workshop_author }}</div>
                                <div><strong>Schedule:</strong> {{ inspecting.workshop_schedule }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 border bg-white mb-3 small">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <div><strong>Fee:</strong> {{ formatPkr(inspecting.payment_amount) }}</div>
                            <div><strong>Method:</strong> <span class="text-uppercase">{{ inspecting.payment_method }}</span></div>
                            <div><strong>Status:</strong> <span class="badge text-uppercase" :class="statusBadgeClass(inspecting.payment_status)">{{ inspecting.payment_status }}</span></div>
                        </div>
                        <div v-if="inspecting.payment_proof" class="mt-3 text-center">
                            <a :href="inspecting.payment_proof" target="_blank">
                                <img :src="inspecting.payment_proof" alt="Payment Proof" class="img-fluid rounded border" style="max-height: 220px;" />
                            </a>
                        </div>
                    </div>

                    <div>
                        <label class="form-label small fw-semibold">Internal Audit Notes</label>
                        <textarea v-model="adminNotes" class="form-control form-control-sm" rows="2"></textarea>
                    </div>
                </div>
                <div class="border-top px-4 py-3 bg-light d-flex justify-content-between align-items-center rounded-bottom-4">
                    <button type="button" class="btn btn-outline-secondary" @click="inspecting = null">Close</button>
                    <div v-if="can('registrations.verify') && inspecting.payment_status === 'pending'" class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-danger" :disabled="actionBusy" @click="rejectPayment(inspecting)">
                            <i class="bx bx-x me-1"></i> Reject
                        </button>
                        <button type="button" class="btn btn-success fw-bold" :disabled="actionBusy" @click="verifyPayment(inspecting)">
                            <i class="bx bx-check-circle me-1"></i> Verify &amp; Send Confirmation Email
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

<style scoped>
.icrw-vue-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.55);
    z-index: 1080;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
}
.icrw-vue-modal-card {
    background: #ffffff;
    border-radius: 16px;
    width: 100%;
}
</style>
