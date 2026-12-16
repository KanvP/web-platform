<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\PostAttachment;
use App\Models\PostImage;
use App\Models\Tag;
use App\Support\HtmlSanitizer;
use App\Support\SafeUrl;
use App\Support\Slugger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Throwable;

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
        $escapedQuery = addcslashes($filters['q'], '%_\\');

        $posts = Post::query()
            ->select(['id', 'locale', 'category_id', 'user_id', 'cover_media_id', 'title', 'slug', 'status', 'is_featured', 'views', 'published_at', 'created_at'])
            ->with(['category:id,name,color', 'author:id,name', 'cover:id,path'])
            ->when($filters['q'] !== '', fn ($query) => $query->where('title', 'like', '%'.$escapedQuery.'%'))
            ->when(in_array($filters['status'], ['draft', 'published'], true), fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['category_id'] !== '', fn ($query) => $query->where('category_id', (int) $filters['category_id']))
            ->when(in_array($filters['locale'], SetLocale::SUPPORTED, true), fn ($query) => $query->where('locale', $filters['locale']))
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
            ->toBase()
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

        $uploadedPaths = [];

        try {
            DB::transaction(function () use ($request, $data, $tags, &$uploadedPaths): void {
                $post = Post::query()->create([
                    ...$data,
                    'slug' => Slugger::make($data['title'], Post::class),
                    'user_id' => $request->user()?->id,
                    'cover_media_id' => $this->resolveCover($request, null, $uploadedPaths),
                ]);

                $postLocale = $post->locale ?? 'lo';
                $validTagIds = Tag::query()
                    ->whereIn('id', $tags)
                    ->where('locale', $postLocale)
                    ->pluck('id')
                    ->all();

                $post->tags()->sync($validTagIds);
                $this->syncAttachments($request, $post, $uploadedPaths);
                $this->syncImages($request, $post, $uploadedPaths);
            });
        } catch (Throwable $exception) {
            if ($uploadedPaths !== []) {
                Storage::disk('public')->delete($uploadedPaths);
            }

            throw $exception;
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ສ້າງບົດຄວາມສຳເລັດແລ້ວ.']);

        return to_route('admin.posts.index');
    }

    public function edit(Post $post): Response
    {
        $post->load(['cover', 'tags', 'attachments.media', 'images.media']);

        return Inertia::render('admin/Posts/Edit', [
            ...$this->formData(),
            'post' => [
                ...$post->only([
                    'id', 'locale', 'title', 'slug', 'excerpt', 'body', 'status',
                    'is_featured', 'category_id', 'cover_media_id',
                ]),
                'published_at' => $post->published_at?->format('Y-m-d\TH:i'),
                'tags' => $post->tags->pluck('id')->all(),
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

        $uploadedPaths = [];

        try {
            DB::transaction(function () use ($request, $post, $data, $tags, &$uploadedPaths): void {
                $post->update([
                    ...$data,
                    'slug' => $post->title === $data['title']
                        ? $post->slug
                        : Slugger::make($data['title'], Post::class, $post->id),
                    'cover_media_id' => $this->resolveCover($request, $post, $uploadedPaths),
                ]);

                $postLocale = $post->locale ?? 'lo';
                $validTagIds = Tag::query()
                    ->whereIn('id', $tags)
                    ->where('locale', $postLocale)
                    ->pluck('id')
                    ->all();

                $post->tags()->sync($validTagIds);
                $this->syncAttachments($request, $post, $uploadedPaths);
                $this->syncImages($request, $post, $uploadedPaths);
            });
        } catch (Throwable $exception) {
            if ($uploadedPaths !== []) {
                Storage::disk('public')->delete($uploadedPaths);
            }

            throw $exception;
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ອັບເດດບົດຄວາມສຳເລັດແລ້ວ.']);

        return to_route('admin.posts.index');
    }

    public function destroy(Post $post): RedirectResponse
    {
        $post->load(['attachments', 'images']);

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
            'locale' => ['nullable', Rule::in(SetLocale::SUPPORTED)],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'body' => ['nullable', 'string'],
            'status' => ['required', 'in:draft,published'],
            'is_featured' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['integer', 'exists:tags,id'],
            'cover_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'cover_alt' => ['nullable', 'string', 'max:255'],
            'remove_cover' => ['nullable', 'boolean'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'max:15360', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,zip,jpg,jpeg,png,webp'],
            'attachment_media_ids' => ['nullable', 'array', 'max:20'],
            'attachment_media_ids.*' => ['integer', 'exists:media,id'],
            'remove_attachment_ids' => ['nullable', 'array'],
            'remove_attachment_ids.*' => ['integer'],
            'gallery_images' => ['nullable', 'array', 'max:30'],
            'gallery_images.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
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

        $data['locale'] = $data['locale'] ?? ($post->locale ?? 'lo');
        $data['body'] = HtmlSanitizer::clean(is_string($data['body'] ?? null) ? $data['body'] : null);

        if (array_key_exists('excerpt', $data)) {
            $trimmedExcerpt = is_string($data['excerpt']) ? trim($data['excerpt']) : '';
            $data['excerpt'] = $trimmedExcerpt !== '' ? $trimmedExcerpt : null;
        } elseif ($post === null && is_string($data['body']) && $data['body'] !== '') {
            $plain = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($data['body']), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
            $data['excerpt'] = $plain !== '' ? Str::limit($plain, 220) : null;
        }

        $data['is_featured'] = $request->boolean('is_featured');
        $data['category_id'] = $data['category_id'] ?? null;
        $data['published_at'] = $data['published_at']
            ?? ($data['status'] === 'published' ? now() : $post?->published_at);

        if ($data['status'] === 'published' && ! $data['published_at']) {
            $data['published_at'] = now();
        }

        return $data;
    }

    /**
     * @param  array<int, string>  $uploadedPaths
     */
    protected function resolveCover(Request $request, ?Post $post = null, array &$uploadedPaths = []): ?int
    {
        if ($request->boolean('remove_cover')) {
            return null;
        }

        $file = $request->file('cover');
        if ($file instanceof UploadedFile) {
            $altText = $request->input('cover_alt');
            $media = $this->storeUploadedMedia(
                $file,
                $request->user()?->id,
                is_string($altText) && $altText !== '' ? $altText : null,
                $uploadedPaths,
            );

            return $media->id;
        }

        if ($request->filled('cover_media_id')) {
            return (int) $request->input('cover_media_id');
        }

        return $post?->cover_media_id;
    }

    /**
     * @param  array<int, string>  $uploadedPaths
     */
    protected function syncAttachments(Request $request, Post $post, array &$uploadedPaths = []): void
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
        $attachmentFiles = $request->file('attachments', []);
        if (is_array($attachmentFiles)) {
            foreach ($attachmentFiles as $file) {
                $media = $this->storeUploadedMedia($file, $request->user()?->id, null, $uploadedPaths);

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
    }

    /**
     * @param  array<int, string>  $uploadedPaths
     */
    protected function syncImages(Request $request, Post $post, array &$uploadedPaths = []): void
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
        $galleryFiles = $request->file('gallery_images', []);

        if (is_array($galleryFiles)) {
            foreach ($galleryFiles as $index => $file) {
                $caption = is_array($captions) && isset($captions[$index]) && is_string($captions[$index])
                    ? trim($captions[$index])
                    : null;

                $media = $this->storeUploadedMedia(
                    $file,
                    $request->user()?->id,
                    $caption !== '' ? $caption : null,
                    $uploadedPaths,
                );

                $created = $post->images()->create([
                    'media_id' => $media->id,
                    'path' => $media->path,
                    'caption' => $caption !== '' ? $caption : null,
                    'sort_order' => ++$nextOrder,
                ]);

                $uploadCreatedByIndex[$index] = $created->id;
            }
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

    /**
     * @param  array<int, string>  $uploadedPaths
     */
    protected function storeUploadedMedia(UploadedFile $file, ?int $userId, ?string $altText, array &$uploadedPaths): Media
    {
        $path = $file->store('media', 'public');
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Failed to store uploaded file.');
        }

        $uploadedPaths[] = $path;
        $originalName = SafeUrl::sanitizeFileName($file->getClientOriginalName(), 'media');
        $baseName = Str::limit(pathinfo($originalName, PATHINFO_FILENAME) ?: 'media', 255, '');

        return Media::query()->create([
            'user_id' => $userId,
            'name' => $baseName,
            'file_name' => $originalName,
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize() ?: 0,
            'alt_text' => $altText,
        ]);
    }
}
