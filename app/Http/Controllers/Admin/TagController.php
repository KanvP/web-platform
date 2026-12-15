<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use App\Support\Slugger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TagController extends Controller
{
    public function index(Request $request): Response
    {
        $locale = (string) $request->query('locale', '');

        return Inertia::render('admin/Tags/Index', [
            'filters' => [
                'locale' => in_array($locale, ['lo', 'en', 'zh', 'vi'], true) ? $locale : '',
            ],
            'tags' => Tag::query()
                ->when(in_array($locale, ['lo', 'en', 'zh', 'vi'], true), fn ($query) => $query->where('locale', $locale))
                ->withCount('posts')
                ->ordered()
                ->get()
                ->map(fn (Tag $tag) => [
                    'id' => $tag->id,
                    'locale' => $tag->locale ?? 'lo',
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                    'description' => $tag->description,
                    'posts_count' => $tag->posts_count,
                    'created_at' => $tag->created_at?->format('d/m/Y'),
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'locale' => ['nullable', 'in:lo,en,zh,vi'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $tag = Tag::query()->create([
            'locale' => $data['locale'] ?? 'lo',
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'slug' => Slugger::make($data['name'], Tag::class),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'tag' => [
                    'id' => $tag->id,
                    'locale' => $tag->locale ?? 'lo',
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                ],
            ], 201);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ສ້າງແທັກສຳເລັດແລ້ວ.']);

        return back();
    }

    public function update(Request $request, Tag $tag): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'locale' => ['nullable', 'in:lo,en,zh,vi'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $payload = [
            'name' => $data['name'],
            'slug' => $tag->name === $data['name']
                ? $tag->slug
                : Slugger::make($data['name'], Tag::class, $tag->id),
        ];

        if (! empty($data['locale'])) {
            $payload['locale'] = $data['locale'];
        }

        if (array_key_exists('description', $data)) {
            $payload['description'] = $data['description'];
        }

        $tag->update($payload);

        if ($request->wantsJson()) {
            return response()->json([
                'tag' => [
                    'id' => $tag->id,
                    'locale' => $tag->locale ?? 'lo',
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                ],
            ]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ອັບເດດແທັກສຳເລັດແລ້ວ.']);

        return back();
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        $tag->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ລຶບແທັກສຳເລັດແລ້ວ.']);

        return back();
    }
}
