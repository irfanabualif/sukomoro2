<?php

use App\Http\Controllers\GalleryController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\TrackController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('profil', [SiteController::class, 'profile'])->name('profile');
Route::get('guru-dan-karyawan', [SiteController::class, 'staff'])->name('staff');
Route::get('kegiatan', [NewsController::class, 'index'])->name('news.index');
Route::get('kegiatan/media-sosial', [NewsController::class, 'social'])->name('news.social');
Route::get('kegiatan/{slug}', [NewsController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('news.show');
Route::get('galeri', [GalleryController::class, 'index'])->name('gallery.index');
Route::get('galeri/{slug}', [GalleryController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('gallery.show');
Route::get('kebijakan-privasi', [LegalController::class, 'show'])->defaults('page', 'privasi')->name('legal.privacy');
Route::get('syarat-layanan', [LegalController::class, 'show'])->defaults('page', 'syarat')->name('legal.terms');
Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::post('t/klik', [TrackController::class, 'click'])->middleware('throttle:120,1')->name('track.click');
