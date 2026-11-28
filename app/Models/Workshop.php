<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Workshop extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'created_by',
        'instructor_name',
        'instructor_title',
        'instructor_avatar',
        'code',
        'title',
        'slug',
        'workshop_type',
        'lead_summary',
        'overview',
        'cover_image',
        'schedule_time',
        'duration',
        'fee',
        'total_seats',
        'seat_progress_percent',
        'venue_or_link',
        'zoom_link',
        'zoom_passcode',
        'modules',
        'outcomes',
        'takeaways',
        'audience',
        'is_featured',
        'is_active',
        'status',
    ];

    protected $casts = [
        'fee'         => 'decimal:2',
        'total_seats' => 'integer',
        'modules'     => 'array',
        'outcomes'    => 'array',
        'takeaways'   => 'array',
        'is_featured' => 'boolean',
        'is_active'   => 'boolean',
    ];

    protected $appends = [
        'enrolled_count',
        'available_seats',
        'is_sold_out',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(WorkshopCategory::class, 'category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(WorkshopRegistration::class, 'workshop_id')->latest();
    }

    public function verifiedRegistrations(): HasMany
    {
        return $this->hasMany(WorkshopRegistration::class, 'workshop_id')
            ->whereIn('payment_status', ['verified', 'confirmed']);
    }

    public function getEnrolledCountAttribute(): int
    {
        return $this->registrations()->where('payment_status', '!=', 'rejected')->count();
    }

    public function getAvailableSeatsAttribute(): int
    {
        return max(0, $this->total_seats - $this->enrolled_count);
    }

    public function getIsSoldOutAttribute(): bool
    {
        return $this->available_seats <= 0;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_featured', true);
    }
}
