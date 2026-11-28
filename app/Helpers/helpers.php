<?php

use Illuminate\Support\Facades\Request;

if (!function_exists('admin_route')) {
    /**
     * Generate an administrative route URL with automatic support for subfolders (/demo/admin or /admin).
     */
    function admin_route(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        $prefix = Request::is('demo*') ? 'demo.admin.' : 'admin.';
        return route($prefix . $name, $parameters, $absolute);
    }
}

if (!function_exists('is_admin_active')) {
    /**
     * Determine if an admin route is active for sidebar highlighting.
     */
    function is_admin_active(string|array $patterns): bool
    {
        $patterns = (array) $patterns;
        foreach ($patterns as $pattern) {
            if (Request::routeIs('admin.' . $pattern) || Request::routeIs('demo.admin.' . $pattern)) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('cms_setting')) {
    /**
     * Retrieve a cached global site setting with fallback.
     */
    function cms_setting(string $key, mixed $default = null): mixed
    {
        return \App\Services\CmsService::setting($key, $default);
    }
}

if (!function_exists('cms_image')) {
    /**
     * Resolve an uploaded or static CMS image URL safely.
     */
    function cms_image(?string $path, ?string $fallback = null): ?string
    {
        return \App\Services\CmsService::resolveImage($path, $fallback);
    }
}

if (!function_exists('cms_section')) {
    /**
     * Safely retrieve a section from a keyed collection of sections.
     */
    function cms_section($sections, string $key): ?\App\Models\CmsSection
    {
        if (!$sections) {
            return null;
        }
        return $sections->get($key);
    }
}

if (!function_exists('cms_page_active')) {
    /**
     * Check if a CMS page slug is currently active.
     */
    function cms_page_active(string $slug): bool
    {
        return \App\Services\CmsService::isPageActive($slug);
    }
}

if (!function_exists('cms_section_active')) {
    /**
     * Check if a CMS section on a page is currently active.
     */
    function cms_section_active(string $pageSlug, string $sectionKey): bool
    {
        return \App\Services\CmsService::isSectionActive($pageSlug, $sectionKey);
    }
}

if (!function_exists('cms_custom_nav_pages')) {
    /**
     * Get active custom (non-system) CMS pages for dynamic navigation.
     */
    function cms_custom_nav_pages(): \Illuminate\Support\Collection
    {
        return \App\Services\CmsService::getActiveCustomNavPages();
    }
}
