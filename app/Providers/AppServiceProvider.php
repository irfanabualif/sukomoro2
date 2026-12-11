<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Events\PasswordUpdatedViaController;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(\App\Support\SiteSettings::class);
    }

    public function boot(): void
    {
        \Carbon\Carbon::setLocale(config('app.locale'));

        Password::defaults(fn () => Password::min(10)->letters()->mixedCase()->numbers());

        Gate::define('manage-users', fn (User $user) => $user->isSuperAdmin());
        Gate::define('view-activity-log', fn (User $user) => $user->isSuperAdmin());
        Gate::define('manage-content', fn (User $user) => $user->hasRole(Role::SuperAdmin, Role::Editor));

        $this->registerActivityLogging();
    }

    private function registerActivityLogging(): void
    {
        Event::listen(Login::class, function (Login $event) {
            if ($event->user instanceof User) {
                session()->put('previous_login_at', $event->user->last_login_at?->toIso8601String());
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
                ActivityLog::record('login', 'Masuk ke dashboard', $event->user, $event->user);
            }
        });

        Event::listen(Logout::class, function (Logout $event) {
            if ($event->user instanceof User) {
                ActivityLog::record('logout', 'Keluar dari dashboard', $event->user, $event->user);
            }
        });

        Event::listen(Failed::class, function (Failed $event) {
            $email = (string) ($event->credentials['email'] ?? request()->input('email', ''));
            ActivityLog::record('login_failed', 'Email atau password salah untuk: '.mb_substr($email, 0, 120), null, null);
        });

        Event::listen(Lockout::class, function (Lockout $event) {
            $email = (string) $event->request->input('email', '');
            ActivityLog::record('login_locked', 'Terlalu banyak percobaan login untuk: '.mb_substr($email, 0, 120), null, null);
        });

        Event::listen(PasswordUpdatedViaController::class, fn ($e) => ActivityLog::record('password_changed', 'Mengganti password sendiri', $e->user, $e->user));
        Event::listen(TwoFactorAuthenticationConfirmed::class, fn ($e) => ActivityLog::record('2fa_enabled', 'Mengaktifkan verifikasi dua langkah', $e->user, $e->user));
        Event::listen(TwoFactorAuthenticationDisabled::class, fn ($e) => ActivityLog::record('2fa_disabled', 'Mematikan verifikasi dua langkah', $e->user, $e->user));
        Event::listen(RecoveryCodesGenerated::class, fn ($e) => ActivityLog::record('2fa_recovery_regenerated', 'Membuat ulang kode cadangan 2FA', $e->user, $e->user));
        Event::listen(TwoFactorAuthenticationFailed::class, fn ($e) => ActivityLog::record('2fa_failed', 'Kode verifikasi dua langkah salah', $e->user, $e->user));
    }
}
