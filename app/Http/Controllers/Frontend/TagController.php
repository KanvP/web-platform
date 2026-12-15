<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Tag;
use App\Support\PostPresenter;
use Inertia\Inertia;
use Inertia\Response;

class TagController extends Controller
{
    public function __invoke(Tag $tag): Response
    {
        $locale = app()->getLocale();

        $posts = Post::query()
            ->summaryColumns()
            ->forLocale($locale)
            ->published()
            ->with(['category', 'cover'])
            ->whereHas('tags', fn ($query) => $query->whereKey($tag->id))
            ->latestPublished()
            ->paginate(12)
            ->through(fn (Post $post) => PostPresenter::summary($post));

        return Inertia::render('public/Tag', [
            'tag' => [
                'id' => $tag->id,
                'locale' => $tag->locale ?? 'lo',
                'name' => $tag->name,
                'slug' => $tag->slug,
                'description' => $tag->description,
                'posts_count' => Post::query()
                    ->forLocale($locale)
                    ->published()
                    ->whereHas('tags', fn ($query) => $query->whereKey($tag->id))
                    ->count(),
            ],
            'posts' => $posts,
        ]);
    }
}
