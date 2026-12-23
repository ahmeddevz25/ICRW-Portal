<script setup>
import { ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useAuth } from '@/composables/useAuth';
import { useToast } from '@/composables/useToast';
import { useFormat } from '@/composables/useFormat';

const props = defineProps({
    page: { type: Object, required: true },
    sections: { type: Array, required: true },
    sectionTypes: { type: Object, required: true },
});

const inertiaPage = usePage();
const { can } = useAuth();
const toast = useToast();
const { appLink } = useFormat();

const list = ref([...props.sections]);

async function moveSection(index, delta) {
    const target = index + delta;
    if (target < 0 || target >= list.value.length) return;
    const copy = [...list.value];
    const [item] = copy.splice(index, 1);
    copy.splice(target, 0, item);
    list.value = copy;

    try {
        const res = await fetch(appLink(`/admin/cms/pages/${props.page.id}/sections/reorder`), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': inertiaPage.props.csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ order: list.value.map((s) => s.id) }),
        });
        const data = await res.json();
        if (res.ok && data.status) {
            toast.success('Section order saved.');
        }
    } catch (e) {
        toast.error('Failed to save section order.');
    }
}

async function toggleSection(sec) {
    try {
        const res = await fetch(appLink(`/admin/cms/pages/${props.page.id}/sections/${sec.id}/toggle-status`), {
            method: 'PATCH',
            headers: {
                'X-CSRF-TOKEN': inertiaPage.props.csrfToken,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const data = await res.json();
        if (res.ok && data.status) {
            sec.is_active = !!data.is_active;
            toast.success(data.message);
        }
    } catch (e) {
        toast.error('Failed to toggle visibility.');
    }
}

async function deleteSection(sec) {
    const ok = await toast.confirm({
        title: 'Delete Section?',
        text: `Delete section "${sec.name}" from this page?`,
        confirmText: 'Yes, Delete Section',
    });
    if (!ok) return;
    try {
        const res = await fetch(appLink(`/admin/cms/pages/${props.page.id}/sections/${sec.id}/delete`), {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': inertiaPage.props.csrfToken,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const data = await res.json();
        if (res.ok && data.status) {
            list.value = list.value.filter((s) => s.id !== sec.id);
            toast.success(data.message);
            router.reload({ preserveScroll: true });
        }
    } catch (e) {
        toast.error('Failed to delete section.');
    }
}
</script>

<template>
    <AdminLayout :title="`Sections — ${page.title}`">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <div class="small text-muted mb-1">
                    <Link :href="appLink('/admin/cms/pages')" class="text-decoration-none">CMS Pages</Link>
                    &nbsp;/&nbsp; {{ page.title }}
                </div>
                <h4 class="fw-bold text-dark mb-0">{{ page.title }} — Page Sections</h4>
            </div>
            <div class="d-flex gap-2">
                <a :href="page.public_url" target="_blank" class="btn btn-sm btn-outline-info">
                    <i class="bx bx-link-external me-1"></i> Preview Page
                </a>
                <Link v-if="can('cms.create')" :href="appLink(`/admin/cms/pages/${page.id}/sections/create`)" class="btn btn-sm btn-primary px-3">
                    <i class="bx bx-plus me-1"></i> Add Section
                </Link>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="text-muted text-uppercase small">
                            <th style="width: 90px;">Order</th>
                            <th>Section Name &amp; Key</th>
                            <th>Type</th>
                            <th class="text-center">Visible</th>
                            <th class="text-center" style="width: 140px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="list.length === 0">
                            <td colspan="5" class="text-center text-muted py-5">No sections added yet.</td>
                        </tr>
                        <tr v-for="(sec, idx) in list" :key="sec.id">
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-secondary px-1.5" :disabled="idx === 0" @click="moveSection(idx, -1)">
                                        <i class="bx bx-up-arrow-alt"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary px-1.5" :disabled="idx === list.length - 1" @click="moveSection(idx, 1)">
                                        <i class="bx bx-down-arrow-alt"></i>
                                    </button>
                                </div>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ sec.name }}</div>
                                <small class="text-muted font-monospace">{{ sec.section_key }}</small>
                                <div v-if="sec.title" class="small text-muted text-truncate" style="max-width: 340px;">{{ sec.title }}</div>
                            </td>
                            <td>
                                <span class="badge bg-label-primary">{{ sectionTypes[sec.section_type]?.label || sec.section_type }}</span>
                            </td>
                            <td class="text-center">
                                <div class="form-check form-switch d-inline-block m-0">
                                    <input class="form-check-input" type="checkbox" :checked="sec.is_active" @change="toggleSection(sec)" />
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex align-items-center gap-2">
                                    <Link v-if="can('cms.edit')" :href="sec.edit_url" class="btn btn-sm btn-icon btn-outline-primary" title="Edit Section">
                                        <i class="bx bx-edit-alt"></i>
                                    </Link>
                                    <button v-if="can('cms.delete')" type="button" class="btn btn-sm btn-icon btn-outline-danger" @click="deleteSection(sec)" title="Delete Section">
                                        <i class="bx bx-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AdminLayout>
</template>
