<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CurriculumTopic;
use App\Models\WorkshopCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Helpers\ActivityLogger;
use Inertia\Inertia;

class CurriculumTopicController extends Controller
{
    /**
     * Display curriculum topics catalog with AJAX DataTables.
     */
    public function index(Request $request)
    {
        if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
            $query = CurriculumTopic::with('category');

            if ($request->filled('category_id')) {
                $query->where('category_id', $request->input('category_id'));
            }

            if ($request->filled('is_active')) {
                $query->where('is_active', $request->input('is_active') == '1');
            }

            $search = $request->input('search.value');
            if (!empty($search)) {
                $like = config('database.default') === 'pgsql' ? 'ilike' : 'like';
                $query->where(function ($q) use ($search, $like) {
                    $q->where('title', $like, "%{$search}%")
                      ->orWhere('code', $like, "%{$search}%")
                      ->orWhere('topic_type', $like, "%{$search}%")
                      ->orWhereHas('category', fn($cq) => $cq->where('name', $like, "%{$search}%"));
                });
            }

            $totalRecords = CurriculumTopic::count();
            $filteredRecords = $query->count();

            $start = (int) $request->input('start', 0);
            $length = (int) $request->input('length', 10);
            $topics = $query->skip($start)->take($length)->orderBy('category_id')->orderBy('sort_order')->get();

            $data = [];
            foreach ($topics as $i => $topic) {
                $titleHtml = '
                    <div>
                        <span class="fw-bold text-dark fs-6">' . e($topic->title) . '</span>
                        <div class="d-flex align-items-center gap-2 mt-1" style="font-size: 11px;">
                            <span class="badge bg-label-secondary font-monospace">' . e($topic->code) . '</span>
                            <span class="text-muted"><i class="bx bx-time-five me-0.5"></i>' . e($topic->schedule_label) . '</span>
                        </div>
                    </div>';

                $catBadge = '
                    <span class="badge bg-label-primary px-2.5 py-1 text-uppercase" style="font-size: 11px;">' . e($topic->category->name ?? 'Stream') . '</span>
                    <small class="text-muted d-block mt-0.5" style="font-size: 11px;">' . e($topic->topic_type) . '</small>';

                $modulesCount = is_array($topic->modules) ? count($topic->modules) : 0;
                $syllabusHtml = '
                    <div>
                        <span class="badge bg-label-info">' . $modulesCount . ' Modules</span>
                        <small class="text-muted d-block mt-0.5" style="font-size: 11px;">' . e($topic->duration_label) . '</small>
                    </div>';

                $statusHtml = '
                    <div class="form-check form-switch d-inline-block">
                        <input class="form-check-input toggle-active-switch" type="checkbox" role="switch"
                            data-id="' . $topic->id . '" ' . ($topic->is_active ? 'checked' : '') . '>
                    </div>';

                $actions = '
                    <div class="d-flex justify-content-center align-items-center" style="gap: 8px;">
                        <a href="' . route('workshop.details') . '?id=' . urlencode($topic->code ?: $topic->slug) . '" target="_blank" class="btn btn-sm btn-icon btn-outline-info" title="Preview Syllabus on Website">
                            <i class="bx bx-link-external"></i>
                        </a>
                        <button type="button" class="btn btn-sm btn-icon btn-outline-primary edit-topic-btn"
                            data-id="' . $topic->id . '" title="Edit Topic Syllabus">
                            <i class="bx bx-edit"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-icon btn-outline-danger delete-topic-btn"
                            data-id="' . $topic->id . '" data-title="' . e($topic->title) . '" title="Delete Topic">
                            <i class="bx bx-trash"></i>
                        </button>
                    </div>';

                $data[] = [
                    'index'    => $start + $i + 1,
                    'title'    => $titleHtml,
                    'category' => $catBadge,
                    'syllabus' => $syllabusHtml,
                    'status'   => $statusHtml,
                    'actions'  => $actions,
                ];
            }

            return response()->json([
                'draw'            => (int) $request->input('draw'),
                'recordsTotal'    => $totalRecords,
                'recordsFiltered' => $filteredRecords,
                'data'            => $data,
            ]);
        }

        $categories = WorkshopCategory::where('is_active', true)->orderBy('sort_order')->get();
        $totalTopics = CurriculumTopic::count();
        $activeTopics = CurriculumTopic::where('is_active', true)->count();

        $topicsList = CurriculumTopic::with('category')
            ->orderBy('category_id')
            ->orderBy('sort_order')
            ->get()
            ->map(fn ($t) => [
                'id'             => $t->id,
                'category_id'    => $t->category_id,
                'category_name'  => $t->category?->name ?? 'Stream',
                'code'           => $t->code,
                'slug'           => $t->slug,
                'title'          => $t->title,
                'topic_type'     => $t->topic_type,
                'schedule_label' => $t->schedule_label,
                'duration_label' => $t->duration_label,
                'lead_summary'   => $t->lead_summary,
                'overview'       => $t->overview,
                'modules'        => is_array($t->modules) ? $t->modules : [],
                'outcomes'       => is_array($t->outcomes) ? $t->outcomes : [],
                'audience'       => $t->audience,
                'is_active'      => (bool) $t->is_active,
                'preview_url'    => route('workshop.details') . '?id=' . urlencode($t->code ?: $t->slug),
            ])->values();

        return Inertia::render('Admin/Curriculum/Index', [
            'topics'       => $topicsList,
            'categories'   => $categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'slug' => $c->slug])->values(),
            'totalTopics'  => $totalTopics,
            'activeTopics' => $activeTopics,
        ]);
    }

    public function show($id)
    {
        $topic = CurriculumTopic::with('category')->findOrFail($id);
        return response()->json($topic);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id'    => ['required', 'exists:workshop_categories,id'],
            'title'          => ['required', 'string', 'max:255'],
            'code'           => ['required', 'string', 'max:50', 'unique:curriculum_topics,code'],
            'topic_type'     => ['required', 'string', 'max:100'],
            'schedule_label' => ['nullable', 'string', 'max:150'],
            'duration_label' => ['nullable', 'string', 'max:150'],
            'seats_label'    => ['nullable', 'string', 'max:100'],
            'lead_summary'   => ['required', 'string'],
            'overview'       => ['nullable', 'string'],
            'modules'        => ['nullable', 'array'],
            'outcomes'       => ['nullable', 'array'],
            'audience'       => ['nullable', 'string'],
            'is_active'      => ['nullable', 'boolean'],
        ]);

        $validated['slug'] = Str::slug($validated['title']);
        $validated['is_active'] = $request->boolean('is_active', true);

        // Clean modules
        if (!empty($validated['modules'])) {
            $validated['modules'] = array_values(array_filter($validated['modules'], fn($m) => !empty($m['title'])));
        }

        // Clean outcomes
        if (!empty($validated['outcomes'])) {
            $validated['outcomes'] = array_values(array_filter($validated['outcomes'], fn($o) => !empty(trim($o))));
        }

        $topic = CurriculumTopic::create($validated);

        ActivityLogger::log('Curriculum', 'CREATE', "Created curriculum topic: {$topic->title} ({$topic->code})");

        return response()->json([
            'success' => true,
            'message' => "Topic '{$topic->title}' added to curriculum successfully.",
            'data'    => $topic,
        ]);
    }

    public function update(Request $request, $id)
    {
        $topic = CurriculumTopic::findOrFail($id);

        $validated = $request->validate([
            'category_id'    => ['required', 'exists:workshop_categories,id'],
            'title'          => ['required', 'string', 'max:255'],
            'code'           => ['required', 'string', 'max:50', 'unique:curriculum_topics,code,' . $topic->id],
            'topic_type'     => ['required', 'string', 'max:100'],
            'schedule_label' => ['nullable', 'string', 'max:150'],
            'duration_label' => ['nullable', 'string', 'max:150'],
            'seats_label'    => ['nullable', 'string', 'max:100'],
            'lead_summary'   => ['required', 'string'],
            'overview'       => ['nullable', 'string'],
            'modules'        => ['nullable', 'array'],
            'outcomes'       => ['nullable', 'array'],
            'audience'       => ['nullable', 'string'],
            'is_active'      => ['nullable', 'boolean'],
        ]);

        $validated['slug'] = Str::slug($validated['title']);
        $validated['is_active'] = $request->boolean('is_active', true);

        if (isset($validated['modules'])) {
            $validated['modules'] = array_values(array_filter($validated['modules'], fn($m) => !empty($m['title'])));
        }

        if (isset($validated['outcomes'])) {
            $validated['outcomes'] = array_values(array_filter($validated['outcomes'], fn($o) => !empty(trim($o))));
        }

        $topic->update($validated);

        ActivityLogger::log('Curriculum', 'UPDATE', "Updated curriculum topic: {$topic->title} ({$topic->code})");

        return response()->json([
            'success' => true,
            'message' => "Topic '{$topic->title}' updated successfully.",
            'data'    => $topic,
        ]);
    }

    public function toggleActive($id)
    {
        $topic = CurriculumTopic::findOrFail($id);
        $topic->is_active = !$topic->is_active;
        $topic->save();

        ActivityLogger::log('Curriculum', 'STATUS', "Toggled status for {$topic->title} to " . ($topic->is_active ? 'Active' : 'Inactive'));

        return response()->json([
            'success'   => true,
            'is_active' => $topic->is_active,
            'message'   => "Status updated to " . ($topic->is_active ? 'Active' : 'Inactive'),
        ]);
    }

    public function destroy($id)
    {
        $topic = CurriculumTopic::findOrFail($id);
        $title = $topic->title;
        $topic->delete();

        ActivityLogger::log('Curriculum', 'DELETE', "Deleted curriculum topic: {$title}");

        return response()->json([
            'success' => true,
            'message' => "Topic '{$title}' removed from curriculum.",
        ]);
    }
}
