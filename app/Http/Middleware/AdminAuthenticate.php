<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminAuthenticate
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $loginRoute = \Illuminate\Support\Facades\Route::has('login') ? 'login' : 'admin.login';

        if (!Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
            return redirect()->route($loginRoute)->with('warning', 'Please sign in to access the ICRW Executive Portal.');
        }

        $user = Auth::user();

        // Check active status
        if (!$user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route($loginRoute)->with('error', 'Your administrative account has been deactivated. Please contact Super Admin.');
        }

        // Check if user has administrative privileges (not just student)
        $hasAdminRole = $user->isSuperAdmin() || $user->hasRole(['academic-admin', 'auditor']) || $user->roles->where('slug', '!=', 'student')->isNotEmpty();
        if (!$hasAdminRole) {
            return redirect()->route('student.dashboard')->with('info', 'Redirected to Student Virtual Campus.');
        }

        // Server-side Idle Session Timeout Enforcement
        $timeoutMinutes = max(1, min(240, (int) cms_setting('admin_idle_timeout_minutes', 15)));
        $timeoutSeconds = $timeoutMinutes * 60;
        $lastActivity = $request->session()->get('admin_last_activity');

        if ($lastActivity !== null && (now()->timestamp - (int) $lastActivity) >= $timeoutSeconds) {
            \App\Helpers\ActivityLogger::log(
                'Auth',
                'IDLE_TIMEOUT_LOGOUT',
                "Administrator automatically logged out after {$timeoutMinutes} minutes of inactivity: {$user->name} ({$user->email})",
                null,
                ['timeout_minutes' => $timeoutMinutes, 'ip' => $request->ip()],
                $user->id
            );

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status'          => false,
                    'session_expired' => true,
                    'message'         => "Your session expired after {$timeoutMinutes} minutes of inactivity.",
                    'redirect'        => route($loginRoute),
                ], 401);
            }

            return redirect()->route($loginRoute)->with('warning', "You were automatically logged out after {$timeoutMinutes} minutes of inactivity.");
        }

        $request->session()->put('admin_last_activity', now()->timestamp);

        return $next($request);
    }
}
