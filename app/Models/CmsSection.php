<?php

namespace App\Models;

use App\Services\CmsService;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmsSection extends Model
{
    use LogsActivity;

    protected $table = 'cms_sections';

    protected $fillable = [
        'page_id',
        'section_key',
        'section_type',
        'name',
        'badge_text',
        'title',
        'subtitle',
        'description',
        'image',
        'image_alt',
        'button_text',
        'button_link',
        'secondary_button_text',
        'secondary_button_link',
        'data',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'data'       => 'array',
        'sort_order' => 'integer',
        'is_active'  => 'boolean',
    ];

    /**
     * Catalog of supported section types for clear identification & smart forms.
     */
    public const TYPES = [
        'hero' => [
            'label' => 'Hero Banner',
            'icon'  => 'bx-star',
            'color' => 'primary',
            'desc'  => 'Main top banner with headline, highlight phrase, founder card & CTAs',
        ],
        'academic_streams' => [
            'label' => 'Academic Streams Grid',
            'icon'  => 'bx-grid-alt',
            'color' => 'info',
            'desc'  => 'Specialized writing stream circles with images, icons & titles',
        ],
        'about' => [
            'label' => 'About / Split Content',
            'icon'  => 'bx-info-circle',
            'color' => 'success',
            'desc'  => 'Image + editorial content with feature highlight cards',
        ],
        'workshop_spotlight' => [
            'label' => 'Workshop Spotlight',
            'icon'  => 'bx-video',
            'color' => 'warning',
            'desc'  => 'Tabbed single-session live workshop showcase with schedules & takeaways',
        ],
        'faculty_showcase' => [
            'label' => 'Faculty Showcase (Home)',
            'icon'  => 'bx-user-voice',
            'color' => 'primary',
            'desc'  => 'Leadership & faculty cards with quotes, highlights & profile links',
        ],
        'certification' => [
            'label' => 'Credential Verification',
            'icon'  => 'bx-certification',
            'color' => 'dark',
            'desc'  => 'Certificate verification block with specimen image & sample codes',
        ],
        'portal_elibrary' => [
            'label' => 'Student Portal & E-Library',
            'icon'  => 'bx-book-open',
            'color' => 'info',
            'desc'  => 'Virtual campus features & downloadable E-Library resource list',
        ],
        'disclaimer' => [
            'label' => 'Policy / CTA Strip',
            'icon'  => 'bx-shield-alt-2',
            'color' => 'secondary',
            'desc'  => 'Compact institutional banner or call-to-action strip',
        ],
        'faculty_hero' => [
            'label' => 'Inner Page Hero',
            'icon'  => 'bx-layout',
            'color' => 'primary',
            'desc'  => 'Page header banner with badge, title, subtitle & tagline',
        ],
        'faculty_profiles' => [
            'label' => 'Detailed Faculty Profiles',
            'icon'  => 'bx-id-card',
            'color' => 'success',
            'desc'  => 'Full biographies, affiliations & published works list',
        ],
        'visiting_faculty' => [
            'label' => 'Collaboration / CTA Box',
            'icon'  => 'bx-globe',
            'color' => 'warning',
            'desc'  => 'Centered callout box with primary and secondary buttons',
        ],
        'custom_content' => [
            'label' => 'Custom Content Block',
            'icon'  => 'bx-cube',
            'color' => 'secondary',
            'desc'  => 'Flexible dynamic block with image, rich text & repeatable items',
        ],
    ];

    protected static function booted(): void
    {
        static::saved(function (CmsSection $section) {
            if ($section->page) {
                CmsService::clearPageCache($section->page->slug);
            }
        });

        static::deleted(function (CmsSection $section) {
            if ($section->page) {
                CmsService::clearPageCache($section->page->slug);
            }
        });
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(CmsPage::class, 'page_id');
    }

    public function typeMeta(): array
    {
        return self::TYPES[$this->section_type] ?? self::TYPES['custom_content'];
    }

    public function dataGet(string $key, mixed $default = null): mixed
    {
        return data_get($this->data ?? [], $key, $default);
    }

    public function imageUrl(?string $fallback = null): ?string
    {
        return CmsService::resolveImage($this->image, $fallback);
    }
}
