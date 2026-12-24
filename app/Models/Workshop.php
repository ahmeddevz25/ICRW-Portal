<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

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
        'scheduled_at',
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
        'fee'          => 'decimal:2',
        'total_seats'  => 'integer',
        'modules'      => 'array',
        'outcomes'     => 'array',
        'takeaways'    => 'array',
        'is_featured'  => 'boolean',
        'is_active'    => 'boolean',
        'scheduled_at' => 'datetime',
    ];

    protected $appends = [
        'enrolled_count',
        'available_seats',
        'is_sold_out',
        'is_expired',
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
        return false;
    }

    /**
     * Determine whether this workshop's scheduled date/time has passed or it is closed.
     */
    public function getIsExpiredAttribute(): bool
    {
        if (in_array($this->status, ['completed', 'cancelled'], true)) {
            return true;
        }

        if (!$this->scheduled_at) {
            return false;
        }

        $tz = config('app.timezone', 'Asia/Karachi');
        $scheduledLocal = Carbon::parse($this->getRawOriginal('scheduled_at'), $tz);

        return Carbon::now($tz)->greaterThanOrEqualTo($scheduledLocal);
    }

    /**
     * Check safely whether the workshops.scheduled_at column exists (cached per request).
     */
    public static function hasScheduledAtColumn(): bool
    {
        static $hasColumn = null;
        if ($hasColumn === null) {
            $hasColumn = Schema::hasTable('workshops') && Schema::hasColumn('workshops', 'scheduled_at');
        }
        return $hasColumn;
    }

    /**
     * Automatically disable & unfeature any workshops whose scheduled date & time have passed.
     * Runs safely without needing a background cron job.
     */
    public static function syncExpiredWorkshops(): int
    {
        if (!static::hasScheduledAtColumn()) {
            return 0;
        }

        $tz = config('app.timezone', 'Asia/Karachi');
        $nowLocal = Carbon::now($tz)->format('Y-m-d H:i:s');

        return static::whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', $nowLocal)
            ->where(function (Builder $q) {
                $q->where('is_active', true)
                  ->orWhere('is_featured', true)
                  ->orWhereIn('status', ['upcoming', 'ongoing']);
            })
            ->update([
                'is_active'   => false,
                'is_featured' => false,
                'status'      => 'completed',
            ]);
    }

    public function scopeNotExpired(Builder $query): Builder
    {
        $query->whereNotIn('status', ['completed', 'cancelled']);

        if (static::hasScheduledAtColumn()) {
            $tz = config('app.timezone', 'Asia/Karachi');
            $nowLocal = Carbon::now($tz)->format('Y-m-d H:i:s');
            $query->where(function (Builder $q) use ($nowLocal) {
                $q->whereNull('scheduled_at')
                  ->orWhere('scheduled_at', '>', $nowLocal);
            });
        }

        return $query;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->notExpired();
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_featured', true)->notExpired();
    }
}
