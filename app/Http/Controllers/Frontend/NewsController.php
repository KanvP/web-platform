<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Support\PostPresenter;
use App\Support\SiteData;
use Inertia\Inertia;
use Inertia\Response;

class NewsController extends Controller
{
    public function __invoke(Post $post): Response
    {
        abort_unless($post->isPublished(), 404);

        $post->load([
            'category:id,parent_id,name,slug,color,translations',
            'cover:id,path',
            'tags:id,locale,name,slug',
            'author:id,name',
            'attachments.media:id,path',
            'images.media:id,path',
        ]);

        Post::query()->whereKey($post->id)->increment('views');
        $post->views++;

        $postLocale = $post->locale ?? 'lo';

        $related = Post::query()
            ->summaryColumns()
            ->forLocale($postLocale)
            ->with(SiteData::POST_CARD_RELATIONS)
            ->whereKeyNot($post->id)
            ->when(
                $post->category_id !== null,
                fn ($query) => $query->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$post->category_id]),
            )
            ->latestPublished()
            ->take(6)
            ->get();

        return Inertia::render('public/News', [
            'post' => PostPresenter::detail($post),
            'related' => $related->map(fn (Post $item) => PostPresenter::summary($item))->all(),
        ]);
    }
}
