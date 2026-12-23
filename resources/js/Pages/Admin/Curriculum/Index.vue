<script setup>
import { ref, computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useAuth } from '@/composables/useAuth';
import { useToast } from '@/composables/useToast';
import { useFormat } from '@/composables/useFormat';

const props = defineProps({
    topics: { type: Array, required: true },
    categories: { type: Array, required: true },
    totalTopics: { type: Number, default: 0 },
    activeTopics: { type: Number, default: 0 },
});

const page = usePage();
const { can } = useAuth();
const toast = useToast();
const { appLink, stripHtml } = useFormat();

const search = ref('');
const categoryFilter = ref('');
const statusFilter = ref('');
const showModal = ref(false);
const activeTab = ref('meta');
const saving = ref(false);
const editingTopic = ref(null);

const form = ref({
    category_id: '',
    code: '',
    title: '',
    topic_type: '',
    schedule_label: '',
    duration_label: '2-Hour Live Interactive Masterclass',
    lead_summary: '',
    overview: '',
    modules: [],
    outcomes: ['', '', '', ''],
    audience: '',
    is_active: true,
});

const filteredTopics = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.topics.filter((t) => {
        if (categoryFilter.value && String(t.category_id) !== String(categoryFilter.value)) return false;
        if (statusFilter.value !== '' && String(t.is_active ? '1' : '0') !== statusFilter.value) return false;
        if (!q) return true;
        return (
            (t.title || '').toLowerCase().includes(q) ||
            (t.code || '').toLowerCase().includes(q) ||
            (t.topic_type || '').toLowerCase().includes(q)
        );
    });
});

function defaultModules() {
    return [1, 2, 3, 4].map((n) => ({ num: `Module 0${n}`, title: '', desc: '' }));
}

function openCreate() {
    editingTopic.value = null;
    activeTab.value = 'meta';
    form.value = {
        category_id: props.categories[0]?.id || '',
        code: '',
        title: '',
        topic_type: '',
        schedule_label: '',
        duration_label: '2-Hour Live Interactive Masterclass',
        lead_summary: '',
        overview: '',
        modules: defaultModules(),
        outcomes: ['', '', '', ''],
        audience: '',
        is_active: true,
    };
    showModal.value = true;
}

function openEdit(t) {
    editingTopic.value = t;
    activeTab.value = 'meta';
    const mods = t.modules?.length ? t.modules.map((m) => ({ ...m })) : defaultModules();
    while (mods.length < 4) mods.push({ num: `Module 0${mods.length + 1}`, title: '', desc: '' });
    const outs = t.outcomes?.length ? [...t.outcomes] : ['', '', '', ''];
    while (outs.length < 4) outs.push('');

    form.value = {
        category_id: t.category_id,
        code: t.code || '',
        title: t.title || '',
        topic_type: t.topic_type || '',
        schedule_label: t.schedule_label || '',
        duration_label: t.duration_label || '',
        lead_summary: stripHtml(t.lead_summary || ''),
        overview: stripHtml(t.overview || ''),
        modules: mods,
        outcomes: outs,
        audience: stripHtml(t.audience || ''),
        is_active: !!t.is_active,
    };
    showModal.value = true;
}

async function saveTopic() {
    saving.value = true;
    const isEdit = !!editingTopic.value;
    const url = isEdit ? appLink(`/admin/curriculum/${editingTopic.value.id}`) : appLink('/admin/curriculum');

    try {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': page.props.csrfToken,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                ...form.value,
                is_active: form.value.is_active ? 1 : 0,
                ...(isEdit ? { _method: 'PUT' } : {}),
            }),
        });
        const data = await res.json();
        if (res.ok && data.success) {
            showModal.value = false;
            toast.success(data.message || 'Topic saved.');
            router.reload({ preserveScroll: true });
        } else {
            const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
            toast.error(firstErr || data.message || 'Failed to save topic.');
        }
    } catch (e) {
        toast.error('Network error while saving topic.');
    } finally {
        saving.value = false;
    }
}

async function toggleActive(t) {
    try {
        const res = await fetch(appLink(`/admin/curriculum/${t.id}/toggle-active`), {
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
        }
    } catch (e) {
        toast.error('Failed to update topic status.');
    }
}

async function deleteTopic(t) {
    const ok = await toast.confirm({
        title: 'Delete Curriculum Topic?',
        text: `Delete curriculum topic "${t.title}" permanently?`,
        confirmText: 'Yes, Delete Topic',
    });
    if (!ok) return;
    try {
        const res = await fetch(appLink(`/admin/curriculum/${t.id}/delete`), {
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
        }
    } catch (e) {
        toast.error('Failed to delete topic.');
    }
}
</script>

<template>
    <AdminLayout title="Curriculum & Academic Topics">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="fw-bold text-dark mb-1">Curriculum &amp; Academic Services</h4>
                <small class="text-muted">Manage permanent course disciplines, 4-module syllabi, and learning outcomes</small>
            </div>
            <button v-if="can('curriculum.create')" type="button" class="btn btn-sm btn-primary px-3" @click="openCreate">
                <i class="bx bx-plus me-1"></i> Add Curriculum Topic
            </button>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <small class="text-muted fw-semibold">TOTAL CURRICULUM TOPICS</small>
                    <h3 class="fw-bold text-dark mb-0 mt-1">{{ totalTopics }}</h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <small class="text-muted fw-semibold">ACTIVE SYLLABUS OFFERINGS</small>
                    <h3 class="fw-bold text-success mb-0 mt-1">{{ activeTopics }}</h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <small class="text-muted fw-semibold">ACADEMIC STREAMS</small>
                    <h3 class="fw-bold text-primary mb-0 mt-1">{{ categories.length }}</h3>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex flex-wrap gap-2">
                    <select v-model="categoryFilter" class="form-select form-select-sm" style="width: 210px;">
                        <option value="">All Academic Streams</option>
                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                    <select v-model="statusFilter" class="form-select form-select-sm" style="width: 140px;">
                        <option value="">All Statuses</option>
                        <option value="1">Active Only</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
                <input v-model="search" type="search" class="form-control form-control-sm" style="width: 220px;" placeholder="Search topic or code..." />
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="text-muted text-uppercase small">
                            <th style="width: 45px;">#</th>
                            <th>Topic &amp; Code</th>
                            <th>Academic Stream</th>
                            <th>Syllabus</th>
                            <th class="text-center">Status</th>
                            <th class="text-center" style="width: 130px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(t, idx) in filteredTopics" :key="t.id">
                            <td class="small text-muted">{{ idx + 1 }}</td>
                            <td>
                                <span class="fw-bold text-dark">{{ t.title }}</span>
                                <div class="small text-muted mt-0.5">
                                    <span class="badge bg-label-secondary font-monospace me-1">{{ t.code }}</span>
                                    {{ t.schedule_label }}
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-label-primary text-uppercase" style="font-size: 10.5px;">{{ t.category_name }}</span>
                                <small class="text-muted d-block mt-0.5">{{ t.topic_type }}</small>
                            </td>
                            <td>
                                <span class="badge bg-label-info">{{ t.modules.length }} Modules</span>
                                <small class="text-muted d-block mt-0.5">{{ t.duration_label }}</small>
                            </td>
                            <td class="text-center">
                                <div class="form-check form-switch d-inline-block m-0">
                                    <input class="form-check-input" type="checkbox" :checked="t.is_active" @change="toggleActive(t)" />
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex align-items-center gap-2">
                                    <a :href="t.preview_url" target="_blank" class="btn btn-sm btn-icon btn-outline-info" title="Preview">
                                        <i class="bx bx-link-external"></i>
                                    </a>
                                    <button v-if="can('curriculum.edit')" type="button" class="btn btn-sm btn-icon btn-outline-primary" @click="openEdit(t)" title="Edit">
                                        <i class="bx bx-edit"></i>
                                    </button>
                                    <button v-if="can('curriculum.delete')" type="button" class="btn btn-sm btn-icon btn-outline-danger" @click="deleteTopic(t)" title="Delete">
                                        <i class="bx bx-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add / Edit Curriculum Modal -->
        <div v-if="showModal" class="icrw-vue-modal-backdrop" @click.self="showModal = false">
            <div class="icrw-vue-modal-card shadow-lg" style="max-width: 880px;">
                <div class="px-4 py-3 d-flex justify-content-between align-items-center rounded-top-4 text-white" style="background: #092145;">
                    <h5 class="fw-bold mb-0 text-white">{{ editingTopic ? `Edit Topic: ${editingTopic.title}` : 'Add Curriculum Topic' }}</h5>
                    <button type="button" class="btn-close btn-close-white" @click="showModal = false"></button>
                </div>

                <form @submit.prevent="saveTopic">
                    <div class="p-4" style="max-height: 72vh; overflow-y: auto;">
                        <ul class="nav nav-pills mb-4 gap-2">
                            <li class="nav-item">
                                <button type="button" class="nav-link" :class="{ active: activeTab === 'meta' }" @click="activeTab = 'meta'">Topic Overview</button>
                            </li>
                            <li class="nav-item">
                                <button type="button" class="nav-link" :class="{ active: activeTab === 'modules' }" @click="activeTab = 'modules'">4-Module Syllabus</button>
                            </li>
                            <li class="nav-item">
                                <button type="button" class="nav-link" :class="{ active: activeTab === 'outcomes' }" @click="activeTab = 'outcomes'">Outcomes &amp; Audience</button>
                            </li>
                        </ul>

                        <div v-show="activeTab === 'meta'" class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Academic Stream <span class="text-danger">*</span></label>
                                <select v-model="form.category_id" class="form-select" required>
                                    <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Discipline Code <span class="text-danger">*</span></label>
                                <input v-model="form.code" type="text" class="form-control font-monospace" required placeholder="WS-CW06" />
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-bold">Topic Title <span class="text-danger">*</span></label>
                                <input v-model="form.title" type="text" class="form-control" required />
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Topic Type <span class="text-danger">*</span></label>
                                <input v-model="form.topic_type" type="text" class="form-control" required />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Schedule Label</label>
                                <input v-model="form.schedule_label" type="text" class="form-control" />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Duration Label</label>
                                <input v-model="form.duration_label" type="text" class="form-control" />
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Lead Summary <span class="text-danger">*</span></label>
                                <textarea v-model="form.lead_summary" class="form-control" rows="2" required></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Detailed Academic Overview</label>
                                <textarea v-model="form.overview" class="form-control" rows="4"></textarea>
                            </div>
                        </div>

                        <div v-show="activeTab === 'modules'">
                            <div v-for="(m, idx) in form.modules" :key="idx" class="p-3 border rounded-3 mb-3 bg-light">
                                <div class="row g-2">
                                    <div class="col-md-3">
                                        <label class="form-label small fw-bold">Module #</label>
                                        <input v-model="m.num" type="text" class="form-control form-control-sm font-monospace" />
                                    </div>
                                    <div class="col-md-9">
                                        <label class="form-label small fw-bold">Module Title</label>
                                        <input v-model="m.title" type="text" class="form-control form-control-sm" />
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-bold">Breakdown</label>
                                        <textarea v-model="m.desc" class="form-control form-control-sm" rows="2"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-show="activeTab === 'outcomes'">
                            <label class="form-label small fw-bold">Key Learning Outcomes</label>
                            <div v-for="(out, idx) in form.outcomes" :key="idx" class="mb-2">
                                <input v-model="form.outcomes[idx]" type="text" class="form-control form-control-sm" :placeholder="`Outcome #${idx + 1}`" />
                            </div>
                            <div class="mt-3">
                                <label class="form-label small fw-bold">Target Scholar Audience</label>
                                <textarea v-model="form.audience" class="form-control" rows="3"></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="border-top px-4 py-3 bg-light d-flex justify-content-end gap-2 rounded-bottom-4">
                        <button type="button" class="btn btn-outline-secondary" @click="showModal = false">Cancel</button>
                        <button type="submit" class="btn btn-primary fw-bold px-4" :disabled="saving">
                            {{ saving ? 'Saving...' : 'Save Topic' }}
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
