<?php

use App\Http\Middleware\EnsureTwoFactorIsSetUp;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware(['web', 'auth', 'active', 'two-factor-setup'])
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));

            // Halaman buatan (/spmb, /ekstrakurikuler, ...) didaftarkan PALING AKHIR agar tidak menutupi rute lain.
            Route::middleware('web')->get('{slug}', [\App\Http\Controllers\PageController::class, 'show'])
                ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('page.show');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [\App\Http\Middleware\RecordPageView::class]);
        // Catatan klik dikirim lewat navigator.sendBeacon tanpa token formulir; isinya hanya statistik.
        $middleware->validateCsrfTokens(except: ['t/klik']);
        // Hosting cPanel berada di balik proxy; percayai header HTTPS-nya.
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'active' => EnsureUserIsActive::class,
            'two-factor-setup' => EnsureTwoFactorIsSetUp::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Unggahan melebihi post_max_size server: kembali ke formulir dengan pesan, bukan halaman 413.
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            return redirect()->to(url()->previous(route('admin.dashboard')))
                ->with('error', 'Berkas terlalu besar untuk diunggah. Maksimal '.\App\Support\ImageStore::maxLabel().'; perkecil foto lalu coba lagi.');
        });
    })->create();
