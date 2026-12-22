<?php

namespace App\Services;

use App\Models\CmsPage;
use App\Models\CmsSection;
use App\Models\SiteSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CmsService
{
    public const CACHE_TTL = 3600; // 1 hour

    /**
     * Load a CMS page with its active sections keyed by section_key (cached).
     *
     * @return array{page: ?CmsPage, sections: Collection, is_deactivated: bool}
     */
    public static function getPageWithSections(string $slug): array
    {
        if (!Schema::hasTable('cms_pages')) {
            return ['page' => null, 'sections' => collect(), 'is_deactivated' => false];
        }

        return Cache::remember("cms.page.{$slug}", self::CACHE_TTL, function () use ($slug) {
            $page = CmsPage::with(['activeSections'])
                ->where('slug', $slug)
                ->first();

            if (!$page) {
                return ['page' => null, 'sections' => collect(), 'is_deactivated' => false];
            }

            if (!$page->is_active) {
                return ['page' => $page, 'sections' => collect(), 'is_deactivated' => true];
            }

            return [
                'page'           => $page,
                'sections'       => $page->activeSections->keyBy('section_key'),
                'is_deactivated' => false,
            ];
        });
    }

    /**
     * Retrieve all global site settings as a cached key => value array.
     */
    public static function getAllSettings(): array
    {
        if (!Schema::hasTable('site_settings')) {
            return [];
        }

        return Cache::remember('cms.site_settings', self::CACHE_TTL, function () {
            return SiteSetting::query()->pluck('value', 'key')->toArray();
        });
    }

    /**
     * Retrieve a single site setting value with safe fallback.
     */
    public static function setting(string $key, mixed $default = null): mixed
    {
        $settings = self::getAllSettings();
        $val = $settings[$key] ?? null;

        return ($val !== null && $val !== '') ? $val : $default;
    }

    /**
     * Resolve an image path cleanly for both uploaded files (uploads/cms/...) and static assets (index/...).
     */
    public static function resolveImage(?string $path, ?string $fallback = null): ?string
    {
        $target = !empty($path) ? $path : $fallback;
        if (empty($target)) {
            return null;
        }

        if (str_starts_with($target, 'http://') || str_starts_with($target, 'https://')) {
            return $target;
        }

        return asset(ltrim($target, '/'));
    }

    /**
     * Build structured JSON-LD Schema.org payload for Google Rich Results.
     */
    public static function buildSchemaJson(?CmsPage $page = null): string
    {
        // If custom schema JSON is provided and valid, return it directly
        if ($page && !empty($page->custom_schema_json)) {
            $decoded = json_decode($page->custom_schema_json, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            }
        }

        $siteName = self::setting('site_name', 'Institute of Creative and Research Writing (ICRW)');
        $siteUrl = self::setting('website_url', url('/'));
        $logoUrl = self::resolveImage(self::setting('site_logo'), 'index/welcome/logo.png');
        $email = self::setting('contact_email', 'icrwofficial@gmail.com');
        $phone = self::setting('contact_phone', '+92 (300) 123-4279');

        $sameAs = array_values(array_filter([
            self::setting('social_facebook'),
            self::setting('social_instagram'),
            self::setting('social_linkedin'),
        ]));

        $orgSchema = [
            '@type'       => 'EducationalOrganization',
            '@id'         => rtrim($siteUrl, '/') . '/#organization',
            'name'        => $siteName,
            'url'         => $siteUrl,
            'logo'        => $logoUrl,
            'email'       => $email,
            'telephone'   => $phone,
            'description' => self::setting('seo_default_description', 'Institute of Creative and Research Writing (ICRW) — Premier international learning platform offering live interactive cohorts, 1-on-1 manuscript critiques, academic publishing mentorship, and verifiable credentials.'),
        ];

        if (!empty($sameAs)) {
            $orgSchema['sameAs'] = $sameAs;
        }

        $graph = [$orgSchema];

        $webSiteSchema = [
            '@type'     => 'WebSite',
            '@id'       => rtrim($siteUrl, '/') . '/#website',
            'url'       => $siteUrl,
            'name'      => $siteName,
            'publisher' => ['@id' => rtrim($siteUrl, '/') . '/#organization'],
        ];
        $graph[] = $webSiteSchema;

        if ($page) {
            $pageUrl = $page->canonical_url ?: url()->current();
            $pageSchema = [
                '@type'       => $page->schema_type ?: 'WebPage',
                '@id'         => $pageUrl . '#webpage',
                'url'         => $pageUrl,
                'name'        => $page->meta_title ?: $page->title,
                'description' => $page->meta_description ?: self::setting('seo_default_description'),
                'isPartOf'    => ['@id' => rtrim($siteUrl, '/') . '/#website'],
            ];

            if (!empty($page->og_image)) {
                $pageSchema['primaryImageOfPage'] = [
                    '@type' => 'ImageObject',
                    'url'   => self::resolveImage($page->og_image),
                ];
            }

            $graph[] = $pageSchema;

            // BreadcrumbList for inner pages
            if ($page->slug !== 'home') {
                $graph[] = [
                    '@type'           => 'BreadcrumbList',
                    'itemListElement' => [
                        [
                            '@type'    => 'ListItem',
                            'position' => 1,
                            'name'     => 'Home',
                            'item'     => route('home'),
                        ],
                        [
                            '@type'    => 'ListItem',
                            'position' => 2,
                            'name'     => $page->title,
                            'item'     => $pageUrl,
                        ],
                    ],
                ];
            }
        }

        return json_encode([
            '@context' => 'https://schema.org',
            '@graph'   => $graph,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    /**
     * Check if a CMS page is active (returns true if page record doesn't exist yet as safe fallback).
     */
    public static function isPageActive(string $slug): bool
    {
        if (!Schema::hasTable('cms_pages')) {
            return true;
        }

        $statuses = Cache::remember('cms.page_statuses', self::CACHE_TTL, function () {
            return CmsPage::query()->pluck('is_active', 'slug')->toArray();
        });

        if (!array_key_exists($slug, $statuses)) {
            return true;
        }

        return (bool) $statuses[$slug];
    }

    /**
     * Check if a specific section on a page is active (safe fallback true if page not seeded).
     */
    public static function isSectionActive(string $pageSlug, string $sectionKey): bool
    {
        if (!Schema::hasTable('cms_pages') || !Schema::hasTable('cms_sections')) {
            return true;
        }

        $cms = self::getPageWithSections($pageSlug);
        if (!$cms['page']) {
            return true;
        }
        if ($cms['is_deactivated']) {
            return false;
        }

        return $cms['sections']->has($sectionKey);
    }

    /**
     * Return active custom (non-system) CMS pages to show dynamically in navbar.
     */
    public static function getActiveCustomNavPages(): Collection
    {
        if (!Schema::hasTable('cms_pages')) {
            return collect();
        }

        return Cache::remember('cms.custom_nav_pages', self::CACHE_TTL, function () {
            return CmsPage::where('is_system', false)
                ->where('is_active', true)
                ->orderBy('id')
                ->get(['id', 'title', 'slug']);
        });
    }

    /**
     * Locate the master Detailed Faculty Profiles CMS section (single source of truth).
     */
    public static function getFacultyProfilesSection(): ?CmsSection
    {
        if (!Schema::hasTable('cms_sections')) {
            return null;
        }

        return CmsSection::with('page')
            ->where('section_type', 'faculty_profiles')
            ->orderBy('id')
            ->first();
    }

    /**
     * Fetch all master faculty profiles from the Faculty page directory.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getFacultyProfiles(): array
    {
        $section = self::getFacultyProfilesSection();
        if (!$section) {
            return [];
        }

        $raw = $section->data['profiles'] ?? [];
        if (!is_array($raw)) {
            return [];
        }

        $profiles = [];
        foreach ($raw as $p) {
            if (empty($p['name'])) {
                continue;
            }
            $p['anchor'] = !empty($p['anchor']) ? $p['anchor'] : Str::slug($p['name']);
            $profiles[] = $p;
        }

        return $profiles;
    }

    /**
     * Find a single master faculty profile by its anchor slug (or fuzzy match by name/alias).
     */
    public static function getFacultyProfileByAnchor(?string $anchor): ?array
    {
        if (empty($anchor)) {
            return null;
        }

        $needle = strtolower(trim($anchor));
        foreach (self::getFacultyProfiles() as $profile) {
            if (strtolower((string) ($profile['anchor'] ?? '')) === $needle) {
                return $profile;
            }
        }

        // Friendly fallback for legacy short aliases (e.g. 'syrrina', 'amber')
        foreach (self::getFacultyProfiles() as $profile) {
            $a = strtolower((string) ($profile['anchor'] ?? ''));
            $n = strtolower((string) ($profile['name'] ?? ''));
            if (str_contains($a, $needle) || str_contains($n, $needle)) {
                return $profile;
            }
        }

        return null;
    }

    /**
     * Resolve the Hero floating faculty card (name, role, modal anchor) dynamically
     * from the master Faculty Directory when linked by founder_anchor.
     *
     * @return array{anchor: string, name: string, role: string}
     */
    public static function resolveHeroFaculty(?CmsSection $heroSec = null): array
    {
        $anchor = $heroSec?->dataGet('founder_anchor');
        $fallbackName = $heroSec?->dataGet('founder_name', 'Dr. Syrrina Ahsan Ali Haque');
        $fallbackRole = $heroSec?->dataGet('founder_role', 'CEO & Founder • Postdoc Fellow (USA)');

        if (!empty($anchor) && $anchor !== 'custom') {
            $profile = self::getFacultyProfileByAnchor($anchor);
            if ($profile) {
                return [
                    'anchor' => $profile['anchor'],
                    'name'   => $profile['name'] ?: $fallbackName,
                    'role'   => $profile['role'] ?: $fallbackRole,
                ];
            }
        }

        // Auto-match by name if founder_anchor not explicitly set yet
        $matched = self::getFacultyProfileByAnchor($fallbackName);
        return [
            'anchor' => $matched['anchor'] ?? 'syrrina',
            'name'   => $fallbackName,
            'role'   => $fallbackRole,
        ];
    }

    /**
     * Map a master Faculty Profile into a Home Showcase card structure.
     */
    public static function buildShowcaseMemberFromProfile(array $profile, ?array $legacy = null): array
    {
        $anchor = !empty($profile['anchor']) ? $profile['anchor'] : Str::slug($profile['name'] ?? 'faculty');
        $name = $profile['name'] ?? ($legacy['name'] ?? '');

        $affiliation = !empty($profile['position_heading'])
            ? $profile['position_heading']
            : (!empty($profile['affiliations'])
                ? Str::limit(trim((string) $profile['affiliations']), 115)
                : ($legacy['affiliation'] ?? ''));

        // Prefer profile quote -> legacy quote -> concise opening sentence of biography
        $quote = trim((string) ($profile['quote'] ?? ''));
        if ($quote === '' && !empty($legacy['quote'])) {
            $quote = trim((string) $legacy['quote']);
        }
        if ($quote === '' && !empty($profile['bio'])) {
            $firstPara = trim((string) (preg_split('/\r\n\r\n|\n\n/', trim((string) $profile['bio']))[0] ?? ''));
            $quote = Str::limit($firstPara, 210);
        }

        // Prefer profile highlights -> legacy highlights -> concise snippets from publications
        $highlights = [];
        if (!empty($profile['highlights']) && is_array($profile['highlights'])) {
            $highlights = array_values(array_filter(array_map('trim', $profile['highlights'])));
        } elseif (!empty($legacy['highlights']) && is_array($legacy['highlights'])) {
            $highlights = array_values(array_filter(array_map('trim', $legacy['highlights'])));
        } elseif (!empty($profile['publications']) && is_array($profile['publications'])) {
            foreach (array_slice($profile['publications'], 0, 3) as $pub) {
                $short = trim((string) explode('—', (string) $pub)[0]);
                $highlights[] = Str::limit($short, 48);
            }
        }

        return [
            'anchor'      => $anchor,
            'name'        => $name,
            'role'        => $profile['role'] ?? ($legacy['role'] ?? ''),
            'affiliation' => $affiliation,
            'image'       => $profile['image'] ?? ($legacy['image'] ?? null),
            'image_alt'   => !empty($profile['image_alt']) ? $profile['image_alt'] : $name,
            'quote'       => $quote,
            'highlights'  => $highlights,
        ];
    }

    /**
     * Resolve Home page faculty showcase cards dynamically from master Faculty Profiles
     * based on the admin's checked selections.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function resolveHomeFacultyMembers(?CmsSection $facultySec = null): array
    {
        $profiles = self::getFacultyProfiles();
        $sectionData = ($facultySec && is_array($facultySec->data)) ? $facultySec->data : [];
        $legacyMembers = is_array($sectionData['members'] ?? null) ? $sectionData['members'] : [];

        // If no master profiles exist yet, fall back to any stored showcase members
        if (empty($profiles)) {
            return $legacyMembers;
        }

        $legacyByAnchor = [];
        foreach ($legacyMembers as $lm) {
            if (!empty($lm['name'])) {
                $k = !empty($lm['anchor']) ? $lm['anchor'] : Str::slug($lm['name']);
                $legacyByAnchor[$k] = $lm;
            }
        }

        $profilesByAnchor = [];
        foreach ($profiles as $p) {
            $profilesByAnchor[$p['anchor']] = $p;
        }

        // Explicit checkbox selection takes priority (even if intentionally empty)
        if (array_key_exists('selected_faculty_anchors', $sectionData)) {
            $selectedAnchors = is_array($sectionData['selected_faculty_anchors'])
                ? $sectionData['selected_faculty_anchors']
                : [];
        } elseif (!empty($legacyByAnchor)) {
            // Backwards compatibility: pre-select members already present in showcase
            $selectedAnchors = array_keys($legacyByAnchor);
        } else {
            // Default: all faculty profiles
            $selectedAnchors = array_keys($profilesByAnchor);
        }

        $resolved = [];
        foreach ($selectedAnchors as $anchor) {
            if (isset($profilesByAnchor[$anchor])) {
                $resolved[] = self::buildShowcaseMemberFromProfile(
                    $profilesByAnchor[$anchor],
                    $legacyByAnchor[$anchor] ?? null
                );
            } elseif (isset($legacyByAnchor[$anchor])) {
                $resolved[] = $legacyByAnchor[$anchor];
            }
        }

        return $resolved;
    }

    public static function clearPageCache(string $slug): void
    {
        Cache::forget("cms.page.{$slug}");
        Cache::forget('cms.page_statuses');
        Cache::forget('cms.custom_nav_pages');
    }

    public static function clearSettingsCache(): void
    {
        Cache::forget('cms.site_settings');
    }

    public static function clearAllCache(): void
    {
        self::clearSettingsCache();
        Cache::forget('cms.page_statuses');
        Cache::forget('cms.custom_nav_pages');
        if (Schema::hasTable('cms_pages')) {
            foreach (CmsPage::pluck('slug') as $slug) {
                self::clearPageCache($slug);
            }
        }
    }
}
