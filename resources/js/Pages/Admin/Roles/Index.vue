<script setup>
import { ref, computed } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useAuth } from '@/composables/useAuth';
import { useFormat } from '@/composables/useFormat';

const props = defineProps({
    roles: { type: Array, required: true },
    groupedPermissions: { type: Object, required: true },
});

const { can, isSuperAdmin } = useAuth();
const { appLink } = useFormat();

const search = ref('');
const showModal = ref(false);
const editingRole = ref(null);
const viewingRole = ref(null);

const form = useForm({
    name: '',
    description: '',
    permissions: [],
});

const filteredRoles = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return props.roles;
    return props.roles.filter(
        (r) => (r.name || '').toLowerCase().includes(q) || (r.slug || '').toLowerCase().includes(q)
    );
});

function openCreate() {
    editingRole.value = null;
    form.reset();
    form.clearErrors();
    form.permissions = [];
    showModal.value = true;
}

function openEdit(role) {
    editingRole.value = role;
    form.clearErrors();
    form.name = role.name;
    form.description = role.description || '';
    form.permissions = [...(role.permission_ids || [])];
    showModal.value = true;
}

function toggleModulePermissions(perms) {
    const ids = perms.map((p) => p.id);
    const allSelected = ids.every((id) => form.permissions.includes(id));
    if (allSelected) {
        form.permissions = form.permissions.filter((id) => !ids.includes(id));
    } else {
        const merged = new Set([...form.permissions, ...ids]);
        form.permissions = Array.from(merged);
    }
}

function saveRole() {
    if (editingRole.value) {
        form.put(appLink(`/roles/${editingRole.value.id}/update`), {
            preserveScroll: true,
            onSuccess: () => { showModal.value = false; },
        });
    } else {
        form.post(appLink('/roles/store'), {
            preserveScroll: true,
            onSuccess: () => { showModal.value = false; },
        });
    }
}

function canDeleteRole(role) {
    if (!can('roles.delete')) return false;
    if (isSuperAdmin.value) return true;
    return !role.is_system && role.users_count === 0;
}

function deleteRole(role) {
    const warnMsg =
        role.users_count > 0
            ? `Role "${role.name}" is currently assigned to ${role.users_count} user(s). Deleting it will unassign it from those users. Continue?`
            : `Delete role "${role.name}"?`;

    if (typeof window !== 'undefined' && window.Swal) {
        window.Swal.fire({
            icon: 'warning',
            title: 'Delete Role?',
            text: warnMsg,
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            confirmButtonText: 'Yes, Delete Role',
        }).then((res) => {
            if (res.isConfirmed) {
                router.delete(appLink(`/roles/${role.id}/delete`), { preserveScroll: true });
            }
        });
        return;
    }

    if (!window.confirm(warnMsg)) return;
    router.delete(appLink(`/roles/${role.id}/delete`), { preserveScroll: true });
}
</script>

<template>
    <AdminLayout title="Roles Management">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h5 class="mb-0 fw-bold text-dark">Security Roles &amp; Permission Matrix</h5>
                    <small class="text-muted">Control RBAC access levels across portal modules</small>
                </div>
                <div class="d-flex gap-2">
                    <input v-model="search" type="search" class="form-control form-control-sm" style="width: 220px;" placeholder="Search roles..." />
                    <button v-if="can('roles.create')" type="button" class="btn btn-primary btn-sm px-3" @click="openCreate">
                        <i class="bx bx-plus me-1"></i> Add Role
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="text-muted text-uppercase small">
                            <th class="text-center" style="width: 55px;">#</th>
                            <th>Role Name</th>
                            <th>Users</th>
                            <th>Permissions</th>
                            <th class="text-center" style="width: 120px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(r, idx) in filteredRoles" :key="r.id">
                            <td class="text-center text-muted small">{{ idx + 1 }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar avatar-sm rounded p-1" :class="r.is_system ? 'bg-label-warning' : 'bg-label-primary'">
                                        <i class="bx" :class="r.is_system ? 'bx-crown' : 'bx-shield-quarter'"></i>
                                    </span>
                                    <div>
                                        <span class="fw-bold text-dark">{{ r.name }}</span>
                                        <span v-if="r.is_system" class="badge bg-label-warning ms-1" style="font-size: 10px;">Core</span>
                                        <small class="text-muted d-block font-monospace" style="font-size: 11px;">{{ r.slug }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-label-secondary">{{ r.users_count }} user(s)</span>
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" @click="viewingRole = r">
                                    <i class="bx bx-key me-1"></i> View ({{ r.permissions.length }})
                                </button>
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex gap-2">
                                    <button v-if="can('roles.edit')" type="button" class="btn btn-sm btn-icon btn-outline-primary" @click="openEdit(r)" title="Edit Role">
                                        <i class="bx bx-edit"></i>
                                    </button>
                                    <button
                                        v-if="canDeleteRole(r)"
                                        type="button"
                                        class="btn btn-sm btn-icon btn-outline-danger"
                                        @click="deleteRole(r)"
                                        title="Delete Role"
                                    >
                                        <i class="bx bx-trash"></i>
                                    </button>
                                    <button v-else type="button" class="btn btn-sm btn-icon btn-outline-secondary" disabled :title="r.is_system ? 'Core system role cannot be deleted' : 'Role has assigned users'">
                                        <i class="bx bx-lock"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- View Permissions Modal -->
        <div v-if="viewingRole" class="icrw-vue-modal-backdrop" @click.self="viewingRole = null">
            <div class="icrw-vue-modal-card shadow-lg" style="max-width: 540px;">
                <div class="border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0">{{ viewingRole.name }} — Permissions</h5>
                    <button type="button" class="btn-close" @click="viewingRole = null"></button>
                </div>
                <div class="p-4">
                    <div v-if="viewingRole.permissions.length === 0" class="text-muted small">No permissions assigned yet.</div>
                    <div v-else class="d-flex flex-wrap gap-2">
                        <span v-for="p in viewingRole.permissions" :key="p" class="badge bg-label-primary px-2.5 py-1.5">{{ p }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add / Edit Role Modal -->
        <div v-if="showModal" class="icrw-vue-modal-backdrop" @click.self="showModal = false">
            <div class="icrw-vue-modal-card shadow-lg" style="max-width: 780px;">
                <div class="border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0">{{ editingRole ? 'Edit Role & Permissions' : 'Create Security Role' }}</h5>
                    <button type="button" class="btn-close" @click="showModal = false"></button>
                </div>
                <form @submit.prevent="saveRole">
                    <div class="p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Role Name <span class="text-danger">*</span></label>
                            <input v-model="form.name" type="text" class="form-control" :class="{ 'is-invalid': form.errors.name }" required />
                            <div v-if="form.errors.name" class="invalid-feedback">{{ form.errors.name }}</div>
                        </div>

                        <label class="form-label fw-semibold small mb-2">Assign Module Permissions</label>
                        <div class="row g-3">
                            <div v-for="(perms, mod) in groupedPermissions" :key="mod" class="col-md-6">
                                <div class="p-3 border rounded-3 bg-light h-100">
                                    <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                                        <strong class="text-uppercase small text-primary">{{ mod || 'General' }}</strong>
                                        <button type="button" class="btn btn-xs btn-link p-0 text-decoration-none" @click="toggleModulePermissions(perms)">
                                            Toggle All
                                        </button>
                                    </div>
                                    <div v-for="perm in perms" :key="perm.id" class="form-check mb-1">
                                        <input
                                            :id="`perm_${perm.id}`"
                                            v-model="form.permissions"
                                            class="form-check-input"
                                            type="checkbox"
                                            :value="perm.id"
                                        />
                                        <label class="form-check-label small" :for="`perm_${perm.id}`">{{ perm.name }}</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="border-top px-4 py-3 bg-light d-flex justify-content-end gap-2 rounded-bottom-4">
                        <button type="button" class="btn btn-outline-secondary" @click="showModal = false">Cancel</button>
                        <button type="submit" class="btn btn-primary fw-bold px-4" :disabled="form.processing">
                            {{ form.processing ? 'Saving...' : (editingRole ? 'Update Role' : 'Create Role') }}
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
    max-height: 90vh;
    overflow-y: auto;
}
</style>
