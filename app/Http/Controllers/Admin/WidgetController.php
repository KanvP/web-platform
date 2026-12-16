<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Widget;
use App\Support\HtmlSanitizer;
use App\Support\SiteData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WidgetController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/Widgets/Index', [
            'categories' => Category::treeOptions(),
            'widgets' => Widget::query()
                ->orderBy('location')
                ->orderBy('sort_order')
                ->orderBy('title')
                ->get()
                ->map(fn (Widget $widget) => [
                    'id' => $widget->id,
                    'title' => $widget->title,
                    'type' => $widget->type,
                    'content' => $widget->content,
                    'translations' => $widget->translations ?? [],
                    'location' => $widget->location,
                    'sort_order' => $widget->sort_order,
                    'is_active' => $widget->is_active,
                    'limit' => $widget->settings['limit'] ?? 6,
                    'category_id' => $widget->settings['category_id'] ?? null,
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Widget::query()->create($this->validated($request) + [
            'is_active' => $request->boolean('is_active', true),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ສ້າງວິດເຈັດສຳເລັດແລ້ວ.']);

        return back();
    }

    public function update(Request $request, Widget $widget): RedirectResponse
    {
        $widget->update($this->validated($request) + [
            'is_active' => $request->boolean('is_active', true),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ອັບເດດວິດເຈັດສຳເລັດແລ້ວ.']);

        return back();
    }

    public function destroy(Widget $widget): RedirectResponse
    {
        $widget->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ລຶບວິດເຈັດສຳເລັດແລ້ວ.']);

        return back();
    }

    public function reorder(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:widgets,id'],
        ]);

        SiteData::batchReorder('widgets', $data['ids']);

        SiteData::flushCache();

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ບັນທຶກລຳດັບວິດເຈັດສຳເລັດແລ້ວ.']);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:html,latest_posts,category_posts,categories,tags'],
            'content' => ['nullable', 'string', 'max:10000'],
            'translations' => ['nullable', 'array'],
            'translations.*.title' => ['nullable', 'string', 'max:255'],
            'translations.*.content' => ['nullable', 'string', 'max:10000'],
            'location' => ['required', 'in:sidebar,home_main,footer'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        $translations = collect(['en', 'zh', 'vi'])->mapWithKeys(function (string $lang) use ($data): array {
            $rawContent = data_get($data, "translations.{$lang}.content");

            return [
                $lang => [
                    'title' => trim((string) data_get($data, "translations.{$lang}.title", '')),
                    'content' => HtmlSanitizer::clean(is_string($rawContent) ? $rawContent : null),
                ],
            ];
        })->all();

        $settings = ['limit' => $data['limit'] ?? 6];
        if ($data['type'] === 'category_posts' && ! empty($data['category_id'])) {
            $settings['category_id'] = (int) $data['category_id'];
        }

        return [
            'title' => $data['title'],
            'type' => $data['type'],
            'content' => HtmlSanitizer::clean($data['content'] ?? null),
            'translations' => $translations,
            'location' => $data['location'],
            'sort_order' => $data['sort_order'] ?? 0,
            'settings' => $settings,
        ];
    }
}
