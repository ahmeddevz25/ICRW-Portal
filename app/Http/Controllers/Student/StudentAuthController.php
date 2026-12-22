<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use App\Helpers\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class StudentAuthController extends Controller
{
    /**
     * Handle Student Login (AJAX or standard request).
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $normalizedEmail = strtolower(trim($request->input('email')));

        // Explicitly block deactivated / inactive accounts with a clear message
        $existingUser = User::whereRaw('LOWER(email) = ?', [$normalizedEmail])->first();
        if ($existingUser && !$existingUser->is_active) {
            $inactiveMsg = 'Your student account has been deactivated by the administration. Please contact the Admissions Desk for assistance.';

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $inactiveMsg,
                ], 403);
            }

            return back()->withErrors(['email' => $inactiveMsg])->withInput();
        }

        $credentials = [
            'email'     => $normalizedEmail,
            'password'  => $request->input('password'),
            'is_active' => true,
        ];

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();
            $user = Auth::user();
            $user->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ]);

            ActivityLogger::log('StudentAuth', 'LOGIN', "Student logged in: {$user->email}", null, null, $user->id);

            // Redirect admin to admin dashboard, students to student dashboard
            $redirectUrl = ($user->isSuperAdmin() || $user->hasRole(['academic-admin', 'auditor']))
                ? route('admin.dashboard')
                : route('student.dashboard');

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success'  => true,
                    'message'  => "Welcome back, {$user->name}!",
                    'redirect' => $redirectUrl,
                    'user'     => [
                        'name'  => $user->name,
                        'email' => $user->email,
                    ]
                ]);
            }

            return redirect()->intended($redirectUrl);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email address or password. Please verify your credentials.',
            ], 422);
        }

        return back()->withErrors(['email' => 'Invalid email address or password.'])->withInput();
    }

    /**
     * Handle Student Account Registration.
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone'     => ['required', 'string', 'max:30'],
            'education' => ['nullable', 'string', 'max:255'],
            'city'      => ['nullable', 'string', 'max:255'],
            'password'  => ['required', 'string', 'min:6'],
        ], [
            'email.unique'     => 'This email address is already registered. Please sign in instead.',
            'password.min'     => 'Your chosen password must be at least 6 characters long.',
            'phone.required'   => 'A valid WhatsApp / mobile number is required for session updates.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $educationVal = trim((string) ($request->input('education') ?? $request->input('city') ?? ''));

        $user = User::create([
            'name'          => trim($request->input('name')),
            'email'         => strtolower(trim($request->input('email'))),
            'phone'         => trim($request->input('phone')),
            'education'     => $educationVal !== '' ? $educationVal : null,
            'password'      => Hash::make($request->input('password')),
            'is_active'     => true,
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        // Attach student role
        $studentRole = Role::firstOrCreate(
            ['slug' => 'student'],
            [
                'name'        => 'Student',
                'description' => 'Enrolled student with access to Student Virtual Campus & Dashboard',
                'is_system'   => true,
                'priority'    => 5,
            ]
        );
        $user->roles()->sync([$studentRole->id]);

        Auth::login($user);
        $request->session()->regenerate();

        ActivityLogger::log('StudentAuth', 'REGISTER', "New student registered: {$user->email}", null, null, $user->id);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'message'  => "Account created successfully! Welcome to ICRW, {$user->name}.",
                'redirect' => route('student.dashboard'),
                'user'     => [
                    'name'  => $user->name,
                    'email' => $user->email,
                ]
            ]);
        }

        return redirect()->route('student.dashboard')->with('success', "Welcome to ICRW, {$user->name}!");
    }

    /**
     * Handle Student Logout.
     */
    public function logout(Request $request)
    {
        $userName = Auth::user()->name ?? 'Student';
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('info', "You have been signed out. Thank you, {$userName}.");
    }
}
