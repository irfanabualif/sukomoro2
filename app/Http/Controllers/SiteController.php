<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\OrgPosition;
use App\Models\Post;
use App\Models\SocialPost;
use App\Models\StaffMember;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(): View
    {
        $staff = StaffMember::visible()->with('positions')->get();

        return view('site.home', [
            'teachers' => $staff->where('type', StaffMember::TYPE_TEACHER)->values(),
            'staffCount' => $staff->where('type', StaffMember::TYPE_STAFF)->count(),
            'positions' => $this->positions(),
            'latest' => Post::public()->with('photos')->latest('published_at')->limit(4)->get(),
            'albums' => Album::public()->with(['coverItem', 'items' => fn ($q) => $q->orderBy('sort_order')->limit(1)])
                ->withCount(['items as photos_count' => fn ($q) => $q->where('type', 'photo'), 'items as videos_count' => fn ($q) => $q->where('type', 'video')])
                ->latest('published_at')->limit(3)->get(),
            'social' => SocialPost::approved()->limit(4)->get(),
        ]);
    }

    public function profile(): View
    {
        return view('site.profile');
    }

    public function staff(): View
    {
        $staff = StaffMember::visible()->with('positions')->get();

        return view('site.staff', [
            'teachers' => $staff->where('type', StaffMember::TYPE_TEACHER)->values(),
            'administrative' => $staff->where('type', StaffMember::TYPE_STAFF)->values(),
            'positions' => $this->positions(),
        ]);
    }

    /** @return \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, OrgPosition>> */
    private function positions()
    {
        return OrgPosition::with('staffMember')->orderBy('sort_order')->get()
            // Jabatan milik pegawai yang disembunyikan atau sudah dihapus tidak ditampilkan.
            ->filter(fn (OrgPosition $p) => ($p->staffMember?->is_visible ?? true) && $p->holderName() !== '')
            ->groupBy('group');
    }
}
