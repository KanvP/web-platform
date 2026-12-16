<?php

namespace App\Support;

use App\Models\Post;
use App\Models\PostAttachment;
use App\Models\PostImage;
use App\Models\Tag;

class PostPresenter
{
    /**
     * Compact representation used in lists and cards.
     *
     * @return array<string, mixed>
     */
    public static function summary(Post $post, ?string $locale = null): array
    {
        $locale = $locale ?? app()->getLocale();

        return [
            'id' => $post->id,
            'locale' => $post->locale ?? 'lo',
            'title' => $post->title,
            'slug' => $post->slug,
            'excerpt' => $post->excerpt,
            'views' => $post->views,
            'is_featured' => (bool) $post->is_featured,
            'published_at' => $post->published_at?->toIso8601String(),
            'published_label' => $post->published_at?->format('d/m/Y'),
            'image_url' => $post->cover?->url,
            'url' => route('news.show', $post->slug),
            'category' => $post->category ? [
                'id' => $post->category->id,
                'name' => $post->category->translated('name', $locale),
                'slug' => $post->category->slug,
                'color' => $post->category->color,
                'url' => route('category.show', $post->category->slug),
            ] : null,
        ];
    }

    /**
     * Full representation used on the article page.
     *
     * @return array<string, mixed>
     */
    public static function detail(Post $post, ?string $locale = null): array
    {
        $locale = $locale ?? app()->getLocale();

        return [
            ...self::summary($post, $locale),
            'body' => $post->body,
            'status' => $post->status,
            'updated_label' => $post->updated_at?->format('d/m/Y H:i'),
            'author' => $post->author?->name,
            'tags' => $post->tags
                ->filter(fn (Tag $tag) => ($tag->locale ?? 'lo') === ($post->locale ?? 'lo'))
                ->map(fn (Tag $tag) => [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                    'url' => route('tag.show', $tag->slug),
                ])
                ->values()
                ->all(),
            'attachments' => $post->attachments->map(fn (PostAttachment $file) => [
                'id' => $file->id,
                'media_id' => $file->media_id,
                'name' => $file->name,
                'file_name' => $file->file_name,
                'mime_type' => $file->mime_type,
                'size' => $file->size,
                'url' => $file->url,
            ])->values()->all(),
            'images' => $post->images->map(fn (PostImage $image) => [
                'id' => $image->id,
                'media_id' => $image->media_id,
                'url' => $image->url,
                'caption' => $image->caption,
                'sort_order' => $image->sort_order,
            ])->values()->all(),
            'breadcrumbs' => self::breadcrumbs($post, $locale),
        ];
    }

    /**
     * Build category breadcrumbs for a post (using cached category map to avoid N+1 parent queries).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function breadcrumbs(Post $post, ?string $locale = null): array
    {
        return SiteData::categoryBreadcrumbs($post->category_id, $locale);
    }
}
