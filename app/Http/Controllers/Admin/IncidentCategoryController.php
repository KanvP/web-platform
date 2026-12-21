<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IncidentCategory;
use App\Support\SiteData;
use App\Support\Slugger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class IncidentCategoryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $payload = $this->validated($request);

        IncidentCategory::query()->create([
            ...$payload,
            'slug' => Slugger::make($payload['name'], IncidentCategory::class, maxLength: 45),
            'sort_order' => ((int) IncidentCategory::query()->max('sort_order')) + 1,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ເພີ່ມປະເພດບັນຫາສຳເລັດແລ້ວ.']);

        return back();
    }

    public function update(Request $request, IncidentCategory $incidentCategory): RedirectResponse
    {
        $incidentCategory->update($this->validated($request));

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

        SiteData::batchReorder('incident_categories', $data['ordered_ids']);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ຈັດລຳດັບປະເພດບັນຫາສຳເລັດແລ້ວ.']);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'is_active' => ['nullable', 'boolean'],
            'translations' => ['nullable', 'array'],
            'translations.*.name' => ['nullable', 'string', 'max:255'],
        ]);

        return [
            'name' => trim($data['name']),
            'translations' => IncidentCategory::normalizeTranslations($data['translations'] ?? [], ['name']),
            'color' => ($data['color'] ?? null) ?: '#C8102E',
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
    }
}
