<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Support\PostPresenter;
use App\Support\SiteData;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $locale = app()->getLocale();
        $query = Str::limit(trim((string) $request->query('q', '')), 120, '');
        $escapedQuery = addcslashes($query, '%_\\');

        $posts = Post::query()
            ->summaryColumns()
            ->forLocale($locale)
            ->with(SiteData::POST_CARD_RELATIONS)
            ->when($query !== '', function ($builder) use ($escapedQuery) {
                $builder->where(function ($inner) use ($escapedQuery) {
                    $inner->where('title', 'like', "%{$escapedQuery}%")
                        ->orWhere('excerpt', 'like', "%{$escapedQuery}%")
                        ->orWhere('body', 'like', "%{$escapedQuery}%");
                });
            })
            ->latestPublished()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Post $post) => PostPresenter::summary($post, $locale));

        return Inertia::render('public/Search', [
            'query' => $query,
            'posts' => $posts,
        ]);
    }
}
