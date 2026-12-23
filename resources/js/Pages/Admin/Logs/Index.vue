<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useFormat } from '@/composables/useFormat';
import { confirmAction } from '@/composables/useToast';

const props = defineProps({
    logs: { type: Object, required: true },
    modules: { type: Array, required: true },
    actions: { type: Array, required: true },
    users: { type: Array, required: true },
    filters: { type: Object, default: () => ({}) },
});

const { appLink } = useFormat();

const filterForm = ref({
    search: props.filters.search || '',
    module: props.filters.module || '',
    action: props.filters.action || '',
    user_id: props.filters.user_id || '',
    date: props.filters.date || '',
});

const inspectingLog = ref(null);

function applyFilters() {
    router.get(appLink('/admin/logs'), filterForm.value, { preserveState: true, replace: true });
}

function resetFilters() {
    filterForm.value = { search: '', module: '', action: '', user_id: '', date: '' };
    applyFilters();
}

async function clearOldLogs() {
    const ok = await confirmAction({
        title: 'Clear Old Activity Logs?',
        text: 'Remove activity log entries older than 30 days?',
        confirmText: 'Yes, Clear Logs',
    });
    if (!ok) return;
    router.post(appLink('/admin/logs/clear'), { days: 30 }, { preserveScroll: true });
}

function actionBadgeClass(action) {
    const a = String(action || '').toUpperCase();
    if (a.includes('DELETE') || a.includes('FAIL') || a.includes('BLOCK')) return 'bg-label-danger';
    if (a.includes('CREATE') || a.includes('LOGIN') || a.includes('REGISTER')) return 'bg-label-success';
    if (a.includes('UPDATE') || a.includes('NOTIFY')) return 'bg-label-warning';
    return 'bg-label-info';
}
</script>

<template>
    <AdminLayout title="Activity Audit Logs">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-3">
                <form class="row g-2 align-items-end" @submit.prevent="applyFilters">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Search</label>
                        <input v-model="filterForm.search" type="search" class="form-control form-control-sm" placeholder="Description or IP..." />
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Module</label>
                        <select v-model="filterForm.module" class="form-select form-select-sm">
                            <option value="">All Modules</option>
                            <option v-for="m in modules" :key="m" :value="m">{{ m }}</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Action</label>
                        <select v-model="filterForm.action" class="form-select form-select-sm">
                            <option value="">All Actions</option>
                            <option v-for="a in actions" :key="a" :value="a">{{ a }}</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Date</label>
                        <input v-model="filterForm.date" type="date" class="form-control form-control-sm" />
                    </div>
                    <div class="col-md-3 d-flex gap-2 justify-content-md-end">
                        <button type="submit" class="btn btn-primary btn-sm px-3">Filter</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" @click="resetFilters">Reset</button>
                        <button type="button" class="btn btn-outline-danger btn-sm" @click="clearOldLogs" title="Clear Old Logs">
                            <i class="bx bx-trash me-1"></i> Clear Old Logs
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="text-muted text-uppercase small">
                            <th>Timestamp (PKT)</th>
                            <th>Actor</th>
                            <th>Module</th>
                            <th>Action</th>
                            <th>Description</th>
                            <th>IP</th>
                            <th class="text-center">Inspect</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!logs.data || logs.data.length === 0">
                            <td colspan="7" class="text-center text-muted py-5">No audit logs matched your filter.</td>
                        </tr>
                        <tr v-for="log in logs.data" :key="log.id">
                            <td class="small text-nowrap text-muted">{{ log.created_at }}</td>
                            <td class="small fw-semibold text-dark">{{ log.user_name }}</td>
                            <td><span class="badge bg-label-secondary">{{ log.module }}</span></td>
                            <td><span class="badge" :class="actionBadgeClass(log.action)">{{ log.action }}</span></td>
                            <td class="small text-dark">{{ log.description }}</td>
                            <td class="small font-monospace text-muted">{{ log.ip_address || '—' }}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-icon btn-outline-primary" @click="inspectingLog = log">
                                    <i class="bx bx-show"></i>
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="logs.links && logs.links.length > 3" class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                <small class="text-muted">Showing {{ logs.from || 0 }}–{{ logs.to || 0 }} of {{ logs.total || 0 }}</small>
                <div class="btn-group btn-group-sm">
                    <Link
                        v-for="(link, i) in logs.links"
                        :key="i"
                        :href="link.url || '#'"
                        class="btn"
                        :class="[link.active ? 'btn-primary' : 'btn-outline-secondary', !link.url ? 'disabled' : '']"
                        preserve-scroll
                        v-html="link.label"
                    />
                </div>
            </div>
        </div>

        <div v-if="inspectingLog" class="icrw-vue-modal-backdrop" @click.self="inspectingLog = null">
            <div class="icrw-vue-modal-card shadow-lg" style="max-width: 660px;">
                <div class="border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0">Audit Record #{{ inspectingLog.id }}</h5>
                    <button type="button" class="btn-close" @click="inspectingLog = null"></button>
                </div>
                <div class="p-4 small">
                    <p class="mb-1"><strong>Actor:</strong> {{ inspectingLog.user_name }} ({{ inspectingLog.user_email || 'System' }})</p>
                    <p class="mb-1"><strong>Timestamp:</strong> {{ inspectingLog.created_at }}</p>
                    <p class="mb-1"><strong>Description:</strong> {{ inspectingLog.description }}</p>
                    <p class="mb-3"><strong>User Agent:</strong> <span class="text-muted">{{ inspectingLog.user_agent || '—' }}</span></p>
                    <div v-if="inspectingLog.old_values" class="mb-2">
                        <strong class="d-block mb-1">Previous Values:</strong>
                        <pre class="bg-light p-2 rounded border mb-0" style="max-height: 180px; overflow: auto;">{{ JSON.stringify(inspectingLog.old_values, null, 2) }}</pre>
                    </div>
                    <div v-if="inspectingLog.new_values">
                        <strong class="d-block mb-1">New Values:</strong>
                        <pre class="bg-light p-2 rounded border mb-0" style="max-height: 180px; overflow: auto;">{{ JSON.stringify(inspectingLog.new_values, null, 2) }}</pre>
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
    max-height: 90vh;
    overflow-y: auto;
}
</style>
