<?php

namespace App\Http\Controllers;

use App\Models\Workshop;
use App\Models\WorkshopRegistration;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use App\Mail\WorkshopRegistrationMail;
use App\Helpers\ActivityLogger;
use Illuminate\Support\Str;

class WorkshopEnrollmentController extends Controller
{
    /**
     * Get Workshop details and official payment accounts for Join Modal.
     */
    public function getWorkshopInfo($id)
    {
        Workshop::syncExpiredWorkshops();

        $workshop = Workshop::with('category')
            ->where('is_active', true)
            ->notExpired()
            ->where(function ($query) use ($id) {
                if (is_numeric($id)) {
                    $query->where('id', (int) $id)->orWhere('code', (string) $id);
                } else {
                    $query->where('code', $id)->orWhere('slug', $id);
                }
            })
            ->first();

        if (!$workshop) {
            return response()->json([
                'success' => false,
                'message' => 'Registration for this workshop is closed because its scheduled date and time have passed or it is no longer active.',
            ], 422);
        }

        $isEnrolled = false;
        $existingReg = null;
        if (auth()->check()) {
            $existingReg = WorkshopRegistration::where('workshop_id', $workshop->id)
                ->where(function ($query) {
                    $query->where('user_id', auth()->id())
                          ->orWhere('student_email', strtolower(auth()->user()->email));
                })
                ->first();
            $isEnrolled = (bool) $existingReg;
        }

        return response()->json([
            'id'             => $workshop->id,
            'code'           => $workshop->code,
            'title'          => $workshop->title,
            'category'       => $workshop->category->name ?? 'Academic Stream',
            'type'           => $workshop->workshop_type,
            'duration'       => $workshop->duration,
            'schedule_time'  => $workshop->schedule_time,
            'fee'            => (float) $workshop->fee,
            'fee_formatted'  => 'PKR ' . number_format($workshop->fee, 0),
            'total_seats'    => $workshop->total_seats,
            'enrolled_count' => $workshop->enrolled_count,
            'available_seats'=> $workshop->available_seats,
            'is_sold_out'    => $workshop->is_sold_out,
            'venue'          => $workshop->venue_or_link,
            'is_enrolled'    => $isEnrolled,
            'registration_code' => $existingReg?->registration_code,
            'payment_status' => $existingReg?->payment_status,
            // Official Payment Settings
            'payment' => [
                'bank_name'         => cms_setting('payment_bank_name', 'Meezan Bank Limited'),
                'account_title'     => cms_setting('payment_account_title', 'Institute of Creative & Research Writing'),
                'account_number'    => cms_setting('payment_account_number', '01020304050607'),
                'iban'              => cms_setting('payment_iban', 'PK64MEZN0001020304050607'),
                'easypaisa_title'   => cms_setting('payment_easypaisa_title', 'ICRW Office'),
                'easypaisa_number'  => cms_setting('payment_easypaisa_number', '0300-1234567'),
                'jazzcash_title'    => cms_setting('payment_jazzcash_title', 'ICRW Office'),
                'jazzcash_number'   => cms_setting('payment_jazzcash_number', '0301-1234567'),
                'whatsapp_number'   => cms_setting('payment_whatsapp_number', '+92 300 1234567'),
                'instructions'      => cms_setting('payment_instructions', 'Please transfer the masterclass fee and send screenshot via WhatsApp or email.'),
            ]
        ]);
    }

    /**
     * Submit Student Join Registration.
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'workshop_id'    => ['required', 'exists:workshops,id'],
            'student_name'   => ['required', 'string', 'max:255'],
            'student_email'  => ['required', 'email', 'max:255'],
            'student_phone'     => ['required', 'string', 'max:30'],
            'student_education' => ['nullable', 'string', 'max:255'],
            'student_city'      => ['nullable', 'string', 'max:255'],
            'payment_method'    => ['nullable', 'string', 'in:bank_transfer,easypaisa,jazzcash,cash,manual,pending'],
            'transaction_id' => ['nullable', 'string', 'max:100'],
            'payment_proof'  => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:5120'], // 5MB max
        ]);

        Workshop::syncExpiredWorkshops();

        $workshop = Workshop::with('category')->findOrFail($validated['workshop_id']);
        if (!$workshop->is_active || $workshop->is_expired) {
            return response()->json([
                'success' => false,
                'message' => 'Registration for this workshop has closed because its scheduled date and time have passed.',
            ], 422);
        }

        $studentEmail = strtolower(trim($validated['student_email']));

        // Guard: Block deactivated / inactive student accounts from enrolling
        if (Auth::check() && !Auth::user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json([
                'success' => false,
                'message' => 'Your student account has been deactivated by the administration. Please contact the Admissions Desk for assistance.',
            ], 403);
        }

        $accountCheck = User::whereRaw('LOWER(email) = ?', [$studentEmail])->first();
        if ($accountCheck && !$accountCheck->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Your student account has been deactivated by the administration. Please contact the Admissions Desk for assistance.',
            ], 403);
        }

        // Guard: Prevent duplicate registration for already registered student (case-insensitive)
        $existingRegistration = WorkshopRegistration::where('workshop_id', $workshop->id)
            ->where(function ($query) use ($studentEmail) {
                if (auth()->check()) {
                    $query->where('user_id', auth()->id());
                }
                $query->orWhereRaw('LOWER(student_email) = ?', [$studentEmail]);
            })
            ->first();

        if ($existingRegistration) {
            return response()->json([
                'success'             => false,
                'is_already_enrolled' => true,
                'registration_code'   => $existingRegistration->registration_code,
                'message'             => "You are already registered for this masterclass (ID: {$existingRegistration->registration_code}). Please view your enrollment details in your Student Dashboard.",
            ], 422);
        }

        // Handle Payment Proof File Upload (use MIME-verified extension)
        $proofPath = null;
        if ($request->hasFile('payment_proof')) {
            $file = $request->file('payment_proof');
            $safeExt = strtolower($file->extension() ?: 'bin');
            $filename = 'proof_' . time() . '_' . Str::random(8) . '.' . $safeExt;
            $destinationPath = public_path('uploads/receipts');
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }
            $file->move($destinationPath, $filename);
            $proofPath = 'uploads/receipts/' . $filename;
        }

        // Resolve or Link/Create Student User Account
        $plainPassword = null;
        $isNewUser = false;
        $user = null;

        if (auth()->check()) {
            $user = auth()->user();
            $studentUserId = $user->id;

            // Ensure student role is attached
            $studentRole = Role::firstOrCreate(
                ['slug' => 'student'],
                [
                    'name'        => 'Student',
                    'description' => 'Enrolled student with access to Student Virtual Campus & Dashboard',
                    'is_system'   => true,
                    'priority'    => 5,
                ]
            );
            $user->roles()->syncWithoutDetaching([$studentRole->id]);

            // Fill missing phone/education if provided
            $submittedEducation = trim((string) ($validated['student_education'] ?? $validated['student_city'] ?? ''));
            if (empty($user->phone) && !empty($validated['student_phone'])) {
                $user->phone = trim($validated['student_phone']);
            }
            if (empty($user->education) && $submittedEducation !== '') {
                $user->education = $submittedEducation;
            }
            $user->save();
        } else {
            // Check if user already exists with this email
            $user = User::where('email', $studentEmail)->first();

            if (!$user) {
                // Auto-create new student user account in users table with readable name-based password (e.g. ahmed482)
                $firstName = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode(' ', trim($validated['student_name']))[0] ?? 'student'));
                if (strlen($firstName) < 3) {
                    $firstName = 'student';
                }
                $plainPassword = $firstName . rand(100, 999);

                $submittedEducation = trim((string) ($validated['student_education'] ?? $validated['student_city'] ?? ''));
                $userData = [
                    'name'          => trim($validated['student_name']),
                    'email'         => $studentEmail,
                    'phone'         => trim($validated['student_phone']),
                    'education'     => $submittedEducation !== '' ? $submittedEducation : null,
                    'password'      => Hash::make($plainPassword),
                    'is_active'     => true,
                    'last_login_at' => now(),
                    'last_login_ip' => $request->ip(),
                ];

                if (Schema::hasColumn('users', 'temp_password')) {
                    $userData['temp_password'] = $plainPassword;
                }

                $user = User::create($userData);
                $isNewUser = true;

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
                $user->roles()->syncWithoutDetaching([$studentRole->id]);

                ActivityLogger::log('StudentAuth', 'AUTO_REGISTER', "Student account automatically created upon workshop registration: {$user->email}", null, null, $user->id);

                // Auto-login newly registered student
                Auth::login($user);
                $request->session()->regenerate();
                $request->session()->put('student_temp_password', $plainPassword);
                $request->session()->put('student_temp_password_user_id', $user->id);
            }

            // For existing accounts submitted by unauthenticated guests:
            // Link user_id to the registration WITHOUT mutating the existing user's profile or roles.
            $studentUserId = $user->id;
        }

        // Create Registration Record (always normalized lowercase email)
        $finalEducation = trim((string) ($validated['student_education'] ?? $validated['student_city'] ?? ''));
        $registration = WorkshopRegistration::create([
            'user_id'           => $studentUserId,
            'workshop_id'       => $workshop->id,
            'student_name'      => trim($validated['student_name']),
            'student_email'     => $studentEmail,
            'student_phone'     => trim($validated['student_phone']),
            'student_education' => $finalEducation !== '' ? $finalEducation : null,
            'payment_method'    => $validated['payment_method'] ?? 'bank_transfer',
            'payment_amount'    => $workshop->fee,
            'transaction_id'    => $validated['transaction_id'] ?? null,
            'payment_proof'     => $proofPath,
            'payment_status'    => 'pending',
            'enrollment_status' => 'registered',
        ]);

        // Send Automated Welcome & Payment Details Email
        try {
            Mail::to($registration->student_email)->send(new WorkshopRegistrationMail($registration, $plainPassword));
            $registration->update(['welcome_email_at' => now()]);
        } catch (\Throwable $e) {
            \Log::warning("Failed to dispatch registration email to {$registration->student_email}: " . $e->getMessage());
        }

        ActivityLogger::log('Enrollment', 'CREATE', "Student {$registration->student_name} registered for {$workshop->title} ({$registration->registration_code})");

        return response()->json([
            'success'           => true,
            'registration_code' => $registration->registration_code,
            'message'           => "Registration submitted successfully! An official email with bank & payment instructions has been sent to {$registration->student_email}.",
            'is_new_account'    => $isNewUser,
            'user'              => $isNewUser || auth()->check() ? [
                'email' => $registration->student_email,
            ] : null,
            'data'              => [
                'registration_code' => $registration->registration_code,
                'workshop_title'    => $workshop->title,
                'fee'               => $workshop->fee,
                'whatsapp'          => cms_setting('payment_whatsapp_number', '+92 300 1234567'),
                'account_created'   => $isNewUser,
            ]
        ]);
    }
}
