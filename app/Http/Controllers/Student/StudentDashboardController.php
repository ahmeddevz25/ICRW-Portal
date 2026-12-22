<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Workshop;
use App\Models\WorkshopRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use App\Helpers\ActivityLogger;

class StudentDashboardController extends Controller
{
    /**
     * Display the Student Virtual Campus & Dashboard.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        if (!$user || !$user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('home')
                ->with('error', 'Your student account has been deactivated by the administration. Please contact the Admissions Desk for assistance.');
        }

        // Fetch student's workshop registrations
        $registrations = WorkshopRegistration::with(['workshop.category', 'workshop.creator'])
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhere('student_email', $user->email);
            })
            ->latest('id')
            ->get();

        // Enrolled workshop IDs to avoid duplicate prompts
        $enrolledWorkshopIds = $registrations->pluck('workshop_id')->filter()->toArray();

        // Fetch active upcoming workshops
        $upcomingWorkshops = Workshop::with(['category', 'creator'])
            ->where('is_active', true)
            ->where('status', 'upcoming')
            ->orderBy('id')
            ->get();

        $kpis = [
            'total_enrolled' => $registrations->count(),
            'verified'       => $registrations->where('payment_status', 'verified')->count(),
            'pending'        => $registrations->where('payment_status', 'pending')->count(),
        ];

        return view('student.dashboard', [
            'user'                => $user,
            'tempPassword'        => $user->getTemporaryPassword(),
            'registrations'       => $registrations,
            'upcomingWorkshops'   => $upcomingWorkshops,
            'enrolledWorkshopIds' => $enrolledWorkshopIds,
            'kpis'                => $kpis,
        ]);
    }

    /**
     * Update Student Contact Profile.
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        if (!$user || !$user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('home')
                ->with('error', 'Your student account has been deactivated by the administration. Please contact the Admissions Desk for assistance.');
        }
        $hasTempPassword = !empty($user->getTemporaryPassword());

        $rules = [
            'name'         => ['required', 'string', 'max:255'],
            'phone'        => ['required', 'string', 'max:30'],
            'education'    => ['nullable', 'string', 'max:255'],
            'city'         => ['nullable', 'string', 'max:255'],
            'new_password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ];

        // Require current_password only if the student does NOT have an active auto-generated temporary password
        if (!$hasTempPassword) {
            $rules['current_password'] = ['nullable', 'required_with:new_password', 'string'];
        } else {
            $rules['current_password'] = ['nullable', 'string'];
        }

        $validated = $request->validate($rules);

        $user->name = $validated['name'];
        $user->phone = $validated['phone'];
        $educationInput = $validated['education'] ?? $validated['city'] ?? null;
        if ($educationInput !== null) {
            $user->education = trim($educationInput);
        }

        $passwordChanged = false;
        if (!empty($validated['new_password'])) {
            if (!$hasTempPassword && !Hash::check($validated['current_password'], $user->password)) {
                return back()->withErrors(['current_password' => 'The provided current password does not match our records.'])->withInput();
            }

            $user->password = Hash::make($validated['new_password']);

            if (Schema::hasColumn('users', 'temp_password')) {
                $user->temp_password = null;
            }
            $request->session()->forget(['student_temp_password', 'student_temp_password_user_id']);
            $passwordChanged = true;
        }

        $user->save();

        ActivityLogger::log('StudentProfile', 'UPDATE', "Student {$user->name} updated their profile" . ($passwordChanged ? ' and password.' : '.'), null, null, $user->id);

        $msg = $passwordChanged
            ? 'Your profile and new login password have been saved successfully!'
            : 'Your student profile information has been successfully updated.';

        return back()->with('success', $msg);
    }
}
