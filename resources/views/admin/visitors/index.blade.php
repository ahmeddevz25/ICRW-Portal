@extends('admin.layouts')
@section('title', 'Website Visitor Analytics')

@section('content')
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        <div class="layout-page">
            <div class="container-xxl flex-grow-1 container-p-y" style="padding-top: 1.5rem;">

                {{-- Page Header --}}
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                    <div>
                        <h4 class="fw-bold mb-1 text-dark d-flex align-items-center gap-2">
                            <i class="bx bx-radar text-primary fs-3"></i>
                            Website Visitor Analytics &amp; Traffic Log
                        </h4>
                        <p class="text-muted small mb-0">
                            Real-time human visitor tracking across public ICRW pages (search bots and admin views automatically excluded).
                        </p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('visitors.export', ['range' => '30days']) }}" id="exportVisitorsCsvBtn" class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1.5 px-3 py-2">
                            <i class="bx bx-download"></i>
                            <span>Export CSV</span>
                        </a>
                        @can_perm('logs.clear')
                            <button type="button" id="clearVisitorsBtn" class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1.5 px-3 py-2">
                                <i class="bx bx-trash"></i>
                                <span>Clear Old Logs</span>
                            </button>
                        @endcan_perm
                    </div>
                </div>

                {{-- KPI Cards Row --}}
                <div class="row g-3 mb-4">
                    <div class="col-sm-6 col-xl-3">
                        <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <span class="text-muted small fw-semibold text-uppercase">Today's Visitors</span>
                                        <h3 class="mb-0 fw-bold text-dark mt-1">{{ number_format($kpis['today_unique']) }}</h3>
                                        <small class="text-muted" style="font-size: 11.5px;">
                                            <strong class="text-primary">{{ number_format($kpis['today_views']) }}</strong> page views today
                                        </small>
                                    </div>
                                    <div class="avatar avatar-md bg-label-primary rounded-3 p-2 d-flex align-items-center justify-content-center">
                                        <i class="bx bx-user-voice fs-3"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6 col-xl-3">
                        <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <span class="text-muted small fw-semibold text-uppercase">Yesterday</span>
                                        <h3 class="mb-0 fw-bold text-dark mt-1">{{ number_format($kpis['yesterday_unique']) }}</h3>
                                        <small class="text-muted" style="font-size: 11.5px;">
                                            <strong>{{ number_format($kpis['yesterday_views']) }}</strong> views
                                            @if($kpis['growth_vs_yest'] > 0)
                                                <span class="text-success fw-bold ms-1">(+{{ $kpis['growth_vs_yest'] }}% today)</span>
                                            @elseif($kpis['growth_vs_yest'] < 0)
                                                <span class="text-danger fw-bold ms-1">({{ $kpis['growth_vs_yest'] }}% today)</span>
                                            @endif
                                        </small>
                                    </div>
                                    <div class="avatar avatar-md bg-label-warning rounded-3 p-2 d-flex align-items-center justify-content-center">
                                        <i class="bx bx-calendar-minus fs-3"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6 col-xl-3">
                        <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <span class="text-muted small fw-semibold text-uppercase">Last 7 Days</span>
                                        <h3 class="mb-0 fw-bold text-success mt-1">{{ number_format($kpis['week_unique']) }}</h3>
                                        <small class="text-muted" style="font-size: 11.5px;">
                                            <strong class="text-success">{{ number_format($kpis['week_views']) }}</strong> total views
                                        </small>
                                    </div>
                                    <div class="avatar avatar-md bg-label-success rounded-3 p-2 d-flex align-items-center justify-content-center">
                                        <i class="bx bx-trending-up fs-3"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6 col-xl-3">
                        <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <span class="text-muted small fw-semibold text-uppercase">All-Time Traffic</span>
                                        <h3 class="mb-0 fw-bold text-info mt-1">{{ number_format($kpis['total_unique']) }}</h3>
                                        <small class="text-muted" style="font-size: 11.5px;">
                                            <strong>{{ number_format($kpis['total_views']) }}</strong> total page views
                                        </small>
                                    </div>
                                    <div class="avatar avatar-md bg-label-info rounded-3 p-2 d-flex align-items-center justify-content-center">
                                        <i class="bx bx-globe fs-3"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Analytics Chart + Breakdown Row --}}
                <div class="row g-3 mb-4">
                    {{-- 14-Day Traffic Trend --}}
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
                            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0 fw-bold text-dark">14-Day Website Traffic Trend</h6>
                                    <small class="text-muted">Unique visitors vs. total page views (PKT)</small>
                                </div>
                                <span class="badge bg-label-primary">Last 14 Days</span>
                            </div>
                            <div class="card-body p-3">
                                <div id="visitorsTrendChart" style="min-height: 260px;"></div>
                            </div>
                        </div>
                    </div>

                    {{-- Top Pages & Devices --}}
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
                            <div class="card-header bg-white border-bottom py-3">
                                <h6 class="mb-0 fw-bold text-dark">Most Visited Pages &amp; Devices</h6>
                                <small class="text-muted">Top destinations over the last 30 days</small>
                            </div>
                            <div class="card-body p-3 d-flex flex-column justify-content-between">
                                <div>
                                    @php $maxViews = max(1, (int) ($topPages->max('views') ?? 1)); @endphp
                                    @forelse($topPages as $tp)
                                        @php $pct = min(100, round(($tp->views / $maxViews) * 100)); @endphp
                                        <div class="mb-2.5">
                                            <div class="d-flex justify-content-between align-items-center small mb-1">
                                                <span class="fw-semibold text-dark text-truncate" style="max-width: 72%;" title="{{ $tp->path }}">
                                                    {{ $tp->page_title ?: $tp->path }}
                                                </span>
                                                <span class="text-muted fw-bold">{{ number_format($tp->views) }} views</span>
                                            </div>
                                            <div class="progress" style="height: 6px; background: #eef2f6;">
                                                <div class="progress-bar" style="width: {{ $pct }}%; background: #092145;"></div>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="text-muted small text-center py-3 mb-0">No public page visits recorded yet.</p>
                                    @endforelse
                                </div>

                                <div class="pt-3 mt-2 border-top">
                                    <div class="small fw-bold text-muted text-uppercase mb-2" style="font-size: 10.5px;">Device Breakdown</div>
                                    @php $totalDev = max(1, array_sum($devices)); @endphp
                                    <div class="d-flex gap-2 flex-wrap">
                                        <span class="badge bg-label-primary px-2.5 py-1.5">
                                            <i class="bx bx-desktop me-1"></i>Desktop: {{ $devices['Desktop'] }} ({{ round(($devices['Desktop'] / $totalDev) * 100) }}%)
                                        </span>
                                        <span class="badge bg-label-success px-2.5 py-1.5">
                                            <i class="bx bx-mobile-alt me-1"></i>Mobile: {{ $devices['Mobile'] }} ({{ round(($devices['Mobile'] / $totalDev) * 100) }}%)
                                        </span>
                                        @if($devices['Tablet'] > 0)
                                            <span class="badge bg-label-info px-2.5 py-1.5">
                                                <i class="bx bx-tab me-1"></i>Tablet: {{ $devices['Tablet'] }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Detailed Visitors DataTable Card --}}
                <div class="card border-0 shadow-sm" style="border-radius: 14px;">
                    <div class="card-header bg-white border-bottom py-3">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-5">
                                <h5 class="mb-0 fw-bold text-dark">Detailed Visitor History</h5>
                                <small class="text-muted">Every visit with timestamp, IP/student, page, device, and referral source</small>
                            </div>
                            <div class="col-md-7 d-flex flex-wrap justify-content-md-end gap-2">
                                <select id="filterVisitRange" class="form-select form-select-sm" style="max-width: 155px;">
                                    <option value="all" selected>All Time</option>
                                    <option value="today">Today</option>
                                    <option value="yesterday">Yesterday</option>
                                    <option value="7days">Last 7 Days</option>
                                    <option value="30days">Last 30 Days</option>
                                </select>
                                <select id="filterVisitDevice" class="form-select form-select-sm" style="max-width: 140px;">
                                    <option value="">All Devices</option>
                                    <option value="Desktop">Desktop</option>
                                    <option value="Mobile">Mobile</option>
                                    <option value="Tablet">Tablet</option>
                                </select>
                                <select id="filterVisitSource" class="form-select form-select-sm" style="max-width: 150px;">
                                    <option value="">All Sources</option>
                                    @foreach($sources as $src)
                                        <option value="{{ $src->referrer_source }}">{{ $src->referrer_source }} ({{ $src->cnt }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive p-3">
                        <table class="table table-hover align-middle table-striped border-top w-100 mb-0" id="visitorsTable">
                            <thead class="table-light">
                                <tr class="text-muted text-uppercase small">
                                    <th style="width: 45px;" class="text-center">#</th>
                                    <th>Date &amp; Time (PKT)</th>
                                    <th>Visitor / IP</th>
                                    <th>Page Visited</th>
                                    <th>Device &amp; Browser</th>
                                    <th class="text-center">Source</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // 14-Day Traffic Chart
    if (typeof ApexCharts !== 'undefined' && document.querySelector('#visitorsTrendChart')) {
        const chartLabels = @json($chart['labels']);
        const uniqueSeries = @json($chart['unique']);
        const viewsSeries  = @json($chart['views']);

        new ApexCharts(document.querySelector('#visitorsTrendChart'), {
            chart: {
                type: 'area',
                height: 265,
                toolbar: { show: false },
                fontFamily: 'Plus Jakarta Sans, Public Sans, sans-serif'
            },
            series: [
                { name: 'Page Views', data: viewsSeries },
                { name: 'Unique Visitors', data: uniqueSeries }
            ],
            xaxis: {
                categories: chartLabels,
                axisBorder: { show: false },
                axisTicks: { show: false },
                labels: { style: { colors: '#64748b', fontSize: '11px' } }
            },
            yaxis: {
                min: 0,
                forceNiceScale: true,
                labels: {
                    style: { colors: '#64748b', fontSize: '11px' },
                    formatter: val => Math.round(val)
                }
            },
            colors: ['#092145', '#10b981'],
            stroke: { curve: 'smooth', width: [2.5, 2.5] },
            fill: {
                type: 'gradient',
                gradient: { shadeIntensity: 1, opacityFrom: 0.25, opacityTo: 0.02 }
            },
            dataLabels: { enabled: false },
            grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
            legend: { position: 'top', horizontalAlign: 'right' }
        }).render();
    }

    // DataTables Server-Side Visitors Log
    const visitorsTable = $('#visitorsTable').DataTable({
        processing: true,
        serverSide: true,
        searchDelay: 350,
        ordering: false,
        autoWidth: false,
        pageLength: 15,
        ajax: {
            url: "{{ route('visitors.index') }}",
            type: 'GET',
            data: function(d) {
                d.range  = $('#filterVisitRange').val();
                d.device = $('#filterVisitDevice').val();
                d.source = $('#filterVisitSource').val();
            },
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        },
        columns: [
            { data: 'index', name: 'index', className: 'text-center' },
            { data: 'time', name: 'time' },
            { data: 'visitor', name: 'visitor' },
            { data: 'page', name: 'page' },
            { data: 'device', name: 'device' },
            { data: 'source', name: 'source', className: 'text-center' }
        ],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search IP, page, student, browser...",
            lengthMenu: "Show _MENU_ entries"
        }
    });

    $('#filterVisitRange, #filterVisitDevice, #filterVisitSource').on('change', function() {
        visitorsTable.ajax.reload();
        const range = $('#filterVisitRange').val();
        $('#exportVisitorsCsvBtn').attr('href', "{{ route('visitors.export') }}?range=" + encodeURIComponent(range));
    });

    // Clear Old Visitor Logs
    $('#clearVisitorsBtn').on('click', function() {
        Swal.fire({
            title: 'Clear Old Visitor Logs?',
            text: 'Delete website visitor logs older than how many days?',
            input: 'number',
            inputValue: 90,
            inputAttributes: { min: 0, max: 3650 },
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            confirmButtonText: 'Yes, Clear Logs'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('visitors.clear') }}",
                    type: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        days: result.value
                    },
                    success: function(res) {
                        if (typeof toastr !== 'undefined') toastr.success(res.message);
                        visitorsTable.ajax.reload();
                    },
                    error: function(xhr) {
                        if (typeof toastr !== 'undefined') toastr.error(xhr.responseJSON?.message || 'Failed to clear visitor logs.');
                    }
                });
            }
        });
    });
});
</script>
@endpush
