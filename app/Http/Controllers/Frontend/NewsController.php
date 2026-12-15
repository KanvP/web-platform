<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Support\PostPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NewsController extends Controller
{
    public function __invoke(Post $post): Response
    {
        abort_unless($post->isPublished(), 404);

        $post->load(['category.parent', 'cover', 'tags', 'author', 'attachments.media', 'images.media']);
        $post->increment('views');

        $postLocale = $post->locale ?? 'lo';

        $related = Post::query()
            ->summaryColumns()
            ->forLocale($postLocale)
            ->published()
            ->with(['category', 'cover'])
            ->whereKeyNot($post->id)
            ->when($post->category_id, fn ($query) => $query->where('category_id', $post->category_id))
            ->latestPublished()
            ->take(6)
            ->get();

        if ($related->count() < 6) {
            $fallback = Post::query()
                ->summaryColumns()
                ->forLocale($postLocale)
                ->published()
                ->with(['category', 'cover'])
                ->whereKeyNot($post->id)
                ->whereNotIn('id', $related->pluck('id'))
                ->latestPublished()
                ->take(6 - $related->count())
                ->get();

            $related = $related->concat($fallback);
        }

        return Inertia::render('public/News', [
            'post' => PostPresenter::detail($post),
            'related' => $related->map(fn (Post $item) => PostPresenter::summary($item))->all(),
        ]);
    }
}
