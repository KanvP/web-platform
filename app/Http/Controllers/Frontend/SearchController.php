<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Support\PostPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $locale = app()->getLocale();
        $query = trim((string) $request->query('q', ''));

        $posts = Post::query()
            ->summaryColumns()
            ->forLocale($locale)
            ->published()
            ->with(['category', 'cover'])
            ->when($query !== '', function ($builder) use ($query) {
                $builder->where(function ($inner) use ($query) {
                    $inner->where('title', 'like', "%{$query}%")
                        ->orWhere('excerpt', 'like', "%{$query}%")
                        ->orWhere('body', 'like', "%{$query}%");
                });
            })
            ->latestPublished()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Post $post) => PostPresenter::summary($post));

        return Inertia::render('public/Search', [
            'query' => $query,
            'posts' => $posts,
        ]);
    }
}
