<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsPage;
use App\Models\CmsSection;
use App\Models\Workshop;
use App\Models\WorkshopCategory;
use App\Services\CmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CmsSectionController extends Controller
{
    public function index(CmsPage $page)
    {
        $sections = $page->sections()->get()->map(fn (CmsSection $s) => [
            'id'           => $s->id,
            'name'         => $s->name,
            'section_key'  => $s->section_key,
            'section_type' => $s->section_type,
            'title'        => $s->title,
            'badge_text'   => $s->badge_text,
            'sort_order'   => $s->sort_order,
            'is_active'    => (bool) $s->is_active,
            'image_url'    => $s->imageUrl(),
            'edit_url'     => route('cms.sections.edit', [$page->id, $s->id]),
        ])->values();

        return Inertia::render('Admin/Cms/Sections/Index', [
            'page'         => [
                'id'         => $page->id,
                'title'      => $page->title,
                'slug'       => $page->slug,
                'public_url' => $page->publicUrl(),
            ],
            'sections'     => $sections,
            'sectionTypes' => CmsSection::TYPES,
        ]);
    }

    public function create(CmsPage $page)
    {
        $nextOrder = ((int) $page->sections()->max('sort_order')) + 1;
        $facultySec = CmsService::getFacultyProfilesSection();

        return Inertia::render('Admin/Cms/Sections/Form', [
            'page'                     => ['id' => $page->id, 'title' => $page->title, 'slug' => $page->slug],
            'section'                  => [
                'id'                    => null,
                'name'                  => '',
                'section_key'           => '',
                'section_type'          => 'custom_content',
                'badge_text'            => '',
                'title'                 => '',
                'subtitle'              => '',
                'description'           => '',
                'image'                 => null,
                'image_url'             => null,
                'image_alt'             => '',
                'button_text'           => '',
                'button_link'           => '',
                'secondary_button_text' => '',
                'secondary_button_link' => '',
                'data'                  => [],
                'sort_order'            => $nextOrder,
                'is_active'             => true,
            ],
            'sectionTypes'             => CmsSection::TYPES,
            'isEdit'                   => false,
            'masterFacultyProfiles'    => CmsService::getFacultyProfiles(),
            'facultyProfilesManageUrl' => ($facultySec && $facultySec->page)
                ? route('cms.sections.edit', [$facultySec->page->id, $facultySec->id])
                : null,
            'liveWorkshops'            => Workshop::with('category')->where('is_active', true)->orderBy('category_id')->orderBy('id')->get()->map(fn ($lw) => [
                'id'              => $lw->id,
                'title'           => $lw->title,
                'code'            => $lw->code,
                'category_name'   => $lw->category?->name ?? 'Stream',
                'instructor_name' => $lw->instructor_name ?: ($lw->creator?->name ?? 'Faculty'),
                'schedule_time'   => $lw->schedule_time,
                'fee'             => (float) $lw->fee,
                'enrolled_count'  => $lw->enrolled_count,
                'is_featured'     => (bool) $lw->is_featured,
            ])->values(),
            'academicStreams'          => WorkshopCategory::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug']),
        ]);
    }

    public function store(Request $request, CmsPage $page)
    {
        $keyInput = $request->filled('section_key')
            ? Str::slug($request->section_key, '_')
            : Str::slug($request->name, '_');

        $request->merge(['section_key' => $keyInput]);

        $validated = $request->validate([
            'name'                  => ['required', 'string', 'max:150'],
            'section_key'           => [
                'required', 'string', 'max:100',
                Rule::unique('cms_sections', 'section_key')->where('page_id', $page->id),
            ],
            'section_type'          => ['required', 'string', Rule::in(array_keys(CmsSection::TYPES))],
            'badge_text'            => ['nullable', 'string', 'max:150'],
            'title'                 => ['nullable', 'string', 'max:255'],
            'subtitle'              => ['nullable', 'string', 'max:1000'],
            'description'           => ['nullable', 'string'],
            'image_file'            => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:5120'],
            'image_alt'             => ['nullable', 'string', 'max:255'],
            'button_text'           => ['nullable', 'string', 'max:120'],
            'button_link'           => ['nullable', 'string', 'max:255'],
            'secondary_button_text' => ['nullable', 'string', 'max:120'],
            'secondary_button_link' => ['nullable', 'string', 'max:255'],
            'sort_order'            => ['nullable', 'integer', 'min:0'],
        ]);

        $imagePath = $request->input('existing_image');
        if ($request->hasFile('image_file')) {
            $imagePath = $this->uploadImage($request->file('image_file'), $page->slug . '_' . $validated['section_key']);
        }

        $dataPayload = $this->buildDynamicDataPayload($request, $validated['section_type'], [], $page->slug . '_' . $validated['section_key']);

        $section = $page->sections()->create([
            'name'                  => $validated['name'],
            'section_key'           => $validated['section_key'],
            'section_type'          => $validated['section_type'],
            'badge_text'            => $validated['badge_text'] ?? null,
            'title'                 => $validated['title'] ?? null,
            'subtitle'              => $validated['subtitle'] ?? null,
            'description'           => $validated['description'] ?? null,
            'image'                 => $imagePath,
            'image_alt'             => $validated['image_alt'] ?? $validated['title'] ?? $validated['name'],
            'button_text'           => $validated['button_text'] ?? null,
            'button_link'           => $validated['button_link'] ?? null,
            'secondary_button_text' => $validated['secondary_button_text'] ?? null,
            'secondary_button_link' => $validated['secondary_button_link'] ?? null,
            'data'                  => $dataPayload,
            'sort_order'            => (int) ($validated['sort_order'] ?? 0),
            'is_active'             => $request->boolean('is_active', true),
        ]);

        if ($validated['section_type'] === 'faculty_profiles') {
            CmsService::clearPageCache('home');
        }

        return redirect()
            ->route('cms.sections.index', $page->id)
            ->with('success', "Section '{$section->name}' [{$section->section_key}] created successfully.");
    }

    public function edit(CmsPage $page, CmsSection $section)
    {
        abort_unless($section->page_id === $page->id, 404);
        $facultySec = CmsService::getFacultyProfilesSection();

        return Inertia::render('Admin/Cms/Sections/Form', [
            'page'                     => ['id' => $page->id, 'title' => $page->title, 'slug' => $page->slug],
            'section'                  => array_merge($section->toArray(), [
                'image_url' => $section->imageUrl(),
                'is_active' => (bool) $section->is_active,
                'data'      => is_array($section->data) ? $section->data : [],
            ]),
            'sectionTypes'             => CmsSection::TYPES,
            'isEdit'                   => true,
            'masterFacultyProfiles'    => CmsService::getFacultyProfiles(),
            'facultyProfilesManageUrl' => ($facultySec && $facultySec->page)
                ? route('cms.sections.edit', [$facultySec->page->id, $facultySec->id])
                : null,
            'liveWorkshops'            => Workshop::with('category')->where('is_active', true)->orderBy('category_id')->orderBy('id')->get()->map(fn ($lw) => [
                'id'              => $lw->id,
                'title'           => $lw->title,
                'code'            => $lw->code,
                'category_name'   => $lw->category?->name ?? 'Stream',
                'instructor_name' => $lw->instructor_name ?: ($lw->creator?->name ?? 'Faculty'),
                'schedule_time'   => $lw->schedule_time,
                'fee'             => (float) $lw->fee,
                'enrolled_count'  => $lw->enrolled_count,
                'is_featured'     => (bool) $lw->is_featured,
            ])->values(),
            'academicStreams'          => WorkshopCategory::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug']),
        ]);
    }

    public function update(Request $request, CmsPage $page, CmsSection $section)
    {
        abort_unless($section->page_id === $page->id, 404);

        $keyInput = $request->filled('section_key')
            ? Str::slug($request->section_key, '_')
            : $section->section_key;

        $request->merge(['section_key' => $keyInput]);

        $validated = $request->validate([
            'name'                  => ['required', 'string', 'max:150'],
            'section_key'           => [
                'required', 'string', 'max:100',
                Rule::unique('cms_sections', 'section_key')->where('page_id', $page->id)->ignore($section->id),
            ],
            'section_type'          => ['required', 'string', Rule::in(array_keys(CmsSection::TYPES))],
            'badge_text'            => ['nullable', 'string', 'max:150'],
            'title'                 => ['nullable', 'string', 'max:255'],
            'subtitle'              => ['nullable', 'string', 'max:1000'],
            'description'           => ['nullable', 'string'],
            'image_file'            => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:5120'],
            'image_alt'             => ['nullable', 'string', 'max:255'],
            'button_text'           => ['nullable', 'string', 'max:120'],
            'button_link'           => ['nullable', 'string', 'max:255'],
            'secondary_button_text' => ['nullable', 'string', 'max:120'],
            'secondary_button_link' => ['nullable', 'string', 'max:255'],
            'sort_order'            => ['nullable', 'integer', 'min:0'],
        ]);

        $imagePath = $section->image;
        if ($request->boolean('remove_image')) {
            $imagePath = null;
        }
        if ($request->hasFile('image_file')) {
            $imagePath = $this->uploadImage($request->file('image_file'), $page->slug . '_' . $validated['section_key']);
        }

        $dataPayload = $this->buildDynamicDataPayload(
            $request,
            $validated['section_type'],
            $section->data ?? [],
            $page->slug . '_' . $validated['section_key']
        );

        $section->update([
            'name'                  => $validated['name'],
            'section_key'           => $validated['section_key'],
            'section_type'          => $validated['section_type'],
            'badge_text'            => $validated['badge_text'] ?? null,
            'title'                 => $validated['title'] ?? null,
            'subtitle'              => $validated['subtitle'] ?? null,
            'description'           => $validated['description'] ?? null,
            'image'                 => $imagePath,
            'image_alt'             => $validated['image_alt'] ?? $validated['title'] ?? $validated['name'],
            'button_text'           => $validated['button_text'] ?? null,
            'button_link'           => $validated['button_link'] ?? null,
            'secondary_button_text' => $validated['secondary_button_text'] ?? null,
            'secondary_button_link' => $validated['secondary_button_link'] ?? null,
            'data'                  => $dataPayload,
            'sort_order'            => (int) ($validated['sort_order'] ?? $section->sort_order),
            'is_active'             => $request->boolean('is_active', true),
        ]);

        // Keep Home page faculty showcase synced whenever master Faculty Profiles are updated
        if ($validated['section_type'] === 'faculty_profiles') {
            CmsService::clearPageCache('home');
        }

        return redirect()
            ->route('cms.sections.index', $page->id)
            ->with('success', "Section '{$section->name}' updated successfully.");
    }

    public function toggleStatus(CmsPage $page, CmsSection $section)
    {
        abort_unless($section->page_id === $page->id, 404);

        $section->update(['is_active' => !$section->is_active]);

        if ($section->section_type === 'faculty_profiles') {
            CmsService::clearPageCache('home');
        }

        return response()->json([
            'status'    => true,
            'is_active' => $section->is_active,
            'message'   => "Section '{$section->name}' is now " . ($section->is_active ? 'Visible' : 'Hidden') . '.',
        ]);
    }

    public function reorder(Request $request, CmsPage $page)
    {
        $request->validate([
            'order'   => ['required', 'array'],
            'order.*' => ['integer'],
        ]);

        foreach ($request->input('order') as $index => $sectionId) {
            CmsSection::where('page_id', $page->id)
                ->where('id', $sectionId)
                ->update(['sort_order' => $index + 1]);
        }

        \App\Services\CmsService::clearPageCache($page->slug);

        return response()->json(['status' => true, 'message' => 'Section order saved.']);
    }

    public function destroy(Request $request, CmsPage $page, CmsSection $section)
    {
        abort_unless($section->page_id === $page->id, 404);

        $name = $section->name;
        $wasFacultyProfiles = $section->section_type === 'faculty_profiles';
        $section->delete();

        if ($wasFacultyProfiles) {
            CmsService::clearPageCache('home');
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status'  => true,
                'message' => "Section '{$name}' deleted successfully.",
            ]);
        }

        return redirect()->route('cms.sections.index', $page->id)->with('success', "Section '{$name}' deleted.");
    }

    /**
     * Build clean structured JSONB payload based on section_type + uploaded repeater images.
     */
    private function buildDynamicDataPayload(Request $request, string $type, array $existingData, string $filePrefix): array
    {
        $inputData = $request->input('data', []);
        if (!is_array($inputData)) {
            $inputData = [];
        }

        // Handle repeater arrays & nested file uploads gracefully
        if ($type === 'academic_streams') {
            $items = [];
            foreach (($inputData['items'] ?? []) as $i => $item) {
                if (empty($item['title'])) {
                    continue;
                }
                $img = $item['existing_image'] ?? ($existingData['items'][$i]['image'] ?? null);
                if ($request->hasFile("data_files.items.{$i}.image")) {
                    $img = $this->uploadImage($request->file("data_files.items.{$i}.image"), $filePrefix . '_stream_' . $i);
                }
                $items[] = [
                    'key'        => $item['key'] ?: Str::slug($item['title']),
                    'title'      => $item['title'],
                    'image'      => $img,
                    'image_alt'  => $item['image_alt'] ?: $item['title'],
                    'icon'       => $item['icon'] ?: 'fa-solid fa-feather-pointed',
                    'icon_class' => $item['icon_class'] ?: 'stream-icon-creative',
                    'pill_class' => $item['pill_class'] ?: 'stream-pill-creative',
                ];
            }
            return ['items' => $items];
        }

        if ($type === 'about') {
            $features = [];
            foreach (($inputData['features'] ?? []) as $item) {
                if (empty($item['title'])) {
                    continue;
                }
                $features[] = [
                    'title'      => $item['title'],
                    'desc'       => $item['desc'] ?? '',
                    'icon'       => $item['icon'] ?: 'fa-solid fa-comments',
                    'icon_class' => $item['icon_class'] ?: 'icon-critique',
                ];
            }
            return ['features' => $features];
        }

        if ($type === 'hero') {
            $anchor = trim((string) ($inputData['founder_anchor'] ?? ''));
            if ($anchor !== '' && $anchor !== 'custom') {
                $profile = CmsService::getFacultyProfileByAnchor($anchor);
                if ($profile) {
                    $inputData['founder_anchor'] = $profile['anchor'];
                    $inputData['founder_name'] = $profile['name'];
                    $inputData['founder_role'] = $profile['role'] ?? ($inputData['founder_role'] ?? '');
                }
            }
            return $inputData;
        }

        if ($type === 'workshop_spotlight') {
            // Checkbox selection mode: sync featured workshops directly with Live Workshops table
            if (($inputData['selection_mode'] ?? null) === 'workshops') {
                $featuredIds = array_values(array_unique(array_map('intval', array_filter(
                    is_array($inputData['featured_workshop_ids'] ?? null)
                        ? $inputData['featured_workshop_ids']
                        : []
                ))));

                Workshop::where('is_active', true)->update(['is_featured' => false]);
                if (!empty($featuredIds)) {
                    Workshop::where('is_active', true)
                        ->whereIn('id', $featuredIds)
                        ->update(['is_featured' => true]);
                }

                CmsService::clearPageCache('home');

                return array_merge($existingData, [
                    'selection_mode'        => 'workshops',
                    'featured_workshop_ids' => $featuredIds,
                ]);
            }

            $workshops = [];
            foreach (($inputData['workshops'] ?? []) as $streamKey => $ws) {
                if (empty($ws['title'])) {
                    continue;
                }
                $img = $ws['existing_image'] ?? ($existingData['workshops'][$streamKey]['img'] ?? null);
                if ($request->hasFile("data_files.workshops.{$streamKey}.img")) {
                    $img = $this->uploadImage($request->file("data_files.workshops.{$streamKey}.img"), $filePrefix . '_ws_' . $streamKey);
                }
                $workshops[$streamKey] = [
                    'tab_label'   => $ws['tab_label'] ?? ucfirst($streamKey),
                    'badge'       => $ws['badge'] ?? '',
                    'badgeClass'  => $ws['badgeClass'] ?? ('stream-pill-' . $streamKey),
                    'trackTag'    => $ws['trackTag'] ?? '',
                    'title'       => $ws['title'],
                    'desc'        => $ws['desc'] ?? '',
                    'img'         => $img,
                    'schedule'    => $ws['schedule'] ?? '',
                    'duration'    => $ws['duration'] ?? '',
                    'seats'       => $ws['seats'] ?? '',
                    'seatPercent' => $ws['seatPercent'] ?? '70%',
                    'p1'          => $ws['p1'] ?? '',
                    'p2'          => $ws['p2'] ?? '',
                    'p3'          => $ws['p3'] ?? '',
                    'p4'          => $ws['p4'] ?? '',
                    'waMsg'       => $ws['waMsg'] ?? ("Hello ICRW, I would like to register for: " . $ws['title']),
                ];
            }
            return ['workshops' => $workshops];
        }

        if ($type === 'faculty_showcase') {
            // Directory checkbox selection mode: pull selected members straight from master Faculty Profiles
            if (($inputData['selection_mode'] ?? null) === 'directory') {
                $selectedAnchors = array_values(array_unique(array_filter(
                    is_array($inputData['selected_faculty_anchors'] ?? null)
                        ? $inputData['selected_faculty_anchors']
                        : []
                )));

                $profilesByAnchor = [];
                foreach (CmsService::getFacultyProfiles() as $p) {
                    $profilesByAnchor[$p['anchor']] = $p;
                }

                $legacyByAnchor = [];
                foreach (($existingData['members'] ?? []) as $lm) {
                    if (!empty($lm['name'])) {
                        $k = !empty($lm['anchor']) ? $lm['anchor'] : Str::slug($lm['name']);
                        $legacyByAnchor[$k] = $lm;
                    }
                }

                $members = [];
                foreach ($selectedAnchors as $anchor) {
                    if (isset($profilesByAnchor[$anchor])) {
                        $members[] = CmsService::buildShowcaseMemberFromProfile(
                            $profilesByAnchor[$anchor],
                            $legacyByAnchor[$anchor] ?? null
                        );
                    } elseif (isset($legacyByAnchor[$anchor])) {
                        $members[] = $legacyByAnchor[$anchor];
                    }
                }

                return [
                    'selected_faculty_anchors' => $selectedAnchors,
                    'members'                  => $members,
                ];
            }

            // Legacy/direct manual submission fallback
            $members = [];
            foreach (($inputData['members'] ?? []) as $i => $m) {
                if (empty($m['name'])) {
                    continue;
                }
                $img = $m['existing_image'] ?? ($existingData['members'][$i]['image'] ?? null);
                if ($request->hasFile("data_files.members.{$i}.image")) {
                    $img = $this->uploadImage($request->file("data_files.members.{$i}.image"), $filePrefix . '_fac_' . $i);
                }
                $highlightsRaw = $m['highlights_text'] ?? '';
                $highlights = array_values(array_filter(array_map('trim', explode(',', $highlightsRaw))));
                $members[] = [
                    'anchor'      => $m['anchor'] ?: Str::slug($m['name']),
                    'name'        => $m['name'],
                    'role'        => $m['role'] ?? '',
                    'affiliation' => $m['affiliation'] ?? '',
                    'image'       => $img,
                    'image_alt'   => $m['image_alt'] ?: $m['name'],
                    'quote'       => $m['quote'] ?? '',
                    'highlights'  => $highlights,
                ];
            }
            return ['members' => $members];
        }

        if ($type === 'faculty_profiles') {
            $profiles = [];
            foreach (($inputData['profiles'] ?? []) as $i => $p) {
                if (empty($p['name'])) {
                    continue;
                }
                $img = $p['existing_image'] ?? ($existingData['profiles'][$i]['image'] ?? null);
                if ($request->hasFile("data_files.profiles.{$i}.image")) {
                    $img = $this->uploadImage($request->file("data_files.profiles.{$i}.image"), $filePrefix . '_prof_' . $i);
                }
                $pubsRaw = $p['publications_text'] ?? '';
                $publications = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $pubsRaw))));
                $highlightsRaw = $p['highlights_text'] ?? '';
                $highlights = array_values(array_filter(array_map('trim', explode(',', $highlightsRaw))));
                $profiles[] = [
                    'anchor'           => $p['anchor'] ?: Str::slug($p['name']),
                    'name'             => $p['name'],
                    'role'             => $p['role'] ?? '',
                    'image'            => $img,
                    'image_alt'        => $p['image_alt'] ?: $p['name'],
                    'position_heading' => $p['position_heading'] ?? '',
                    'affiliations'     => $p['affiliations'] ?? '',
                    'bio'              => $p['bio'] ?? '',
                    'quote'            => $p['quote'] ?? '',
                    'highlights'       => $highlights,
                    'list_heading'     => $p['list_heading'] ?? 'Published Works & Credentials:',
                    'publications'     => $publications,
                ];
            }
            return ['profiles' => $profiles];
        }

        if ($type === 'certification') {
            $codesRaw = $inputData['sample_codes_text'] ?? '';
            $sampleCodes = array_values(array_filter(array_map('trim', explode(',', $codesRaw))));
            return [
                'input_label'   => $inputData['input_label'] ?? 'Enter Certificate Verification ID:',
                'placeholder'   => $inputData['placeholder'] ?? 'e.g. ICRW-2026-CW01',
                'image_caption' => $inputData['image_caption'] ?? '',
                'sample_codes'  => $sampleCodes,
            ];
        }

        if ($type === 'portal_elibrary') {
            $features = [];
            foreach (($inputData['portal_features'] ?? []) as $f) {
                if (empty($f['title'])) continue;
                $features[] = [
                    'title' => $f['title'],
                    'desc'  => $f['desc'] ?? '',
                    'icon'  => $f['icon'] ?: 'fa fa-check-circle text-success',
                ];
            }
            $elibItems = [];
            foreach (($inputData['elibrary_items'] ?? []) as $e) {
                if (empty($e['title'])) continue;
                $elibItems[] = [
                    'title' => $e['title'],
                    'type'  => $e['type'] ?? 'PDF Guide',
                    'size'  => $e['size'] ?? '1.0 MB',
                ];
            }
            return [
                'portal_features'      => $features,
                'elibrary_badge'       => $inputData['elibrary_badge'] ?? 'Open Scholarly Access',
                'elibrary_title'       => $inputData['elibrary_title'] ?? 'ICRW Digital E-Library',
                'elibrary_description' => $inputData['elibrary_description'] ?? '',
                'elibrary_button'      => $inputData['elibrary_button'] ?? 'Download Complete Resource Bundle',
                'elibrary_items'       => $elibItems,
            ];
        }

        if ($type === 'hero') {
            return [
                'highlight_phrase' => $inputData['highlight_phrase'] ?? '',
                'founder_name'     => $inputData['founder_name'] ?? '',
                'founder_role'     => $inputData['founder_role'] ?? '',
                'award_badge'      => $inputData['award_badge'] ?? '',
                'award_title'      => $inputData['award_title'] ?? '',
                'award_subtitle'   => $inputData['award_subtitle'] ?? '',
            ];
        }

        // Custom content or simple section
        if (!empty($inputData['custom_items']) && is_array($inputData['custom_items'])) {
            $customItems = [];
            foreach ($inputData['custom_items'] as $ci) {
                if (empty($ci['title']) && empty($ci['body'])) continue;
                $customItems[] = [
                    'title' => $ci['title'] ?? '',
                    'body'  => $ci['body'] ?? '',
                    'icon'  => $ci['icon'] ?? 'fa-solid fa-star',
                ];
            }
            return ['custom_items' => $customItems];
        }

        return $inputData;
    }

    private function uploadImage($file, string $prefix): string
    {
        $dir = public_path('uploads/cms');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $safeExt = strtolower($file->extension() ?: 'jpg');
        $filename = Str::slug($prefix, '_') . '_' . time() . '_' . Str::random(4) . '.' . $safeExt;
        $file->move($dir, $filename);

        return 'uploads/cms/' . $filename;
    }
}
