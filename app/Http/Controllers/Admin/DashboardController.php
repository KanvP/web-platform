<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Media;
use App\Models\Menu;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\Widget;
use App\Support\PostPresenter;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $latest = Post::query()
            ->select(['id', 'locale', 'category_id', 'cover_media_id', 'title', 'slug', 'excerpt', 'status', 'views', 'is_featured', 'published_at'])
            ->with(['category', 'cover'])
            ->latest()
            ->take(6)
            ->get()
            ->map(fn (Post $post) => [
                ...PostPresenter::summary($post),
                'status' => $post->status,
                'admin_url' => route('admin.posts.edit', $post->id),
            ]);

        $categoryBreakdown = Category::query()
            ->withCount(['posts' => fn ($query) => $query->published()])
            ->ordered()
            ->take(6)
            ->get()
            ->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'color' => $category->color,
                'posts_count' => $category->posts_count,
            ]);

        $postStats = Post::query()
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published, SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as drafts, COALESCE(SUM(views), 0) as views")
            ->first();

        return Inertia::render('admin/Dashboard', [
            'stats' => [
                'posts' => (int) ($postStats->total ?? 0),
                'published' => (int) ($postStats->published ?? 0),
                'drafts' => (int) ($postStats->drafts ?? 0),
                'categories' => Category::query()->count(),
                'tags' => Tag::query()->count(),
                'media' => Media::query()->count(),
                'menus' => Menu::query()->count(),
                'widgets' => Widget::query()->count(),
                'views' => (int) ($postStats->views ?? 0),
            ],
            'latestPosts' => $latest,
            'categoryBreakdown' => $categoryBreakdown,
            'aiEnabled' => (bool) Setting::get('ai_enabled', false),
        ]);
    }
}
