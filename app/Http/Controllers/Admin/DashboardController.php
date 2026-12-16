<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Models\Setting;
use App\Support\PostPresenter;
use App\Support\SiteData;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $latest = Post::query()
            ->select(['id', 'locale', 'category_id', 'cover_media_id', 'title', 'slug', 'excerpt', 'status', 'views', 'is_featured', 'published_at'])
            ->with(SiteData::POST_CARD_RELATIONS)
            ->latest()
            ->take(6)
            ->get()
            ->map(fn (Post $post) => [
                ...PostPresenter::summary($post),
                'status' => $post->status,
                'admin_url' => route('admin.posts.edit', $post->id),
            ]);

        $categoryBreakdown = Category::query()
            ->select(['id', 'name', 'color'])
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
            ->toBase()
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published, SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as drafts, COALESCE(SUM(views), 0) as views")
            ->first();

        /** @var object{categories: int|string, tags: int|string, media: int|string, menus: int|string, widgets: int|string}|null $counts */
        $counts = DB::selectOne('SELECT (SELECT COUNT(*) FROM categories) as categories, (SELECT COUNT(*) FROM tags) as tags, (SELECT COUNT(*) FROM media) as media, (SELECT COUNT(*) FROM menus) as menus, (SELECT COUNT(*) FROM widgets) as widgets');

        return Inertia::render('admin/Dashboard', [
            'stats' => [
                'posts' => (int) ($postStats->total ?? 0),
                'published' => (int) ($postStats->published ?? 0),
                'drafts' => (int) ($postStats->drafts ?? 0),
                'categories' => (int) ($counts->categories ?? 0),
                'tags' => (int) ($counts->tags ?? 0),
                'media' => (int) ($counts->media ?? 0),
                'menus' => (int) ($counts->menus ?? 0),
                'widgets' => (int) ($counts->widgets ?? 0),
                'views' => (int) ($postStats->views ?? 0),
            ],
            'latestPosts' => $latest,
            'categoryBreakdown' => $categoryBreakdown,
            'aiEnabled' => (bool) Setting::get('ai_enabled', false),
        ]);
    }
}
