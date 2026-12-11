<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Super Admin dan Editor wajib memakai verifikasi dua langkah.
 * Sebelum aktif, mereka hanya bisa membuka halaman Keamanan akun.
 */
class EnsureTwoFactorIsSetUp
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->mustSetUpTwoFactor() && ! $request->routeIs('admin.security*')) {
            return redirect()->route('admin.security')
                ->with('warning', 'Aktifkan verifikasi dua langkah terlebih dahulu untuk melanjutkan. Ini wajib bagi Super Admin dan Editor.');
        }

        return $next($request);
    }
}
