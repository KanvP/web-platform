<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Post;
use App\Support\SafeUrl;
use App\Support\SiteData;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MenuController extends Controller
{
    public function index(): Response
    {
        $categoryOptions = Category::treeOptions();
        $categoryNames = collect($categoryOptions)->pluck('name', 'id');
        $posts = Post::query()->latest()->take(200)->get(['id', 'title'])->keyBy('id');

        $allMenus = Menu::query()
            ->with('parent')
            ->orderBy('location')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        $menus = $allMenus->map(fn (Menu $menu) => [
            'id' => $menu->id,
            'title' => $menu->title,
            'translations' => $menu->translations ?? [],
            'type' => $menu->type,
            'url' => $menu->url,
            'target_id' => $menu->target_id,
            'target_label' => match ($menu->type) {
                'category' => $categoryNames->get($menu->target_id),
                'post' => $posts->get($menu->target_id)?->title,
                default => $menu->url,
            },
            'parent_id' => $menu->parent_id,
            'parent_title' => $menu->parent?->title,
            'location' => $menu->location,
            'sort_order' => $menu->sort_order,
            'is_active' => $menu->is_active,
        ]);

        return Inertia::render('admin/Menus/Index', [
            'menus' => $menus,
            'categories' => $categoryOptions,
            'posts' => $posts->values()->all(),
            'menuParents' => $allMenus->map(fn (Menu $menu) => [
                'id' => $menu->id,
                'title' => $menu->title,
                'location' => $menu->location,
            ])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        Menu::query()->create([
            ...$data,
            'is_active' => $request->boolean('is_active', true),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ສ້າງເມນູສຳເລັດແລ້ວ.']);

        return back();
    }

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $data = $this->validated($request, $menu);

        $menu->update([
            ...$data,
            'is_active' => $request->boolean('is_active', true),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ອັບເດດເມນູສຳເລັດແລ້ວ.']);

        return back();
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        $menu->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ລຶບເມນູສຳເລັດແລ້ວ.']);

        return back();
    }

    public function reorder(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:menus,id'],
        ]);

        SiteData::batchReorder('menus', $data['ids']);

        SiteData::flushCache();

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ບັນທຶກລຳດັບເມນູສຳເລັດແລ້ວ.']);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, ?Menu $menu = null): array
    {
        $location = (string) $request->input('location', '');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'translations' => ['nullable', 'array'],
            'translations.*.title' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'in:custom,category,post'],
            'url' => [
                'nullable',
                'string',
                'max:255',
                'required_if:type,custom',
                function (string $attribute, mixed $value, Closure $fail) use ($request): void {
                    if ($request->input('type') !== 'custom') {
                        return;
                    }

                    if (! is_string($value) || ! SafeUrl::isSafeLink($value)) {
                        $fail('URL ຕ້ອງເລີ່ມດ້ວຍ /, #, http://, https://, mailto: ຫຼື tel:.');
                    }
                },
            ],
            'target_id' => ['nullable', 'integer', 'required_if:type,category,post'],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('menus', 'id')->where('location', $location),
            ],
            'location' => ['required', 'in:header,footer'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['translations'] = collect(['en', 'zh', 'vi'])->mapWithKeys(fn (string $lang) => [
            $lang => [
                'title' => trim((string) data_get($data, "translations.{$lang}.title", '')),
            ],
        ])->all();

        $data['url'] = $data['type'] === 'custom' ? trim((string) $data['url']) : null;
        $data['target_id'] = $data['type'] === 'custom' ? null : ($data['target_id'] ?? null);
        $data['parent_id'] = $data['parent_id'] ?? null;
        $data['sort_order'] = $data['sort_order'] ?? 0;

        if ($data['type'] === 'category' && ! Category::query()->whereKey($data['target_id'])->exists()) {
            throw ValidationException::withMessages(['target_id' => 'ກະລຸນາເລືອກໝວດໝູ່ທີ່ຖືກຕ້ອງ.']);
        }

        if ($data['type'] === 'post' && ! Post::query()->whereKey($data['target_id'])->exists()) {
            throw ValidationException::withMessages(['target_id' => 'ກະລຸນາເລືອກບົດຄວາມທີ່ຖືກຕ້ອງ.']);
        }

        if ($menu && $data['parent_id']) {
            if (in_array((int) $data['parent_id'], $menu->descendantIds(), true)) {
                throw ValidationException::withMessages([
                    'parent_id' => 'ບໍ່ສາມາດເລືອກເມນູຕົນເອງ ຫຼື ເມນູລູກເປັນເມນູແມ່ໄດ້.',
                ]);
            }
        }

        return $data;
    }
}
