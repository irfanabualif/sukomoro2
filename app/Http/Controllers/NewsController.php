<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\SocialPost;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewsController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Post::public()->select('category')->distinct()->pluck('category')
            ->sortBy(fn ($c) => array_search($c, Post::categories(), true) === false ? 99 : array_search($c, Post::categories(), true))
            ->values();
        $category = $categories->contains($request->query('kategori')) ? $request->query('kategori') : null;

        $query = Post::public()->with('author', 'photos')->when($category, fn ($q) => $q->where('category', $category));

        // Sorotan hanya di halaman pertama tanpa filter.
        $featured = ! $category && ! $request->query('page')
            ? (clone $query)->orderByDesc('is_featured')->latest('published_at')->first()
            : null;

        $posts = $query->when($featured, fn ($q) => $q->whereKeyNot($featured->id))
            ->latest('published_at')->paginate(12)->withQueryString();

        $social = ! $category && $posts->onFirstPage() ? SocialPost::approved()->limit(4)->get() : collect();
        $hasSocial = SocialPost::where('status', SocialPost::APPROVED)->exists();

        return view('site.news.index', compact('posts', 'featured', 'categories', 'category', 'social', 'hasSocial'));
    }

    /** Bagian khusus postingan Instagram & Facebook sekolah. */
    public function social(Request $request): View
    {
        $platform = in_array($request->query('dari'), ['instagram', 'facebook'], true) ? $request->query('dari') : null;
        $platforms = SocialPost::where('status', SocialPost::APPROVED)->distinct()->pluck('platform');
        $posts = SocialPost::approved()->when($platform, fn ($q) => $q->where('platform', $platform))->paginate(24)->withQueryString();

        return view('site.news.social', ['posts' => $posts, 'platform' => $platform, 'platforms' => $platforms, 'hasSocial' => true]);
    }

    public function show(string $slug): View
    {
        $post = Post::public()->where('slug', $slug)->with('photos', 'author')->firstOrFail();

        $related = Post::public()->whereKeyNot($post->id)
            ->orderByRaw('case when category = ? then 0 else 1 end', [$post->category])
            ->with('photos')->latest('published_at')->limit(3)->get();

        return view('site.news.show', ['post' => $post, 'related' => $related, 'previewing' => false]);
    }
}
