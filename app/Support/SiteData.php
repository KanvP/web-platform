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
use Closure;
use Illuminate\Support\Collection;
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
     * In-request memoized cache helper.
     *
     * @template T
     *
     * @param  Closure(): T  $resolver
     * @return T
     */
    protected static function remember(string $key, Closure $resolver): mixed
    {
        if (array_key_exists($key, self::$memo)) {
            /** @var T $cached */
            $cached = self::$memo[$key];

            return $cached;
        }

        /** @var T $value */
        $value = Cache::remember($key, self::CACHE_TTL_SECONDS, $resolver);

        return self::$memo[$key] = $value;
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
        $locale ??= app()->getLocale();

        return self::remember("site.shell.{$locale}", fn (): array => [
            'headerMenus' => self::buildMenus('header', $locale),
            'footerMenus' => self::buildMenus('footer', $locale),
            'sidebarWidgets' => self::buildWidgets('sidebar', $locale),
            'footerWidgets' => self::buildWidgets('footer', $locale),
        ]);
    }

    /**
     * Cached category map for zero-query breadcrumbs, descendants, menus, and widgets.
     *
     * @return array<int, array{id: int, parent_id: int|null, name: string, slug: string, color: string|null, is_active: bool, translations: array<string, mixed>|null}>
     */
    public static function categoryMap(): array
    {
        return self::remember('site.categories.map', function (): array {
            $result = [];
            foreach (Category::query()->get(['id', 'parent_id', 'name', 'slug', 'color', 'is_active', 'translations']) as $category) {
                $result[(int) $category->id] = [
                    'id' => (int) $category->id,
                    'parent_id' => $category->parent_id !== null ? (int) $category->parent_id : null,
                    'name' => (string) $category->name,
                    'slug' => (string) $category->slug,
                    'color' => $category->color,
                    'is_active' => (bool) $category->is_active,
                    'translations' => $category->translations,
                ];
            }

            return $result;
        });
    }

    /**
     * Resolve all descendant category IDs (including self) in-memory from categoryMap().
     *
     * @return array<int, int>
     */
    public static function categoryDescendantIds(int $categoryId): array
    {
        $childrenByParent = [];
        foreach (self::categoryMap() as $cat) {
            $childrenByParent[$cat['parent_id'] ?? 0][] = $cat['id'];
        }

        $ids = [$categoryId];
        $visited = [$categoryId => true];
        $queue = [$categoryId];

        while ($queue !== []) {
            $current = array_shift($queue);
            foreach ($childrenByParent[$current] ?? [] as $childId) {
                if (isset($visited[$childId])) {
                    continue;
                }
                $visited[$childId] = true;
                $ids[] = $childId;
                $queue[] = $childId;
            }
        }

        return $ids;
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

        $locale ??= app()->getLocale();
        $map = self::categoryMap();
        $crumbs = [];
        $visited = [];
        $currentId = $categoryId;

        while ($currentId !== null && isset($map[$currentId]) && ! isset($visited[$currentId])) {
            $visited[$currentId] = true;
            $item = $map[$currentId];

            array_unshift($crumbs, [
                'name' => self::resolveLocalized($item['name'], $item['translations'], 'name', $locale),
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
        return self::remember("site.home.{$locale}", function () use ($locale): array {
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

            $activeCategories = 0;
            foreach (self::categoryMap() as $cat) {
                if ($cat['is_active']) {
                    $activeCategories++;
                }
            }

            return [
                'heroPosts' => $heroPosts->map(fn (Post $post) => PostPresenter::summary($post, $locale))->all(),
                'latestPosts' => $latestPosts->map(fn (Post $post) => PostPresenter::summary($post, $locale))->all(),
                'homeWidgets' => self::widgets('home_main', $locale),
                'stats' => [
                    'posts' => Post::query()->forLocale($locale)->published()->count(),
                    'categories' => $activeCategories,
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
    public static function menus(string $location, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return self::remember("site.menus.{$location}.{$locale}", fn (): array => self::buildMenus($location, $locale));
    }

    /**
     * Resolve widgets for a location, including their data.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function widgets(string $location, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return self::remember("site.widgets.{$location}.{$locale}", fn (): array => self::buildWidgets($location, $locale));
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

        $categoryMap = self::categoryMap();
        $postIds = $items->where('type', 'post')->pluck('target_id')->filter()->unique()->all();
        $posts = $postIds !== []
            ? Post::query()->whereIn('id', $postIds)->pluck('slug', 'id')
            : collect();

        $byParent = $items->groupBy(fn (Menu $item) => $item->parent_id ?? 0);
        $visited = [];

        $build = function (int $parentId) use (&$build, &$visited, $byParent, $categoryMap, $posts, $locale): array {
            $result = [];

            foreach ($byParent->get($parentId, collect()) as $item) {
                if (isset($visited[$item->id])) {
                    continue;
                }
                $visited[$item->id] = true;

                $targetId = (int) ($item->target_id ?? 0);
                $url = match ($item->type) {
                    'category' => isset($categoryMap[$targetId])
                        ? route('category.show', $categoryMap[$targetId]['slug'])
                        : '#',
                    'post' => isset($posts[$targetId])
                        ? route('news.show', $posts[$targetId])
                        : '#',
                    default => SafeUrl::isSafeLink($item->url) ? (string) $item->url : '#',
                };

                $result[] = [
                    'id' => $item->id,
                    'title' => $item->translated('title', $locale),
                    'url' => $url,
                    'type' => $item->type,
                    'children' => $build($item->id),
                ];
            }

            return $result;
        };

        return $build(0);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected static function buildWidgets(string $location, string $locale): array
    {
        $widgets = Widget::query()
            ->location($location)
            ->active()
            ->ordered()
            ->get(['id', 'title', 'type', 'content', 'translations', 'settings']);

        if ($widgets->isEmpty()) {
            return [];
        }

        // Batch-preload referenced media and posts across all widgets in this location (eliminates N+1).
        $mediaIds = $widgets
            ->where('type', 'image')
            ->map(fn (Widget $w) => (int) ($w->settings['media_id'] ?? 0))
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $postIds = $widgets
            ->where('type', 'post')
            ->map(fn (Widget $w) => (int) ($w->settings['post_id'] ?? 0))
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        /** @var Collection<int, Media> $mediaMap */
        $mediaMap = $mediaIds !== []
            ? Media::query()->whereIn('id', $mediaIds)->get(['id', 'path', 'alt_text'])->keyBy('id')
            : collect();

        /** @var Collection<int, Post> $postMap */
        $postMap = $postIds !== []
            ? Post::query()->summaryColumns()->published()->with(self::POST_CARD_RELATIONS)->whereIn('id', $postIds)->get()->keyBy('id')
            : collect();

        return $widgets
            ->map(fn (Widget $widget) => self::presentWidget($widget, $locale, $mediaMap, $postMap))
            ->all();
    }

    /**
     * @param  Collection<int, Media>  $mediaMap
     * @param  Collection<int, Post>  $postMap
     * @return array<string, mixed>
     */
    protected static function presentWidget(
        Widget $widget,
        string $locale,
        Collection $mediaMap,
        Collection $postMap,
    ): array {
        $settings = $widget->settings ?? [];
        $limit = (int) ($settings['limit'] ?? 5);

        $data = [
            'id' => $widget->id,
            'title' => $widget->translated('title', $locale),
            'type' => $widget->type,
            'content' => $widget->translated('content', $locale),
            'settings' => $settings,
        ];

        match ($widget->type) {
            'latest_posts' => $data['posts'] = Post::query()
                ->summaryColumns()
                ->forLocale($locale)
                ->latestPublished()
                ->with(self::POST_CARD_RELATIONS)
                ->take(max(1, min($limit, 24)))
                ->get()
                ->map(fn (Post $post) => PostPresenter::summary($post, $locale))
                ->all(),

            'category_posts' => $data = [
                ...$data,
                ...self::resolveCategoryPostsWidget((int) ($settings['category_id'] ?? 0), $limit, $locale),
            ],

            'post' => $data['post'] = ($post = $postMap->get((int) ($settings['post_id'] ?? 0)))
                ? PostPresenter::summary($post, $locale)
                : null,

            'image' => $data['image'] = self::resolveImageWidget($settings, $data['title'], $mediaMap),

            'categories' => $data['categories'] = Category::query()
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
                ->all(),

            'tags' => $data['tags'] = Tag::query()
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
                ->all(),

            default => null,
        };

        return $data;
    }

    /**
     * @return array{category: array<string, mixed>|null, posts: array<int, array<string, mixed>>}
     */
    protected static function resolveCategoryPostsWidget(int $categoryId, int $limit, string $locale): array
    {
        $cat = self::categoryMap()[$categoryId] ?? null;

        if (! $cat || ! $cat['is_active']) {
            return ['category' => null, 'posts' => []];
        }

        return [
            'category' => [
                'id' => $cat['id'],
                'name' => self::resolveLocalized($cat['name'], $cat['translations'], 'name', $locale),
                'color' => $cat['color'],
                'url' => route('category.show', $cat['slug']),
            ],
            'posts' => Post::query()
                ->summaryColumns()
                ->forLocale($locale)
                ->with(self::POST_CARD_RELATIONS)
                ->whereIn('category_id', self::categoryDescendantIds($cat['id']))
                ->latestPublished()
                ->take(max(1, min($limit, 24)))
                ->get()
                ->map(fn (Post $post) => PostPresenter::summary($post, $locale))
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @param  Collection<int, Media>  $mediaMap
     * @return array<string, mixed>|null
     */
    protected static function resolveImageWidget(array $settings, mixed $fallbackAlt, Collection $mediaMap): ?array
    {
        $media = $mediaMap->get((int) ($settings['media_id'] ?? 0));
        $url = $media instanceof Media ? $media->url : ($settings['image_url'] ?? null);

        if (! is_string($url) || $url === '') {
            return null;
        }

        return [
            'url' => $url,
            'alt' => $media?->alt_text ?: $fallbackAlt,
            'link_url' => $settings['link_url'] ?? null,
            'caption' => $settings['caption'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $translations
     */
    protected static function resolveLocalized(string $fallback, ?array $translations, string $field, string $locale): string
    {
        if ($locale !== 'lo') {
            $localized = data_get($translations, "{$locale}.{$field}");
            if (is_string($localized) && trim($localized) !== '') {
                return $localized;
            }
        }

        return $fallback;
    }

    /**
     * Batch-update sort_order for an allowlisted CMS table in a single parameterized query.
     *
     * @param  array<int, int|string>  $ids
     */
    public static function batchReorder(
        string $table,
        array $ids,
        ?string $scopeColumn = null,
        ?int $scopeValue = null,
    ): void {
        if (! in_array($table, ['categories', 'menus', 'widgets', 'incident_categories', 'post_images'], true)) {
            throw new InvalidArgumentException("Unsupported reorder table: {$table}");
        }

        if ($scopeColumn !== null && ! in_array($scopeColumn, ['post_id'], true)) {
            throw new InvalidArgumentException("Unsupported scope column: {$scopeColumn}");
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
        $scopeSql = '';

        if ($scopeColumn !== null && $scopeValue !== null) {
            $scopeSql = " AND {$scopeColumn} = ?";
            $bindings[] = $scopeValue;
        }

        DB::transaction(function () use ($table, $cases, $placeholders, $scopeSql, $bindings): void {
            DB::update(
                "UPDATE {$table} SET sort_order = CASE id ".implode(' ', $cases)." ELSE sort_order END WHERE id IN ({$placeholders}){$scopeSql}",
                $bindings,
            );
        });
    }
}
