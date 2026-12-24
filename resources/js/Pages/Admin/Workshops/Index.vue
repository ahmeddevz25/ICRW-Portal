<script setup>
import { ref, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useAuth } from '@/composables/useAuth';
import { useToast } from '@/composables/useToast';
import { useFormat } from '@/composables/useFormat';

const props = defineProps({
    workshops: { type: Array, required: true },
    categories: { type: Array, required: true },
    facultyProfiles: { type: Array, required: true },
    facultyManageUrl: { type: String, default: null },
    curriculumTopics: { type: Array, required: true },
    kpis: { type: Object, required: true },
});

const page = usePage();
const { can } = useAuth();
const toast = useToast();
const { formatPkr, appLink, stripHtml } = useFormat();

const search = ref('');
const categoryFilter = ref('');
const statusFilter = ref('');
const showModal = ref(false);
const saving = ref(false);
const generatingMeeting = ref(false);
const showScheduler = ref(false);
const selectedPresetId = ref('');

const editingWorkshop = ref(null);
const originalSchedule = ref('');
const originalDuration = ref('');

const schedDate = ref(new Date(Date.now() + 3 * 86400000).toISOString().slice(0, 10));
const schedTime = ref('19:00');
const schedDuration = ref(120);

const form = ref({
    title: '',
    code: '',
    category_id: '',
    workshop_type: '',
    faculty_anchor: '',
    schedule_time: '',
    scheduled_at: '',
    duration: '120-Min Live Intensive',
    fee: 3500,
    zoom_link: '',
    zoom_passcode: '',
    status: 'upcoming',
    lead_summary: '',
    overview: '',
    takeaways: ['', '', '', ''],
    is_featured: true,
    is_active: true,
    notify_schedule_change: true,
});

const filteredWorkshops = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.workshops.filter((w) => {
        if (categoryFilter.value && String(w.category_id) !== String(categoryFilter.value)) return false;
        if (statusFilter.value && w.status !== statusFilter.value) return false;
        if (!q) return true;
        return (
            (w.title || '').toLowerCase().includes(q) ||
            (w.code || '').toLowerCase().includes(q) ||
            (w.instructor_name || '').toLowerCase().includes(q) ||
            (w.category_name || '').toLowerCase().includes(q)
        );
    });
});

const timingChangedOnEdit = computed(() => {
    if (!editingWorkshop.value) return false;
    return (
        form.value.schedule_time.trim() !== originalSchedule.value ||
        form.value.duration.trim() !== originalDuration.value
    );
});

const groupedTopics = computed(() => {
    const map = {};
    props.curriculumTopics.forEach((t) => {
        const g = t.category_name || 'General';
        if (!map[g]) map[g] = [];
        map[g].push(t);
    });
    return map;
});

function openCreate() {
    editingWorkshop.value = null;
    selectedPresetId.value = '';
    showScheduler.value = false;
    originalSchedule.value = '';
    originalDuration.value = '';
    form.value = {
        title: '',
        code: '',
        category_id: props.categories[0]?.id || '',
        workshop_type: '',
        faculty_anchor: props.facultyProfiles[0]?.anchor || '',
        schedule_time: '',
        scheduled_at: '',
        duration: '120-Min Live Intensive',
        fee: 3500,
        zoom_link: '',
        zoom_passcode: '',
        status: 'upcoming',
        lead_summary: '',
        overview: '',
        takeaways: [
            'Intensive craft training & live critique',
            'Downloadable templates & prompt kit',
            'Direct feedback from distinguished faculty',
            'Verifiable ICRW Completion Certificate',
        ],
        is_featured: true,
        is_active: true,
        notify_schedule_change: true,
    };
    showModal.value = true;
}

function openEdit(ws) {
    editingWorkshop.value = ws;
    selectedPresetId.value = '';
    showScheduler.value = false;
    originalSchedule.value = (ws.schedule_time || '').trim();
    originalDuration.value = (ws.duration || '').trim();

    const instLower = (ws.instructor_name || '').toLowerCase();
    const matchedProfile = props.facultyProfiles.find(
        (fp) =>
            (fp.name || '').toLowerCase() === instLower ||
            (instLower && (fp.name || '').toLowerCase().includes(instLower))
    );

    form.value = {
        title: ws.title || '',
        code: ws.code || '',
        category_id: ws.category_id || '',
        workshop_type: ws.workshop_type || '',
        faculty_anchor: matchedProfile?.anchor || '',
        schedule_time: ws.schedule_time || '',
        scheduled_at: ws.scheduled_at || '',
        duration: ws.duration || '120-Min Live Intensive',
        fee: ws.fee ?? 3500,
        zoom_link: ws.zoom_link || '',
        zoom_passcode: ws.zoom_passcode || '',
        status: ws.status || 'upcoming',
        lead_summary: stripHtml(ws.lead_summary || ''),
        overview: stripHtml(ws.overview || ''),
        takeaways: ws.takeaways?.length ? [...ws.takeaways] : [''],
        is_featured: !!ws.is_featured,
        is_active: !!ws.is_active,
        notify_schedule_change: true,
    };
    showModal.value = true;
}

function applyCurriculumPreset() {
    const topic = props.curriculumTopics.find((t) => String(t.id) === String(selectedPresetId.value));
    if (!topic) return;
    form.value.title = topic.title || '';
    form.value.category_id = topic.category_id || form.value.category_id;
    form.value.workshop_type = topic.topic_type || '';
    form.value.duration = topic.duration || '120-Min Live Intensive';
    form.value.lead_summary = stripHtml(topic.lead_summary || '');
    form.value.overview = stripHtml(topic.overview || '');
    if (topic.outcomes?.length) {
        form.value.takeaways = [...topic.outcomes];
    }
    toast.success('Workshop fields pre-filled from Curriculum Directory.');
}

function syncScheduleLabelFromDatetime() {
    if (!form.value.scheduled_at) return;
    const d = new Date(form.value.scheduled_at);
    if (Number.isNaN(d.getTime())) return;

    const matchMins = String(form.value.duration || '').match(/(\d+)\s*-?\s*min/i);
    const durationMins = matchMins ? parseInt(matchMins[1], 10) : 120;
    const end = new Date(d.getTime() + durationMins * 60000);

    const dayStr = d.toLocaleDateString('en-US', { weekday: 'long', month: 'short', day: 'numeric' });
    const startStr = d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
    const endStr = end.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
    form.value.schedule_time = `${dayStr} • ${startStr} – ${endStr} PKT`;
}

function addTakeaway() {
    form.value.takeaways.push('');
}

function removeTakeaway(idx) {
    form.value.takeaways.splice(idx, 1);
}

async function generateZoomMeeting(meetingType = 1) {
    generatingMeeting.value = true;
    try {
        const body = {
            title: form.value.title || 'ICRW Live Masterclass',
            platform: 'zoom',
            duration: meetingType === 2 ? Number(schedDuration.value) : 120,
            meeting_type: meetingType,
        };
        if (meetingType === 2) {
            body.start_time = `${schedDate.value}T${schedTime.value}:00`;
        }
        const res = await fetch(appLink('/admin/workshops/generate-meeting'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': page.props.csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify(body),
        });
        const data = await res.json();
        if (data.success && data.link) {
            form.value.zoom_link = data.link;
            if (data.passcode) form.value.zoom_passcode = data.passcode;
            if (data.formatted_schedule) {
                form.value.schedule_time = data.formatted_schedule;
            } else if (meetingType === 1) {
                form.value.schedule_time = 'Today • Live Instant Masterclass';
                form.value.status = 'ongoing';
            }
            if (meetingType === 2) {
                form.value.scheduled_at = `${schedDate.value}T${schedTime.value}`;
                form.value.duration = `${schedDuration.value}-Min Live Intensive`;
                showScheduler.value = false;
            }
            toast.success('Zoom meeting credentials generated and synced.');
        } else {
            toast.warning(data.message || 'Unable to auto-generate Zoom meeting.');
        }
    } catch (e) {
        toast.error('Failed to connect to Zoom meeting service.');
    } finally {
        generatingMeeting.value = false;
    }
}

async function saveWorkshop() {
    saving.value = true;
    const isEdit = !!editingWorkshop.value;
    const url = isEdit
        ? appLink(`/admin/workshops/${editingWorkshop.value.id}`)
        : appLink('/admin/workshops');

    const payload = {
        ...form.value,
        takeaways: form.value.takeaways.filter((t) => String(t || '').trim() !== ''),
        is_featured: form.value.is_featured ? 1 : 0,
        is_active: form.value.is_active ? 1 : 0,
        notify_schedule_change: form.value.notify_schedule_change ? 1 : 0,
        ...(isEdit ? { _method: 'PUT' } : {}),
    };

    try {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': page.props.csrfToken,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (res.ok && data.success) {
            showModal.value = false;
            toast.success(data.message || 'Masterclass saved successfully!');
            router.reload({ preserveScroll: true });
        } else {
            const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
            toast.error(firstErr || data.message || 'Failed to save masterclass.');
        }
    } catch (e) {
        toast.error('Network error while saving masterclass.');
    } finally {
        saving.value = false;
    }
}

async function toggleWorkshopFlag(ws, type) {
    const endpoint = type === 'featured' ? 'toggle-featured' : 'toggle-active';
    try {
        const res = await fetch(appLink(`/admin/workshops/${ws.id}/${endpoint}`), {
            method: 'PATCH',
            headers: {
                'X-CSRF-TOKEN': page.props.csrfToken,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const data = await res.json();
        if (res.ok && data.success) {
            toast.success(data.message);
            router.reload({ preserveScroll: true });
        } else {
            toast.error(data.message || 'Failed to update status.');
            router.reload({ preserveScroll: true });
        }
    } catch (e) {
        toast.error('Failed to update workshop status.');
    }
}

async function deleteWorkshop(ws) {
    const ok = await toast.confirm({
        title: 'Delete Masterclass?',
        text: `Delete masterclass "${ws.title}" permanently?`,
        confirmText: 'Yes, Delete Masterclass',
    });
    if (!ok) return;
    try {
        const res = await fetch(appLink(`/admin/workshops/${ws.id}/delete`), {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': page.props.csrfToken,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const data = await res.json();
        if (res.ok && data.success) {
            toast.success(data.message);
            router.reload({ preserveScroll: true });
        } else {
            toast.error(data.message || 'Cannot delete workshop.');
        }
    } catch (e) {
        toast.error('Failed to delete workshop.');
    }
}
</script>

<template>
    <AdminLayout title="Live Workshops & Masterclasses">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="fw-bold text-dark mb-1">Live Workshops &amp; Masterclasses (Zoom)</h4>
                <small class="text-muted">Manage scheduled live sessions, faculty leads, Zoom rooms, and automatic schedule notifications</small>
            </div>
            <div class="d-flex gap-2">
                <a :href="appLink('/#single-workshop')" target="_blank" class="btn btn-sm btn-outline-secondary">
                    <i class="bx bx-link-external me-1"></i> View Home Spotlight
                </a>
                <button v-if="can('workshops.create')" type="button" class="btn btn-sm btn-primary px-3" @click="openCreate">
                    <i class="bx bx-plus me-1"></i> Add Live Masterclass
                </button>
            </div>
        </div>

        <!-- 4 KPI Cards (No Seats Concept) -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <small class="text-muted fw-semibold text-uppercase">Total Workshops</small>
                    <h3 class="fw-bold text-dark mb-0 mt-1">{{ kpis.total }}</h3>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <small class="text-muted fw-semibold text-uppercase">Active &amp; Published</small>
                    <h3 class="fw-bold text-success mb-0 mt-1">{{ kpis.active }}</h3>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <small class="text-muted fw-semibold text-uppercase">Featured on Home</small>
                    <h3 class="fw-bold text-warning mb-0 mt-1">{{ kpis.featured }}</h3>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <small class="text-muted fw-semibold text-uppercase">Total Enrollments</small>
                    <h3 class="fw-bold text-info mb-0 mt-1">{{ kpis.total_enrollments ?? 0 }}</h3>
                </div>
            </div>
        </div>

        <!-- Workshops Table -->
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h6 class="fw-bold mb-0">Masterclasses Directory</h6>
                <div class="d-flex flex-wrap gap-2">
                    <input v-model="search" type="search" class="form-control form-control-sm" style="width: 210px;" placeholder="Search workshop or instructor..." />
                    <select v-model="categoryFilter" class="form-select form-select-sm" style="width: 190px;">
                        <option value="">All Academic Streams</option>
                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                    <select v-model="statusFilter" class="form-select form-select-sm" style="width: 135px;">
                        <option value="">All Statuses</option>
                        <option value="upcoming">Upcoming</option>
                        <option value="ongoing">Ongoing</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="text-muted text-uppercase small">
                            <th class="text-center" style="width: 45px;">#</th>
                            <th>Title &amp; Schedule</th>
                            <th>Stream &amp; Type</th>
                            <th>Faculty Lead</th>
                            <th>Fee &amp; Enrolled</th>
                            <th class="text-center">Featured</th>
                            <th class="text-center">Active</th>
                            <th class="text-center" style="width: 130px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="filteredWorkshops.length === 0">
                            <td colspan="8" class="text-center text-muted py-5">No workshops found.</td>
                        </tr>
                        <tr v-for="(ws, idx) in filteredWorkshops" :key="ws.id">
                            <td class="text-center text-muted small">{{ idx + 1 }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    <span class="fw-bold text-dark">{{ ws.title }}</span>
                                    <span v-if="ws.is_featured && !ws.is_expired" class="badge bg-label-warning" style="font-size: 10px;">
                                        <i class="bx bxs-star"></i> Featured
                                    </span>
                                    <span v-if="ws.is_expired" class="badge bg-label-danger" style="font-size: 10px;">
                                        <i class="bx bx-time"></i> Expired / Closed
                                    </span>
                                </div>
                                <div class="small text-muted mt-1" style="font-size: 11px;">
                                    <span class="badge bg-label-secondary font-monospace me-1">{{ ws.code }}</span>
                                    <i class="bx bx-time-five"></i> {{ ws.schedule_time }}
                                </div>
                                <div v-if="ws.scheduled_at_display" class="small mt-0.5" :class="ws.is_expired ? 'text-danger' : 'text-success'" style="font-size: 10.5px;">
                                    <i class="bx bx-calendar-check me-0.5"></i>
                                    {{ ws.is_expired ? 'Ended:' : 'Auto-closes:' }} {{ ws.scheduled_at_display }}
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-label-primary text-uppercase" style="font-size: 10.5px;">{{ ws.category_name }}</span>
                                <small class="text-muted d-block mt-0.5" style="font-size: 11px;">{{ ws.workshop_type }}</small>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img
                                        v-if="ws.instructor_avatar"
                                        :src="ws.instructor_avatar"
                                        alt=""
                                        class="rounded-circle border"
                                        style="width: 30px; height: 30px; object-fit: cover;"
                                    />
                                    <div>
                                        <div class="small fw-semibold text-dark" style="line-height: 1.2;">{{ ws.instructor_name }}</div>
                                        <small v-if="ws.instructor_title" class="text-muted d-block" style="font-size: 10.5px;">
                                            {{ ws.instructor_title.slice(0, 34) }}
                                        </small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ formatPkr(ws.fee) }}</div>
                                <small class="text-muted">Enrolled: <strong class="text-primary">{{ ws.enrolled_count }}</strong></small>
                            </td>
                            <td class="text-center">
                                <div class="form-check form-switch d-inline-flex justify-content-center m-0">
                                    <input class="form-check-input" type="checkbox" :checked="ws.is_featured" @change="toggleWorkshopFlag(ws, 'featured')" />
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="form-check form-switch d-inline-flex justify-content-center m-0">
                                    <input class="form-check-input" type="checkbox" :checked="ws.is_active" @change="toggleWorkshopFlag(ws, 'active')" />
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex align-items-center gap-2">
                                    <a :href="ws.preview_url" target="_blank" class="btn btn-sm btn-icon btn-outline-info" title="Preview">
                                        <i class="bx bx-link-external"></i>
                                    </a>
                                    <button v-if="can('workshops.edit')" type="button" class="btn btn-sm btn-icon btn-outline-primary" @click="openEdit(ws)" title="Edit">
                                        <i class="bx bx-edit"></i>
                                    </button>
                                    <button v-if="can('workshops.delete')" type="button" class="btn btn-sm btn-icon btn-outline-danger" @click="deleteWorkshop(ws)" title="Delete">
                                        <i class="bx bx-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add / Edit Masterclass Modal -->
        <div v-if="showModal" class="icrw-vue-modal-backdrop" @click.self="showModal = false">
            <div class="icrw-vue-modal-card shadow-lg" style="max-width: 960px;">
                <div class="border-bottom px-4 py-3 bg-light d-flex justify-content-between align-items-center rounded-top-4">
                    <div>
                        <h5 class="fw-bold text-dark mb-0">
                            {{ editingWorkshop ? `Edit Masterclass: ${editingWorkshop.title}` : 'Add New Live Masterclass' }}
                        </h5>
                        <small class="text-muted">Configure schedule, faculty lead, Zoom credentials &amp; Home highlights</small>
                    </div>
                    <button type="button" class="btn-close" @click="showModal = false"></button>
                </div>

                <form @submit.prevent="saveWorkshop">
                    <div class="p-4" style="max-height: 74vh; overflow-y: auto;">
                        <!-- 1. Workshop & Faculty Lead -->
                        <div class="p-3 rounded-3 mb-4" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <h6 class="fw-bold text-dark mb-0"><i class="bx bx-video-recording text-primary me-1"></i> 1. Live Workshop &amp; Faculty Lead</h6>
                                <div v-if="curriculumTopics.length" class="d-flex align-items-center gap-2">
                                    <label class="small fw-semibold text-primary mb-0">Load from Curriculum:</label>
                                    <select v-model="selectedPresetId" class="form-select form-select-sm" style="width: 260px;" @change="applyCurriculumPreset">
                                        <option value="">-- Optional Pre-fill --</option>
                                        <optgroup v-for="(items, gName) in groupedTopics" :key="gName" :label="gName">
                                            <option v-for="t in items" :key="t.id" :value="t.id">{{ t.title }} ({{ t.code }})</option>
                                        </optgroup>
                                    </select>
                                </div>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label class="form-label small fw-semibold">Masterclass Title <span class="text-danger">*</span></label>
                                    <input v-model="form.title" type="text" class="form-control" required />
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Unique Code <small class="text-muted">(Auto if blank)</small></label>
                                    <input v-model="form.code" type="text" class="form-control font-monospace" placeholder="WS-LIVE-..." />
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Academic Stream <span class="text-danger">*</span></label>
                                    <select v-model="form.category_id" class="form-select" required>
                                        <option value="">Select Stream...</option>
                                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Workshop Type / Subtitle <span class="text-danger">*</span></label>
                                    <input v-model="form.workshop_type" type="text" class="form-control" required />
                                </div>
                                <div class="col-md-4">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="form-label small fw-semibold mb-0">Faculty Lead / Speaker <span class="text-danger">*</span></label>
                                        <Link v-if="facultyManageUrl" :href="facultyManageUrl" class="small text-primary text-decoration-none" style="font-size: 11px;">
                                            <i class="bx bx-user-plus"></i> Manage Faculty
                                        </Link>
                                    </div>
                                    <select v-model="form.faculty_anchor" class="form-select" required>
                                        <option value="">-- Select Faculty --</option>
                                        <option v-for="fp in facultyProfiles" :key="fp.anchor" :value="fp.anchor">
                                            {{ fp.name }}{{ fp.role ? ` — ${fp.role.slice(0, 34)}` : '' }}
                                        </option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Schedule, Fee & Zoom -->
                        <div class="p-3 rounded-3 mb-4" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
                            <h6 class="fw-bold text-dark mb-3"><i class="bx bx-time-five text-success me-1"></i> 2. Schedule, Fee &amp; Zoom Credentials</h6>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Session Date &amp; Time (PKT) <small class="text-success">(Auto-Expire)</small></label>
                                    <input v-model="form.scheduled_at" type="datetime-local" class="form-control" @change="syncScheduleLabelFromDatetime" />
                                    <small class="text-muted d-block mt-1" style="font-size: 11px;">
                                        Auto-hides from Home &amp; closes enrollment once this date/time passes.
                                    </small>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Display Schedule Label <span class="text-danger">*</span></label>
                                    <input v-model="form.schedule_time" type="text" class="form-control" required placeholder="Saturday, Dec 26 • 7:00 PM – 9:00 PM PKT" />
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold">Duration <span class="text-danger">*</span></label>
                                    <input v-model="form.duration" type="text" class="form-control" required />
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold">Fee (PKR) <span class="text-danger">*</span></label>
                                    <input v-model.number="form.fee" type="number" min="0" step="100" class="form-control" required />
                                </div>

                                <!-- Auto Schedule Change Email Switch -->
                                <div v-if="editingWorkshop" class="col-12">
                                    <div class="p-2.5 px-3 rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: #fffbeb; border: 1px solid #fde68a;">
                                        <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                                            <input id="vueNotifySchedule" v-model="form.notify_schedule_change" class="form-check-input mt-0" type="checkbox" />
                                            <label class="form-check-label small fw-semibold text-dark" for="vueNotifySchedule">
                                                <i class="bx bx-envelope text-warning me-1"></i>
                                                Email enrolled students automatically if schedule time or duration changes
                                            </label>
                                        </div>
                                        <span
                                            v-if="timingChangedOnEdit && form.notify_schedule_change && editingWorkshop.enrolled_count > 0"
                                            class="badge bg-label-warning fw-bold"
                                            style="font-size: 11px;"
                                        >
                                            <i class="bx bx-mail-send me-1"></i>
                                            Timing updated &mdash; {{ editingWorkshop.enrolled_count }} enrolled student(s) will be emailed
                                        </span>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="form-label small fw-semibold mb-0">Live Meeting Link</label>
                                        <div class="d-flex gap-1">
                                            <button type="button" class="btn btn-xs btn-primary" :disabled="generatingMeeting" @click="generateZoomMeeting(1)">
                                                <i class="bx bx-bolt-circle text-warning"></i> Instant Zoom
                                            </button>
                                            <button type="button" class="btn btn-xs btn-outline-primary" @click="showScheduler = !showScheduler">
                                                <i class="bx bx-calendar"></i> Schedule Picker
                                            </button>
                                        </div>
                                    </div>
                                    <input v-model="form.zoom_link" type="url" class="form-control" placeholder="https://zoom.us/j/..." />
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Zoom Passcode</label>
                                    <input v-model="form.zoom_passcode" type="text" class="form-control font-monospace" />
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Status</label>
                                    <select v-model="form.status" class="form-select">
                                        <option value="upcoming">Upcoming</option>
                                        <option value="ongoing">Ongoing</option>
                                        <option value="completed">Completed</option>
                                        <option value="cancelled">Cancelled</option>
                                    </select>
                                </div>

                                <div v-if="showScheduler" class="col-12">
                                    <div class="p-3 rounded-3 bg-white border border-primary">
                                        <div class="row g-2 align-items-end">
                                            <div class="col-md-3">
                                                <label class="form-label small fw-semibold">Session Date</label>
                                                <input v-model="schedDate" type="date" class="form-control form-control-sm" />
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label small fw-semibold">Start Time (PKT)</label>
                                                <input v-model="schedTime" type="time" class="form-control form-control-sm" />
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label small fw-semibold">Duration</label>
                                                <select v-model.number="schedDuration" class="form-select form-select-sm">
                                                    <option :value="60">60 Minutes</option>
                                                    <option :value="90">90 Minutes</option>
                                                    <option :value="120">120 Minutes</option>
                                                    <option :value="180">180 Minutes</option>
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <button type="button" class="btn btn-sm btn-primary w-100" :disabled="generatingMeeting" @click="generateZoomMeeting(2)">
                                                    {{ generatingMeeting ? 'Scheduling...' : 'Schedule & Sync' }}
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Key Highlights -->
                        <div class="p-3 rounded-3 mb-4" style="background: #fffbeb; border: 1px solid #fde68a;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="fw-bold text-dark mb-0"><i class="bx bx-star text-warning me-1"></i> 3. Home Spotlight Key Highlights</h6>
                                <button type="button" class="btn btn-xs btn-warning text-dark fw-bold" @click="addTakeaway">
                                    <i class="bx bx-plus"></i> Add Point
                                </button>
                            </div>
                            <div class="row g-2">
                                <div v-for="(item, idx) in form.takeaways" :key="idx" class="col-md-6">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-white text-success"><i class="bx bx-check-circle"></i></span>
                                        <input v-model="form.takeaways[idx]" type="text" class="form-control" :placeholder="`Highlight #${idx + 1}`" />
                                        <button type="button" class="btn btn-outline-danger" @click="removeTakeaway(idx)"><i class="bx bx-trash"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 4. Summary & Display -->
                        <div class="p-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Lead Summary <span class="text-danger">*</span></label>
                                <textarea v-model="form.lead_summary" class="form-control" rows="2" required></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Detailed Syllabus &amp; Overview</label>
                                <textarea v-model="form.overview" class="form-control" rows="4"></textarea>
                            </div>
                            <div class="d-flex gap-4">
                                <div class="form-check form-switch">
                                    <input id="vueWsFeat" v-model="form.is_featured" class="form-check-input" type="checkbox" />
                                    <label class="form-check-label small fw-semibold" for="vueWsFeat">Featured on Home Spotlight</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input id="vueWsAct" v-model="form.is_active" class="form-check-input" type="checkbox" />
                                    <label class="form-check-label small fw-semibold" for="vueWsAct">Active &amp; Accepting Students</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="border-top px-4 py-3 bg-light d-flex justify-content-end gap-2 rounded-bottom-4">
                        <button type="button" class="btn btn-outline-secondary" @click="showModal = false">Cancel</button>
                        <button type="submit" class="btn btn-primary fw-bold px-4" :disabled="saving">
                            {{ saving ? 'Saving...' : (editingWorkshop ? 'Update Masterclass' : 'Create Masterclass') }}
                        </button>
                    </div>
                </form>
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
