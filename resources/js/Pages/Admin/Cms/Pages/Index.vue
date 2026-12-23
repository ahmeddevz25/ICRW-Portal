<script setup>
import { ref, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useAuth } from '@/composables/useAuth';
import { useToast } from '@/composables/useToast';
import { useFormat } from '@/composables/useFormat';

const props = defineProps({
    pages: { type: Array, required: true },
    stats: { type: Object, required: true },
    schemaTypes: { type: Array, required: true },
    robotsOptions: { type: Array, required: true },
});

const page = usePage();
const { can } = useAuth();
const toast = useToast();
const { appLink } = useFormat();

const search = ref('');
const statusFilter = ref('');
const showModal = ref(false);
const saving = ref(false);
const editingPage = ref(null);
const ogFile = ref(null);

const form = ref({
    title: '',
    slug: '',
    template: 'default',
    is_active: true,
    meta_title: '',
    meta_description: '',
    meta_keywords: '',
    canonical_url: '',
    robots: 'index, follow',
    og_title: '',
    og_description: '',
    schema_type: 'WebPage',
    custom_schema_json: '',
});

const filteredPages = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.pages.filter((p) => {
        if (statusFilter.value === 'active' && !p.is_active) return false;
        if (statusFilter.value === 'inactive' && p.is_active) return false;
        if (!q) return true;
        return (
            (p.title || '').toLowerCase().includes(q) ||
            (p.slug || '').toLowerCase().includes(q) ||
            (p.meta_title || '').toLowerCase().includes(q)
        );
    });
});

function openCreate() {
    editingPage.value = null;
    ogFile.value = null;
    form.value = {
        title: '',
        slug: '',
        template: 'default',
        is_active: true,
        meta_title: '',
        meta_description: '',
        meta_keywords: '',
        canonical_url: '',
        robots: 'index, follow',
        og_title: '',
        og_description: '',
        schema_type: 'WebPage',
        custom_schema_json: '',
    };
    showModal.value = true;
}

function openEdit(p) {
    editingPage.value = p;
    ogFile.value = null;
    form.value = {
        title: p.title || '',
        slug: p.slug || '',
        template: p.template || 'default',
        is_active: !!p.is_active,
        meta_title: p.meta_title || '',
        meta_description: p.meta_description || '',
        meta_keywords: p.meta_keywords || '',
        canonical_url: p.canonical_url || '',
        robots: p.robots || 'index, follow',
        og_title: p.og_title || '',
        og_description: p.og_description || '',
        schema_type: p.schema_type || 'WebPage',
        custom_schema_json: p.custom_schema_json || '',
    };
    showModal.value = true;
}

async function savePage() {
    saving.value = true;
    const isEdit = !!editingPage.value;
    const url = isEdit ? appLink(`/admin/cms/pages/${editingPage.value.id}`) : appLink('/admin/cms/pages');

    const fd = new FormData();
    Object.entries(form.value).forEach(([k, v]) => {
        if (k === 'is_active') {
            fd.append(k, v ? '1' : '0');
        } else if (v !== null && v !== undefined) {
            fd.append(k, v);
        }
    });
    if (ogFile.value) fd.append('og_image_file', ogFile.value);
    if (isEdit) fd.append('_method', 'PUT');

    try {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': page.props.csrfToken,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: fd,
        });
        const data = await res.json();
        if (res.ok && (data.status || data.success)) {
            showModal.value = false;
            toast.success(data.message || 'Page saved.');
            router.reload({ preserveScroll: true });
        } else {
            const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
            toast.error(firstErr || data.message || 'Failed to save page.');
        }
    } catch (e) {
        toast.error('Network error while saving page.');
    } finally {
        saving.value = false;
    }
}

async function toggleStatus(p) {
    try {
        const res = await fetch(appLink(`/admin/cms/pages/${p.id}/toggle-status`), {
            method: 'PATCH',
            headers: {
                'X-CSRF-TOKEN': page.props.csrfToken,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const data = await res.json();
        if (res.ok && data.status) {
            toast.success(data.message || 'Page visibility updated.');
            router.reload({ preserveScroll: true });
        }
    } catch (e) {
        toast.error('Failed to toggle page status.');
    }
}

async function deletePage(p) {
    const ok = await toast.confirm({
        title: 'Delete CMS Page?',
        text: `Delete page "${p.title}" and all of its sections permanently?`,
        confirmText: 'Yes, Delete Page',
    });
    if (!ok) return;
    try {
        const res = await fetch(appLink(`/admin/cms/pages/${p.id}/delete`), {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': page.props.csrfToken,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const data = await res.json();
        if (res.ok && (data.status || data.success)) {
            toast.success(data.message || 'Page deleted.');
            router.reload({ preserveScroll: true });
        }
    } catch (e) {
        toast.error('Failed to delete page.');
    }
}

function seoBadge(score) {
    if (score >= 80) return 'bg-success';
    if (score >= 50) return 'bg-warning text-dark';
    return 'bg-danger';
}
</script>

<template>
    <AdminLayout title="Content Management — Pages & SEO">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="fw-bold text-dark mb-1">Website Pages Directory</h4>
                <small class="text-muted">Manage dynamic pages, structured sections, and per-page SEO metadata</small>
            </div>
            <button v-if="can('cms.create')" type="button" class="btn btn-sm btn-primary px-3" @click="openCreate">
                <i class="bx bx-plus me-1"></i> Create New Page
            </button>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <small class="text-muted fw-semibold">TOTAL PAGES</small>
                    <h3 class="fw-bold text-dark mb-0 mt-1">{{ stats.total_pages }}</h3>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <small class="text-muted fw-semibold">LIVE ACTIVE PAGES</small>
                    <h3 class="fw-bold text-success mb-0 mt-1">{{ stats.active_pages }}</h3>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <small class="text-muted fw-semibold">TOTAL SECTIONS</small>
                    <h3 class="fw-bold text-primary mb-0 mt-1">{{ stats.total_sections }}</h3>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <small class="text-muted fw-semibold">AVERAGE SEO SCORE</small>
                    <h3 class="fw-bold text-info mb-0 mt-1">{{ stats.avg_seo }}%</h3>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <select v-model="statusFilter" class="form-select form-select-sm" style="width: 150px;">
                    <option value="">All Statuses</option>
                    <option value="active">Active Only</option>
                    <option value="inactive">Inactive</option>
                </select>
                <input v-model="search" type="search" class="form-control form-control-sm" style="width: 240px;" placeholder="Search page title or slug..." />
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="text-muted text-uppercase small">
                            <th style="width: 45px;">#</th>
                            <th>Page &amp; Route</th>
                            <th>SEO Health</th>
                            <th>Robots</th>
                            <th class="text-center">Active</th>
                            <th class="text-center" style="width: 220px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(p, idx) in filteredPages" :key="p.id">
                            <td class="small text-muted">{{ idx + 1 }}</td>
                            <td>
                                <span class="fw-bold text-dark">{{ p.title }}</span>
                                <span v-if="p.is_system" class="badge bg-label-primary ms-1" style="font-size: 10px;">Core</span>
                                <small class="text-muted d-block font-monospace">/{{ p.slug === 'home' ? '' : p.slug }}</small>
                            </td>
                            <td>
                                <span class="badge mb-1" :class="seoBadge(p.seo_score)">SEO {{ p.seo_score }}%</span>
                                <small class="text-muted d-block text-truncate" style="max-width: 250px;">{{ p.meta_title || 'No meta title' }}</small>
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ p.robots }}</span></td>
                            <td class="text-center">
                                <div class="form-check form-switch d-inline-block m-0">
                                    <input class="form-check-input" type="checkbox" :checked="p.is_active" :disabled="!can('cms.edit')" @change="toggleStatus(p)" />
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex align-items-center gap-2">
                                    <Link :href="p.sections_url" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1 px-2 py-1">
                                        <i class="bx bx-layer"></i> Sections
                                        <span class="badge bg-white text-primary ms-0.5">{{ p.sections_count }}</span>
                                    </Link>
                                    <a :href="p.public_url" target="_blank" class="btn btn-sm btn-icon btn-outline-info" title="Preview">
                                        <i class="bx bx-link-external"></i>
                                    </a>
                                    <button v-if="can('cms.edit')" type="button" class="btn btn-sm btn-icon btn-outline-primary" @click="openEdit(p)" title="Edit SEO">
                                        <i class="bx bx-edit-alt"></i>
                                    </button>
                                    <button v-if="can('cms.delete') && !p.is_system" type="button" class="btn btn-sm btn-icon btn-outline-danger" @click="deletePage(p)" title="Delete">
                                        <i class="bx bx-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add / Edit Page & SEO Modal -->
        <div v-if="showModal" class="icrw-vue-modal-backdrop" @click.self="showModal = false">
            <div class="icrw-vue-modal-card shadow-lg" style="max-width: 760px;">
                <div class="border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0">{{ editingPage ? `Edit Page & SEO: ${editingPage.title}` : 'Create Dynamic CMS Page' }}</h5>
                    <button type="button" class="btn-close" @click="showModal = false"></button>
                </div>
                <form @submit.prevent="savePage">
                    <div class="p-4" style="max-height: 72vh; overflow-y: auto;">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Page Title <span class="text-danger">*</span></label>
                                <input v-model="form.title" type="text" class="form-control" required />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">URL Slug</label>
                                <input v-model="form.slug" type="text" class="form-control font-monospace" :disabled="editingPage?.is_system" placeholder="auto-from-title" />
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">SEO Meta Title</label>
                                <input v-model="form.meta_title" type="text" class="form-control" />
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">SEO Meta Description</label>
                                <textarea v-model="form.meta_description" class="form-control" rows="2"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Meta Keywords</label>
                                <input v-model="form.meta_keywords" type="text" class="form-control" />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Robots Directive</label>
                                <select v-model="form.robots" class="form-select">
                                    <option v-for="r in robotsOptions" :key="r" :value="r">{{ r }}</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Schema.org Type</label>
                                <select v-model="form.schema_type" class="form-select">
                                    <option v-for="s in schemaTypes" :key="s" :value="s">{{ s }}</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">OG Image Upload</label>
                                <input type="file" class="form-control" accept="image/*" @change="ogFile = $event.target.files[0]" />
                            </div>
                            <div class="col-md-6 d-flex align-items-center pt-3">
                                <div class="form-check form-switch">
                                    <input id="vuePageActive" v-model="form.is_active" class="form-check-input" type="checkbox" />
                                    <label class="form-check-label small fw-semibold" for="vuePageActive">Page Visible on Site</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="border-top px-4 py-3 bg-light d-flex justify-content-end gap-2 rounded-bottom-4">
                        <button type="button" class="btn btn-outline-secondary" @click="showModal = false">Cancel</button>
                        <button type="submit" class="btn btn-primary fw-bold px-4" :disabled="saving">
                            {{ saving ? 'Saving...' : 'Save Page' }}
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
