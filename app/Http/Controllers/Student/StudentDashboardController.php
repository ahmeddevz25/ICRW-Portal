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
use Inertia\Inertia;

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

        // Auto-expire past workshops, then fetch active upcoming workshops
        Workshop::syncExpiredWorkshops();

        $upcomingWorkshops = Workshop::with(['category', 'creator'])
            ->where('is_active', true)
            ->where('status', 'upcoming')
            ->notExpired()
            ->orderBy('id')
            ->get();

        $kpis = [
            'total_enrolled' => $registrations->count(),
            'verified'       => $registrations->where('payment_status', 'verified')->count(),
            'pending'        => $registrations->where('payment_status', 'pending')->count(),
        ];

        $tz = config('app.timezone', 'Asia/Karachi');

        return Inertia::render('Student/Dashboard', [
            'student'             => [
                'id'        => $user->id,
                'name'      => $user->name,
                'email'     => $user->email,
                'phone'     => $user->phone,
                'education' => $user->education,
            ],
            'tempPassword'        => $user->getTemporaryPassword(),
            'registrations'       => $registrations->map(fn ($r) => [
                'id'                => $r->id,
                'registration_code' => $r->registration_code,
                'workshop_id'       => $r->workshop_id,
                'workshop_title'    => $r->workshop?->title ?? 'Masterclass',
                'workshop_stream'   => $r->workshop?->category?->name ?? 'Academic Stream',
                'workshop_stream_slug' => $r->workshop?->category?->slug ?? 'creative',
                'workshop_schedule' => $r->workshop?->schedule_time ?? '',
                'workshop_duration' => $r->workshop?->duration ?? '',
                'instructor_name'   => $r->workshop?->instructor_name ?: ($r->workshop?->creator?->name ?? 'ICRW Faculty'),
                'instructor_title'  => $r->workshop?->instructor_title ?: '',
                'instructor_avatar' => cms_image($r->workshop?->instructor_avatar, 'index/assets/faculty_syrrina.jpg'),
                'zoom_link'         => $r->payment_status === 'verified' ? $r->workshop?->zoom_link : null,
                'zoom_passcode'     => $r->payment_status === 'verified' ? $r->workshop?->zoom_passcode : null,
                'payment_method'    => $r->payment_method,
                'payment_amount'    => (float) $r->payment_amount,
                'payment_status'    => $r->payment_status,
                'enrollment_status' => $r->enrollment_status,
                'admin_notes'       => $r->admin_notes,
                'created_at'        => $r->created_at ? $r->created_at->copy()->timezone($tz)->format('d M Y, h:i A') : '',
            ])->values(),
            'upcomingWorkshops'   => $upcomingWorkshops->map(fn ($w) => [
                'id'                => $w->id,
                'code'              => $w->code,
                'title'             => $w->title,
                'stream'            => $w->category?->name ?? 'Academic Stream',
                'schedule_time'     => $w->schedule_time,
                'duration'          => $w->duration,
                'fee'               => (float) $w->fee,
                'instructor_name'   => $w->instructor_name ?: ($w->creator?->name ?? 'ICRW Faculty'),
                'instructor_avatar' => cms_image($w->instructor_avatar, 'index/assets/faculty_syrrina.jpg'),
                'is_enrolled'       => in_array($w->id, $enrolledWorkshopIds),
            ])->values(),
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
