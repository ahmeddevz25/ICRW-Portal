<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class WorkshopRegistration extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'registration_code',
        'workshop_id',
        'student_name',
        'student_email',
        'student_phone',
        'student_education',
        'payment_method',
        'payment_amount',
        'transaction_id',
        'payment_proof',
        'payment_status',
        'enrollment_status',
        'welcome_email_at',
        'confirmation_email_at',
        'verified_by',
        'verified_at',
        'admin_notes',
    ];

    protected $casts = [
        'payment_amount'        => 'decimal:2',
        'welcome_email_at'      => 'datetime',
        'confirmation_email_at' => 'datetime',
        'verified_at'           => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->registration_code)) {
                $year = date('Y');
                $random = strtoupper(Str::random(4));
                $count = static::whereYear('created_at', $year)->count() + 1;
                $model->registration_code = sprintf("ICRW-%s-%04d-%s", $year, $count, $random);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class, 'workshop_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
