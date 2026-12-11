<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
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
            'recentActivity' => ActivityLog::with('user')
                ->when(! $user->can('view-activity-log'), fn ($q) => $q->where('user_id', $user->id))
                ->latest('created_at')->limit(6)->get(),
        ]);
    }
}
