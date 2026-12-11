<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $pending = ! is_null($user->two_factor_secret) && is_null($user->two_factor_confirmed_at);

        return view('admin.security', [
            'user' => $user,
            'passwordConfirmed' => time() - (int) $request->session()->get('auth.password_confirmed_at', 0) < (int) config('auth.password_timeout', 10800),
            'twoFactorPending' => $pending,
            'qrSvg' => $pending ? $user->twoFactorQrCodeSvg() : null,
            'setupKey' => $pending ? decrypt($user->two_factor_secret) : null,
            'showRecoveryCodes' => $user->hasConfirmedTwoFactor()
                && in_array(session('status'), ['two-factor-authentication-confirmed', 'recovery-codes-generated'], true),
        ]);
    }
}
