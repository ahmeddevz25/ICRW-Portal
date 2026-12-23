<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useToast } from '@/composables/useToast';
import { useFormat } from '@/composables/useFormat';

const props = defineProps({
    kpis: { type: Object, required: true },
    chart: { type: Object, required: true },
    topPages: { type: Array, required: true },
    devices: { type: Object, required: true },
    sources: { type: Array, required: true },
    recentVisits: { type: Array, required: true },
});

const page = usePage();
const toast = useToast();
const { appLink } = useFormat();

const search = ref('');
const deviceFilter = ref('');
const sourceFilter = ref('');
const chartEl = ref(null);
let trafficChart = null;

const filteredVisits = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.recentVisits.filter((v) => {
        if (deviceFilter.value && v.device_type !== deviceFilter.value) return false;
        if (sourceFilter.value && v.referrer_source !== sourceFilter.value) return false;
        if (!q) return true;
        return (
            (v.user_name || '').toLowerCase().includes(q) ||
            (v.ip_address || '').toLowerCase().includes(q) ||
            (v.page_title || '').toLowerCase().includes(q) ||
            (v.path || '').toLowerCase().includes(q) ||
            (v.browser || '').toLowerCase().includes(q)
        );
    });
});

async function clearOldVisits() {
    const ok = await toast.confirm({
        title: 'Clear Old Visitor Records?',
        text: 'Remove visitor analytics records older than 90 days?',
        confirmText: 'Yes, Clear Records',
    });
    if (!ok) return;
    try {
        const res = await fetch(appLink('/admin/visitors/clear'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': page.props.csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ days: 90 }),
        });
        const data = await res.json();
        if (res.ok && data.success) {
            toast.success(data.message);
            router.reload({ preserveScroll: true });
        }
    } catch (e) {
        toast.error('Failed to clear old visitor records.');
    }
}

onMounted(() => {
    if (chartEl.value && typeof window.ApexCharts !== 'undefined') {
        trafficChart = new window.ApexCharts(chartEl.value, {
            chart: { type: 'area', height: 260, toolbar: { show: false }, fontFamily: 'Plus Jakarta Sans, sans-serif' },
            series: [
                { name: 'Unique Visitors', data: props.chart.unique || [] },
                { name: 'Page Views', data: props.chart.views || [] },
            ],
            colors: ['#092145', '#10b981'],
            stroke: { curve: 'smooth', width: 2.5 },
            dataLabels: { enabled: false },
            xaxis: { categories: props.chart.labels || [] },
            grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
        });
        trafficChart.render();
    }
});

onUnmounted(() => {
    if (trafficChart) trafficChart.destroy();
});
</script>

<template>
    <AdminLayout title="Website Visitor Analytics">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h4 class="fw-bold text-dark mb-1">Website Visitor Analytics</h4>
                <small class="text-muted">Live human traffic insights across public pages (search bots &amp; admin ignored)</small>
            </div>
            <div class="d-flex gap-2">
                <a :href="appLink('/admin/visitors/export?range=30days')" class="btn btn-sm btn-outline-primary">
                    <i class="bx bx-download me-1"></i> Export CSV
                </a>
                <button type="button" class="btn btn-sm btn-outline-danger" @click="clearOldVisits">
                    <i class="bx bx-trash me-1"></i> Clear Old Logs
                </button>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <small class="text-muted fw-semibold">TODAY UNIQUE VISITORS</small>
                    <h3 class="fw-bold text-dark mb-0 mt-1">{{ kpis.today_unique }}</h3>
                    <small class="text-muted">{{ kpis.today_views }} page views</small>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <small class="text-muted fw-semibold">YESTERDAY UNIQUE</small>
                    <h3 class="fw-bold text-dark mb-0 mt-1">{{ kpis.yesterday_unique }}</h3>
                    <small class="text-muted">{{ kpis.yesterday_views }} page views</small>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <small class="text-muted fw-semibold">LAST 7 DAYS UNIQUE</small>
                    <h3 class="fw-bold text-success mb-0 mt-1">{{ kpis.week_unique }}</h3>
                    <small class="text-muted">{{ kpis.week_views }} page views</small>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <small class="text-muted fw-semibold">ALL-TIME UNIQUE</small>
                    <h3 class="fw-bold text-primary mb-0 mt-1">{{ kpis.total_unique }}</h3>
                    <small class="text-muted">{{ kpis.total_views }} total views</small>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0">14-Day Visitor Traffic Trend</h6>
                    </div>
                    <div class="card-body">
                        <div ref="chartEl"></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0">Devices &amp; Top Pages</h6>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-around text-center pb-3 mb-3 border-bottom">
                            <div>
                                <div class="fw-bold fs-5 text-primary">{{ devices.Desktop || 0 }}</div>
                                <small class="text-muted">Desktop</small>
                            </div>
                            <div>
                                <div class="fw-bold fs-5 text-success">{{ devices.Mobile || 0 }}</div>
                                <small class="text-muted">Mobile</small>
                            </div>
                            <div>
                                <div class="fw-bold fs-5 text-info">{{ devices.Tablet || 0 }}</div>
                                <small class="text-muted">Tablet</small>
                            </div>
                        </div>
                        <div v-for="tp in topPages" :key="tp.path" class="d-flex justify-content-between align-items-center py-1.5 small">
                            <span class="text-truncate pe-2 fw-semibold text-dark">{{ tp.page_title || tp.path }}</span>
                            <span class="badge bg-label-primary">{{ tp.views }} views</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h6 class="fw-bold mb-0">Recent Visitors Log</h6>
                <div class="d-flex flex-wrap gap-2">
                    <input v-model="search" type="search" class="form-control form-control-sm" style="width: 210px;" placeholder="Search IP, page, user..." />
                    <select v-model="deviceFilter" class="form-select form-select-sm" style="width: 130px;">
                        <option value="">All Devices</option>
                        <option value="Desktop">Desktop</option>
                        <option value="Mobile">Mobile</option>
                        <option value="Tablet">Tablet</option>
                    </select>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="text-muted text-uppercase small">
                            <th>Time (PKT)</th>
                            <th>Visitor</th>
                            <th>Page Visited</th>
                            <th>Device &amp; Browser</th>
                            <th>Source</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="filteredVisits.length === 0">
                            <td colspan="5" class="text-center text-muted py-4">No visitor records found.</td>
                        </tr>
                        <tr v-for="v in filteredVisits" :key="v.id">
                            <td class="small">
                                <div class="fw-semibold text-dark">{{ v.time }}</div>
                                <small class="text-muted">{{ v.time_ago }}</small>
                            </td>
                            <td class="small">
                                <span class="fw-bold text-dark">{{ v.user_name }}</span>
                                <span v-if="v.is_registered" class="badge bg-label-primary ms-1" style="font-size: 10px;">Registered</span>
                                <span class="badge ms-1" :class="v.visit_count > 1 ? 'bg-label-info' : 'bg-label-success'" style="font-size: 10px;">
                                    {{ v.visit_count > 1 ? `Returning • ${v.visit_count}x` : 'New' }}
                                </span>
                                <div class="text-muted font-monospace" style="font-size: 11px;">{{ v.user_email || v.ip_address }}</div>
                            </td>
                            <td class="small">
                                <div class="fw-semibold text-dark">{{ v.page_title }}</div>
                                <small class="text-muted font-monospace">{{ v.path }}</small>
                            </td>
                            <td class="small">
                                <div class="fw-semibold">{{ v.device_type }}</div>
                                <small class="text-muted">{{ v.browser }} &bull; {{ v.os }}</small>
                            </td>
                            <td>
                                <span class="badge bg-label-dark">{{ v.referrer_source }}</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AdminLayout>
</template>
