<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ActivityLogger;
use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Services\CmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class SiteSettingController extends Controller
{
    public function index()
    {
        $settings = SiteSetting::orderBy('id')->get()->groupBy('group')->map(
            fn ($group) => $group->map(fn ($s) => [
                'id'        => $s->id,
                'group'     => $s->group,
                'key'       => $s->key,
                'label'     => $s->label,
                'value'     => $s->value,
                'type'      => $s->type,
                'image_url' => $s->type === 'image' ? CmsService::resolveImage($s->value) : null,
            ])->values()
        );

        return Inertia::render('Admin/Cms/Settings/Index', [
            'groupedSettings' => $settings,
        ]);
    }

    public function update(Request $request)
    {
        $allSettings = SiteSetting::all()->keyBy('key');
        $updatedKeys = [];

        // Handle text/textarea/url/email settings
        foreach ($request->input('settings', []) as $key => $value) {
            if (!isset($allSettings[$key])) {
                continue;
            }
            $setting = $allSettings[$key];
            if ($setting->type === 'image') {
                continue;
            }
            if ((string) $setting->value !== (string) $value) {
                $setting->update(['value' => $value]);
                $updatedKeys[] = $key;
            }
        }

        // Handle image uploads
        foreach ($request->file('setting_files', []) as $key => $file) {
            if (!isset($allSettings[$key]) || !$file) {
                continue;
            }

            $request->validate([
                "setting_files.{$key}" => ['image', 'mimes:jpg,jpeg,png,webp,ico', 'max:4096'],
            ]);

            $dir = public_path('uploads/cms');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $safeExt = strtolower($file->extension() ?: 'png');
            $filename = 'setting_' . Str::slug($key, '_') . '_' . time() . '.' . $safeExt;
            $file->move($dir, $filename);

            $allSettings[$key]->update(['value' => 'uploads/cms/' . $filename]);
            $updatedKeys[] = $key;
        }

        CmsService::clearSettingsCache();

        if (!empty($updatedKeys)) {
            ActivityLogger::log(
                'SiteSetting',
                'UPDATE',
                'Updated global site settings: ' . implode(', ', $updatedKeys),
                null,
                ['updated_keys' => $updatedKeys]
            );
        }

        return redirect()
            ->route('cms.settings.index')
            ->with('success', 'Site Settings & Global SEO updated successfully.');
    }
}
