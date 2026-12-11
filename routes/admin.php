<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\SecurityController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

// Dimuat dengan prefix /admin, nama admin.*, middleware web + auth + aktif + 2FA (lihat bootstrap/app.php).

Route::get('/', DashboardController::class)->name('dashboard');

Route::get('keamanan', [SecurityController::class, 'show'])->name('security');
Route::get('keamanan/konfirmasi', fn () => redirect()->route('admin.security'))
    ->middleware('password.confirm')
    ->name('security.confirm');

Route::middleware('can:manage-users')->group(function () {
    Route::get('pengguna', [UserController::class, 'index'])->name('users.index');
    Route::get('pengguna/tambah', [UserController::class, 'create'])->name('users.create');
    Route::post('pengguna', [UserController::class, 'store'])->name('users.store');
    Route::get('pengguna/{user}/ubah', [UserController::class, 'edit'])->name('users.edit');
    Route::put('pengguna/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::post('pengguna/{user}/reset-2fa', [UserController::class, 'resetTwoFactor'])->name('users.reset-2fa');
});

Route::get('log-aktivitas', ActivityLogController::class)
    ->middleware('can:view-activity-log')
    ->name('activity');
