<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WorkshopRegistration;
use App\Models\Workshop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\WorkshopPaymentVerifiedMail;
use App\Helpers\ActivityLogger;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkshopRegistrationController extends Controller
{
    public function index(Request $request)
    {
        if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
            $query = WorkshopRegistration::with(['workshop.category', 'workshop.creator', 'verifier']);

            // Filter by Workshop
            if ($request->filled('workshop_id')) {
                $query->where('workshop_id', $request->input('workshop_id'));
            }

            // Filter by Payment Status
            if ($request->filled('payment_status')) {
                $query->where('payment_status', $request->input('payment_status'));
            }

            // Search
            $search = $request->input('search.value');
            if (!empty($search)) {
                $like = config('database.default') === 'pgsql' ? 'ilike' : 'like';
                $query->where(function ($q) use ($search, $like) {
                    $q->where('student_name', $like, "%{$search}%")
                      ->orWhere('student_email', $like, "%{$search}%")
                      ->orWhere('student_phone', $like, "%{$search}%")
                      ->orWhere('registration_code', $like, "%{$search}%")
                      ->orWhere('transaction_id', $like, "%{$search}%")
                      ->orWhereHas('workshop', fn($wq) => $wq->where('title', $like, "%{$search}%"));
                });
            }

            $totalRecords = WorkshopRegistration::count();
            $filteredRecords = $query->count();

            $start = (int) $request->input('start', 0);
            $length = (int) $request->input('length', 10);
            $registrations = $query->skip($start)->take($length)->latest('id')->get();

            $data = [];
            foreach ($registrations as $i => $reg) {
                // Code & Date
                $codeHtml = '
                    <div>
                        <span class="badge bg-label-dark font-monospace fw-bold">' . e($reg->registration_code) . '</span>
                        <small class="text-muted d-block mt-1" style="font-size: 11px;">
                            <i class="bx bx-calendar me-0.5"></i>' . $reg->created_at->timezone(config('app.timezone', 'Asia/Karachi'))->format('d M Y, h:i A') . '
                        </small>
                    </div>';

                // Student Info
                $studentHtml = '
                    <div>
                        <span class="fw-bold text-dark fs-6">' . e($reg->student_name) . '</span>
                        <div class="small text-muted mt-0.5" style="font-size: 11px;">
                            <a href="mailto:' . e($reg->student_email) . '" class="text-muted text-decoration-none">
                                <i class="bx bx-envelope me-0.5 text-primary"></i>' . e($reg->student_email) . '
                            </a>
                        </div>
                        <div class="small text-muted" style="font-size: 11px;">
                            <a href="https://wa.me/' . preg_replace('/[^0-9]/', '', $reg->student_phone) . '" target="_blank" class="text-muted text-decoration-none">
                                <i class="bx bxl-whatsapp me-0.5 text-success"></i>' . e($reg->student_phone) . '
                            </a>
                            ' . ($reg->student_education ? ' • ' . e($reg->student_education) : '') . '
                        </div>
                    </div>';

                // Workshop & Author
                $ws = $reg->workshop;
                $workshopHtml = '
                    <div>
                        <span class="fw-semibold text-dark">' . e($ws->title ?? 'Deleted Masterclass') . '</span>
                        <div class="small text-muted mt-0.5" style="font-size: 11px;">
                            <span class="badge bg-label-primary px-1.5 py-0.5 text-uppercase" style="font-size: 9px;">' . e($ws->category->name ?? 'General') . '</span>
                            <span class="ms-1">Author: <strong>' . e($ws->creator->name ?? 'Admin') . '</strong></span>
                        </div>
                    </div>';

                // Payment Info
                $methodLabel = match($reg->payment_method) {
                    'easypaisa'     => 'Easypaisa',
                    'jazzcash'      => 'JazzCash',
                    'bank_transfer' => 'Bank Transfer',
                    default         => ucfirst($reg->payment_method),
                };
                $paymentHtml = '
                    <div>
                        <span class="fw-bold text-dark">PKR ' . number_format($reg->payment_amount, 0) . '</span>
                        <div class="small text-muted mt-0.5" style="font-size: 11px;">
                            <span class="badge bg-label-info">' . $methodLabel . '</span>
                        </div>
                        ' . ($reg->transaction_id ? '<div class="font-monospace text-muted mt-0.5" style="font-size: 10px;">TID: ' . e($reg->transaction_id) . '</div>' : '') . '
                    </div>';

                // Status Badge
                $statusBadge = match($reg->payment_status) {
                    'verified' => '<span class="badge bg-label-success px-2.5 py-1.5"><i class="bx bx-check-circle me-1"></i>Verified</span>',
                    'rejected' => '<span class="badge bg-label-danger px-2.5 py-1.5"><i class="bx bx-x-circle me-1"></i>Rejected</span>',
                    default    => '<span class="badge bg-label-warning px-2.5 py-1.5"><i class="bx bx-time-five me-1"></i>Pending</span>',
                };

                // Actions
                $receiptBtn = '';
                if ($reg->payment_proof) {
                    $receiptUrl = asset($reg->payment_proof);
                    $receiptBtn = '
                        <a href="' . $receiptUrl . '" target="_blank" class="btn btn-sm btn-icon btn-outline-info" title="View Payment Proof Receipt">
                            <i class="bx bx-image"></i>
                        </a>';
                }

                $verifyBtn = '';
                if ($reg->payment_status === 'pending') {
                    $verifyBtn = '
                        <button type="button" class="btn btn-sm btn-icon btn-outline-success verify-payment-btn"
                            data-id="' . $reg->id . '" data-name="' . e($reg->student_name) . '" title="Verify Payment & Confirm Seat">
                            <i class="bx bx-check"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-icon btn-outline-danger reject-payment-btn"
                            data-id="' . $reg->id . '" data-name="' . e($reg->student_name) . '" title="Reject Payment">
                            <i class="bx bx-x"></i>
                        </button>';
                }

                $actions = '
                    <div class="d-flex justify-content-center gap-1.5">
                        ' . $receiptBtn . '
                        ' . $verifyBtn . '
                        <button type="button" class="btn btn-sm btn-icon btn-outline-secondary view-details-btn"
                            data-id="' . $reg->id . '" title="View Full Details">
                            <i class="bx bx-show"></i>
                        </button>
                    </div>';

                $data[] = [
                    'index'        => $start + $i + 1,
                    'code'         => $codeHtml,
                    'student'      => $studentHtml,
                    'workshop'     => $workshopHtml,
                    'payment'      => $paymentHtml,
                    'status'       => $statusBadge,
                    'actions'      => $actions,
                ];
            }

            return response()->json([
                'draw'            => (int) $request->input('draw'),
                'recordsTotal'    => $totalRecords,
                'recordsFiltered' => $filteredRecords,
                'data'            => $data,
            ]);
        }

        $workshops = Workshop::where('is_active', true)->orderBy('title')->get();

        $kpis = [
            'total'      => WorkshopRegistration::count(),
            'pending'    => WorkshopRegistration::where('payment_status', 'pending')->count(),
            'verified'   => WorkshopRegistration::where('payment_status', 'verified')->count(),
            'revenue'    => WorkshopRegistration::where('payment_status', 'verified')->sum('payment_amount'),
        ];

        $tz = config('app.timezone', 'Asia/Karachi');
        $registrationsList = WorkshopRegistration::with(['workshop.category', 'workshop.creator', 'verifier'])
            ->latest('id')
            ->get()
            ->map(fn ($r) => [
                'id'                => $r->id,
                'registration_code' => $r->registration_code,
                'workshop_id'       => $r->workshop_id,
                'workshop_title'    => $r->workshop?->title ?? 'Deleted Masterclass',
                'workshop_stream'   => $r->workshop?->category?->name ?? 'General',
                'workshop_author'   => $r->workshop?->instructor_name ?: ($r->workshop?->creator?->name ?? 'Faculty'),
                'workshop_schedule' => $r->workshop?->schedule_time ?? '',
                'workshop_venue'    => $r->workshop?->venue_or_link ?? 'Live on Zoom',
                'student_name'      => $r->student_name,
                'student_email'     => $r->student_email,
                'student_phone'     => $r->student_phone,
                'student_education' => $r->student_education,
                'payment_method'    => $r->payment_method,
                'payment_amount'    => (float) $r->payment_amount,
                'transaction_id'    => $r->transaction_id,
                'payment_proof'     => $r->payment_proof ? asset($r->payment_proof) : null,
                'payment_status'    => $r->payment_status,
                'enrollment_status' => $r->enrollment_status,
                'admin_notes'       => $r->admin_notes,
                'verifier_name'     => $r->verifier?->name,
                'verified_at'       => $r->verified_at ? $r->verified_at->copy()->timezone($tz)->format('d M Y, h:i A') : null,
                'created_at'        => $r->created_at ? $r->created_at->copy()->timezone($tz)->format('d M Y, h:i A') : '—',
            ])->values();

        return Inertia::render('Admin/Registrations/Index', [
            'registrations' => $registrationsList,
            'workshops'     => $workshops->map(fn ($w) => ['id' => $w->id, 'title' => $w->title])->values(),
            'kpis'          => $kpis,
        ]);
    }

    /**
     * Lightweight live-polling endpoint for real-time admin sidebar badges & Toastr alerts.
     */
    public function livePoll(Request $request)
    {
        $lastId = (int) $request->input('last_id', 0);

        $latestId = (int) (WorkshopRegistration::max('id') ?? 0);
        $totalCount = WorkshopRegistration::count();
        $pendingCount = WorkshopRegistration::where('payment_status', 'pending')->count();
        $verifiedCount = WorkshopRegistration::where('payment_status', 'verified')->count();
        $totalRevenue = (float) WorkshopRegistration::where('payment_status', 'verified')->sum('payment_amount');

        $newRegistrations = [];
        if ($lastId > 0 && $latestId > $lastId) {
            $tz = config('app.timezone', 'Asia/Karachi');
            $newRegistrations = WorkshopRegistration::with('workshop:id,title,code')
                ->where('id', '>', $lastId)
                ->orderBy('id', 'asc')
                ->limit(10)
                ->get()
                ->map(function ($reg) use ($tz) {
                    return [
                        'id'                => $reg->id,
                        'registration_code' => $reg->registration_code,
                        'student_name'      => $reg->student_name,
                        'student_email'     => $reg->student_email,
                        'workshop_title'    => $reg->workshop->title ?? 'Masterclass',
                        'payment_amount'    => number_format((float) $reg->payment_amount, 0),
                        'payment_status'    => $reg->payment_status,
                        'created_at'        => $reg->created_at ? $reg->created_at->timezone($tz)->format('d M Y, h:i A') : '',
                    ];
                })
                ->values()
                ->toArray();
        }

        return response()->json([
            'latest_id'         => $latestId,
            'pending_count'     => $pendingCount,
            'new_registrations' => $newRegistrations,
            'kpis'              => [
                'total'             => $totalCount,
                'pending'           => $pendingCount,
                'verified'          => $verifiedCount,
                'revenue'           => $totalRevenue,
                'revenue_formatted' => 'PKR ' . number_format($totalRevenue, 0),
            ],
        ]);
    }

    public function show($id)
    {
        $reg = WorkshopRegistration::with(['workshop.category', 'workshop.creator', 'verifier'])->findOrFail($id);
        return response()->json($reg);
    }

    public function verifyPayment(Request $request, $id)
    {
        $reg = WorkshopRegistration::with(['workshop.category', 'workshop.creator'])->findOrFail($id);

        $reg->update([
            'payment_status'        => 'verified',
            'enrollment_status'     => 'confirmed',
            'verified_by'           => auth()->id(),
            'verified_at'           => now(),
            'confirmation_email_at' => now(),
            'admin_notes'           => $request->input('admin_notes', $reg->admin_notes),
        ]);

        // Send confirmation email
        try {
            Mail::to($reg->student_email)->send(new WorkshopPaymentVerifiedMail($reg));
        } catch (\Throwable $e) {
            \Log::warning("Failed to send payment verification email to {$reg->student_email}: " . $e->getMessage());
        }

        ActivityLogger::log('Registrations', 'UPDATE', "Verified payment for student {$reg->student_name} ({$reg->registration_code}) - PKR {$reg->payment_amount}");

        return response()->json([
            'success' => true,
            'message' => "Payment for {$reg->student_name} has been verified and seat confirmation email dispatched.",
        ]);
    }

    public function rejectPayment(Request $request, $id)
    {
        $reg = WorkshopRegistration::findOrFail($id);

        $reg->update([
            'payment_status'    => 'rejected',
            'enrollment_status' => 'cancelled',
            'admin_notes'       => $request->input('reason', 'Payment verification failed.'),
        ]);

        ActivityLogger::log('Registrations', 'UPDATE', "Rejected payment for student {$reg->student_name} ({$reg->registration_code})");

        return response()->json([
            'success' => true,
            'message' => "Payment for {$reg->student_name} has been rejected.",
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $workshopId = $request->input('workshop_id');
        $query = WorkshopRegistration::with('workshop');

        if (!empty($workshopId)) {
            $query->where('workshop_id', $workshopId);
        }

        $records = $query->latest('id')->get();

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="ICRW_Workshop_Registrations_' . date('Y-m-d_H-i') . '.csv"',
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        return response()->stream(function () use ($records) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM

            fputcsv($out, [
                'Registration Code',
                'Student Name',
                'Email',
                'WhatsApp / Phone',
                'Education',
                'Workshop Title',
                'Workshop Code',
                'Payment Method',
                'Amount (PKR)',
                'Transaction ID',
                'Payment Status',
                'Enrollment Status',
                'Registered At',
                'Verified At',
            ]);

            foreach ($records as $r) {
                fputcsv($out, [
                    $r->registration_code,
                    $r->student_name,
                    $r->student_email,
                    $r->student_phone,
                    $r->student_education,
                    $r->workshop->title ?? 'N/A',
                    $r->workshop->code ?? 'N/A',
                    $r->payment_method,
                    $r->payment_amount,
                    $r->transaction_id,
                    $r->payment_status,
                    $r->enrollment_status,
                    $r->created_at ? $r->created_at->timezone(config('app.timezone', 'Asia/Karachi'))->format('Y-m-d H:i') : '',
                    $r->verified_at ? $r->verified_at->timezone(config('app.timezone', 'Asia/Karachi'))->format('Y-m-d H:i') : '',
                ]);
            }

            fclose($out);
        }, 200, $headers);
    }
}
