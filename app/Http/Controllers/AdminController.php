<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Artisan;
use Inertia\Inertia;
use App\Models\User;
use App\Models\Workshop;
use App\Models\WorkshopRegistration;
use App\Models\SiteVisit;
use App\Services\CmsService;
use App\Helpers\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class AdminController extends Controller
{
    /**
     * Show the admin login form.
     */
    public function LoginForm()
    {
        if (Auth::check()) {
            $user = Auth::user();
            $hasAdminRole = $user->isSuperAdmin() || $user->hasRole(['academic-admin', 'auditor']) || $user->roles->where('slug', '!=', 'student')->isNotEmpty();
            if ($hasAdminRole) {
                return redirect()->route('dashboard');
            }
        }

        return Inertia::render('Admin/Auth/Login');
    }

    /**
     * Process admin authentication.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $user = Auth::user();

            if (!$user->is_active) {
                ActivityLogger::log('Auth', 'LOGIN_BLOCKED', "Deactivated user attempted login: {$user->email}", null, null, $user->id);
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors(['email' => 'Your administrative account has been deactivated.'])->with('error', 'Your administrative account has been deactivated.');
            }


            $hasAdminRole = $user->isSuperAdmin() || $user->hasRole(['academic-admin', 'auditor']) || $user->roles->where('slug', '!=', 'student')->isNotEmpty();
            if (!$hasAdminRole) {
                ActivityLogger::log('Auth', 'LOGIN_BLOCKED', "Non-admin user attempted executive portal login: {$user->email}", null, null, $user->id);
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors(['email' => 'Access denied. You do not have administrative privileges.'])->with('error', 'Access denied. You do not have administrative privileges.');
            }

            $user->timestamps = false;
            $user->last_login_at = now();
            $user->last_login_ip = $request->ip();
            $user->save();
            $user->timestamps = true;

            $request->session()->regenerate();
            $request->session()->put('admin_last_activity', now()->timestamp);

            ActivityLogger::log('Auth', 'LOGIN', "Administrator logged in: {$user->name} ({$user->email})", null, [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ], $user->id);

            return redirect()->intended(route('dashboard'))->with('success', "Welcome back, {$user->name}!");
        }

        ActivityLogger::log('Auth', 'LOGIN_FAILED', "Failed login attempt for email: {$request->email}", null, ['ip' => $request->ip()]);

        return back()->withErrors([
            'email' => 'The provided credentials do not match our administrative records.',
        ])->with('error', 'Invalid email or password.')->onlyInput('email');
    }

    /**
     * Display the ICRW SaaS Executive Dashboard.
     */
    public function index()
    {
        $tz = config('app.timezone', 'Asia/Karachi');
        $now = Carbon::now($tz);
        $startOfMonth = $now->copy()->startOfMonth();
        $startOfLastMonth = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $endOfLastMonth = $now->copy()->subMonthNoOverflow()->endOfMonth();

        // Pull lightweight registration dataset once for DB-agnostic analytics (PostgreSQL / MySQL / SQLite)
        $allRegistrations = WorkshopRegistration::select([
            'id',
            'workshop_id',
            'student_email',
            'student_education',
            'payment_method',
            'payment_amount',
            'payment_status',
            'created_at',
        ])->get();

        $totalRegistrations    = $allRegistrations->count();
        $pendingRegistrations  = $allRegistrations->where('payment_status', 'pending')->count();
        $verifiedRegistrations = $allRegistrations->where('payment_status', 'verified')->count();
        $rejectedRegistrations = $allRegistrations->where('payment_status', 'rejected')->count();

        $verifiedRevenue = (float) $allRegistrations->where('payment_status', 'verified')->sum('payment_amount');
        $pendingRevenue  = (float) $allRegistrations->where('payment_status', 'pending')->sum('payment_amount');

        $thisMonthRevenue = (float) $allRegistrations
            ->where('payment_status', 'verified')
            ->filter(fn($r) => $r->created_at && $r->created_at->copy()->timezone($tz)->gte($startOfMonth))
            ->sum('payment_amount');

        $lastMonthRevenue = (float) $allRegistrations
            ->where('payment_status', 'verified')
            ->filter(fn($r) => $r->created_at && $r->created_at->copy()->timezone($tz)->between($startOfLastMonth, $endOfLastMonth))
            ->sum('payment_amount');

        $revenueGrowthPct = $lastMonthRevenue > 0
            ? round((($thisMonthRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100, 1)
            : ($thisMonthRevenue > 0 ? 100.0 : 0.0);

        $thisMonthEnrollments = $allRegistrations
            ->where('payment_status', '!=', 'rejected')
            ->filter(fn($r) => $r->created_at && $r->created_at->copy()->timezone($tz)->gte($startOfMonth))
            ->count();

        // Students count (student role accounts + distinct enrolled emails)
        $studentRoleUsers = User::whereHas('roles', fn($q) => $q->where('slug', 'student'));
        $totalStudents = (clone $studentRoleUsers)->count();
        $newStudentsMonth = (clone $studentRoleUsers)->where('created_at', '>=', $startOfMonth->copy()->utc())->count();
        $distinctEnrolledEmails = $allRegistrations->pluck('student_email')->filter()->map(fn($e) => strtolower(trim($e)))->unique()->count();
        $totalLearners = max($totalStudents, $distinctEnrolledEmails);

        // Live Workshops & Seat Occupancy
        $activeWorkshopsCollection = Workshop::where('is_active', true)->get(['id', 'total_seats', 'is_featured', 'status', 'category_id']);
        $activeWorkshopsCount      = $activeWorkshopsCollection->count();
        $featuredWorkshopsCount    = $activeWorkshopsCollection->where('is_featured', true)->count();
        $upcomingWorkshopsCount    = $activeWorkshopsCollection->where('status', 'upcoming')->count();
        $activeWorkshopIds         = $activeWorkshopsCollection->pluck('id')->all();
        $totalSeatCapacity         = (int) $activeWorkshopsCollection->sum('total_seats');
        $filledSeatsCount          = $allRegistrations
            ->whereIn('workshop_id', $activeWorkshopIds)
            ->where('payment_status', '!=', 'rejected')
            ->count();
        $seatOccupancyPct = $totalSeatCapacity > 0
            ? min(100, (int) round(($filledSeatsCount / $totalSeatCapacity) * 100))
            : 0;

        $kpis = [
            'verified_revenue'       => $verifiedRevenue,
            'pending_revenue'        => $pendingRevenue,
            'this_month_revenue'     => $thisMonthRevenue,
            'revenue_growth_pct'     => $revenueGrowthPct,
            'avg_ticket'             => $verifiedRegistrations > 0 ? round($verifiedRevenue / $verifiedRegistrations) : 0,
            'total_registrations'    => $totalRegistrations,
            'pending_registrations'  => $pendingRegistrations,
            'verified_registrations' => $verifiedRegistrations,
            'rejected_registrations' => $rejectedRegistrations,
            'verification_rate'      => $totalRegistrations > 0 ? (int) round(($verifiedRegistrations / $totalRegistrations) * 100) : 0,
            'this_month_enrollments' => $thisMonthEnrollments,
            'total_learners'         => $totalLearners,
            'new_students_month'     => $newStudentsMonth,
            'active_workshops'       => $activeWorkshopsCount,
            'featured_workshops'     => $featuredWorkshopsCount,
            'upcoming_workshops'     => $upcomingWorkshopsCount,
            'total_seats'            => $totalSeatCapacity,
            'filled_seats'           => $filledSeatsCount,
            'seat_occupancy_pct'     => $seatOccupancyPct,
        ];

        // 6-Month Revenue & Enrollment Trend
        $monthlyLabels = [];
        $monthlyRevenue = [];
        $monthlyEnrollments = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = $now->copy()->startOfMonth()->subMonths($i);
            $monthKey = $month->format('Y-m');
            $monthlyLabels[] = $month->format('M Y');

            $monthRegs = $allRegistrations->filter(
                fn($r) => $r->created_at && $r->created_at->copy()->timezone($tz)->format('Y-m') === $monthKey
            );

            $monthlyRevenue[] = (float) $monthRegs->where('payment_status', 'verified')->sum('payment_amount');
            $monthlyEnrollments[] = $monthRegs->where('payment_status', '!=', 'rejected')->count();
        }

        // Last 14 Days Revenue & Enrollment Trend
        $dailyLabels = [];
        $dailyRevenue = [];
        $dailyEnrollments = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i);
            $dayKey = $day->format('Y-m-d');
            $dailyLabels[] = $day->format('d M');

            $dayRegs = $allRegistrations->filter(
                fn($r) => $r->created_at && $r->created_at->copy()->timezone($tz)->format('Y-m-d') === $dayKey
            );

            $dailyRevenue[] = (float) $dayRegs->where('payment_status', 'verified')->sum('payment_amount');
            $dailyEnrollments[] = $dayRegs->where('payment_status', '!=', 'rejected')->count();
        }

        $charts = [
            'monthly' => [
                'labels'      => $monthlyLabels,
                'revenue'     => $monthlyRevenue,
                'enrollments' => $monthlyEnrollments,
            ],
            'daily' => [
                'labels'      => $dailyLabels,
                'revenue'     => $dailyRevenue,
                'enrollments' => $dailyEnrollments,
            ],
            'status_donut' => [
                'verified' => $verifiedRegistrations,
                'pending'  => $pendingRegistrations,
                'rejected' => $rejectedRegistrations,
            ],
        ];

        // Website Visitor Analytics Summary (Today, Yesterday, 7 Days, All-Time)
        $visitorStats = [
            'today_unique'     => 0,
            'today_views'      => 0,
            'yesterday_unique' => 0,
            'week_unique'      => 0,
            'total_unique'     => 0,
            'total_views'      => 0,
        ];
        if (Schema::hasTable('site_visits')) {
            $todayDate = $now->toDateString();
            $yesterdayDate = $now->copy()->subDay()->toDateString();
            $weekStartDate = $now->copy()->subDays(6)->toDateString();

            $visitorStats['today_views']      = SiteVisit::whereDate('visited_date', $todayDate)->count();
            $visitorStats['today_unique']     = SiteVisit::whereDate('visited_date', $todayDate)->distinct('visitor_hash')->count('visitor_hash');
            $visitorStats['yesterday_unique'] = SiteVisit::whereDate('visited_date', $yesterdayDate)->distinct('visitor_hash')->count('visitor_hash');
            $visitorStats['week_unique']      = SiteVisit::whereDate('visited_date', '>=', $weekStartDate)->distinct('visitor_hash')->count('visitor_hash');
            $visitorStats['total_views']      = SiteVisit::count();
            $visitorStats['total_unique']     = SiteVisit::distinct('visitor_hash')->count('visitor_hash');
        }

        $recentRegistrations = WorkshopRegistration::with('workshop:id,title,code')
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn ($r) => [
                'id'                => $r->id,
                'registration_code' => $r->registration_code,
                'student_name'      => $r->student_name,
                'student_email'     => $r->student_email,
                'workshop_title'    => $r->workshop?->title ?? 'Masterclass',
                'payment_amount'    => (float) $r->payment_amount,
                'payment_status'    => $r->payment_status,
                'created_at'        => $r->created_at ? $r->created_at->copy()->timezone($tz)->format('d M Y, h:i A') : '',
            ])->values();

        return Inertia::render('Admin/Dashboard', [
            'kpis'                => $kpis,
            'charts'              => $charts,
            'visitorStats'        => $visitorStats,
            'recentRegistrations' => $recentRegistrations,
        ]);
    }

    /**
     * Terminate the admin session (manual or automatic idle timeout).
     */
    public function logout(Request $request)
    {
        $user = Auth::user();
        $isIdle = $request->input('reason') === 'idle';
        $timeoutMinutes = max(1, min(240, (int) cms_setting('admin_idle_timeout_minutes', 15)));

        if ($user) {
            if ($isIdle) {
                ActivityLogger::log(
                    'Auth',
                    'IDLE_TIMEOUT_LOGOUT',
                    "Administrator automatically logged out after {$timeoutMinutes} minutes of inactivity: {$user->name}",
                    null,
                    ['timeout_minutes' => $timeoutMinutes, 'ip' => $request->ip()],
                    $user->id
                );
            } else {
                ActivityLogger::log('Auth', 'LOGOUT', "Administrator logged out: {$user->name}", null, null, $user->id);
            }
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($isIdle) {
            return redirect()->route('login')->with('warning', "You were automatically logged out after {$timeoutMinutes} minutes of inactivity.");
        }

        return redirect()->route('login')->with('success', 'You have been securely logged out.');
    }

    /**
     * Lightweight endpoint to refresh admin idle timer when user clicks "Stay Signed In".
     */
    public function keepAlive(Request $request)
    {
        $request->session()->put('admin_last_activity', now()->timestamp);

        return response()->json([
            'status'          => true,
            'timestamp'       => now()->timestamp,
            'timeout_minutes' => max(1, min(240, (int) cms_setting('admin_idle_timeout_minutes', 15))),
        ]);
    }

    /**
     * Clear application, route, view and configuration caches.
     */
    public function clearcache(Request $request)
    {
        try {
            Artisan::call('optimize:clear');
            CmsService::clearAllCache();

            ActivityLogger::log('System', 'CACHE_CLEAR', 'System application, route, and view caches were cleared.');

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'System cache cleared successfully!',
                ]);
            }

            return back()->with('success', 'System cache cleared successfully!');
        } catch (\Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cache clear error: ' . $e->getMessage(),
                ], 500);
            }

            return back()->with('error', 'Failed to clear cache: ' . $e->getMessage());
        }
    }

    /**
     * Put the application into maintenance mode.
     */
    public function siteDown()
    {
        Artisan::call('down', ['--secret' => 'icrw-admin']);
        ActivityLogger::log('System', 'MAINTENANCE_DOWN', 'Application entered maintenance mode.');
        return back()->with('warning', 'Application is now in maintenance mode.');
    }

    /**
     * Bring the application out of maintenance mode.
     */
    public function siteUp()
    {
        Artisan::call('up');
        ActivityLogger::log('System', 'MAINTENANCE_UP', 'Application brought online from maintenance mode.');
        return back()->with('success', 'Application is now online.');
    }
}
