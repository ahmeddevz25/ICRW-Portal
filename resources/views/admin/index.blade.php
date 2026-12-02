@extends('admin.layouts')
@section('title', 'Executive Dashboard')
@section('content')
    @php
        $tz = config('app.timezone', 'Asia/Karachi');
        $nowPkt = now()->timezone($tz);
        $hour = (int) $nowPkt->format('H');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
        $adminName = Auth::user()->name ?? 'Administrator';
        $pendingCount = (int) ($kpis['pending_registrations'] ?? 0);
        $growth = (float) ($kpis['revenue_growth_pct'] ?? 0);
    @endphp

    <style>
        /* =====================================================================
           ICRW EXECUTIVE SAAS DASHBOARD — REFINED EDITORIAL SAAS SYSTEM
           ===================================================================== */
        .icrw-dash-wrap {
            --dash-navy: #092145;
            --dash-navy-deep: #06162e;
            --dash-gold: #c5a869;
            --dash-sage: #5f8170;
            --dash-border: #e5ebf3;
            --dash-surface: #ffffff;
            --dash-muted: #64748b;
            --dash-ink: #0f172a;
        }

        .icrw-tabular {
            font-variant-numeric: tabular-nums;
        }

        /* Executive Command Banner */
        .icrw-command-hero {
            position: relative;
            overflow: hidden;
            border-radius: 18px;
            padding: 28px 30px;
            background:
                radial-gradient(640px circle at 92% -10%, rgba(197, 168, 105, 0.22), transparent 55%),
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
            letter-spacing: 0.75px;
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
            box-shadow: 0 6px 18px rgba(197, 168, 105, 0.3);
            transition: all 0.2s ease;
        }
        .icrw-hero-btn-gold:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 22px rgba(197, 168, 105, 0.4);
            filter: brightness(1.04);
            color: #06162e !important;
        }

        .icrw-hero-btn-glass {
            background: rgba(255, 255, 255, 0.09);
            color: #ffffff !important;
            border: 1px solid rgba(255, 255, 255, 0.18);
            font-weight: 600;
            border-radius: 10px;
            padding: 9px 15px;
            font-size: 13px;
            backdrop-filter: blur(8px);
            transition: all 0.2s ease;
        }
        .icrw-hero-btn-glass:hover {
            background: rgba(255, 255, 255, 0.16);
            border-color: rgba(255, 255, 255, 0.32);
            transform: translateY(-1px);
            color: #ffffff !important;
        }

        .icrw-hero-btn-amber {
            background: rgba(245, 158, 11, 0.18);
            color: #fde68a !important;
            border: 1px solid rgba(251, 191, 36, 0.45);
            font-weight: 700;
            border-radius: 10px;
            padding: 9px 15px;
            font-size: 13px;
            transition: all 0.2s ease;
        }
        .icrw-hero-btn-amber:hover {
            background: rgba(245, 158, 11, 0.28);
            transform: translateY(-1px);
            color: #ffffff !important;
        }

        /* SaaS Cards */
        .icrw-saas-card {
            background: var(--dash-surface);
            border: 1px solid var(--dash-border);
            border-radius: 16px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03), 0 8px 24px -12px rgba(9, 33, 69, 0.08);
            transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
        }

        .icrw-kpi-card {
            position: relative;
            overflow: hidden;
        }
        .icrw-kpi-card:hover {
            transform: translateY(-2px);
            border-color: #cbd5e1;
            box-shadow: 0 12px 28px -10px rgba(9, 33, 69, 0.14);
        }

        .icrw-kpi-icon {
            width: 44px;
            height: 44px;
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
            font-size: 26px;
            font-weight: 800;
            letter-spacing: -0.6px;
            color: var(--dash-ink);
            line-height: 1.15;
        }

        .icrw-soft-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            line-height: 1.3;
        }

        /* Segmented Control Switcher */
        .icrw-seg-control {
            display: inline-flex;
            align-items: center;
            background: #f1f5f9;
            padding: 3px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            flex-shrink: 0;
        }
        .icrw-seg-btn {
            border: none;
            background: transparent;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            padding: 6px 13px;
            border-radius: 7px;
            cursor: pointer;
            white-space: nowrap;
            line-height: 1.2;
            transition: all 0.18s ease;
        }
        .icrw-seg-btn.active {
            background: #ffffff;
            color: #092145;
            box-shadow: 0 2px 6px rgba(9, 33, 69, 0.1);
        }

        /* Analytics Mini-Summary Strip */
        .icrw-analytics-strip {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            margin: 12px 24px 6px;
            padding: 12px 14px;
            border-radius: 13px;
            background: linear-gradient(180deg, #f8fafd 0%, #f3f6fb 100%);
            border: 1px solid #e6edf6;
        }
        @media (max-width: 575.98px) {
            .icrw-analytics-strip {
                grid-template-columns: 1fr;
                margin: 10px 16px 4px;
            }
        }
        .icrw-metric-chip {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 4px 6px;
        }
        .icrw-metric-chip:not(:last-child) {
            border-right: 1px solid #e2e8f0;
        }
        @media (max-width: 575.98px) {
            .icrw-metric-chip:not(:last-child) {
                border-right: none;
                border-bottom: 1px solid #e2e8f0;
                padding-bottom: 8px;
            }
        }
        .icrw-metric-chip-icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
            flex-shrink: 0;
        }

        /* Chart Stage & Empty State Floating Pill */
        .icrw-chart-stage {
            position: relative;
            width: 100%;
        }
        .icrw-chart-empty-pill {
            position: absolute;
            top: 46%;
            left: 50%;
            transform: translate(-50%, -50%);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.94);
            border: 1px solid #e2e8f0;
            box-shadow: 0 8px 24px -8px rgba(9, 33, 69, 0.14);
            color: #475569;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            pointer-events: none;
            z-index: 4;
            backdrop-filter: blur(6px);
        }

        /* Funnel Status Mini Pills */
        .icrw-funnel-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
        }
        .icrw-funnel-pill {
            padding: 9px 10px;
            border-radius: 11px;
            border: 1px solid transparent;
            text-align: center;
            transition: transform 0.18s ease;
        }
        .icrw-funnel-pill:hover {
            transform: translateY(-1px);
        }

        .icrw-progress-track {
            height: 6px;
            background: #e2e8f0;
            border-radius: 999px;
            overflow: hidden;
        }
        .icrw-progress-fill {
            height: 100%;
            border-radius: 999px;
            transition: width 0.4s ease;
        }
    </style>

    <div class="layout-wrapper layout-content-navbar icrw-dash-wrap">
        <div class="layout-container">
            <div class="layout-page">
                <div class="container-fluid flex-grow-1 px-4 py-4">

                    {{-- =================================================================
                         1. SAAS EXECUTIVE COMMAND HEADER
                         ================================================================= --}}
                    <div class="icrw-command-hero mb-4">
                        <div class="row align-items-center g-4">
                            <div class="col-12 col-xl-7">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                    <span class="icrw-eyebrow-pill">
                                        <span class="icrw-live-dot"></span>
                                        <span>ICRW Executive Governance &bull; Academic SaaS</span>
                                    </span>
                                    <span class="small" style="color: rgba(255,255,255,0.65); font-size: 12px; font-weight: 500;">
                                        <i class="bx bx-calendar me-1"></i>{{ $nowPkt->format('l, d M Y') }}
                                    </span>
                                </div>
                                <h1 class="fw-bolder text-white mb-1" style="font-size: 25px; letter-spacing: -0.5px;">
                                    {{ $greeting }}, {{ $adminName }}
                                </h1>
                                <p class="mb-0" style="color: rgba(226, 232, 240, 0.85); font-size: 13.5px; max-width: 640px;">
                                    Live overview of ICRW masterclass enrollments, fee verifications, Zoom classroom readiness, and student growth across your virtual campus.
                                </p>
                            </div>
                            <div class="col-12 col-xl-5">
                                <div class="d-flex flex-wrap justify-content-xl-end gap-2">
                                    @can_perm('workshops.view')
                                        <a href="{{ route('workshops.index') }}" class="icrw-hero-btn-gold d-inline-flex align-items-center gap-2 text-decoration-none">
                                            <i class="bx bx-calendar-plus fs-5"></i>
                                            <span>Live Workshops</span>
                                        </a>
                                    @endcan_perm

                                    @can_perm('registrations.view')
                                        <a href="{{ route('registrations.index') }}"
                                           class="{{ $pendingCount > 0 ? 'icrw-hero-btn-amber' : 'icrw-hero-btn-glass' }} d-inline-flex align-items-center gap-2 text-decoration-none"
                                           id="dashHeaderVerifyBtn">
                                            <i class="bx bx-receipt fs-5"></i>
                                            <span>Payment Desk</span>
                                            <span id="dashHeaderPendingBadge"
                                                  class="badge rounded-pill {{ $pendingCount > 0 ? 'bg-warning text-dark' : 'd-none' }}"
                                                  style="font-size: 10.5px; font-weight: 800;">
                                                {{ $pendingCount }}
                                            </span>
                                        </a>
                                    @endcan_perm

                                    @can_perm('registrations.export')
                                        <a href="{{ route('registrations.export') }}" class="icrw-hero-btn-glass d-inline-flex align-items-center gap-2 text-decoration-none">
                                            <i class="bx bx-download fs-5"></i>
                                            <span>Export CSV</span>
                                        </a>
                                    @endcan_perm
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- =================================================================
                         2. PRIMARY SAAS KPI METRICS ROW (4 DOMAIN-DRIVEN CARDS)
                         ================================================================= --}}
                    <div class="row g-3 mb-4">
                        {{-- KPI 1: Verified Revenue --}}
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="icrw-saas-card icrw-kpi-card h-100 p-4">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <div class="icrw-kpi-label">Verified Revenue</div>
                                        <div class="icrw-kpi-value icrw-tabular mt-1">
                                            <span style="font-size: 14px; font-weight: 700; color: #64748b;">PKR</span>
                                            {{ number_format($kpis['verified_revenue'] ?? 0, 0) }}
                                        </div>
                                    </div>
                                    <div class="icrw-kpi-icon" style="background: rgba(9, 33, 69, 0.08); color: #092145;">
                                        <i class="bx bx-wallet"></i>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top" style="border-color: #f1f5f9 !important;">
                                    @if(($kpis['pending_revenue'] ?? 0) > 0)
                                        <span class="icrw-soft-pill" style="background: #fef3c7; color: #b45309;">
                                            <i class="bx bx-time-five"></i>
                                            PKR {{ number_format($kpis['pending_revenue'], 0) }} pending
                                        </span>
                                    @else
                                        <span class="icrw-soft-pill" style="background: #ecfdf5; color: #047857;">
                                            <i class="bx bx-check-circle"></i>
                                            All slips settled
                                        </span>
                                    @endif
                                    <span class="small fw-semibold icrw-tabular" style="font-size: 11.5px; color: {{ $growth >= 0 ? '#15803d' : '#dc2626' }};">
                                        {{ $growth >= 0 ? '+' : '' }}{{ $growth }}% mo
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- KPI 2: Pending Payment Approvals (Live Synced) --}}
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="icrw-saas-card icrw-kpi-card h-100 p-4">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <div class="icrw-kpi-label">Pending Approvals</div>
                                        <div class="icrw-kpi-value icrw-tabular mt-1"
                                             id="dashPendingCount"
                                             style="color: {{ $pendingCount > 0 ? '#d97706' : '#0f172a' }};">
                                            {{ number_format($pendingCount) }}
                                        </div>
                                    </div>
                                    <div class="icrw-kpi-icon" style="background: rgba(245, 158, 11, 0.13); color: #d97706;">
                                        <i class="bx bx-receipt"></i>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center justify-content-between gap-2 pt-2 border-top" style="border-color: #f1f5f9 !important;">
                                    @can_perm('registrations.view')
                                        <a href="{{ route('registrations.index') }}" class="text-decoration-none d-inline-flex align-items-center gap-1 fw-bold" style="font-size: 12px; color: {{ $pendingCount > 0 ? '#b45309' : '#092145' }};" id="dashPendingActionText">
                                            @if($pendingCount > 0)
                                                <span>Review fee slips now</span>
                                                <i class="bx bx-right-arrow-alt fs-6"></i>
                                            @else
                                                <span class="text-success">Inbox zero — all clear</span>
                                            @endif
                                        </a>
                                    @else
                                        <span class="small text-muted">Payment queue status</span>
                                    @endcan_perm
                                    <span class="icrw-soft-pill icrw-tabular" style="background: #f1f5f9; color: #334155;">
                                        {{ $kpis['verification_rate'] ?? 0 }}% verified
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- KPI 3: Confirmed Seats & Campus Students --}}
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="icrw-saas-card icrw-kpi-card h-100 p-4">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <div class="icrw-kpi-label">Confirmed Enrollments</div>
                                        <div class="icrw-kpi-value icrw-tabular mt-1" style="color: #047857;">
                                            {{ number_format($kpis['verified_registrations'] ?? 0) }}
                                        </div>
                                    </div>
                                    <div class="icrw-kpi-icon" style="background: rgba(16, 185, 129, 0.12); color: #059669;">
                                        <i class="bx bx-badge-check"></i>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center justify-content-between gap-2 pt-2 border-top" style="border-color: #f1f5f9 !important;">
                                    <span class="small text-muted fw-semibold" style="font-size: 12px;">
                                        <strong class="text-dark icrw-tabular">{{ number_format($kpis['total_learners'] ?? 0) }}</strong> campus learners
                                    </span>
                                    <span class="icrw-soft-pill icrw-tabular" style="background: #ecfdf5; color: #047857;">
                                        +{{ $kpis['this_month_enrollments'] ?? 0 }} this mo
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- KPI 4: Live Workshops & Seat Fill Rate --}}
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="icrw-saas-card icrw-kpi-card h-100 p-4">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <div class="icrw-kpi-label">Live Masterclasses</div>
                                        <div class="icrw-kpi-value icrw-tabular mt-1">
                                            {{ number_format($kpis['active_workshops'] ?? 0) }}
                                            <span class="fw-semibold" style="font-size: 13px; color: #64748b;">Active</span>
                                        </div>
                                    </div>
                                    <div class="icrw-kpi-icon" style="background: rgba(197, 168, 105, 0.18); color: #9a7b3b;">
                                        <i class="bx bx-video"></i>
                                    </div>
                                </div>
                                <div class="mt-2 pt-2 border-top" style="border-color: #f1f5f9 !important;">
                                    <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 11.5px;">
                                        <span class="text-muted fw-semibold">Seat Occupancy</span>
                                        <span class="fw-bold text-dark icrw-tabular">
                                            {{ $kpis['filled_seats'] ?? 0 }} / {{ $kpis['total_seats'] ?? 0 }} ({{ $kpis['seat_occupancy_pct'] ?? 0 }}%)
                                        </span>
                                    </div>
                                    <div class="icrw-progress-track">
                                        <div class="icrw-progress-fill" style="width: {{ $kpis['seat_occupancy_pct'] ?? 0 }}%; background: linear-gradient(90deg, #092145 0%, #c5a869 100%);"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- =================================================================
                         2B. LIVE WEBSITE TRAFFIC SUMMARY STRIP
                         ================================================================= --}}
                    @php
                        $vStats = $visitorStats ?? ['today_unique' => 0, 'today_views' => 0, 'yesterday_unique' => 0, 'week_unique' => 0, 'total_unique' => 0, 'total_views' => 0];
                    @endphp
                    <div class="icrw-saas-card px-4 py-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                                  style="width: 40px; height: 40px; background: rgba(9, 33, 69, 0.08); color: #092145;">
                                <i class="bx bx-radar fs-4"></i>
                            </span>
                            <div>
                                <div class="fw-bold text-dark d-flex align-items-center gap-2" style="font-size: 14px;">
                                    <span>Public Website Traffic</span>
                                    <span class="icrw-soft-pill" style="background: #ecfdf5; color: #047857; font-size: 10.5px;">Live Tracking</span>
                                </div>
                                <div class="text-muted" style="font-size: 12px;">
                                    Human visitors across public ICRW pages (bots excluded)
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-4">
                            <div>
                                <div class="text-muted text-uppercase fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">Today</div>
                                <div class="fw-bolder text-dark icrw-tabular" style="font-size: 16px;">
                                    {{ number_format($vStats['today_unique']) }}
                                    <small class="text-muted fw-semibold" style="font-size: 11px;">({{ number_format($vStats['today_views']) }} views)</small>
                                </div>
                            </div>
                            <div class="border-start ps-3" style="border-color: #e5ebf3 !important;">
                                <div class="text-muted text-uppercase fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">Yesterday</div>
                                <div class="fw-bolder text-dark icrw-tabular" style="font-size: 16px;">{{ number_format($vStats['yesterday_unique']) }}</div>
                            </div>
                            <div class="border-start ps-3" style="border-color: #e5ebf3 !important;">
                                <div class="text-muted text-uppercase fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">Last 7 Days</div>
                                <div class="fw-bolder text-success icrw-tabular" style="font-size: 16px;">{{ number_format($vStats['week_unique']) }}</div>
                            </div>
                            <div class="border-start ps-3" style="border-color: #e5ebf3 !important;">
                                <div class="text-muted text-uppercase fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">All-Time</div>
                                <div class="fw-bolder text-primary icrw-tabular" style="font-size: 16px;">
                                    {{ number_format($vStats['total_unique']) }}
                                    <small class="text-muted fw-semibold" style="font-size: 11px;">({{ number_format($vStats['total_views']) }} views)</small>
                                </div>
                            </div>

                            @can_perm('logs.view')
                                <a href="{{ route('visitors.index') }}" class="btn btn-sm fw-bold rounded-pill px-3 py-1.5" style="background: #092145; color: #ffffff; font-size: 12px;">
                                    View Visitors <i class="bx bx-right-arrow-alt ms-1"></i>
                                </a>
                            @endcan_perm
                        </div>
                    </div>

                    {{-- =================================================================
                         3. ANALYTICS ROW: REVENUE & ENROLLMENTS TREND + PAYMENT CHANNELS
                         ================================================================= --}}
                    @php
                        $periodEnrollmentsTotal = array_sum($charts['monthly']['enrollments'] ?? []);
                        $donutData = $charts['status_donut'] ?? ['verified' => 0, 'pending' => 0, 'rejected' => 0];
                    @endphp
                    <div class="row g-4">
                        {{-- Revenue & Enrollment Trend Chart --}}
                        <div class="col-12 col-xl-8">
                            <div class="icrw-saas-card h-100 d-flex flex-column">
                                {{-- Clean Non-Wrapping Header --}}
                                <div class="px-4 pt-4 pb-1 d-flex flex-wrap justify-content-between align-items-center gap-3">
                                    <div>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="d-inline-flex align-items-center justify-content-center rounded-2"
                                                  style="width: 30px; height: 30px; background: rgba(9, 33, 69, 0.08); color: #092145;">
                                                <i class="bx bx-line-chart fs-5"></i>
                                            </span>
                                            <h5 class="fw-bold text-dark mb-0" style="font-size: 16.5px; letter-spacing: -0.25px;">
                                                Revenue &amp; Enrollment Performance
                                            </h5>
                                        </div>
                                        <p class="text-muted small mb-0 mt-1" style="font-size: 12.5px;">
                                            Verified fee collections (PKR) vs. student workshop enrollments
                                        </p>
                                    </div>
                                    <div class="icrw-seg-control" role="group" aria-label="Chart Period">
                                        <button type="button" class="icrw-seg-btn active" data-chart-range="monthly">6 Months</button>
                                        <button type="button" class="icrw-seg-btn" data-chart-range="daily">14 Days</button>
                                    </div>
                                </div>

                                {{-- 3-Metric SaaS Summary Strip --}}
                                <div class="icrw-analytics-strip">
                                    <div class="icrw-metric-chip">
                                        <div class="icrw-metric-chip-icon" style="background: rgba(9, 33, 69, 0.1); color: #092145;">
                                            <i class="bx bx-trending-up"></i>
                                        </div>
                                        <div style="min-width: 0;">
                                            <div class="text-muted text-uppercase fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">This Month</div>
                                            <div class="fw-bolder text-dark icrw-tabular text-nowrap" style="font-size: 15px;">
                                                PKR {{ number_format($kpis['this_month_revenue'] ?? 0, 0) }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="icrw-metric-chip">
                                        <div class="icrw-metric-chip-icon" style="background: rgba(197, 168, 105, 0.2); color: #9a7b3b;">
                                            <i class="bx bx-purchase-tag-alt"></i>
                                        </div>
                                        <div style="min-width: 0;">
                                            <div class="text-muted text-uppercase fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">Avg Ticket Fee</div>
                                            <div class="fw-bolder text-dark icrw-tabular text-nowrap" style="font-size: 15px;">
                                                PKR {{ number_format($kpis['avg_ticket'] ?? 0, 0) }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="icrw-metric-chip">
                                        <div class="icrw-metric-chip-icon" style="background: rgba(16, 185, 129, 0.13); color: #059669;">
                                            <i class="bx bx-group"></i>
                                        </div>
                                        <div style="min-width: 0;">
                                            <div class="text-muted text-uppercase fw-bold" style="font-size: 10px; letter-spacing: 0.5px;" id="dashPeriodEnrLabel">6-Mo Enrollments</div>
                                            <div class="fw-bolder text-dark icrw-tabular text-nowrap" style="font-size: 15px;" id="dashPeriodEnrValue">
                                                {{ number_format($periodEnrollmentsTotal) }}
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Chart Canvas with Graceful Empty Overlay --}}
                                <div class="px-3 pb-3 pt-1 flex-grow-1 d-flex align-items-center">
                                    <div class="icrw-chart-stage">
                                        <div id="icrwChartEmptyPill" class="icrw-chart-empty-pill d-none">
                                            <span class="icrw-live-dot"></span>
                                            <span>Live telemetry ready &mdash; chart populates automatically on first enrollment</span>
                                        </div>
                                        <div id="icrwRevenueTrendChart" class="w-100" style="min-height: 290px;"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Verification Funnel --}}
                        <div class="col-12 col-xl-4">
                            <div class="icrw-saas-card h-100 p-4 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="d-inline-flex align-items-center justify-content-center rounded-2"
                                                  style="width: 30px; height: 30px; background: rgba(197, 168, 105, 0.18); color: #9a7b3b;">
                                                <i class="bx bx-pie-chart-alt-2 fs-5"></i>
                                            </span>
                                            <h5 class="fw-bold text-dark mb-0" style="font-size: 16.5px; letter-spacing: -0.25px;">
                                                Payment Funnel
                                            </h5>
                                        </div>
                                        <p class="text-muted small mb-0 mt-1" style="font-size: 12px;">
                                            Student fee verification status overview
                                        </p>
                                    </div>
                                    <span class="icrw-soft-pill icrw-tabular text-nowrap" style="background: #eef3f9; color: #092145;">
                                        {{ $kpis['total_registrations'] ?? 0 }} Total
                                    </span>
                                </div>

                                {{-- Donut Ring (Centered vertically to match chart height) --}}
                                <div class="flex-grow-1 d-flex align-items-center justify-content-center my-2">
                                    <div id="icrwPaymentFunnelChart" class="w-100" style="min-height: 245px;"></div>
                                </div>

                                {{-- 3 Status Breakdown Mini-Tiles --}}
                                <div class="icrw-funnel-grid mt-auto pt-3 border-top" style="border-color: #f1f5f9 !important;">
                                    <div class="icrw-funnel-pill" style="background: #ecfdf5; border-color: #d1fae5;">
                                        <div class="fw-bolder icrw-tabular" style="font-size: 18px; color: #047857;">{{ $donutData['verified'] }}</div>
                                        <div class="fw-bold text-uppercase" style="font-size: 10px; letter-spacing: 0.4px; color: #059669;">Verified</div>
                                    </div>
                                    <div class="icrw-funnel-pill" style="background: #fffbeb; border-color: #fef3c7;">
                                        <div class="fw-bolder icrw-tabular" style="font-size: 18px; color: #b45309;">{{ $donutData['pending'] }}</div>
                                        <div class="fw-bold text-uppercase" style="font-size: 10px; letter-spacing: 0.4px; color: #d97706;">Pending</div>
                                    </div>
                                    <div class="icrw-funnel-pill" style="background: #fef2f2; border-color: #fee2e2;">
                                        <div class="fw-bolder icrw-tabular" style="font-size: 18px; color: #b91c1c;">{{ $donutData['rejected'] }}</div>
                                        <div class="fw-bold text-uppercase" style="font-size: 10px; letter-spacing: 0.4px; color: #dc2626;">Rejected</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const chartPayload = @json($charts);

        // -----------------------------------------------------------------
        // 1. Revenue & Enrollment Trend Chart (ApexCharts Dual-Axis)
        // -----------------------------------------------------------------
        const trendEl = document.getElementById('icrwRevenueTrendChart');
        const emptyPillEl = document.getElementById('icrwChartEmptyPill');
        const periodEnrLabelEl = document.getElementById('dashPeriodEnrLabel');
        const periodEnrValueEl = document.getElementById('dashPeriodEnrValue');
        let trendChart = null;

        function computeAxisBounds(seriesSet) {
            const revData = (seriesSet.revenue || []).map(Number);
            const enrData = (seriesSet.enrollments || []).map(Number);
            const maxRev = Math.max(0, ...revData);
            const maxEnr = Math.max(0, ...enrData);
            const hasData = maxRev > 0 || maxEnr > 0;
            return { revData, enrData, maxRev, maxEnr, hasData };
        }

        function buildYAxisConfig(maxRev, maxEnr) {
            return [
                {
                    min: 0,
                    max: maxRev > 0 ? undefined : 25000,
                    tickAmount: 5,
                    title: {
                        text: 'Revenue (PKR)',
                        style: { color: '#64748b', fontSize: '11px', fontWeight: 700 }
                    },
                    labels: {
                        style: { colors: '#64748b', fontSize: '11.5px', fontWeight: 500 },
                        formatter: function (val) {
                            const n = Number(val) || 0;
                            if (n >= 1000) return 'PKR ' + (n / 1000).toFixed(n % 1000 === 0 ? 0 : 1) + 'k';
                            return 'PKR ' + Math.round(n);
                        }
                    }
                },
                {
                    opposite: true,
                    min: 0,
                    max: maxEnr > 0 ? Math.max(5, Math.ceil(maxEnr * 1.25)) : 10,
                    tickAmount: 5,
                    title: {
                        text: 'Students',
                        style: { color: '#9a7b3b', fontSize: '11px', fontWeight: 700 }
                    },
                    labels: {
                        style: { colors: '#64748b', fontSize: '11.5px', fontWeight: 500 },
                        formatter: function (val) {
                            return String(Math.round(Number(val) || 0));
                        }
                    }
                }
            ];
        }

        function buildTrendOptions(seriesSet) {
            const { revData, enrData, maxRev, maxEnr, hasData } = computeAxisBounds(seriesSet);
            if (emptyPillEl) {
                emptyPillEl.classList.toggle('d-none', hasData);
            }

            return {
                chart: {
                    type: 'line',
                    height: 295,
                    toolbar: { show: false },
                    fontFamily: "'Plus Jakarta Sans', sans-serif",
                    zoom: { enabled: false },
                    animations: { enabled: true, easing: 'easeinout', speed: 450 }
                },
                stroke: {
                    width: [hasData ? 3 : 1.5, 0],
                    curve: 'smooth',
                    dashArray: [hasData ? 0 : 5, 0]
                },
                markers: {
                    size: hasData ? 4 : 0,
                    strokeColors: '#ffffff',
                    strokeWidth: 2,
                    hover: { size: 6 }
                },
                plotOptions: {
                    bar: {
                        columnWidth: '34%',
                        borderRadius: 6,
                        borderRadiusApplication: 'end'
                    }
                },
                colors: ['#092145', '#c5a869'],
                fill: {
                    type: ['gradient', 'solid'],
                    gradient: {
                        shadeIntensity: 1,
                        opacityFrom: hasData ? 0.26 : 0.05,
                        opacityTo: 0.01,
                        stops: [0, 92, 100]
                    }
                },
                series: [
                    {
                        name: 'Verified Revenue (PKR)',
                        type: 'area',
                        data: revData
                    },
                    {
                        name: 'Enrollments',
                        type: 'column',
                        data: enrData
                    }
                ],
                labels: seriesSet.labels || [],
                dataLabels: { enabled: false },
                grid: {
                    borderColor: '#edf2f7',
                    strokeDashArray: 4,
                    padding: { left: 10, right: 10, bottom: 8 }
                },
                xaxis: {
                    axisBorder: { show: true, color: '#e2e8f0' },
                    axisTicks: { show: false },
                    labels: {
                        offsetY: 2,
                        style: { colors: '#64748b', fontSize: '11.5px', fontWeight: 600 }
                    }
                },
                yaxis: buildYAxisConfig(maxRev, maxEnr),
                legend: {
                    position: 'top',
                    horizontalAlign: 'left',
                    fontSize: '12px',
                    fontWeight: 600,
                    offsetY: -2,
                    markers: { width: 10, height: 10, radius: 12 },
                    itemMargin: { horizontal: 12 }
                },
                tooltip: {
                    shared: true,
                    intersect: false,
                    theme: 'light',
                    y: {
                        formatter: function (val, opts) {
                            if (opts.seriesIndex === 0) {
                                return 'PKR ' + Number(val || 0).toLocaleString();
                            }
                            return (val || 0) + ' enrollments';
                        }
                    }
                }
            };
        }

        if (trendEl && typeof ApexCharts !== 'undefined') {
            trendChart = new ApexCharts(trendEl, buildTrendOptions(chartPayload.monthly));
            trendChart.render();

            document.querySelectorAll('[data-chart-range]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    document.querySelectorAll('[data-chart-range]').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    const rangeKey = this.getAttribute('data-chart-range');
                    const nextSet = chartPayload[rangeKey] || chartPayload.monthly;
                    const { revData, enrData, maxRev, maxEnr, hasData } = computeAxisBounds(nextSet);

                    if (emptyPillEl) {
                        emptyPillEl.classList.toggle('d-none', hasData);
                    }
                    if (periodEnrLabelEl && periodEnrValueEl) {
                        periodEnrLabelEl.textContent = rangeKey === 'daily' ? '14-Day Enrollments' : '6-Mo Enrollments';
                        const sumEnr = enrData.reduce((a, b) => a + b, 0);
                        periodEnrValueEl.textContent = sumEnr.toLocaleString();
                    }

                    trendChart.updateOptions({
                        labels: nextSet.labels || [],
                        stroke: {
                            width: [hasData ? 3 : 1.5, 0],
                            curve: 'smooth',
                            dashArray: [hasData ? 0 : 5, 0]
                        },
                        markers: { size: hasData ? 4 : 0 },
                        yaxis: buildYAxisConfig(maxRev, maxEnr)
                    });
                    trendChart.updateSeries([
                        { name: 'Verified Revenue (PKR)', type: 'area', data: revData },
                        { name: 'Enrollments', type: 'column', data: enrData }
                    ]);
                });
            });
        }

        // -----------------------------------------------------------------
        // 2. Payment Verification Funnel Donut Chart
        // -----------------------------------------------------------------
        const funnelEl = document.getElementById('icrwPaymentFunnelChart');
        if (funnelEl && typeof ApexCharts !== 'undefined') {
            const d = chartPayload.status_donut || { verified: 0, pending: 0, rejected: 0 };
            const totalDonut = (d.verified || 0) + (d.pending || 0) + (d.rejected || 0);
            const verifiedRate = totalDonut > 0 ? Math.round((d.verified / totalDonut) * 100) : 0;

            const donutChart = new ApexCharts(funnelEl, {
                chart: {
                    type: 'donut',
                    height: 245,
                    fontFamily: "'Plus Jakarta Sans', sans-serif"
                },
                series: totalDonut > 0 ? [d.verified, d.pending, d.rejected] : [1],
                labels: totalDonut > 0 ? ['Verified', 'Pending', 'Rejected'] : ['Awaiting Slips'],
                colors: totalDonut > 0 ? ['#10b981', '#f59e0b', '#ef4444'] : ['#e2e8f0'],
                stroke: { width: 3, colors: ['#ffffff'] },
                dataLabels: { enabled: false },
                legend: { show: false },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '74%',
                            labels: {
                                show: true,
                                name: { show: true, fontSize: '11px', fontWeight: 600, color: '#64748b', offsetY: -4 },
                                value: {
                                    show: true,
                                    fontSize: '22px',
                                    fontWeight: 800,
                                    color: '#092145',
                                    offsetY: 4,
                                    formatter: function (v) { return totalDonut > 0 ? v : '0%'; }
                                },
                                total: {
                                    show: true,
                                    label: totalDonut > 0 ? 'Verified Rate' : 'Applications',
                                    fontSize: '11px',
                                    fontWeight: 600,
                                    color: '#64748b',
                                    formatter: function () { return totalDonut > 0 ? (verifiedRate + '%') : '0'; }
                                }
                            }
                        }
                    }
                },
                tooltip: { enabled: totalDonut > 0 }
            });
            donutChart.render();
        }

        // -----------------------------------------------------------------
        // 3. Live Pending Registration Counter Sync (from global poller)
        // -----------------------------------------------------------------
        window.addEventListener('icrw:registrations-updated', function (ev) {
            const count = Number(ev.detail && ev.detail.pending_count) || 0;
            const kpiEl = document.getElementById('dashPendingCount');
            const badgeEl = document.getElementById('dashHeaderPendingBadge');
            if (kpiEl) {
                kpiEl.textContent = count.toLocaleString();
                kpiEl.style.color = count > 0 ? '#d97706' : '#0f172a';
            }
            if (badgeEl) {
                badgeEl.textContent = count;
                badgeEl.classList.toggle('d-none', count <= 0);
            }
        });
    });
</script>
@endpush
