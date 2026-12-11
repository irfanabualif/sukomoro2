<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filter = $request->query('jenis');

        $logs = ActivityLog::with('user')
            ->when($filter === 'keamanan', fn ($q) => $q->whereIn('action', [
                'login_failed', 'login_locked', 'login_inactive', '2fa_failed', '2fa_disabled', '2fa_reset',
            ]))
            ->when($filter === 'login', fn ($q) => $q->whereIn('action', ['login', 'logout']))
            ->when($filter === 'pengguna', fn ($q) => $q->where('action', 'like', 'user_%'))
            ->latest('created_at')->latest('id')
            ->paginate(25)->withQueryString();

        return view('admin.activity', ['logs' => $logs, 'filter' => $filter]);
    }
}
