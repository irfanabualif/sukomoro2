<?php

use App\Http\Controllers\NewsController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('profil', [SiteController::class, 'profile'])->name('profile');
Route::get('guru-dan-karyawan', [SiteController::class, 'staff'])->name('staff');
Route::get('kegiatan', [NewsController::class, 'index'])->name('news.index');
Route::get('kegiatan/{slug}', [NewsController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('news.show');
