<?php

namespace App\Http\Controllers;

use App\Models\CmsPage;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $urls = [];

        if (Schema::hasTable('cms_pages')) {
            $pages = CmsPage::where('is_active', true)
                ->orderByDesc('is_system')
                ->orderBy('id')
                ->get();

            foreach ($pages as $page) {
                if (str_contains(strtolower($page->robots ?? ''), 'noindex')) {
                    continue;
                }

                $priority = $page->slug === 'home' ? '1.0' : '0.8';
                $changefreq = $page->slug === 'home' ? 'weekly' : 'monthly';

                $urls[] = [
                    'loc'        => $page->canonical_url ?: $page->publicUrl(),
                    'lastmod'    => ($page->updated_at ?? now())->toAtomString(),
                    'changefreq' => $changefreq,
                    'priority'   => $priority,
                ];
            }
        } else {
            $urls[] = [
                'loc'        => route('home'),
                'lastmod'    => now()->toAtomString(),
                'changefreq' => 'weekly',
                'priority'   => '1.0',
            ];
        }

        $xml = view('seo.sitemap', ['urls' => $urls])->render();

        return response($xml, 200)->header('Content-Type', 'application/xml; charset=utf-8');
    }
}
