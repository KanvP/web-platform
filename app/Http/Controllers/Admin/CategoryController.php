<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\SiteData;
use App\Support\Slugger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(): Response
    {
        $all = Category::query()
            ->with('parent')
            ->withCount('posts')
            ->ordered()
            ->get();

        $byParent = $all->groupBy(fn (Category $category) => $category->parent_id ?? 0);
        $visited = [];
        $rows = [];
        $parents = [];

        $walk = function (int $parentId, int $depth = 0) use (&$walk, &$visited, &$rows, &$parents, $byParent): void {
            foreach ($byParent->get($parentId, collect()) as $category) {
                if (isset($visited[$category->id])) {
                    continue;
                }
                $visited[$category->id] = true;

                $rows[] = [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'description' => $category->description,
                    'translations' => $category->translations ?? [],
                    'color' => $category->color,
                    'parent_id' => $category->parent_id,
                    'parent_name' => $category->parent?->name,
                    'sort_order' => $category->sort_order,
                    'is_active' => $category->is_active,
                    'posts_count' => $category->posts_count,
                    'depth' => $depth,
                ];

                $parents[] = [
                    'id' => (int) $category->id,
                    'name' => (string) $category->name,
                    'depth' => $depth,
                ];

                $walk((int) $category->id, $depth + 1);
            }
        };

        $walk(0);

        return Inertia::render('admin/Categories/Index', [
            'categories' => $rows,
            'parents' => $parents,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        Category::query()->create([
            ...$data,
            'slug' => Slugger::make($data['name'], Category::class),
            'is_active' => $request->boolean('is_active', true),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ສ້າງໝວດໝູ່ສຳເລັດແລ້ວ.']);

        return back();
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $this->validated($request, $category);

        $category->update([
            ...$data,
            'slug' => $category->name === $data['name']
                ? $category->slug
                : Slugger::make($data['name'], Category::class, $category->id),
            'is_active' => $request->boolean('is_active', true),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ອັບເດດໝວດໝູ່ສຳເລັດແລ້ວ.']);

        return back();
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ລຶບໝວດໝູ່ສຳເລັດແລ້ວ.']);

        return back();
    }

    public function reorder(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:categories,id'],
        ]);

        SiteData::batchReorder('categories', $data['ids']);

        SiteData::flushCache();

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ບັນທຶກລຳດັບໝວດໝູ່ສຳເລັດແລ້ວ.']);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'translations' => ['nullable', 'array'],
            'translations.*.name' => ['nullable', 'string', 'max:255'],
            'translations.*.description' => ['nullable', 'string', 'max:2000'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['translations'] = collect(['en', 'zh', 'vi'])->mapWithKeys(fn (string $lang) => [
            $lang => [
                'name' => trim((string) data_get($data, "translations.{$lang}.name", '')),
                'description' => trim((string) data_get($data, "translations.{$lang}.description", '')),
            ],
        ])->all();

        $data['parent_id'] = $data['parent_id'] ?? null;
        $data['sort_order'] = $data['sort_order'] ?? 0;

        if ($category && $data['parent_id']) {
            $invalidParents = $category->descendantIds();

            if (in_array((int) $data['parent_id'], $invalidParents, true)) {
                throw ValidationException::withMessages([
                    'parent_id' => 'ບໍ່ສາມາດເລືອກໝວດໝູ່ຕົນເອງ ຫຼື ໝວດໝູ່ລູກເປັນໝວດໝູ່ແມ່ໄດ້.',
                ]);
            }
        }

        return $data;
    }
}
