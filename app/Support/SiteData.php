<?php

namespace App\Support;

use App\Http\Middleware\SetLocale;
use App\Models\Category;
use App\Models\Media;
use App\Models\Menu;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\Widget;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SiteData
{
    public const CACHE_TTL_SECONDS = 600;

    /**
     * Minimal eager-load columns for post cards and listings.
     *
     * @var array<int, string>
     */
    public const POST_CARD_RELATIONS = [
        'category:id,parent_id,name,slug,color,translations',
        'cover:id,path',
    ];

    /** @var array<string, mixed> */
    protected static array $memo = [];

    public static function flushCache(): void
    {
        self::$memo = [];

        Cache::forget('site.categories.parents');
        Cache::forget('site.categories.map');
        Cache::forget('site.categories.tree_options');
        Cache::forget('site.sitemap');

        foreach (SetLocale::SUPPORTED as $locale) {
            Cache::forget("site.home.{$locale}");
            Cache::forget("site.shell.{$locale}");
            Cache::forget("site.menus.header.{$locale}");
            Cache::forget("site.menus.footer.{$locale}");
            Cache::forget("site.widgets.sidebar.{$locale}");
            Cache::forget("site.widgets.home_main.{$locale}");
            Cache::forget("site.widgets.footer.{$locale}");
        }
    }

    /**
     * Combined public shell payload (menus + sidebar/footer widgets) in a single cache lookup per locale.
     *
     * @return array{
     *     headerMenus: array<int, array<string, mixed>>,
     *     footerMenus: array<int, array<string, mixed>>,
     *     sidebarWidgets: array<int, array<string, mixed>>,
     *     footerWidgets: array<int, array<string, mixed>>,
     * }
     */
    public static function publicShell(?string $locale = null): array
    {
        $locale = $locale ?? app()->getLocale();
        $key = "site.shell.{$locale}";

        if (isset(self::$memo[$key]) && is_array(self::$memo[$key])) {
            /** @var array{headerMenus: array<int, array<string, mixed>>, footerMenus: array<int, array<string, mixed>>, sidebarWidgets: array<int, array<string, mixed>>, footerWidgets: array<int, array<string, mixed>>} $cached */
            $cached = self::$memo[$key];

            return $cached;
        }

        /** @var array{headerMenus: array<int, array<string, mixed>>, footerMenus: array<int, array<string, mixed>>, sidebarWidgets: array<int, array<string, mixed>>, footerWidgets: array<int, array<string, mixed>>} $shell */
        $shell = Cache::remember($key, self::CACHE_TTL_SECONDS, fn (): array => [
            'headerMenus' => self::buildMenus('header', $locale),
            'footerMenus' => self::buildMenus('footer', $locale),
            'sidebarWidgets' => self::buildWidgets('sidebar', $locale),
            'footerWidgets' => self::buildWidgets('footer', $locale),
        ]);

        self::$memo[$key] = $shell;

        return $shell;
    }

    /**
     * Cached category map for zero-query breadcrumb resolution.
     *
     * @return array<int, array{id: int, parent_id: int|null, name: string, slug: string, translations: array<string, mixed>|null}>
     */
    public static function categoryMap(): array
    {
        $key = 'site.categories.map';

        if (isset(self::$memo[$key]) && is_array(self::$memo[$key])) {
            /** @var array<int, array{id: int, parent_id: int|null, name: string, slug: string, translations: array<string, mixed>|null}> $map */
            $map = self::$memo[$key];

            return $map;
        }

        /** @var array<int, array{id: int, parent_id: int|null, name: string, slug: string, translations: array<string, mixed>|null}> $map */
        $map = Cache::remember($key, self::CACHE_TTL_SECONDS, function (): array {
            $result = [];
            foreach (Category::query()->get(['id', 'parent_id', 'name', 'slug', 'translations']) as $category) {
                $result[(int) $category->id] = [
                    'id' => (int) $category->id,
                    'parent_id' => $category->parent_id !== null ? (int) $category->parent_id : null,
                    'name' => (string) $category->name,
                    'slug' => (string) $category->slug,
                    'translations' => $category->translations,
                ];
            }

            return $result;
        });

        self::$memo[$key] = $map;

        return $map;
    }

    /**
     * Resolve category breadcrumbs without triggering recursive parent queries.
     *
     * @return array<int, array{name: string, slug: string, url: string}>
     */
    public static function categoryBreadcrumbs(?int $categoryId, ?string $locale = null): array
    {
        if (! $categoryId) {
            return [];
        }

        $locale = $locale ?? app()->getLocale();
        $map = self::categoryMap();
        $crumbs = [];
        $visited = [];
        $currentId = $categoryId;

        while ($currentId !== null && isset($map[$currentId]) && ! isset($visited[$currentId])) {
            $visited[$currentId] = true;
            $item = $map[$currentId];

            $name = $item['name'];
            if ($locale !== 'lo') {
                $localized = data_get($item['translations'], "{$locale}.name");
                if (is_string($localized) && trim($localized) !== '') {
                    $name = $localized;
                }
            }

            array_unshift($crumbs, [
                'name' => $name,
                'slug' => $item['slug'],
                'url' => route('category.show', $item['slug']),
            ]);

            $currentId = $item['parent_id'];
        }

        return $crumbs;
    }

    /**
     * Cached homepage payload per locale.
     *
     * @return array<string, mixed>
     */
    public static function home(string $locale): array
    {
        $key = "site.home.{$locale}";

        if (isset(self::$memo[$key]) && is_array(self::$memo[$key])) {
            /** @var array<string, mixed> $cached */
            $cached = self::$memo[$key];

            return $cached;
        }

        /** @var array<string, mixed> $payload */
        $payload = Cache::remember($key, self::CACHE_TTL_SECONDS, function () use ($locale): array {
            $heroPosts = Post::query()
                ->summaryColumns()
                ->forLocale($locale)
                ->with(self::POST_CARD_RELATIONS)
                ->orderByDesc('is_featured')
                ->latestPublished()
                ->take(5)
                ->get();

            $heroIds = $heroPosts->pluck('id')->all();

            $latestPosts = Post::query()
                ->summaryColumns()
                ->forLocale($locale)
                ->with(self::POST_CARD_RELATIONS)
                ->latestPublished()
                ->when($heroIds !== [], fn ($query) => $query->whereNotIn('id', $heroIds))
                ->take(9)
                ->get();

            return [
                'heroPosts' => $heroPosts->map(fn (Post $post) => PostPresenter::summary($post, $locale))->all(),
                'latestPosts' => $latestPosts->map(fn (Post $post) => PostPresenter::summary($post, $locale))->all(),
                'homeWidgets' => self::widgets('home_main', $locale),
                'stats' => [
                    'posts' => Post::query()->forLocale($locale)->published()->count(),
                    'categories' => Category::query()->active()->count(),
                ],
            ];
        });

        self::$memo[$key] = $payload;

        return $payload;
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
    public static function menus(string $location, ?string $locale = null): array
    {
        $locale = $locale ?? app()->getLocale();
        $key = "site.menus.{$location}.{$locale}";

        if (isset(self::$memo[$key]) && is_array(self::$memo[$key])) {
            /** @var array<int, array<string, mixed>> $cached */
            $cached = self::$memo[$key];

            return $cached;
        }

        /** @var array<int, array<string, mixed>> $result */
        $result = Cache::remember($key, self::CACHE_TTL_SECONDS, fn (): array => self::buildMenus($location, $locale));

        self::$memo[$key] = $result;

        return $result;
    }

    /**
     * Resolve widgets for a location, including their data.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function widgets(string $location, ?string $locale = null): array
    {
        $locale = $locale ?? app()->getLocale();
        $key = "site.widgets.{$location}.{$locale}";

        if (isset(self::$memo[$key]) && is_array(self::$memo[$key])) {
            /** @var array<int, array<string, mixed>> $cached */
            $cached = self::$memo[$key];

            return $cached;
        }

        /** @var array<int, array<string, mixed>> $result */
        $result = Cache::remember($key, self::CACHE_TTL_SECONDS, fn (): array => self::buildWidgets($location, $locale));

        self::$memo[$key] = $result;

        return $result;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected static function buildMenus(string $location, string $locale): array
    {
        $items = Menu::query()
            ->location($location)
            ->active()
            ->ordered()
            ->get(['id', 'parent_id', 'title', 'translations', 'type', 'url', 'target_id']);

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
        $visited = [];

        $build = function (int $parentId) use (&$build, &$visited, $byParent, $categories, $posts, $locale): array {
            return $byParent->get($parentId, collect())
                ->filter(function (Menu $item) use (&$visited): bool {
                    if (isset($visited[$item->id])) {
                        return false;
                    }
                    $visited[$item->id] = true;

                    return true;
                })
                ->map(function (Menu $item) use ($build, $categories, $posts, $locale): array {
                    $url = match ($item->type) {
                        'category' => isset($categories[$item->target_id])
                            ? route('category.show', $categories[$item->target_id])
                            : '#',
                        'post' => isset($posts[$item->target_id])
                            ? route('news.show', $posts[$item->target_id])
                            : '#',
                        default => SafeUrl::isSafeLink($item->url) ? (string) $item->url : '#',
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
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected static function buildWidgets(string $location, string $locale): array
    {
        return Widget::query()
            ->location($location)
            ->active()
            ->ordered()
            ->get(['id', 'title', 'type', 'content', 'translations', 'settings'])
            ->map(fn (Widget $widget) => self::presentWidget($widget, $locale))
            ->all();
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
                ->with(self::POST_CARD_RELATIONS)
                ->take(max(1, min($limit, 24)))
                ->get()
                ->map(fn (Post $post) => PostPresenter::summary($post, $locale))
                ->all();
        }

        if ($widget->type === 'category_posts') {
            $categoryId = (int) ($settings['category_id'] ?? 0);
            $category = $categoryId > 0
                ? Category::query()->active()->select(['id', 'name', 'slug', 'color', 'translations'])->find($categoryId)
                : null;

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
                    ->with(self::POST_CARD_RELATIONS)
                    ->whereIn('category_id', $category->descendantIds())
                    ->latestPublished()
                    ->take(max(1, min($limit, 24)))
                    ->get()
                    ->map(fn (Post $post) => PostPresenter::summary($post, $locale))
                    ->all();
            } else {
                $data['category'] = null;
                $data['posts'] = [];
            }
        }

        if ($widget->type === 'post') {
            $postId = (int) ($settings['post_id'] ?? 0);
            $post = $postId > 0
                ? Post::query()
                    ->summaryColumns()
                    ->published()
                    ->with(['category', 'cover'])
                    ->find($postId)
                : null;

            $data['post'] = $post ? PostPresenter::summary($post) : null;
        }

        if ($widget->type === 'image') {
            $mediaId = (int) ($settings['media_id'] ?? 0);
            $media = $mediaId > 0 ? Media::query()->find($mediaId) : null;
            $url = $media?->url ?? ($settings['image_url'] ?? null);

            $data['image'] = $url ? [
                'url' => $url,
                'alt' => $media?->alt_text ?: $data['title'],
                'link_url' => $settings['link_url'] ?? null,
                'caption' => $settings['caption'] ?? null,
            ] : null;
        }

        if ($widget->type === 'categories') {
            $data['categories'] = Category::query()
                ->active()
                ->whereNull('parent_id')
                ->ordered()
                ->select(['id', 'name', 'slug', 'color', 'translations'])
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
                ->select(['id', 'name', 'slug'])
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

    /**
     * Batch-update sort_order for an allowlisted CMS table in a single parameterized query.
     *
     * @param  array<int, int|string>  $ids
     */
    public static function batchReorder(string $table, array $ids): void
    {
        if (! in_array($table, ['categories', 'menus', 'widgets', 'incident_categories'], true)) {
            throw new InvalidArgumentException("Unsupported reorder table: {$table}");
        }

        $orderedIds = array_values(array_unique(array_map('intval', $ids)));
        if ($orderedIds === []) {
            return;
        }

        $cases = [];
        $bindings = [];
        foreach ($orderedIds as $index => $id) {
            $cases[] = 'WHEN ? THEN ?';
            $bindings[] = $id;
            $bindings[] = $index + 1;
        }

        $placeholders = implode(', ', array_fill(0, count($orderedIds), '?'));
        $bindings = [...$bindings, ...$orderedIds];

        DB::transaction(function () use ($table, $cases, $placeholders, $bindings): void {
            DB::update(
                "UPDATE {$table} SET sort_order = CASE id ".implode(' ', $cases)." ELSE sort_order END WHERE id IN ({$placeholders})",
                $bindings,
            );
        });
    }
}
