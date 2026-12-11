<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $urls = collect([
            [route('home'), now()], [route('profile'), null], [route('staff'), null], [route('news.index'), null], [route('gallery.index'), null],
            [route('legal.privacy'), null], [route('legal.terms'), null],
        ])
            ->merge(Post::public()->latest('published_at')->limit(1000)->get(['slug', 'updated_at'])->map(fn ($p) => [route('news.show', $p->slug), $p->updated_at]))
            ->merge(Album::public()->latest('published_at')->limit(1000)->get(['slug', 'updated_at'])->map(fn ($a) => [route('gallery.show', $a->slug), $a->updated_at]))
            ->merge(Page::published()->get(['slug', 'updated_at'])->map(fn ($p) => [$p->url(), $p->updated_at]));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as [$loc, $updated]) {
            $xml .= '<url><loc>'.e($loc).'</loc>'.($updated ? '<lastmod>'.$updated->toAtomString().'</lastmod>' : '').'</url>';
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** Staging dan lokal tidak boleh diindeks; produksi membuka semua kecuali dashboard. */
    public function robots(): Response
    {
        $body = app()->environment('production')
            ? "User-agent: *\nDisallow: /admin\n\nSitemap: ".route('seo.sitemap')."\n"
            : "User-agent: *\nDisallow: /\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
