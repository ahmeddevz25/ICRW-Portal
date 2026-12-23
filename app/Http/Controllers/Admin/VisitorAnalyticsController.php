<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ActivityLogger;
use App\Http\Controllers\Controller;
use App\Models\SiteVisit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VisitorAnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $tz = config('app.timezone', 'Asia/Karachi');
        $now = Carbon::now($tz);
        $todayStr = $now->toDateString();
        $yesterdayStr = $now->copy()->subDay()->toDateString();
        $weekStartStr = $now->copy()->subDays(6)->toDateString();
        $monthStartStr = $now->copy()->subDays(29)->toDateString();

        $hasTable = Schema::hasTable('site_visits');

        if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
            if (!$hasTable) {
                return response()->json([
                    'draw'            => (int) $request->input('draw'),
                    'recordsTotal'    => 0,
                    'recordsFiltered' => 0,
                    'data'            => [],
                ]);
            }

            $query = SiteVisit::with('user:id,name,email');

            // Date range filter
            $range = $request->input('range', 'all');
            if ($range === 'today') {
                $query->whereDate('visited_date', $todayStr);
            } elseif ($range === 'yesterday') {
                $query->whereDate('visited_date', $yesterdayStr);
            } elseif ($range === '7days') {
                $query->whereDate('visited_date', '>=', $weekStartStr);
            } elseif ($range === '30days') {
                $query->whereDate('visited_date', '>=', $monthStartStr);
            }

            // Device filter
            if ($request->filled('device')) {
                $query->where('device_type', $request->input('device'));
            }

            // Source filter
            if ($request->filled('source')) {
                $query->where('referrer_source', $request->input('source'));
            }

            // Global search
            $search = trim((string) $request->input('search.value', ''));
            if ($search !== '') {
                $like = config('database.default') === 'pgsql' ? 'ilike' : 'like';
                $query->where(function ($q) use ($search, $like) {
                    $q->where('ip_address', $like, "%{$search}%")
                      ->orWhere('path', $like, "%{$search}%")
                      ->orWhere('page_title', $like, "%{$search}%")
                      ->orWhere('browser', $like, "%{$search}%")
                      ->orWhere('os', $like, "%{$search}%")
                      ->orWhere('referrer_source', $like, "%{$search}%")
                      ->orWhereHas('user', function ($uq) use ($search, $like) {
                          $uq->where('name', $like, "%{$search}%")
                             ->orWhere('email', $like, "%{$search}%");
                      });
                });
            }

            $totalRecords = SiteVisit::count();
            $filteredRecords = $query->count();

            $start = (int) $request->input('start', 0);
            $length = (int) $request->input('length', 15);
            $visits = $query->latest('id')->skip($start)->take($length)->get();

            // Count total visits per visitor_hash in current page to show "New" vs "Returning" badge
            $hashes = $visits->pluck('visitor_hash')->unique()->values()->all();
            $visitCountsByHash = !empty($hashes)
                ? SiteVisit::whereIn('visitor_hash', $hashes)
                    ->selectRaw('visitor_hash, COUNT(*) as cnt')
                    ->groupBy('visitor_hash')
                    ->pluck('cnt', 'visitor_hash')
                : collect();

            $data = [];
            foreach ($visits as $i => $v) {
                $dt = $v->created_at ? $v->created_at->copy()->timezone($tz) : null;
                $timeHtml = $dt
                    ? '<div class="fw-semibold text-dark" style="font-size: 12.5px;">' . e($dt->format('d M Y, h:i A')) . '</div>'
                      . '<small class="text-muted" style="font-size: 11px;">' . e($dt->diffForHumans()) . '</small>'
                    : '—';

                $totalByVisitor = (int) ($visitCountsByHash[$v->visitor_hash] ?? 1);
                $repeatBadge = $totalByVisitor > 1
                    ? '<span class="badge bg-label-info ms-1" style="font-size: 10px;">Returning &bull; ' . $totalByVisitor . 'x</span>'
                    : '<span class="badge bg-label-success ms-1" style="font-size: 10px;">New</span>';

                if ($v->user) {
                    $visitorHtml = '
                        <div>
                            <span class="fw-bold text-dark">' . e($v->user->name) . '</span>
                            <span class="badge bg-label-primary ms-1" style="font-size: 10px;">Registered</span>' . $repeatBadge . '
                            <div class="small text-muted" style="font-size: 11px;">
                                ' . e($v->user->email) . ' &bull; <span class="font-monospace">' . e($v->ip_address) . '</span>
                            </div>
                        </div>';
                } else {
                    $visitorHtml = '
                        <div>
                            <span class="fw-semibold text-dark"><i class="bx bx-user-circle me-1 text-muted"></i>Guest Visitor</span>' . $repeatBadge . '
                            <div class="small text-muted font-monospace" style="font-size: 11px;">
                                IP: ' . e($v->ip_address ?: 'Unknown') . '
                            </div>
                        </div>';
                }

                $pageHtml = '
                    <div>
                        <span class="fw-semibold text-dark">' . e($v->page_title ?: $v->path) . '</span>
                        <div class="small text-muted font-monospace" style="font-size: 11px;">' . e($v->path) . '</div>
                    </div>';

                $devIcon = match ($v->device_type) {
                    'Mobile' => 'bx-mobile-alt text-success',
                    'Tablet' => 'bx-tab text-info',
                    default  => 'bx-desktop text-primary',
                };
                $deviceHtml = '
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar avatar-xs rounded bg-light d-inline-flex align-items-center justify-content-center" style="width:28px;height:28px;">
                            <i class="bx ' . $devIcon . ' fs-6"></i>
                        </span>
                        <div>
                            <div class="fw-semibold text-dark" style="font-size: 12.5px;">' . e($v->device_type) . '</div>
                            <small class="text-muted" style="font-size: 11px;">' . e(($v->browser ?: 'Browser') . ' &bull; ' . ($v->os ?: 'OS')) . '</small>
                        </div>
                    </div>';

                $srcColor = match ($v->referrer_source) {
                    'Google'      => 'bg-label-danger',
                    'Facebook'    => 'bg-label-primary',
                    'Instagram'   => 'bg-label-warning',
                    'WhatsApp'    => 'bg-label-success',
                    'LinkedIn'    => 'bg-label-info',
                    'Direct'      => 'bg-label-dark',
                    default       => 'bg-label-secondary',
                };
                $sourceHtml = '<span class="badge ' . $srcColor . ' px-2.5 py-1">' . e($v->referrer_source ?: 'Direct') . '</span>';

                $data[] = [
                    'index'   => $start + $i + 1,
                    'time'    => $timeHtml,
                    'visitor' => $visitorHtml,
                    'page'    => $pageHtml,
                    'device'  => $deviceHtml,
                    'source'  => $sourceHtml,
                ];
            }

            return response()->json([
                'draw'            => (int) $request->input('draw'),
                'recordsTotal'    => $totalRecords,
                'recordsFiltered' => $filteredRecords,
                'data'            => $data,
            ]);
        }

        // Page view: build KPIs, 14-day chart, top pages, devices, and traffic sources
        $kpis = [
            'today_unique'     => 0,
            'today_views'      => 0,
            'yesterday_unique' => 0,
            'yesterday_views'  => 0,
            'week_unique'      => 0,
            'week_views'       => 0,
            'total_unique'     => 0,
            'total_views'      => 0,
            'growth_vs_yest'   => 0,
        ];
        $chart = ['labels' => [], 'unique' => [], 'views' => []];
        $topPages = collect();
        $devices = ['Desktop' => 0, 'Mobile' => 0, 'Tablet' => 0];
        $sources = collect();

        if ($hasTable) {
            $kpis['today_views'] = SiteVisit::whereDate('visited_date', $todayStr)->count();
            $kpis['today_unique'] = SiteVisit::whereDate('visited_date', $todayStr)->distinct('visitor_hash')->count('visitor_hash');

            $kpis['yesterday_views'] = SiteVisit::whereDate('visited_date', $yesterdayStr)->count();
            $kpis['yesterday_unique'] = SiteVisit::whereDate('visited_date', $yesterdayStr)->distinct('visitor_hash')->count('visitor_hash');

            $kpis['week_views'] = SiteVisit::whereDate('visited_date', '>=', $weekStartStr)->count();
            $kpis['week_unique'] = SiteVisit::whereDate('visited_date', '>=', $weekStartStr)->distinct('visitor_hash')->count('visitor_hash');

            $kpis['total_views'] = SiteVisit::count();
            $kpis['total_unique'] = SiteVisit::distinct('visitor_hash')->count('visitor_hash');

            $kpis['growth_vs_yest'] = $kpis['yesterday_unique'] > 0
                ? round((($kpis['today_unique'] - $kpis['yesterday_unique']) / $kpis['yesterday_unique']) * 100)
                : ($kpis['today_unique'] > 0 ? 100 : 0);

            // 14-day daily trend
            $start14 = $now->copy()->subDays(13)->toDateString();
            $recent14 = SiteVisit::whereDate('visited_date', '>=', $start14)
                ->get(['visited_date', 'visitor_hash']);

            for ($i = 13; $i >= 0; $i--) {
                $d = $now->copy()->subDays($i);
                $dKey = $d->toDateString();
                $dayRows = $recent14->filter(fn($r) => $r->visited_date && $r->visited_date->toDateString() === $dKey);
                $chart['labels'][] = $d->format('d M');
                $chart['views'][] = $dayRows->count();
                $chart['unique'][] = $dayRows->pluck('visitor_hash')->unique()->count();
            }

            // Top pages (last 30 days)
            $topPages = SiteVisit::whereDate('visited_date', '>=', $monthStartStr)
                ->selectRaw('page_title, path, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as uniques')
                ->groupBy('page_title', 'path')
                ->orderByDesc('views')
                ->limit(6)
                ->get();

            // Device breakdown
            $deviceCounts = SiteVisit::selectRaw('device_type, COUNT(*) as cnt')
                ->groupBy('device_type')
                ->pluck('cnt', 'device_type');
            foreach ($devices as $key => $val) {
                $devices[$key] = (int) ($deviceCounts[$key] ?? 0);
            }

            // Traffic sources
            $sources = SiteVisit::selectRaw('referrer_source, COUNT(*) as cnt')
                ->groupBy('referrer_source')
                ->orderByDesc('cnt')
                ->limit(6)
                ->get();
        }

        $recentVisits = [];
        if ($hasTable) {
            $visitRows = SiteVisit::with('user:id,name,email')->latest('id')->limit(150)->get();
            $hashes = $visitRows->pluck('visitor_hash')->unique()->values()->all();
            $visitCounts = !empty($hashes)
                ? SiteVisit::whereIn('visitor_hash', $hashes)
                    ->selectRaw('visitor_hash, COUNT(*) as cnt')
                    ->groupBy('visitor_hash')
                    ->pluck('cnt', 'visitor_hash')
                : collect();

            $recentVisits = $visitRows->map(function ($v) use ($tz, $visitCounts) {
                $dt = $v->created_at ? $v->created_at->copy()->timezone($tz) : null;
                return [
                    'id'              => $v->id,
                    'time'            => $dt ? $dt->format('d M Y, h:i A') : '—',
                    'time_ago'        => $dt ? $dt->diffForHumans() : '',
                    'visited_date'    => $v->visited_date ? $v->visited_date->toDateString() : '',
                    'is_registered'   => (bool) $v->user,
                    'user_name'       => $v->user?->name ?? 'Guest Visitor',
                    'user_email'      => $v->user?->email ?? '',
                    'ip_address'      => $v->ip_address ?: 'Unknown',
                    'visit_count'     => (int) ($visitCounts[$v->visitor_hash] ?? 1),
                    'page_title'      => $v->page_title ?: $v->path,
                    'path'            => $v->path,
                    'device_type'     => $v->device_type ?: 'Desktop',
                    'browser'         => $v->browser ?: 'Browser',
                    'os'              => $v->os ?: 'OS',
                    'referrer_source' => $v->referrer_source ?: 'Direct',
                ];
            })->values()->all();
        }

        return Inertia::render('Admin/Visitors/Index', [
            'kpis'         => $kpis,
            'chart'        => $chart,
            'topPages'     => $topPages,
            'devices'      => $devices,
            'sources'      => $sources,
            'recentVisits' => $recentVisits,
        ]);
    }

    /**
     * Export filtered visitor logs to CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $tz = config('app.timezone', 'Asia/Karachi');
        $now = Carbon::now($tz);
        $range = $request->input('range', '30days');

        $query = SiteVisit::with('user:id,name,email')->latest('id');
        if ($range === 'today') {
            $query->whereDate('visited_date', $now->toDateString());
        } elseif ($range === 'yesterday') {
            $query->whereDate('visited_date', $now->copy()->subDay()->toDateString());
        } elseif ($range === '7days') {
            $query->whereDate('visited_date', '>=', $now->copy()->subDays(6)->toDateString());
        } elseif ($range === '30days') {
            $query->whereDate('visited_date', '>=', $now->copy()->subDays(29)->toDateString());
        }

        $records = $query->limit(5000)->get();

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="ICRW_Website_Visitors_' . date('Y-m-d_H-i') . '.csv"',
        ];

        return response()->stream(function () use ($records, $tz) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, ['Date & Time (PKT)', 'Visitor Type', 'Student Name', 'Student Email', 'IP Address', 'Page', 'Path', 'Device', 'Browser', 'OS', 'Source', 'Referrer']);
            foreach ($records as $v) {
                fputcsv($out, [
                    $v->created_at ? $v->created_at->copy()->timezone($tz)->format('Y-m-d H:i:s') : '',
                    $v->user ? 'Registered User' : 'Guest',
                    $v->user->name ?? '',
                    $v->user->email ?? '',
                    $v->ip_address,
                    $v->page_title,
                    $v->path,
                    $v->device_type,
                    $v->browser,
                    $v->os,
                    $v->referrer_source,
                    $v->referrer,
                ]);
            }
            fclose($out);
        }, 200, $headers);
    }

    /**
     * Prune visitor history older than N days.
     */
    public function clear(Request $request)
    {
        $days = max(0, (int) $request->input('days', 90));
        $cutoff = now()->subDays($days);

        $count = SiteVisit::where('created_at', '<', $cutoff)->delete();
        ActivityLogger::log('Visitors', 'CLEAR', "Cleared {$count} website visitor records older than {$days} days.");

        return response()->json([
            'success' => true,
            'message' => "Cleared {$count} visitor record(s) older than {$days} days.",
        ]);
    }
}
