<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsPage;
use App\Services\CmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CmsPageController extends Controller
{
    public function index(Request $request)
    {
        if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
            $query = CmsPage::withCount('sections');

            if ($search = $request->input('search.value')) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'ilike', "%{$search}%")
                      ->orWhere('slug', 'ilike', "%{$search}%")
                      ->orWhere('meta_title', 'ilike', "%{$search}%");
                });
            }

            if ($request->filled('status')) {
                $query->where('is_active', $request->status === 'active');
            }

            $recordsTotal = CmsPage::count();
            $recordsFiltered = $query->count();

            $start = (int) $request->input('start', 0);
            $length = (int) $request->input('length', 15);
            if ($length <= 0) {
                $length = 15;
            }

            $pages = $query->orderByDesc('is_system')
                ->orderBy('id')
                ->skip($start)
                ->take($length)
                ->get();

            $user = Auth::user();
            $canEdit = $user && $user->hasPermission('cms.edit');
            $canDelete = $user && $user->hasPermission('cms.delete');

            $data = $pages->values()->map(function (CmsPage $page, int $idx) use ($start, $canEdit, $canDelete) {
                $seoScore = $page->seoScore();
                $seoBadgeClass = $seoScore >= 80 ? 'bg-success' : ($seoScore >= 50 ? 'bg-warning text-dark' : 'bg-danger');

                $sectionsUrl = route('cms.sections.index', $page->id);
                $publicUrl = $page->publicUrl();

                $statusHtml = $canEdit
                    ? '<div class="form-check form-switch d-inline-block"><input class="form-check-input toggle-page-status" type="checkbox" data-id="' . $page->id . '" ' . ($page->is_active ? 'checked' : '') . '></div>'
                    : ($page->is_active ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-danger">Inactive</span>');

                $actions = '<div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">';
                $actions .= '<a href="' . $sectionsUrl . '" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1 px-2 py-1" title="Manage Page Sections">'
                    . '<i class="bx bx-layer"></i> <span>Sections</span>'
                    . '<span class="badge bg-white text-primary ms-1">' . $page->sections_count . '</span></a>';

                $actions .= '<a href="' . $publicUrl . '" target="_blank" class="action-btn action-btn-view" title="Preview Live Page"><i class="bx bx-link-external"></i></a>';

                if ($canEdit) {
                    $actions .= '<button type="button" class="action-btn action-btn-edit edit-page-btn" data-id="' . $page->id . '" title="Edit Page & SEO"><i class="bx bx-edit-alt"></i></button>';
                }
                if ($canDelete && !$page->is_system) {
                    $actions .= '<button type="button" class="action-btn action-btn-delete delete-page-btn" data-id="' . $page->id . '" data-title="' . e($page->title) . '" title="Delete Page"><i class="bx bx-trash"></i></button>';
                }
                $actions .= '</div>';

                $systemTag = $page->is_system ? '<span class="badge bg-label-primary ms-1" style="font-size: 10px;">Core</span>' : '';

                return [
                    'sr_no'          => $start + $idx + 1,
                    'id'             => $page->id,
                    'title_html'     => '<div class="fw-bold text-dark">' . e($page->title) . $systemTag . '</div>'
                        . '<small class="text-muted font-monospace">/' . e($page->slug === 'home' ? '' : $page->slug) . '</small>',
                    'title'          => $page->title,
                    'slug'           => $page->slug,
                    'sections_count' => $page->sections_count,
                    'seo_html'       => '<div class="d-flex flex-column gap-1">'
                        . '<span class="badge ' . $seoBadgeClass . '" style="width: fit-content;">SEO ' . $seoScore . '%</span>'
                        . '<small class="text-muted text-truncate" style="max-width: 240px;" title="' . e($page->meta_title) . '">' . e($page->meta_title ?: 'No meta title set') . '</small>'
                        . '</div>',
                    'robots'         => '<span class="badge bg-light text-dark border">' . e($page->robots ?? 'index, follow') . '</span>',
                    'status'         => $statusHtml,
                    'updated_at'     => $page->updated_at ? $page->updated_at->format('d M Y, h:i A') : '—',
                    'actions'        => $actions,
                ];
            });

            return response()->json([
                'draw'            => (int) $request->input('draw', 1),
                'recordsTotal'    => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data'            => $data,
            ]);
        }

        $stats = [
            'total_pages'    => CmsPage::count(),
            'active_pages'   => CmsPage::where('is_active', true)->count(),
            'total_sections' => \App\Models\CmsSection::count(),
            'avg_seo'        => (int) round(CmsPage::all()->avg(fn($p) => $p->seoScore()) ?? 0),
        ];

        $pagesList = CmsPage::withCount('sections')
            ->orderByDesc('is_system')
            ->orderBy('id')
            ->get()
            ->map(fn (CmsPage $p) => [
                'id'                 => $p->id,
                'title'              => $p->title,
                'slug'               => $p->slug,
                'template'           => $p->template,
                'is_system'          => (bool) $p->is_system,
                'is_active'          => (bool) $p->is_active,
                'sections_count'     => $p->sections_count,
                'seo_score'          => $p->seoScore(),
                'meta_title'         => $p->meta_title,
                'meta_description'   => $p->meta_description,
                'meta_keywords'      => $p->meta_keywords,
                'canonical_url'      => $p->canonical_url,
                'robots'             => $p->robots ?? 'index, follow',
                'og_title'           => $p->og_title,
                'og_description'     => $p->og_description,
                'og_image'           => $p->og_image,
                'og_image_url'       => CmsService::resolveImage($p->og_image),
                'schema_type'        => $p->schema_type ?? 'WebPage',
                'custom_schema_json' => $p->custom_schema_json,
                'public_url'         => $p->publicUrl(),
                'sections_url'       => route('cms.sections.index', $p->id),
                'updated_at'         => $p->updated_at ? $p->updated_at->format('d M Y, h:i A') : '—',
            ])->values();

        return Inertia::render('Admin/Cms/Pages/Index', [
            'pages'         => $pagesList,
            'stats'         => $stats,
            'schemaTypes'   => CmsPage::SCHEMA_TYPES,
            'robotsOptions' => CmsPage::ROBOTS_OPTIONS,
        ]);
    }

    public function show(CmsPage $page)
    {
        return response()->json([
            'status' => true,
            'page'   => array_merge($page->toArray(), [
                'og_image_url' => CmsService::resolveImage($page->og_image),
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $slugInput = $request->filled('slug')
            ? Str::slug($request->slug)
            : Str::slug($request->title);

        $request->merge(['slug' => $slugInput]);

        $validated = $request->validate([
            'title'              => ['required', 'string', 'max:150'],
            'slug'               => ['required', 'string', 'max:150', 'unique:cms_pages,slug'],
            'template'           => ['nullable', 'string', 'max:50'],
            'meta_title'         => ['nullable', 'string', 'max:255'],
            'meta_description'   => ['nullable', 'string', 'max:500'],
            'meta_keywords'      => ['nullable', 'string', 'max:500'],
            'canonical_url'      => ['nullable', 'url', 'max:255'],
            'robots'             => ['nullable', 'string', 'max:60'],
            'og_title'           => ['nullable', 'string', 'max:255'],
            'og_description'     => ['nullable', 'string', 'max:500'],
            'og_image_file'      => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'schema_type'        => ['nullable', 'string', 'max:80'],
            'custom_schema_json' => ['nullable', 'string'],
        ]);

        if (!empty($validated['custom_schema_json'])) {
            json_decode($validated['custom_schema_json']);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return response()->json(['status' => false, 'message' => 'Custom Schema JSON is not valid JSON syntax.'], 422);
            }
        }

        $ogImagePath = $request->input('og_image');
        if ($request->hasFile('og_image_file')) {
            $ogImagePath = $this->uploadImage($request->file('og_image_file'), 'og_' . $validated['slug']);
        }

        $page = CmsPage::create([
            'title'              => $validated['title'],
            'slug'               => $validated['slug'],
            'template'           => $validated['template'] ?? 'default',
            'is_active'          => $request->boolean('is_active', true),
            'is_system'          => false,
            'meta_title'         => $validated['meta_title'] ?? $validated['title'],
            'meta_description'   => $validated['meta_description'] ?? null,
            'meta_keywords'      => $validated['meta_keywords'] ?? null,
            'canonical_url'      => $validated['canonical_url'] ?? null,
            'robots'             => $validated['robots'] ?? 'index, follow',
            'og_title'           => $validated['og_title'] ?? null,
            'og_description'     => $validated['og_description'] ?? null,
            'og_image'           => $ogImagePath,
            'schema_type'        => $validated['schema_type'] ?? 'WebPage',
            'custom_schema_json' => $validated['custom_schema_json'] ?? null,
            'created_by'         => Auth::id(),
            'updated_by'         => Auth::id(),
        ]);

        if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
            return response()->json([
                'status'  => true,
                'message' => "Page '{$page->title}' created successfully.",
                'page'    => $page,
                'stats'   => $this->computeStats(),
            ], 201);
        }

        return redirect()->route('cms.pages.index')->with('success', "Page '{$page->title}' created successfully.");
    }

    public function update(Request $request, CmsPage $page)
    {
        $slugInput = $page->is_system
            ? $page->slug
            : ($request->filled('slug') ? Str::slug($request->slug) : Str::slug($request->title));

        $request->merge(['slug' => $slugInput]);

        $validated = $request->validate([
            'title'              => ['required', 'string', 'max:150'],
            'slug'               => ['required', 'string', 'max:150', Rule::unique('cms_pages', 'slug')->ignore($page->id)],
            'template'           => ['nullable', 'string', 'max:50'],
            'meta_title'         => ['nullable', 'string', 'max:255'],
            'meta_description'   => ['nullable', 'string', 'max:500'],
            'meta_keywords'      => ['nullable', 'string', 'max:500'],
            'canonical_url'      => ['nullable', 'url', 'max:255'],
            'robots'             => ['nullable', 'string', 'max:60'],
            'og_title'           => ['nullable', 'string', 'max:255'],
            'og_description'     => ['nullable', 'string', 'max:500'],
            'og_image_file'      => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'schema_type'        => ['nullable', 'string', 'max:80'],
            'custom_schema_json' => ['nullable', 'string'],
        ]);

        if (!empty($validated['custom_schema_json'])) {
            json_decode($validated['custom_schema_json']);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return response()->json(['status' => false, 'message' => 'Custom Schema JSON is not valid JSON syntax.'], 422);
            }
        }

        $oldSlug = $page->slug;
        $ogImagePath = $page->og_image;
        if ($request->hasFile('og_image_file')) {
            $ogImagePath = $this->uploadImage($request->file('og_image_file'), 'og_' . $validated['slug']);
        }

        $page->update([
            'title'              => $validated['title'],
            'slug'               => $validated['slug'],
            'template'           => $validated['template'] ?? $page->template,
            'is_active'          => $request->boolean('is_active', true),
            'meta_title'         => $validated['meta_title'] ?? null,
            'meta_description'   => $validated['meta_description'] ?? null,
            'meta_keywords'      => $validated['meta_keywords'] ?? null,
            'canonical_url'      => $validated['canonical_url'] ?? null,
            'robots'             => $validated['robots'] ?? 'index, follow',
            'og_title'           => $validated['og_title'] ?? null,
            'og_description'     => $validated['og_description'] ?? null,
            'og_image'           => $ogImagePath,
            'schema_type'        => $validated['schema_type'] ?? 'WebPage',
            'custom_schema_json' => $validated['custom_schema_json'] ?? null,
            'updated_by'         => Auth::id(),
        ]);

        if ($oldSlug !== $page->slug) {
            CmsService::clearPageCache($oldSlug);
        }

        if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
            return response()->json([
                'status'  => true,
                'message' => "Page '{$page->title}' updated successfully.",
                'page'    => $page,
                'stats'   => $this->computeStats(),
            ]);
        }

        return redirect()->route('cms.pages.index')->with('success', "Page '{$page->title}' updated successfully.");
    }

    public function toggleStatus(CmsPage $page)
    {
        $page->update([
            'is_active'  => !$page->is_active,
            'updated_by' => Auth::id(),
        ]);

        return response()->json([
            'status'    => true,
            'is_active' => $page->is_active,
            'message'   => "Page '{$page->title}' is now " . ($page->is_active ? 'Active' : 'Inactive') . '.',
            'stats'     => $this->computeStats(),
        ]);
    }

    public function destroy(Request $request, CmsPage $page)
    {
        if ($page->is_system) {
            $msg = 'Core system pages cannot be deleted.';
            return $request->ajax() || $request->wantsJson()
                ? response()->json(['status' => false, 'message' => $msg], 422)
                : redirect()->back()->with('error', $msg);
        }

        $title = $page->title;
        $page->delete();

        if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
            return response()->json([
                'status'  => true,
                'message' => "Page '{$title}' and all its sections deleted.",
                'stats'   => $this->computeStats(),
            ]);
        }

        return redirect()->route('cms.pages.index')->with('success', "Page '{$title}' deleted.");
    }

    private function computeStats(): array
    {
        return [
            'total_pages'    => CmsPage::count(),
            'active_pages'   => CmsPage::where('is_active', true)->count(),
            'total_sections' => \App\Models\CmsSection::count(),
            'avg_seo'        => (int) round(CmsPage::all()->avg(fn($p) => $p->seoScore()) ?? 0),
        ];
    }

    private function uploadImage($file, string $prefix): string
    {
        $dir = public_path('uploads/cms');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $safeExt = strtolower($file->extension() ?: 'jpg');
        $filename = $prefix . '_' . time() . '_' . Str::random(5) . '.' . $safeExt;
        $file->move($dir, $filename);

        return 'uploads/cms/' . $filename;
    }
}
