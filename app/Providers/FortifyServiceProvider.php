<?php

namespace App\Providers;

use App\Actions\Fortify\UpdateUserPassword;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        Fortify::loginView(fn () => view('auth.login'));
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));

        // Login: email + password, dan akun harus aktif.
        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', Str::lower((string) $request->input('email')))->first();

            if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
                return null; // Fortify memicu event Failed -> tercatat di log.
            }

            if (! $user->is_active) {
                ActivityLog::record('login_inactive', "Percobaan login akun nonaktif: {$user->email}", $user, $user);

                throw ValidationException::withMessages([
                    Fortify::username() => 'Akun Anda sedang dinonaktifkan. Hubungi Super Admin sekolah.',
                ]);
            }

            return $user;
        });

        RateLimiter::for('login', function (Request $request) {
            return [
                Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request)),
                Limit::perMinute(20)->by('ip|'.$request->ip()),
            ];
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id').'|'.$request->ip());
        });
    }
}
