<script setup>
import { ref, computed } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useAuth } from '@/composables/useAuth';
import { useToast } from '@/composables/useToast';
import { useFormat } from '@/composables/useFormat';

const props = defineProps({
    users: { type: Array, required: true },
    roles: { type: Array, required: true },
});

const page = usePage();
const { user: currentUser, can, isSuperAdmin } = useAuth();
const toast = useToast();
const { appLink } = useFormat();

const search = ref('');
const roleFilter = ref('');
const showModal = ref(false);
const editingUser = ref(null);
const togglingId = ref(null);

const form = useForm({
    name: '',
    email: '',
    phone: '',
    role: '',
    password: '',
    is_active: true,
});

const filteredUsers = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.users.filter((u) => {
        if (roleFilter.value && u.role_name !== roleFilter.value && u.role_slug !== roleFilter.value) {
            return false;
        }
        if (!q) return true;
        return (
            (u.name || '').toLowerCase().includes(q) ||
            (u.email || '').toLowerCase().includes(q) ||
            (u.phone || '').toLowerCase().includes(q) ||
            (u.education || '').toLowerCase().includes(q)
        );
    });
});

function openCreate() {
    editingUser.value = null;
    form.reset();
    form.clearErrors();
    form.is_active = true;
    showModal.value = true;
}

function openEdit(u) {
    editingUser.value = u;
    form.clearErrors();
    form.name = u.name || '';
    form.email = u.email || '';
    form.phone = u.phone || '';
    form.role = u.role_name !== 'No Role' ? u.role_name : '';
    form.password = '';
    form.is_active = !!u.is_active;
    showModal.value = true;
}

function saveUser() {
    if (editingUser.value) {
        form.put(appLink(`/users/${editingUser.value.id}`), {
            preserveScroll: true,
            onSuccess: () => {
                showModal.value = false;
            },
        });
    } else {
        form.post(appLink('/users'), {
            preserveScroll: true,
            onSuccess: () => {
                showModal.value = false;
            },
        });
    }
}

async function toggleStatus(u) {
    if (u.id === currentUser.value?.id || togglingId.value === u.id) return;
    togglingId.value = u.id;
    try {
        const res = await fetch(appLink(`/users/${u.id}/toggle-status`), {
            method: 'PATCH',
            headers: {
                'X-CSRF-TOKEN': page.props.csrfToken,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const data = await res.json();
        if (res.ok && data.success) {
            toast.success(data.message || 'User status updated.');
            router.reload({ only: ['users'], preserveScroll: true });
        } else {
            toast.error(data.message || 'Unable to update user status.');
        }
    } catch (e) {
        toast.error('Network error while updating status.');
    } finally {
        togglingId.value = null;
    }
}

async function deleteUser(u) {
    const ok = await toast.confirm({
        title: 'Delete User?',
        text: `Delete user "${u.name}" permanently? This action cannot be undone.`,
        confirmText: 'Yes, Delete User',
    });
    if (!ok) return;
    router.delete(appLink(`/users/delete/${u.id}`), {
        preserveScroll: true,
    });
}
</script>

<template>
    <AdminLayout title="Users Management">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h5 class="mb-0 fw-bold text-dark">Users &amp; Student Accounts</h5>
                    <small class="text-muted">Manage administrators, faculty, and student portal accounts</small>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <input
                        v-model="search"
                        type="search"
                        class="form-control form-control-sm"
                        style="width: 220px;"
                        placeholder="Search name, email, phone..."
                    />
                    <select v-model="roleFilter" class="form-select form-select-sm" style="width: 170px;">
                        <option value="">All Roles</option>
                        <option v-for="r in roles" :key="r.id" :value="r.name">{{ r.name }}</option>
                    </select>
                    <button v-if="can('users.create')" type="button" class="btn btn-primary btn-sm px-3" @click="openCreate">
                        <i class="bx bx-plus me-1"></i> Add User
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="text-muted text-uppercase small">
                            <th class="text-center" style="width: 55px;">#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th class="text-center">Status</th>
                            <th class="text-center" style="width: 120px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="filteredUsers.length === 0">
                            <td colspan="7" class="text-center text-muted py-5">No matching users found.</td>
                        </tr>
                        <tr v-for="(u, idx) in filteredUsers" :key="u.id">
                            <td class="text-center text-muted small">{{ idx + 1 }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar-circle">{{ (u.name || 'U').charAt(0).toUpperCase() }}</div>
                                    <div>
                                        <span class="fw-bold text-dark d-block">{{ u.name }}</span>
                                        <small v-if="u.is_super_admin" class="text-warning fw-semibold">
                                            <i class="bx bxs-crown"></i> Super Admin
                                        </small>
                                        <small v-else-if="u.education" class="text-muted">{{ u.education }}</small>
                                    </div>
                                </div>
                            </td>
                            <td class="small">{{ u.email }}</td>
                            <td class="small">{{ u.phone || '—' }}</td>
                            <td>
                                <span class="badge" :class="u.role_is_system ? 'bg-label-warning fw-bold' : 'bg-label-primary'">
                                    {{ u.role_name }}
                                </span>
                            </td>
                            <td class="text-center">
                                <div
                                    v-if="u.id === currentUser?.id"
                                    class="d-inline-flex align-items-center gap-1 px-2.5 py-1 rounded-pill"
                                    style="background: #ecfdf5; border: 1px solid #a7f3d0; font-size: 11.5px; font-weight: 600; color: #047857;"
                                >
                                    <i class="bx bx-lock-alt"></i> Active
                                </div>
                                <div
                                    v-else
                                    class="d-inline-flex align-items-center gap-2 px-2.5 py-1 rounded-pill"
                                    :style="{
                                        background: u.is_active ? '#ecfdf5' : '#fef2f2',
                                        border: '1px solid ' + (u.is_active ? '#a7f3d0' : '#fecaca'),
                                    }"
                                >
                                    <div class="form-check form-switch m-0 p-0 d-flex align-items-center" style="min-height: auto;">
                                        <input
                                            class="form-check-input m-0"
                                            type="checkbox"
                                            role="switch"
                                            :checked="u.is_active"
                                            :disabled="togglingId === u.id || !can('users.edit')"
                                            style="cursor: pointer; width: 2.2rem; height: 1.15rem;"
                                            @change="toggleStatus(u)"
                                        />
                                    </div>
                                    <span
                                        class="fw-semibold"
                                        :style="{ fontSize: '11.5px', color: u.is_active ? '#047857' : '#b91c1c', minWidth: '48px', textAlign: 'left' }"
                                    >
                                        {{ u.is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex gap-2">
                                    <button
                                        v-if="can('users.edit')"
                                        type="button"
                                        class="btn btn-sm btn-icon btn-outline-primary"
                                        title="Edit User"
                                        @click="openEdit(u)"
                                    >
                                        <i class="bx bx-edit"></i>
                                    </button>
                                    <button
                                        v-if="can('users.delete') && u.id !== currentUser?.id"
                                        type="button"
                                        class="btn btn-sm btn-icon btn-outline-danger"
                                        title="Delete User"
                                        @click="deleteUser(u)"
                                    >
                                        <i class="bx bx-trash"></i>
                                    </button>
                                    <button v-else type="button" class="btn btn-sm btn-icon btn-outline-secondary" disabled title="Protected">
                                        <i class="bx bx-lock"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add / Edit User Modal -->
        <div v-if="showModal" class="icrw-vue-modal-backdrop" @click.self="showModal = false">
            <div class="icrw-vue-modal-card shadow-lg">
                <div class="modal-header border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0">{{ editingUser ? 'Edit User' : 'Add New User' }}</h5>
                    <button type="button" class="btn-close" @click="showModal = false"></button>
                </div>
                <form @submit.prevent="saveUser">
                    <div class="p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Full Name <span class="text-danger">*</span></label>
                                <input v-model="form.name" type="text" class="form-control" :class="{ 'is-invalid': form.errors.name }" required />
                                <div v-if="form.errors.name" class="invalid-feedback">{{ form.errors.name }}</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Email Address <span class="text-danger">*</span></label>
                                <input v-model="form.email" type="email" class="form-control" :class="{ 'is-invalid': form.errors.email }" required />
                                <div v-if="form.errors.email" class="invalid-feedback">{{ form.errors.email }}</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Phone / WhatsApp</label>
                                <input v-model="form.phone" type="text" class="form-control" />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Role</label>
                                <select v-model="form.role" class="form-select">
                                    <option value="">-- Select Role --</option>
                                    <option
                                        v-for="r in roles"
                                        :key="r.id"
                                        :value="r.name"
                                        :disabled="r.slug === 'super-admin' && !isSuperAdmin"
                                    >
                                        {{ r.name }}
                                    </option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">
                                    Password <span v-if="!editingUser" class="text-danger">*</span>
                                </label>
                                <input
                                    v-model="form.password"
                                    type="password"
                                    class="form-control"
                                    :class="{ 'is-invalid': form.errors.password }"
                                    :required="!editingUser"
                                    placeholder="••••••••"
                                />
                                <small class="text-muted">{{ editingUser ? 'Leave blank to keep existing password' : 'Minimum 6 characters' }}</small>
                                <div v-if="form.errors.password" class="invalid-feedback">{{ form.errors.password }}</div>
                            </div>
                            <div class="col-md-6 d-flex align-items-center pt-3">
                                <div class="form-check form-switch">
                                    <input id="vueUserActive" v-model="form.is_active" class="form-check-input" type="checkbox" :disabled="editingUser?.id === currentUser?.id" />
                                    <label class="form-check-label fw-semibold small" for="vueUserActive">
                                        Active Account (Allowed to sign in)
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="border-top px-4 py-3 bg-light d-flex justify-content-end gap-2 rounded-bottom-4">
                        <button type="button" class="btn btn-outline-secondary" @click="showModal = false">Cancel</button>
                        <button type="submit" class="btn btn-primary fw-bold px-4" :disabled="form.processing">
                            {{ form.processing ? 'Saving...' : (editingUser ? 'Update User' : 'Add User') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>

<style scoped>
.avatar-circle {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: rgba(9, 33, 69, 0.1);
    color: #092145;
    font-weight: 700;
    font-size: 13px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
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
    max-width: 640px;
    max-height: 90vh;
    overflow-y: auto;
}
</style>
