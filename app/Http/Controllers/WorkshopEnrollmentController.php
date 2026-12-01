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
        $workshop = Workshop::with('category')
            ->where('is_active', true)
            ->where(function ($query) use ($id) {
                if (is_numeric($id)) {
                    $query->where('id', (int) $id)->orWhere('code', (string) $id);
                } else {
                    $query->where('code', $id)->orWhere('slug', $id);
                }
            })
            ->firstOrFail();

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
            'student_phone'  => ['required', 'string', 'max:30'],
            'student_city'   => ['nullable', 'string', 'max:255'],
            'payment_method' => ['nullable', 'string', 'in:bank_transfer,easypaisa,jazzcash,cash,manual,pending'],
            'transaction_id' => ['nullable', 'string', 'max:100'],
            'payment_proof'  => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:5120'], // 5MB max
        ]);

        $workshop = Workshop::with('category')->where('is_active', true)->findOrFail($validated['workshop_id']);

        if ($workshop->is_sold_out) {
            return response()->json([
                'success' => false,
                'message' => "We apologize, but all seats for '{$workshop->title}' are currently booked. Please contact admissions for upcoming cohort dates.",
            ], 422);
        }

        // Guard: Prevent duplicate registration for already registered student
        $existingRegistration = WorkshopRegistration::where('workshop_id', $workshop->id)
            ->where(function ($query) use ($validated) {
                if (auth()->check()) {
                    $query->where('user_id', auth()->id());
                }
                $query->orWhere('student_email', strtolower($validated['student_email']));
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

        // Handle Payment Proof File Upload
        $proofPath = null;
        if ($request->hasFile('payment_proof')) {
            $file = $request->file('payment_proof');
            $filename = 'proof_' . time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('uploads/receipts');
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }
            $file->move($destinationPath, $filename);
            $proofPath = 'uploads/receipts/' . $filename;
        }

        // Resolve or Link/Create Student User Account
        $studentEmail = strtolower(trim($validated['student_email']));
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

            // Fill missing phone/city if provided
            if (empty($user->phone) && !empty($validated['student_phone'])) {
                $user->phone = trim($validated['student_phone']);
            }
            if (empty($user->city) && !empty($validated['student_city'])) {
                $user->city = trim($validated['student_city']);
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

                $userData = [
                    'name'          => trim($validated['student_name']),
                    'email'         => $studentEmail,
                    'phone'         => trim($validated['student_phone']),
                    'city'          => !empty($validated['student_city']) ? trim($validated['student_city']) : null,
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
            } else {
                // Existing user: ensure student role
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

                if (empty($user->phone) && !empty($validated['student_phone'])) {
                    $user->phone = trim($validated['student_phone']);
                }
                if (empty($user->city) && !empty($validated['student_city'])) {
                    $user->city = trim($validated['student_city']);
                }
                $user->save();
            }

            $studentUserId = $user->id;
        }

        // Create Registration Record
        $registration = WorkshopRegistration::create([
            'user_id'           => $studentUserId,
            'workshop_id'       => $workshop->id,
            'student_name'      => $validated['student_name'],
            'student_email'     => $validated['student_email'],
            'student_phone'     => $validated['student_phone'],
            'student_city'      => $validated['student_city'] ?? null,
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
            'user'              => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
            ],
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
