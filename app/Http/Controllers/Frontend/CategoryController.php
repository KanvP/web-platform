<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Support\PostPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function __invoke(Request $request, Category $category): Response
    {
        abort_unless($category->is_active, 404);

        $category->loadMissing('parent');

        $locale = app()->getLocale();
        $categoryIds = $category->descendantIds();

        $posts = Post::query()
            ->summaryColumns()
            ->forLocale($locale)
            ->published()
            ->with(['category', 'cover'])
            ->whereIn('category_id', $categoryIds)
            ->latestPublished()
            ->paginate(12)
            ->through(fn (Post $post) => PostPresenter::summary($post));

        $breadcrumbs = [];
        $crumb = $category;
        while ($crumb) {
            array_unshift($breadcrumbs, [
                'name' => $crumb->translated('name', $locale),
                'url' => route('category.show', $crumb->slug),
            ]);
            $crumb = $crumb->parent;
        }

        return Inertia::render('public/Category', [
            'category' => [
                'id' => $category->id,
                'name' => $category->translated('name', $locale),
                'slug' => $category->slug,
                'description' => $category->translated('description', $locale),
                'color' => $category->color,
                'posts_count' => Post::query()->forLocale($locale)->published()->whereIn('category_id', $categoryIds)->count(),
                'children' => $category->children()
                    ->active()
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
