<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\Widget;
use App\Support\HtmlSanitizer;
use App\Support\SiteData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

class WidgetController extends Controller
{
    public function index(): Response
    {
        $mediaById = Media::query()
            ->where('mime_type', 'like', 'image/%')
            ->latest()
            ->take(120)
            ->get(['id', 'name', 'path', 'mime_type', 'alt_text']);

        $mediaMap = $mediaById->keyBy('id');

        return Inertia::render('admin/Widgets/Index', [
            'categories' => Category::treeOptions(),
            'posts' => Post::query()
                ->select(['id', 'locale', 'title', 'status'])
                ->latest()
                ->take(150)
                ->get()
                ->map(fn (Post $post) => [
                    'id' => $post->id,
                    'locale' => $post->locale ?? 'lo',
                    'title' => $post->title,
                    'status' => $post->status,
                ]),
            'media' => $mediaById->map(fn (Media $item) => [
                'id' => $item->id,
                'name' => $item->name,
                'url' => $item->url,
                'alt_text' => $item->alt_text,
            ])->values(),
            'widgets' => Widget::query()
                ->orderBy('location')
                ->orderBy('sort_order')
                ->orderBy('title')
                ->get()
                ->map(function (Widget $widget) use ($mediaMap) {
                    $mediaId = $widget->settings['media_id'] ?? null;
                    $imageUrl = $mediaId && isset($mediaMap[$mediaId])
                        ? $mediaMap[$mediaId]->url
                        : ($widget->settings['image_url'] ?? null);

                    return [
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
                        'post_id' => $widget->settings['post_id'] ?? null,
                        'media_id' => $mediaId,
                        'image_url' => $imageUrl,
                        'link_url' => $widget->settings['link_url'] ?? '',
                        'caption' => $widget->settings['caption'] ?? '',
                    ];
                }),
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
        $widget->update($this->validated($request, $widget) + [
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
    protected function validated(Request $request, ?Widget $widget = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:html,latest_posts,category_posts,post,image,categories,tags'],
            'content' => ['nullable', 'string', 'max:10000'],
            'translations' => ['nullable', 'array'],
            'translations.*.title' => ['nullable', 'string', 'max:255'],
            'translations.*.content' => ['nullable', 'string', 'max:10000'],
            'location' => ['required', 'in:sidebar,home_main,footer'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'post_id' => ['nullable', 'integer', 'exists:posts,id'],
            'media_id' => ['nullable', 'integer', 'exists:media,id'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'link_url' => ['nullable', 'string', 'max:500'],
            'caption' => ['nullable', 'string', 'max:500'],
        ]);

        $translations = Widget::normalizeTranslations($data['translations'] ?? [], ['title', 'content'], ['content']);

        $settings = ['limit' => $data['limit'] ?? 6];

        if ($data['type'] === 'category_posts' && ! empty($data['category_id'])) {
            $settings['category_id'] = (int) $data['category_id'];
        }

        if ($data['type'] === 'post' && ! empty($data['post_id'])) {
            $settings['post_id'] = (int) $data['post_id'];
        }

        if ($data['type'] === 'image') {
            $mediaId = ! empty($data['media_id'])
                ? (int) $data['media_id']
                : ($widget?->settings['media_id'] ?? null);

            $imageFile = $request->file('image_file');
            if ($imageFile instanceof UploadedFile) {
                $media = Media::storeUploaded(
                    $imageFile,
                    $request->user()?->id,
                    $data['title'],
                    'media/'.now()->format('Y/m'),
                    $data['title'],
                );

                $mediaId = $media->id;
            }

            if ($mediaId) {
                $settings['media_id'] = $mediaId;
            }

            $linkUrl = trim((string) ($data['link_url'] ?? ''));
            if ($linkUrl !== '') {
                $settings['link_url'] = $linkUrl;
            }

            $caption = trim((string) ($data['caption'] ?? ''));
            if ($caption !== '') {
                $settings['caption'] = $caption;
            }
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
