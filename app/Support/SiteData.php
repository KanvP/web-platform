<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\Widget;
use Illuminate\Support\Facades\Cache;

class SiteData
{
    public const CACHE_TTL_SECONDS = 600;

    public static function flushCache(): void
    {
        Cache::forget('site.categories.parents');

        foreach (['lo', 'en', 'zh', 'vi'] as $locale) {
            Cache::forget("site.home.{$locale}");
            Cache::forget("site.menus.header.{$locale}");
            Cache::forget("site.menus.footer.{$locale}");
            Cache::forget("site.widgets.sidebar.{$locale}");
            Cache::forget("site.widgets.home_main.{$locale}");
            Cache::forget("site.widgets.footer.{$locale}");
        }
    }

    /**
     * Cached homepage payload per locale.
     *
     * @return array<string, mixed>
     */
    public static function home(string $locale): array
    {
        return Cache::remember("site.home.{$locale}", self::CACHE_TTL_SECONDS, function () use ($locale): array {
            $heroPosts = Post::query()
                ->summaryColumns()
                ->forLocale($locale)
                ->published()
                ->with(['category', 'cover'])
                ->orderByDesc('is_featured')
                ->latestPublished()
                ->take(5)
                ->get();

            $heroIds = $heroPosts->pluck('id')->all();

            $latestPosts = Post::query()
                ->summaryColumns()
                ->forLocale($locale)
                ->published()
                ->with(['category', 'cover'])
                ->latestPublished()
                ->when($heroIds !== [], fn ($query) => $query->whereNotIn('id', $heroIds))
                ->take(9)
                ->get();

            return [
                'heroPosts' => $heroPosts->map(fn (Post $post) => PostPresenter::summary($post))->all(),
                'latestPosts' => $latestPosts->map(fn (Post $post) => PostPresenter::summary($post))->all(),
                'homeWidgets' => self::widgets('home_main'),
                'stats' => [
                    'posts' => Post::query()->forLocale($locale)->published()->count(),
                    'categories' => Category::query()->active()->count(),
                ],
            ];
        });
    }
    /**
     * Public site configuration shared with every Inertia response.
     *
     * @return array<string, mixed>
     */
    public static function site(): array
    {
        return Setting::publicData();
    }

    /**
     * Resolve a menu location into a nested tree with working URLs.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function menus(string $location): array
    {
        $locale = app()->getLocale();

        return Cache::remember("site.menus.{$location}.{$locale}", self::CACHE_TTL_SECONDS, function () use ($location, $locale): array {
            $items = Menu::query()
                ->location($location)
                ->active()
                ->ordered()
                ->get();

            if ($items->isEmpty()) {
                return [];
            }

            $categories = Category::query()
                ->whereIn('id', $items->where('type', 'category')->pluck('target_id')->filter())
                ->pluck('slug', 'id');

            $posts = Post::query()
                ->whereIn('id', $items->where('type', 'post')->pluck('target_id')->filter())
                ->pluck('slug', 'id');

            $byParent = $items->groupBy(fn (Menu $item) => $item->parent_id ?? 0);

            $build = function (int $parentId) use (&$build, $byParent, $categories, $posts, $locale): array {
                return $byParent->get($parentId, collect())
                    ->map(function (Menu $item) use ($build, $categories, $posts, $locale): array {
                        $url = match ($item->type) {
                            'category' => isset($categories[$item->target_id])
                                ? route('category.show', $categories[$item->target_id])
                                : '#',
                            'post' => isset($posts[$item->target_id])
                                ? route('news.show', $posts[$item->target_id])
                                : '#',
                            default => $item->url ?: '#',
                        };

                        return [
                            'id' => $item->id,
                            'title' => $item->translated('title', $locale),
                            'url' => $url,
                            'type' => $item->type,
                            'children' => $build($item->id),
                        ];
                    })
                    ->values()
                    ->all();
            };

            return $build(0);
        });
    }

    /**
     * Resolve widgets for a location, including their data.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function widgets(string $location): array
    {
        $locale = app()->getLocale();

        return Cache::remember("site.widgets.{$location}.{$locale}", self::CACHE_TTL_SECONDS, function () use ($location, $locale): array {
            return Widget::query()
                ->location($location)
                ->active()
                ->ordered()
                ->get()
                ->map(fn (Widget $widget) => self::presentWidget($widget, $locale))
                ->all();
        });
    }

    /**
     * @return array<string, mixed>
     */
    protected static function presentWidget(Widget $widget, string $locale = 'lo'): array
    {
        $settings = $widget->settings ?? [];
        $limit = (int) ($settings['limit'] ?? 5);

        $data = [
            'id' => $widget->id,
            'title' => $widget->translated('title', $locale),
            'type' => $widget->type,
            'content' => $widget->translated('content', $locale),
            'settings' => $settings,
        ];

        if ($widget->type === 'latest_posts') {
            $data['posts'] = Post::query()
                ->summaryColumns()
                ->forLocale($locale)
                ->latestPublished()
                ->with(['category', 'cover'])
                ->take(max(1, min($limit, 24)))
                ->get()
                ->map(fn (Post $post) => PostPresenter::summary($post))
                ->all();
        }

        if ($widget->type === 'category_posts') {
            $categoryId = (int) ($settings['category_id'] ?? 0);
            $category = $categoryId > 0 ? Category::query()->active()->find($categoryId) : null;

            if ($category) {
                $data['category'] = [
                    'id' => $category->id,
                    'name' => $category->translated('name', $locale),
                    'color' => $category->color,
                    'url' => route('category.show', $category->slug),
                ];

                $data['posts'] = Post::query()
                    ->summaryColumns()
                    ->forLocale($locale)
                    ->published()
                    ->with(['category', 'cover'])
                    ->whereIn('category_id', $category->descendantIds())
                    ->latestPublished()
                    ->take(max(1, min($limit, 24)))
                    ->get()
                    ->map(fn (Post $post) => PostPresenter::summary($post))
                    ->all();
            } else {
                $data['category'] = null;
                $data['posts'] = [];
            }
        }

        if ($widget->type === 'categories') {
            $data['categories'] = Category::query()
                ->active()
                ->whereNull('parent_id')
                ->ordered()
                ->withCount(['posts' => fn ($query) => $query->forLocale($locale)->published()])
                ->take(max(1, min($limit, 50)))
                ->get()
                ->map(fn (Category $category) => [
                    'id' => $category->id,
                    'name' => $category->translated('name', $locale),
                    'slug' => $category->slug,
                    'color' => $category->color,
                    'posts_count' => $category->posts_count,
                    'url' => route('category.show', $category->slug),
                ])
                ->all();
        }

        if ($widget->type === 'tags') {
            $data['tags'] = Tag::query()
                ->forLocale($locale)
                ->withCount(['posts' => fn ($query) => $query->forLocale($locale)->published()])
                ->orderByDesc('posts_count')
                ->take(max(1, min($limit, 50)))
                ->get()
                ->map(fn (Tag $tag) => [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                    'posts_count' => $tag->posts_count,
                    'url' => route('tag.show', $tag->slug),
                ])
                ->all();
        }

        return $data;
    }
}
