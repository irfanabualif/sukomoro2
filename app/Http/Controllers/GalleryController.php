<?php

namespace App\Http\Controllers;

use App\Models\Album;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(): View
    {
        $albums = Album::public()
            ->with(['coverItem', 'items' => fn ($q) => $q->orderBy('sort_order')->limit(1)])
            ->withCount(['items as photos_count' => fn ($q) => $q->where('type', 'photo'), 'items as videos_count' => fn ($q) => $q->where('type', 'video')])
            ->orderByRaw('coalesce(event_date, published_at) desc')
            ->paginate(18);

        return view('site.gallery.index', compact('albums'));
    }

    public function show(string $slug): View
    {
        $album = Album::public()->where('slug', $slug)->with('items', 'author')->firstOrFail();

        $others = Album::public()->whereKeyNot($album->id)->with(['coverItem', 'items'])
            ->withCount(['items as photos_count' => fn ($q) => $q->where('type', 'photo'), 'items as videos_count' => fn ($q) => $q->where('type', 'video')])
            ->latest('published_at')->limit(3)->get();

        return view('site.gallery.show', ['album' => $album, 'others' => $others, 'previewing' => false]);
    }
}
