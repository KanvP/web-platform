<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Tag;
use App\Support\PostPresenter;
use App\Support\SiteData;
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
            ->with(SiteData::POST_CARD_RELATIONS)
            ->whereHas('tags', fn ($query) => $query->whereKey($tag->id))
            ->latestPublished()
            ->paginate(12)
            ->through(fn (Post $post) => PostPresenter::summary($post, $locale));

        return Inertia::render('public/Tag', [
            'tag' => [
                'id' => $tag->id,
                'locale' => $tag->locale ?? 'lo',
                'name' => $tag->name,
                'slug' => $tag->slug,
                'url' => route('tag.show', $tag->slug),
                'description' => $tag->description,
                'posts_count' => $posts->total(),
            ],
            'posts' => $posts,
        ]);
    }
}
