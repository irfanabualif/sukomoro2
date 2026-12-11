<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('admin.dashboard', [
            'user' => $user,
            'activeUsers' => $user->can('manage-users') ? User::active()->count() : null,
            'failedLogins' => $user->can('view-activity-log')
                ? ActivityLog::whereIn('action', ['login_failed', 'login_locked'])->where('created_at', '>=', now()->subDay())->count()
                : null,
            // Editor: antrean tinjauan. Kontributor: tulisannya sendiri yang belum terbit.
            'postQueue' => $user->can('manage-content')
                ? Post::with('author')->where('status', 'pending')->oldest('submitted_at')->limit(5)->get()
                : Post::where('author_id', $user->id)->where('status', '!=', 'published')->latest('updated_at')->limit(5)->get(),
            'publishedCount' => Post::public()->when(! $user->can('manage-content'), fn ($q) => $q->where('author_id', $user->id))->count(),
            'visits' => $user->can('manage-content')
                ? \Illuminate\Support\Facades\DB::table('page_views')->where('day', '>=', now()->subDays(6)->toDateString())->selectRaw('count(*) as views, count(distinct visitor) as visitors')->first()
                : null,
            'recentActivity' => ActivityLog::with('user')
                ->when(! $user->can('view-activity-log'), fn ($q) => $q->where('user_id', $user->id))
                ->latest('created_at')->limit(6)->get(),
        ]);
    }
}
