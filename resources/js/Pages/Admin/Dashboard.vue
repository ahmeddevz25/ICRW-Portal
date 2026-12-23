<script setup>
import { ref, computed, nextTick, onMounted, onUnmounted, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useAuth } from '@/composables/useAuth';
import { useFormat } from '@/composables/useFormat';

const props = defineProps({
    kpis: { type: Object, required: true },
    charts: { type: Object, required: true },
    visitorStats: { type: Object, required: true },
    recentRegistrations: { type: Array, default: () => [] },
});

const { user, can } = useAuth();
const { formatPkr, appLink } = useFormat();

const greeting = computed(() => {
    const h = new Date().getHours();
    if (h < 12) return 'Good morning';
    if (h < 17) return 'Good afternoon';
    return 'Good evening';
});

const todayFormatted = computed(() =>
    new Date().toLocaleDateString('en-US', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
);

const chartRange = ref('monthly');
const trendChartEl = ref(null);
const donutChartEl = ref(null);
let trendChart = null;
let donutChart = null;

function renderTrendChart() {
    if (!trendChartEl.value || typeof window.ApexCharts === 'undefined') return;
    if (trendChart) {
        trendChart.destroy();
        trendChart = null;
    }

    const src = chartRange.value === 'monthly' ? props.charts.monthly : props.charts.daily;
    trendChart = new window.ApexCharts(trendChartEl.value, {
        chart: {
            type: 'area',
            height: 300,
            toolbar: { show: false },
            fontFamily: 'Plus Jakarta Sans, sans-serif',
            redrawOnParentResize: true,
        },
        series: [
            { name: 'Verified Revenue (PKR)', data: src.revenue || [] },
            { name: 'Enrollments', data: src.enrollments || [] },
        ],
        colors: ['#092145', '#10b981'],
        dataLabels: { enabled: false },
        stroke: { curve: 'smooth', width: [2.5, 2.2] },
        fill: {
            type: 'gradient',
            gradient: { shadeIntensity: 1, opacityFrom: 0.22, opacityTo: 0.02, stops: [0, 95, 100] },
        },
        xaxis: {
            categories: src.labels || [],
            axisBorder: { show: false },
            axisTicks: { show: false },
            labels: { style: { colors: '#64748b', fontSize: '11.5px', fontWeight: 500 } },
        },
        yaxis: [
            {
                title: { text: 'Revenue (PKR)', style: { color: '#64748b', fontSize: '11px', fontWeight: 600 } },
                labels: {
                    style: { colors: '#64748b', fontSize: '11px' },
                    formatter: (v) => 'PKR ' + Math.round(v).toLocaleString(),
                },
            },
            {
                opposite: true,
                title: { text: 'Enrollments', style: { color: '#64748b', fontSize: '11px', fontWeight: 600 } },
                labels: {
                    style: { colors: '#64748b', fontSize: '11px' },
                    formatter: (v) => Math.round(v),
                },
            },
        ],
        grid: { borderColor: '#eef2f6', strokeDashArray: 4, padding: { left: 8, right: 8 } },
        legend: { position: 'top', horizontalAlign: 'right', fontSize: '12px', fontWeight: 600 },
        tooltip: { shared: true, intersect: false },
    });
    trendChart.render();
}

function renderDonutChart() {
    if (!donutChartEl.value || typeof window.ApexCharts === 'undefined') return;
    if (donutChart) {
        donutChart.destroy();
        donutChart = null;
    }

    const d = props.charts.status_donut || { verified: 0, pending: 0, rejected: 0 };
    donutChart = new window.ApexCharts(donutChartEl.value, {
        chart: {
            type: 'donut',
            height: 235,
            fontFamily: 'Plus Jakarta Sans, sans-serif',
            redrawOnParentResize: true,
        },
        series: [Number(d.verified || 0), Number(d.pending || 0), Number(d.rejected || 0)],
        labels: ['Verified', 'Pending', 'Rejected'],
        colors: ['#10b981', '#f59e0b', '#ef4444'],
        stroke: { width: 2, colors: ['#ffffff'] },
        dataLabels: { enabled: false },
        legend: { show: false },
        plotOptions: {
            pie: {
                donut: {
                    size: '72%',
                    labels: {
                        show: true,
                        name: { fontSize: '12px', color: '#64748b', offsetY: -4 },
                        value: { fontSize: '22px', fontWeight: 800, color: '#092145', offsetY: 4 },
                        total: {
                            show: true,
                            label: 'Total',
                            fontSize: '12px',
                            fontWeight: 600,
                            color: '#64748b',
                        },
                    },
                },
            },
        },
    });
    donutChart.render();
}

watch(chartRange, () => nextTick(renderTrendChart));

onMounted(() => {
    nextTick(() => {
        renderTrendChart();
        renderDonutChart();
    });
});

onUnmounted(() => {
    if (trendChart) trendChart.destroy();
    if (donutChart) donutChart.destroy();
});
</script>

<template>
    <AdminLayout title="Dashboard">
        <div class="icrw-dash-wrap">
            <!-- Executive Command Hero Banner -->
            <div class="icrw-command-hero mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 position-relative" style="z-index: 2;">
                    <div style="flex: 1 1 320px; min-width: 0;">
                        <div class="icrw-eyebrow-pill mb-2">
                            <span class="icrw-live-dot"></span>
                            <span>ICRW Operations &bull; {{ todayFormatted }}</span>
                        </div>
                        <h3 class="fw-bold text-white mb-1" style="font-size: 1.5rem; letter-spacing: -0.4px; line-height: 1.25;">
                            {{ greeting }}, {{ user?.name }}
                        </h3>
                        <p class="mb-0" style="color: rgba(226, 232, 240, 0.82); font-size: 13.5px;">
                            Real-time academic admissions, verified tuition revenue, and live campus traffic overview.
                        </p>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                        <Link
                            v-if="can('registrations.view')"
                            :href="appLink('/admin/registrations')"
                            class="btn icrw-hero-btn-gold d-inline-flex align-items-center gap-2"
                        >
                            <i class="bx bx-receipt fs-6"></i>
                            <span>Registrations Desk</span>
                            <span v-if="kpis.pending_registrations > 0" class="badge bg-danger text-white rounded-pill px-2" style="font-size: 10.5px;">
                                {{ kpis.pending_registrations }}
                            </span>
                        </Link>
                        <Link
                            v-if="can('workshops.view')"
                            :href="appLink('/admin/workshops')"
                            class="btn icrw-hero-btn-glass d-inline-flex align-items-center gap-2"
                        >
                            <i class="bx bx-calendar-event fs-6"></i>
                            <span>Live Workshops</span>
                        </Link>
                        <Link
                            v-if="can('cms.view')"
                            :href="appLink('/admin/cms/pages')"
                            class="btn icrw-hero-btn-glass d-inline-flex align-items-center gap-2"
                        >
                            <i class="bx bx-book-content fs-6"></i>
                            <span>CMS Pages</span>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- 4 KPI Cards (Soft Tinted Icon Badges with Crisp Icons) -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="icrw-saas-card icrw-kpi-card h-100 p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <div class="icrw-kpi-label">Verified Revenue</div>
                                <div class="icrw-kpi-value icrw-tabular mt-1">{{ formatPkr(kpis.verified_revenue) }}</div>
                            </div>
                            <div class="icrw-kpi-icon" style="background: rgba(9, 33, 69, 0.09); color: #092145;">
                                <i class="bx bx-wallet"></i>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-3 border-top" style="border-color: #eef2f6 !important; font-size: 12.5px;">
                            <span class="text-muted">This month: <strong class="text-dark icrw-tabular">{{ formatPkr(kpis.this_month_revenue) }}</strong></span>
                            <span class="badge rounded-pill" style="background: #dcfce7; color: #15803d; font-weight: 700; font-size: 11px;">
                                {{ kpis.revenue_growth_pct >= 0 ? '+' : '' }}{{ kpis.revenue_growth_pct }}%
                            </span>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="icrw-saas-card icrw-kpi-card h-100 p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <div class="icrw-kpi-label">Pending Approvals</div>
                                <div class="icrw-kpi-value icrw-tabular mt-1" style="color: #b45309;">{{ kpis.pending_registrations }}</div>
                            </div>
                            <div class="icrw-kpi-icon" style="background: rgba(245, 158, 11, 0.14); color: #d97706;">
                                <i class="bx bx-time-five"></i>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-3 border-top" style="border-color: #eef2f6 !important; font-size: 12.5px;">
                            <span class="text-muted">Awaiting fee: <strong class="text-dark icrw-tabular">{{ formatPkr(kpis.pending_revenue) }}</strong></span>
                            <Link v-if="can('registrations.view')" :href="appLink('/admin/registrations')" class="fw-bold text-decoration-none" style="color: #092145;">
                                Review &rarr;
                            </Link>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="icrw-saas-card icrw-kpi-card h-100 p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <div class="icrw-kpi-label">Confirmed Enrollments</div>
                                <div class="icrw-kpi-value icrw-tabular mt-1" style="color: #059669;">{{ kpis.verified_registrations }}</div>
                            </div>
                            <div class="icrw-kpi-icon" style="background: rgba(16, 185, 129, 0.14); color: #059669;">
                                <i class="bx bx-badge-check"></i>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-3 border-top" style="border-color: #eef2f6 !important; font-size: 12.5px;">
                            <span class="text-muted"><strong class="text-dark">{{ kpis.total_learners }}</strong> campus learners</span>
                            <span class="badge rounded-pill" style="background: #dcfce7; color: #15803d; font-weight: 700; font-size: 11px;">
                                +{{ kpis.this_month_enrollments }} this mo
                            </span>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="icrw-saas-card icrw-kpi-card h-100 p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <div class="icrw-kpi-label">Live Masterclasses</div>
                                <div class="icrw-kpi-value icrw-tabular mt-1">
                                    {{ kpis.active_workshops }} <span class="fs-6 text-muted fw-semibold">Active</span>
                                </div>
                            </div>
                            <div class="icrw-kpi-icon" style="background: rgba(197, 168, 105, 0.18); color: #9a7b3b;">
                                <i class="bx bx-video"></i>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-3 border-top" style="border-color: #eef2f6 !important; font-size: 12.5px;">
                            <span class="text-muted"><strong class="text-dark">{{ kpis.filled_seats }}</strong> active enrollments</span>
                            <Link v-if="can('workshops.view')" :href="appLink('/admin/workshops')" class="fw-bold text-decoration-none" style="color: #092145;">
                                Manage &rarr;
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Live Website Traffic Strip (Shown only to users with logs.view permission) -->
            <div v-if="can('logs.view')" class="icrw-saas-card mb-4 px-4 py-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icrw-kpi-icon" style="background: rgba(6, 182, 212, 0.13); color: #0891b2;">
                            <i class="bx bx-radar"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-dark" style="font-size: 14.5px;">Live Website Visitor Analytics</div>
                            <div class="text-muted small">Real human traffic across public pages (bots &amp; admin filtered out)</div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-4">
                        <div class="icrw-traffic-stat">
                            <span class="icrw-kpi-label d-block" style="font-size: 10.5px;">Today Unique</span>
                            <span class="fw-bold text-dark fs-5 icrw-tabular">{{ visitorStats.today_unique }}</span>
                        </div>
                        <div class="icrw-traffic-stat">
                            <span class="icrw-kpi-label d-block" style="font-size: 10.5px;">Yesterday</span>
                            <span class="fw-bold text-dark fs-5 icrw-tabular">{{ visitorStats.yesterday_unique }}</span>
                        </div>
                        <div class="icrw-traffic-stat">
                            <span class="icrw-kpi-label d-block" style="font-size: 10.5px;">Last 7 Days</span>
                            <span class="fw-bold text-dark fs-5 icrw-tabular">{{ visitorStats.week_unique }}</span>
                        </div>
                        <div class="icrw-traffic-stat">
                            <span class="icrw-kpi-label d-block" style="font-size: 10.5px;">All-Time Views</span>
                            <span class="fw-bold fs-5 icrw-tabular" style="color: #092145;">{{ visitorStats.total_views }}</span>
                        </div>
                        <Link v-if="can('logs.view')" :href="appLink('/admin/visitors')" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                            Full Traffic Report &rarr;
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="row g-4 mb-4">
                <div class="col-lg-8">
                    <div class="icrw-saas-card h-100">
                        <div class="px-4 py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-color: #eef2f6 !important;">
                            <div>
                                <h6 class="fw-bold text-dark mb-0" style="font-size: 15px;">Revenue &amp; Enrollment Velocity</h6>
                                <small class="text-muted">Verified tuition collections alongside active enrollments</small>
                            </div>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn px-3" :class="chartRange === 'monthly' ? 'btn-primary' : 'btn-outline-secondary'" @click="chartRange = 'monthly'">
                                    6 Months
                                </button>
                                <button type="button" class="btn px-3" :class="chartRange === 'daily' ? 'btn-primary' : 'btn-outline-secondary'" @click="chartRange = 'daily'">
                                    14 Days
                                </button>
                            </div>
                        </div>
                        <div class="p-3">
                            <div ref="trendChartEl"></div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="icrw-saas-card h-100 d-flex flex-column">
                        <div class="px-4 py-3 border-bottom" style="border-color: #eef2f6 !important;">
                            <h6 class="fw-bold text-dark mb-0" style="font-size: 15px;">Enrollment Status Breakdown</h6>
                            <small class="text-muted">Verification rate: <strong class="text-dark">{{ kpis.verification_rate }}%</strong></small>
                        </div>
                        <div class="p-3 flex-grow-1 d-flex flex-column justify-content-center">
                            <div ref="donutChartEl"></div>
                            <div class="row g-2 text-center mt-2 pt-3 border-top" style="border-color: #eef2f6 !important;">
                                <div class="col-4">
                                    <div class="small text-muted" style="font-size: 11px;">Verified</div>
                                    <div class="fw-bold text-success icrw-tabular">{{ charts.status_donut?.verified ?? 0 }}</div>
                                </div>
                                <div class="col-4 border-start border-end">
                                    <div class="small text-muted" style="font-size: 11px;">Pending</div>
                                    <div class="fw-bold text-warning icrw-tabular">{{ charts.status_donut?.pending ?? 0 }}</div>
                                </div>
                                <div class="col-4">
                                    <div class="small text-muted" style="font-size: 11px;">Rejected</div>
                                    <div class="fw-bold text-danger icrw-tabular">{{ charts.status_donut?.rejected ?? 0 }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Enrollments Table -->
            <div v-if="recentRegistrations.length" class="icrw-saas-card overflow-hidden">
                <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center" style="border-color: #eef2f6 !important;">
                    <div>
                        <h6 class="fw-bold text-dark mb-0" style="font-size: 15px;">Recent Student Enrollments</h6>
                        <small class="text-muted">Latest workshop registrations across all streams</small>
                    </div>
                    <Link v-if="can('registrations.view')" :href="appLink('/admin/registrations')" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                        View All &rarr;
                    </Link>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Code</th>
                                <th>Student</th>
                                <th>Masterclass</th>
                                <th>Fee</th>
                                <th>Status</th>
                                <th class="pe-4 text-end">Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="reg in recentRegistrations" :key="reg.id">
                                <td class="ps-4 font-monospace small fw-bold">{{ reg.registration_code }}</td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ reg.student_name }}</div>
                                    <small class="text-muted">{{ reg.student_email }}</small>
                                </td>
                                <td class="small">{{ reg.workshop_title }}</td>
                                <td class="fw-semibold icrw-tabular">{{ formatPkr(reg.payment_amount) }}</td>
                                <td>
                                    <span v-if="reg.payment_status === 'verified'" class="badge rounded-pill" style="background: #dcfce7; color: #15803d;">Verified</span>
                                    <span v-else-if="reg.payment_status === 'rejected'" class="badge rounded-pill" style="background: #fee2e2; color: #b91c1c;">Rejected</span>
                                    <span v-else class="badge rounded-pill" style="background: #fef3c7; color: #b45309;">Pending</span>
                                </td>
                                <td class="pe-4 text-end small text-muted">{{ reg.created_at }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

<style scoped>
.icrw-dash-wrap {
    --dash-border: #e5ebf3;
    --dash-muted: #64748b;
}
.icrw-tabular { font-variant-numeric: tabular-nums; }
.icrw-command-hero {
    position: relative;
    overflow: hidden;
    border-radius: 18px;
    padding: 26px 30px;
    background:
        radial-gradient(620px circle at 92% -10%, rgba(197, 168, 105, 0.24), transparent 55%),
        radial-gradient(420px circle at 10% 110%, rgba(95, 129, 112, 0.18), transparent 55%),
        linear-gradient(135deg, #06162e 0%, #092145 55%, #11305c 100%);
    border: 1px solid rgba(255, 255, 255, 0.08);
    box-shadow: 0 14px 36px -12px rgba(6, 22, 46, 0.35);
    color: #ffffff;
}
.icrw-eyebrow-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 5px 12px;
    border-radius: 999px;
    background: rgba(197, 168, 105, 0.14);
    border: 1px solid rgba(197, 168, 105, 0.35);
    color: #e6cf98;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.65px;
    text-transform: uppercase;
}
.icrw-live-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #22c55e;
    box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.22);
}
.icrw-hero-btn-gold {
    background: linear-gradient(135deg, #d7bc7d 0%, #c5a869 100%);
    color: #06162e !important;
    border: none;
    font-weight: 700;
    border-radius: 10px;
    padding: 9px 16px;
    font-size: 13px;
    box-shadow: 0 6px 18px rgba(197, 168, 105, 0.28);
}
.icrw-hero-btn-gold:hover { filter: brightness(1.05); transform: translateY(-1px); color: #06162e !important; }
.icrw-hero-btn-glass {
    background: rgba(255, 255, 255, 0.09);
    color: #ffffff !important;
    border: 1px solid rgba(255, 255, 255, 0.18);
    font-weight: 600;
    border-radius: 10px;
    padding: 9px 15px;
    font-size: 13px;
}
.icrw-hero-btn-glass:hover { background: rgba(255, 255, 255, 0.17); border-color: rgba(255, 255, 255, 0.32); color: #ffffff !important; }
.icrw-saas-card {
    background: #ffffff;
    border: 1px solid var(--dash-border);
    border-radius: 16px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03), 0 8px 24px -12px rgba(9, 33, 69, 0.08);
    transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
}
.icrw-kpi-card:hover {
    transform: translateY(-2px);
    border-color: #cbd5e1;
    box-shadow: 0 12px 28px -10px rgba(9, 33, 69, 0.14);
}
.icrw-kpi-icon {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    flex-shrink: 0;
}
.icrw-kpi-label {
    font-size: 11.5px;
    font-weight: 700;
    letter-spacing: 0.5px;
    text-transform: uppercase;
    color: var(--dash-muted);
}
.icrw-kpi-value {
    font-size: 1.55rem;
    font-weight: 800;
    color: #092145;
    line-height: 1.2;
}
.icrw-traffic-stat {
    min-width: 78px;
}
</style>
