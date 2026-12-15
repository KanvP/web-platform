<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IncidentCategory;
use App\Support\Slugger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class IncidentCategoryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
            'translations' => ['nullable', 'array'],
            'translations.*.name' => ['nullable', 'string', 'max:255'],
        ]);

        $translations = collect(['en', 'zh', 'vi'])->mapWithKeys(fn (string $lang) => [
            $lang => [
                'name' => trim((string) data_get($data, "translations.{$lang}.name", '')),
            ],
        ])->all();

        $nextOrder = ((int) IncidentCategory::query()->max('sort_order')) + 1;

        IncidentCategory::query()->create([
            'slug' => Slugger::make($data['name'], IncidentCategory::class),
            'name' => trim($data['name']),
            'translations' => $translations,
            'color' => $data['color'] ?: '#C8102E',
            'sort_order' => $nextOrder,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ເພີ່ມປະເພດບັນຫາສຳເລັດແລ້ວ.']);

        return back();
    }

    public function update(Request $request, IncidentCategory $incidentCategory): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
            'translations' => ['nullable', 'array'],
            'translations.*.name' => ['nullable', 'string', 'max:255'],
        ]);

        $translations = collect(['en', 'zh', 'vi'])->mapWithKeys(fn (string $lang) => [
            $lang => [
                'name' => trim((string) data_get($data, "translations.{$lang}.name", '')),
            ],
        ])->all();

        $incidentCategory->update([
            'name' => trim($data['name']),
            'translations' => $translations,
            'color' => $data['color'] ?: '#C8102E',
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ອັບເດດປະເພດບັນຫາສຳເລັດແລ້ວ.']);

        return back();
    }

    public function destroy(IncidentCategory $incidentCategory): RedirectResponse
    {
        $incidentCategory->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ລຶບປະເພດບັນຫາສຳເລັດແລ້ວ.']);

        return back();
    }

    public function reorder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ordered_ids' => ['required', 'array', 'min:1'],
            'ordered_ids.*' => ['integer', 'exists:incident_categories,id'],
        ]);

        foreach ($data['ordered_ids'] as $index => $id) {
            IncidentCategory::query()
                ->whereKey($id)
                ->update(['sort_order' => $index + 1]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ຈັດລຳດັບປະເພດບັນຫາສຳເລັດແລ້ວ.']);

        return back();
    }
}
