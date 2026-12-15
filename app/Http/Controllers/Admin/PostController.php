<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\PostAttachment;
use App\Models\PostImage;
use App\Models\Tag;
use App\Support\HtmlSanitizer;
use App\Support\Slugger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class PostController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
            'category_id' => (string) $request->query('category_id', ''),
            'locale' => (string) $request->query('locale', ''),
        ];

        $posts = Post::query()
            ->select(['id', 'locale', 'category_id', 'user_id', 'cover_media_id', 'title', 'slug', 'status', 'is_featured', 'views', 'published_at', 'created_at'])
            ->with(['category', 'author', 'cover'])
            ->when($filters['q'] !== '', fn ($query) => $query->where('title', 'like', '%'.$filters['q'].'%'))
            ->when(in_array($filters['status'], ['draft', 'published'], true), fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['category_id'] !== '', fn ($query) => $query->where('category_id', (int) $filters['category_id']))
            ->when(in_array($filters['locale'], ['lo', 'en', 'zh', 'vi'], true), fn ($query) => $query->where('locale', $filters['locale']))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Post $post) => [
                'id' => $post->id,
                'locale' => $post->locale ?? 'lo',
                'title' => $post->title,
                'slug' => $post->slug,
                'status' => $post->status,
                'is_featured' => $post->is_featured,
                'views' => $post->views,
                'published_at' => $post->published_at?->format('d/m/Y H:i'),
                'created_at' => $post->created_at?->format('d/m/Y'),
                'category' => $post->category ? [
                    'id' => $post->category->id,
                    'name' => $post->category->name,
                    'color' => $post->category->color,
                ] : null,
                'author' => $post->author?->name,
                'image_url' => $post->cover?->url,
            ]);

        $postStats = Post::query()
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published, SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft, COALESCE(SUM(views), 0) as views")
            ->first();

        return Inertia::render('admin/Posts/Index', [
            'posts' => $posts,
            'filters' => $filters,
            'categories' => Category::treeOptions(),
            'stats' => [
                'total' => (int) ($postStats->total ?? 0),
                'published' => (int) ($postStats->published ?? 0),
                'draft' => (int) ($postStats->draft ?? 0),
                'views' => (int) ($postStats->views ?? 0),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/Posts/Create', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $tags = $data['tags'] ?? [];
        unset($data['tags']);

        $post = Post::query()->create([
            ...$data,
            'slug' => Slugger::make($data['title'], Post::class),
            'user_id' => $request->user()?->id,
            'cover_media_id' => $this->resolveCover($request),
        ]);

        $postLocale = $post->locale ?? 'lo';
        $validTagIds = Tag::query()
            ->whereIn('id', $tags)
            ->where('locale', $postLocale)
            ->pluck('id')
            ->all();

        $post->tags()->sync($validTagIds);
        $this->syncAttachments($request, $post);
        $this->syncImages($request, $post);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ສ້າງບົດຄວາມສຳເລັດແລ້ວ.']);

        return to_route('admin.posts.index');
    }

    public function edit(Post $post): Response
    {
        $post->load(['attachments.media', 'images.media']);

        return Inertia::render('admin/Posts/Edit', [
            ...$this->formData(),
            'post' => [
                ...$post->only([
                    'id', 'locale', 'title', 'slug', 'body', 'status',
                    'is_featured', 'category_id', 'cover_media_id',
                ]),
                'published_at' => $post->published_at?->format('Y-m-d\TH:i'),
                'tags' => $post->tags()->pluck('tags.id')->all(),
                'image_url' => $post->cover?->url,
                'attachments' => $post->attachments->map(fn (PostAttachment $file) => [
                    'id' => $file->id,
                    'media_id' => $file->media_id,
                    'name' => $file->name,
                    'file_name' => $file->file_name,
                    'mime_type' => $file->mime_type,
                    'size' => $file->size,
                    'url' => $file->url,
                ])->all(),
                'images' => $post->images->map(fn (PostImage $image) => [
                    'id' => $image->id,
                    'media_id' => $image->media_id,
                    'url' => $image->url,
                    'caption' => $image->caption,
                    'sort_order' => $image->sort_order,
                ])->all(),
            ],
        ]);
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        $data = $this->validated($request, $post);

        $tags = $data['tags'] ?? [];
        unset($data['tags']);

        $post->update([
            ...$data,
            'slug' => $post->title === $data['title']
                ? $post->slug
                : Slugger::make($data['title'], Post::class, $post->id),
            'cover_media_id' => $this->resolveCover($request, $post),
        ]);

        $postLocale = $post->locale ?? 'lo';
        $validTagIds = Tag::query()
            ->whereIn('id', $tags)
            ->where('locale', $postLocale)
            ->pluck('id')
            ->all();

        $post->tags()->sync($validTagIds);
        $this->syncAttachments($request, $post);
        $this->syncImages($request, $post);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ອັບເດດບົດຄວາມສຳເລັດແລ້ວ.']);

        return to_route('admin.posts.index');
    }

    public function destroy(Post $post): RedirectResponse
    {
        foreach ($post->attachments as $attachment) {
            if (! $attachment->media_id && $attachment->path) {
                Storage::disk('public')->delete($attachment->path);
            }
        }

        foreach ($post->images as $image) {
            if (! $image->media_id && $image->path) {
                Storage::disk('public')->delete($image->path);
            }
        }

        $post->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ລຶບບົດຄວາມສຳເລັດແລ້ວ.']);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        return [
            'categories' => Category::treeOptions(),
            'tags' => Tag::query()->ordered()->get(['id', 'name', 'locale']),
            'media' => Media::query()
                ->latest()
                ->take(120)
                ->get(['id', 'name', 'file_name', 'path', 'mime_type', 'size', 'alt_text']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, ?Post $post = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'locale' => ['nullable', 'in:lo,en,zh,vi'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'body' => ['nullable', 'string'],
            'status' => ['required', 'in:draft,published'],
            'is_featured' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['integer', 'exists:tags,id'],
            'cover_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'cover' => ['nullable', 'image', 'max:5120'],
            'cover_alt' => ['nullable', 'string', 'max:255'],
            'remove_cover' => ['nullable', 'boolean'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'max:15360', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,zip,jpg,jpeg,png,webp'],
            'attachment_media_ids' => ['nullable', 'array', 'max:20'],
            'attachment_media_ids.*' => ['integer', 'exists:media,id'],
            'remove_attachment_ids' => ['nullable', 'array'],
            'remove_attachment_ids.*' => ['integer'],
            'gallery_images' => ['nullable', 'array', 'max:30'],
            'gallery_images.*' => ['image', 'max:5120'],
            'gallery_captions' => ['nullable', 'array'],
            'gallery_captions.*' => ['nullable', 'string', 'max:500'],
            'gallery_media_ids' => ['nullable', 'array', 'max:50'],
            'gallery_media_ids.*' => ['integer', 'exists:media,id'],
            'gallery_media_captions' => ['nullable', 'array'],
            'gallery_media_captions.*' => ['nullable', 'string', 'max:500'],
            'existing_image_captions' => ['nullable', 'array'],
            'existing_image_captions.*' => ['nullable', 'string', 'max:500'],
            'gallery_order' => ['nullable', 'array', 'max:100'],
            'gallery_order.*' => ['string', 'max:60'],
            'remove_image_ids' => ['nullable', 'array'],
            'remove_image_ids.*' => ['integer'],
        ]);

        unset(
            $data['cover'],
            $data['cover_alt'],
            $data['remove_cover'],
            $data['attachments'],
            $data['attachment_media_ids'],
            $data['remove_attachment_ids'],
            $data['gallery_images'],
            $data['gallery_captions'],
            $data['gallery_media_ids'],
            $data['gallery_media_captions'],
            $data['existing_image_captions'],
            $data['gallery_order'],
            $data['remove_image_ids'],
        );

        $data['locale'] = $data['locale'] ?? ($post?->locale ?? 'lo');
        $data['body'] = HtmlSanitizer::clean($data['body'] ?? null);
        $data['is_featured'] = $request->boolean('is_featured');
        $data['category_id'] = $data['category_id'] ?? null;
        $data['published_at'] = $data['published_at']
            ?? ($data['status'] === 'published' ? now() : $post?->published_at);

        if ($data['status'] === 'published' && ! $data['published_at']) {
            $data['published_at'] = now();
        }

        return $data;
    }

    protected function resolveCover(Request $request, ?Post $post = null): ?int
    {
        if ($request->boolean('remove_cover')) {
            return null;
        }

        if ($request->hasFile('cover')) {
            $file = $request->file('cover');
            $path = $file->store('media', 'public');

            $media = Media::query()->create([
                'user_id' => $request->user()?->id,
                'name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                'file_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize() ?: 0,
                'alt_text' => $request->input('cover_alt') ?: null,
            ]);

            return $media->id;
        }

        if ($request->filled('cover_media_id')) {
            return (int) $request->input('cover_media_id');
        }

        return $post?->cover_media_id;
    }

    protected function syncAttachments(Request $request, Post $post): void
    {
        $removeIds = $request->input('remove_attachment_ids', []);
        if (is_array($removeIds) && $removeIds !== []) {
            $toRemove = $post->attachments()->whereIn('id', $removeIds)->get();
            foreach ($toRemove as $attachment) {
                if (! $attachment->media_id && $attachment->path) {
                    Storage::disk('public')->delete($attachment->path);
                }
                $attachment->delete();
            }
        }

        // Attach existing files selected from the Media Library
        $selectedMediaIds = $request->input('attachment_media_ids', []);
        if (is_array($selectedMediaIds) && $selectedMediaIds !== []) {
            $mediaRecords = Media::query()
                ->whereIn('id', array_map('intval', $selectedMediaIds))
                ->get()
                ->keyBy('id');

            $alreadyLinked = $post->attachments()
                ->whereNotNull('media_id')
                ->pluck('media_id')
                ->all();

            foreach ($selectedMediaIds as $rawId) {
                $mediaId = (int) $rawId;
                $media = $mediaRecords->get($mediaId);

                if (! $media || in_array($mediaId, $alreadyLinked, true)) {
                    continue;
                }

                $post->attachments()->create([
                    'media_id' => $media->id,
                    'name' => $media->name,
                    'file_name' => $media->file_name,
                    'path' => $media->path,
                    'mime_type' => $media->mime_type,
                    'size' => $media->size,
                ]);

                $alreadyLinked[] = $mediaId;
            }
        }

        // Upload new attachment files directly into the Media Library and link to this post
        foreach ($request->file('attachments', []) as $file) {
            $path = $file->store('media', 'public');

            $media = Media::query()->create([
                'user_id' => $request->user()?->id,
                'name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                'file_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize() ?: 0,
                'alt_text' => null,
            ]);

            $post->attachments()->create([
                'media_id' => $media->id,
                'name' => $media->name,
                'file_name' => $media->file_name,
                'path' => $media->path,
                'mime_type' => $media->mime_type,
                'size' => $media->size,
            ]);
        }
    }

    protected function syncImages(Request $request, Post $post): void
    {
        $removeIds = $request->input('remove_image_ids', []);
        if (is_array($removeIds) && $removeIds !== []) {
            $toRemove = $post->images()->whereIn('id', $removeIds)->get();
            foreach ($toRemove as $image) {
                if (! $image->media_id && $image->path) {
                    Storage::disk('public')->delete($image->path);
                }
                $image->delete();
            }
        }

        $existingCaptions = $request->input('existing_image_captions', []);
        if (is_array($existingCaptions) && $existingCaptions !== []) {
            foreach ($existingCaptions as $imageId => $caption) {
                $post->images()
                    ->whereKey((int) $imageId)
                    ->update(['caption' => is_string($caption) && trim($caption) !== '' ? trim($caption) : null]);
            }
        }

        $nextOrder = (int) ($post->images()->max('sort_order') ?? 0);
        $libraryCreatedByMediaId = [];
        $uploadCreatedByIndex = [];

        // Attach existing media items selected from the Media Library
        $selectedMediaIds = $request->input('gallery_media_ids', []);
        $selectedMediaCaptions = $request->input('gallery_media_captions', []);
        if (is_array($selectedMediaIds) && $selectedMediaIds !== []) {
            $mediaRecords = Media::query()
                ->whereIn('id', array_map('intval', $selectedMediaIds))
                ->get()
                ->keyBy('id');

            $alreadyLinked = $post->images()
                ->whereNotNull('media_id')
                ->pluck('media_id')
                ->all();

            foreach ($selectedMediaIds as $index => $rawId) {
                $mediaId = (int) $rawId;
                $media = $mediaRecords->get($mediaId);

                if (! $media || in_array($mediaId, $alreadyLinked, true)) {
                    continue;
                }

                $caption = is_array($selectedMediaCaptions)
                    && isset($selectedMediaCaptions[$index])
                    && is_string($selectedMediaCaptions[$index])
                    ? trim($selectedMediaCaptions[$index])
                    : null;

                $created = $post->images()->create([
                    'media_id' => $media->id,
                    'path' => $media->path,
                    'caption' => $caption !== '' ? $caption : $media->alt_text,
                    'sort_order' => ++$nextOrder,
                ]);

                $libraryCreatedByMediaId[$mediaId] = $created->id;
                $alreadyLinked[] = $mediaId;
            }
        }

        // Upload new gallery files directly into the Media Library and attach to this post
        $captions = $request->input('gallery_captions', []);

        foreach ($request->file('gallery_images', []) as $index => $file) {
            $path = $file->store('media', 'public');
            $caption = is_array($captions) && isset($captions[$index]) && is_string($captions[$index])
                ? trim($captions[$index])
                : null;

            $media = Media::query()->create([
                'user_id' => $request->user()?->id,
                'name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                'file_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize() ?: 0,
                'alt_text' => $caption !== '' ? $caption : null,
            ]);

            $created = $post->images()->create([
                'media_id' => $media->id,
                'path' => $media->path,
                'caption' => $caption !== '' ? $caption : null,
                'sort_order' => ++$nextOrder,
            ]);

            $uploadCreatedByIndex[$index] = $created->id;
        }

        // Apply custom drag-and-drop order if provided
        $orderTokens = $request->input('gallery_order', []);
        if (is_array($orderTokens) && $orderTokens !== []) {
            $position = 1;
            foreach ($orderTokens as $token) {
                if (! is_string($token) || ! str_contains($token, ':')) {
                    continue;
                }

                [$kind, $ref] = explode(':', $token, 2);
                $imageId = match ($kind) {
                    'existing' => (int) $ref,
                    'library' => $libraryCreatedByMediaId[(int) $ref] ?? null,
                    'upload' => $uploadCreatedByIndex[(int) $ref] ?? null,
                    default => null,
                };

                if ($imageId) {
                    $post->images()
                        ->whereKey($imageId)
                        ->update(['sort_order' => $position++]);
                }
            }
        }
    }
}
