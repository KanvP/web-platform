<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Support\SiteData;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $xml = Cache::remember('site.sitemap', SiteData::CACHE_TTL_SECONDS, function (): string {
            $urls = [
                [
                    'loc' => route('home'),
                    'lastmod' => now()->toAtomString(),
                    'changefreq' => 'daily',
                    'priority' => '1.0',
                ],
            ];

            Category::query()
                ->active()
                ->ordered()
                ->get(['slug', 'updated_at'])
                ->each(function (Category $category) use (&$urls) {
                    $urls[] = [
                        'loc' => route('category.show', $category->slug),
                        'lastmod' => $category->updated_at?->toAtomString() ?? now()->toAtomString(),
                        'changefreq' => 'daily',
                        'priority' => '0.8',
                    ];
                });

            Post::query()
                ->latestPublished()
                ->take(500)
                ->get(['slug', 'updated_at', 'published_at'])
                ->each(function (Post $post) use (&$urls) {
                    $urls[] = [
                        'loc' => route('news.show', $post->slug),
                        'lastmod' => ($post->updated_at ?? $post->published_at ?? now())->toAtomString(),
                        'changefreq' => 'weekly',
                        'priority' => '0.9',
                    ];
                });

            Tag::query()
                ->ordered()
                ->take(200)
                ->get(['slug', 'updated_at'])
                ->each(function (Tag $tag) use (&$urls) {
                    $urls[] = [
                        'loc' => route('tag.show', $tag->slug),
                        'lastmod' => $tag->updated_at?->toAtomString() ?? now()->toAtomString(),
                        'changefreq' => 'weekly',
                        'priority' => '0.5',
                    ];
                });

            $output = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
            $output .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

            foreach ($urls as $entry) {
                $loc = htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $output .= "  <url>\n";
                $output .= "    <loc>{$loc}</loc>\n";
                $output .= "    <lastmod>{$entry['lastmod']}</lastmod>\n";
                $output .= "    <changefreq>{$entry['changefreq']}</changefreq>\n";
                $output .= "    <priority>{$entry['priority']}</priority>\n";
                $output .= "  </url>\n";
            }

            $output .= '</urlset>';

            return $output;
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
