<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Support\PostPresenter;
use App\Support\SiteData;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function __invoke(Category $category): Response
    {
        abort_unless($category->is_active, 404);

        $locale = app()->getLocale();
        $categoryIds = $category->descendantIds();

        $posts = Post::query()
            ->summaryColumns()
            ->forLocale($locale)
            ->with(SiteData::POST_CARD_RELATIONS)
            ->whereIn('category_id', $categoryIds)
            ->latestPublished()
            ->paginate(12)
            ->through(fn (Post $post) => PostPresenter::summary($post, $locale));

        $breadcrumbs = array_map(
            fn (array $crumb): array => [
                'name' => $crumb['name'],
                'url' => $crumb['url'],
            ],
            SiteData::categoryBreadcrumbs((int) $category->id, $locale),
        );

        return Inertia::render('public/Category', [
            'category' => [
                'id' => $category->id,
                'name' => $category->translated('name', $locale),
                'slug' => $category->slug,
                'url' => route('category.show', $category->slug),
                'description' => $category->translated('description', $locale),
                'color' => $category->color,
                'posts_count' => $posts->total(),
                'children' => $category->children()
                    ->active()
                    ->select(['id', 'parent_id', 'name', 'slug', 'color', 'translations'])
                    ->withCount(['posts' => fn ($query) => $query->forLocale($locale)->published()])
                    ->get()
                    ->map(fn (Category $child) => [
                        'id' => $child->id,
                        'name' => $child->translated('name', $locale),
                        'slug' => $child->slug,
                        'color' => $child->color,
                        'posts_count' => $child->posts_count,
                        'url' => route('category.show', $child->slug),
                    ])
                    ->all(),
            ],
            'breadcrumbs' => $breadcrumbs,
            'posts' => $posts,
        ]);
    }
}
