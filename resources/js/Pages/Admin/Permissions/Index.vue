<script setup>
import { ref, computed } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useAuth } from '@/composables/useAuth';
import { useFormat } from '@/composables/useFormat';
import { confirmAction } from '@/composables/useToast';

const props = defineProps({
    permissions: { type: Array, required: true },
});

const { can } = useAuth();
const { appLink } = useFormat();

const search = ref('');
const showModal = ref(false);
const editingPerm = ref(null);

const form = useForm({ name: '' });

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return props.permissions;
    return props.permissions.filter(
        (p) =>
            (p.name || '').toLowerCase().includes(q) ||
            (p.slug || '').toLowerCase().includes(q) ||
            (p.module || '').toLowerCase().includes(q)
    );
});

function openCreate() {
    editingPerm.value = null;
    form.reset();
    form.clearErrors();
    showModal.value = true;
}

function openEdit(p) {
    editingPerm.value = p;
    form.clearErrors();
    form.name = p.name;
    showModal.value = true;
}

function savePerm() {
    if (editingPerm.value) {
        form.put(appLink(`/permissions/update/${editingPerm.value.id}`), {
            preserveScroll: true,
            onSuccess: () => { showModal.value = false; },
        });
    } else {
        form.post(appLink('/permissions/store'), {
            preserveScroll: true,
            onSuccess: () => { showModal.value = false; },
        });
    }
}

async function deletePerm(p) {
    const ok = await confirmAction({
        title: 'Delete Permission?',
        text: `Delete permission "${p.name}" permanently?`,
        confirmText: 'Yes, Delete Permission',
    });
    if (!ok) return;
    router.delete(appLink(`/permissions/delete/${p.id}`), { preserveScroll: true });
}
</script>

<template>
    <AdminLayout title="Permissions Management">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h5 class="mb-0 fw-bold text-dark">Granular System Permissions</h5>
                    <small class="text-muted">Manage fine-grained capability keys across RBAC roles</small>
                </div>
                <div class="d-flex gap-2">
                    <input v-model="search" type="search" class="form-control form-control-sm" style="width: 230px;" placeholder="Search permission or module..." />
                    <button v-if="can('permissions.create')" type="button" class="btn btn-primary btn-sm px-3" @click="openCreate">
                        <i class="bx bx-plus me-1"></i> Add Permission
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="text-muted text-uppercase small">
                            <th class="text-center" style="width: 55px;">#</th>
                            <th>Permission Name &amp; Slug</th>
                            <th>Module</th>
                            <th class="text-center" style="width: 120px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(p, idx) in filtered" :key="p.id">
                            <td class="text-center text-muted small">{{ idx + 1 }}</td>
                            <td>
                                <span class="fw-bold text-dark d-block">{{ p.name }}</span>
                                <code class="text-primary small">{{ p.slug }}</code>
                            </td>
                            <td>
                                <span class="badge bg-label-info text-capitalize">{{ p.module }}</span>
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex gap-2">
                                    <button v-if="can('permissions.edit')" type="button" class="btn btn-sm btn-icon btn-outline-primary" @click="openEdit(p)">
                                        <i class="bx bx-edit"></i>
                                    </button>
                                    <button v-if="can('permissions.delete')" type="button" class="btn btn-sm btn-icon btn-outline-danger" @click="deletePerm(p)">
                                        <i class="bx bx-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-if="showModal" class="icrw-vue-modal-backdrop" @click.self="showModal = false">
            <div class="icrw-vue-modal-card shadow-lg" style="max-width: 460px;">
                <div class="border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0">{{ editingPerm ? 'Edit Permission' : 'Add Permission' }}</h5>
                    <button type="button" class="btn-close" @click="showModal = false"></button>
                </div>
                <form @submit.prevent="savePerm">
                    <div class="p-4">
                        <label class="form-label fw-semibold small">Permission Key / Name <span class="text-danger">*</span></label>
                        <input v-model="form.name" type="text" class="form-control" placeholder="e.g. workshops.export" required />
                        <div v-if="form.errors.name" class="text-danger small mt-1">{{ form.errors.name }}</div>
                    </div>
                    <div class="border-top px-4 py-3 bg-light d-flex justify-content-end gap-2 rounded-bottom-4">
                        <button type="button" class="btn btn-outline-secondary" @click="showModal = false">Cancel</button>
                        <button type="submit" class="btn btn-primary fw-bold px-4" :disabled="form.processing">Save</button>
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
