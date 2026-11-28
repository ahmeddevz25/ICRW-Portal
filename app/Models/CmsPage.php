<?php

namespace App\Models;

use App\Services\CmsService;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CmsPage extends Model
{
    use LogsActivity;

    protected $table = 'cms_pages';

    protected $fillable = [
        'title',
        'slug',
        'template',
        'is_active',
        'is_system',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'canonical_url',
        'robots',
        'og_title',
        'og_description',
        'og_image',
        'schema_type',
        'custom_schema_json',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_system' => 'boolean',
    ];

    public const SCHEMA_TYPES = [
        'WebPage'                 => 'Standard WebPage',
        'EducationalOrganization' => 'Educational Organization (Home)',
        'ProfilePage'             => 'Faculty / Leadership Profile Page',
        'Course'                  => 'Course / Workshop Page',
        'AboutPage'               => 'About Page',
        'ContactPage'             => 'Contact Page',
    ];

    public const ROBOTS_OPTIONS = [
        'index, follow'     => 'Index & Follow (Recommended for SEO)',
        'noindex, follow'   => 'NoIndex, Follow',
        'index, nofollow'   => 'Index, NoFollow',
        'noindex, nofollow' => 'NoIndex, NoFollow (Hidden from Google)',
    ];

    protected static function booted(): void
    {
        static::saved(function (CmsPage $page) {
            CmsService::clearPageCache($page->slug);
        });

        static::deleted(function (CmsPage $page) {
            CmsService::clearPageCache($page->slug);
        });
    }

    public function sections(): HasMany
    {
        return $this->hasMany(CmsSection::class, 'page_id')->orderBy('sort_order')->orderBy('id');
    }

    public function activeSections(): HasMany
    {
        return $this->sections()->where('is_active', true);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Compute a quick SEO readiness score (0-100) for admin UI visibility.
     */
    public function seoScore(): int
    {
        $score = 0;

        if (!empty($this->meta_title)) {
            $len = mb_strlen($this->meta_title);
            $score += ($len >= 25 && $len <= 70) ? 30 : 20;
        }
        if (!empty($this->meta_description)) {
            $len = mb_strlen($this->meta_description);
            $score += ($len >= 70 && $len <= 170) ? 30 : 20;
        }
        if (!empty($this->og_image)) {
            $score += 20;
        }
        if (!empty($this->meta_keywords)) {
            $score += 10;
        }
        if (($this->robots ?? 'index, follow') === 'index, follow') {
            $score += 10;
        }

        return min(100, $score);
    }

    public function publicUrl(): string
    {
        if ($this->slug === 'home') {
            return route('home');
        }
        if ($this->slug === 'faculty') {
            return route('faculty');
        }
        if ($this->slug === 'workshop-details') {
            return route('workshop.details');
        }

        return url('/page/' . $this->slug);
    }
}
