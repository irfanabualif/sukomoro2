<?php

use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('profil', [SiteController::class, 'profile'])->name('profile');
Route::get('guru-dan-karyawan', [SiteController::class, 'staff'])->name('staff');
