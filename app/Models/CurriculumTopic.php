<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CurriculumTopic extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'code',
        'title',
        'slug',
        'topic_type',
        'lead_summary',
        'overview',
        'schedule_label',
        'duration_label',
        'seats_label',
        'cover_image',
        'modules',
        'outcomes',
        'audience',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'modules'   => 'array',
        'outcomes'  => 'array',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(WorkshopCategory::class, 'category_id');
    }
}
