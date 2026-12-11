<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AlbumController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrgStructureController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SocialController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\StatsController;
use App\Http\Controllers\Admin\SecurityController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

// Dimuat dengan prefix /admin, nama admin.*, middleware web + auth + aktif + 2FA (lihat bootstrap/app.php).

Route::get('/', DashboardController::class)->name('dashboard');

Route::get('keamanan', [SecurityController::class, 'show'])->name('security');
Route::get('keamanan/konfirmasi', fn () => redirect()->route('admin.security'))
    ->middleware('password.confirm')
    ->name('security.confirm');

Route::middleware('can:manage-content')->group(function () {
    Route::get('statistik', [StatsController::class, 'index'])->name('stats');
    Route::get('statistik/unduh', [StatsController::class, 'export'])->name('stats.export');
});

Route::middleware('can:manage-users')->group(function () {
    Route::get('pengguna', [UserController::class, 'index'])->name('users.index');
    Route::get('pengguna/tambah', [UserController::class, 'create'])->name('users.create');
    Route::post('pengguna', [UserController::class, 'store'])->name('users.store');
    Route::get('pengguna/{user}/ubah', [UserController::class, 'edit'])->name('users.edit');
    Route::put('pengguna/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::post('pengguna/{user}/reset-2fa', [UserController::class, 'resetTwoFactor'])->name('users.reset-2fa');
});

// Kegiatan & Berita: semua peran boleh menulis; hak per tulisan diatur PostPolicy.
Route::get('kegiatan', [PostController::class, 'index'])->name('posts.index');
Route::get('kegiatan/tulis', [PostController::class, 'create'])->name('posts.create');
Route::post('kegiatan', [PostController::class, 'store'])->name('posts.store');
Route::post('kegiatan/gambar', [PostController::class, 'uploadMedia'])->middleware('throttle:30,1')->name('posts.media');
Route::get('kegiatan/{post}/ubah', [PostController::class, 'edit'])->name('posts.edit');
Route::get('kegiatan/{post}/pratinjau', [PostController::class, 'preview'])->name('posts.preview');
Route::put('kegiatan/{post}', [PostController::class, 'update'])->name('posts.update');
Route::delete('kegiatan/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
Route::post('kegiatan/{post}/terbitkan', [PostController::class, 'publish'])->name('posts.publish');
Route::post('kegiatan/{post}/kembalikan', [PostController::class, 'returnForRevision'])->name('posts.return');
Route::post('kegiatan/{post}/tarik', [PostController::class, 'unpublish'])->name('posts.unpublish');

// Galeri: alur sama dengan Kegiatan; foto diunggah satu per satu lewat JSON.
Route::get('galeri', [AlbumController::class, 'index'])->name('albums.index');
Route::get('galeri/baru', [AlbumController::class, 'create'])->name('albums.create');
Route::post('galeri', [AlbumController::class, 'store'])->name('albums.store');
Route::get('galeri/{album}/ubah', [AlbumController::class, 'edit'])->name('albums.edit');
Route::get('galeri/{album}/pratinjau', [AlbumController::class, 'preview'])->name('albums.preview');
Route::put('galeri/{album}', [AlbumController::class, 'update'])->name('albums.update');
Route::delete('galeri/{album}', [AlbumController::class, 'destroy'])->name('albums.destroy');
Route::post('galeri/{album}/foto', [AlbumController::class, 'upload'])->middleware('throttle:240,1')->name('albums.upload');
Route::post('galeri/{album}/terbitkan', [AlbumController::class, 'publish'])->name('albums.publish');
Route::post('galeri/{album}/kembalikan', [AlbumController::class, 'returnForRevision'])->name('albums.return');
Route::post('galeri/{album}/tarik', [AlbumController::class, 'unpublish'])->name('albums.unpublish');

// Media Sosial: Editor meninjau antrean; menyambungkan akun Meta hanya Super Admin.
Route::middleware('can:manage-content')->group(function () {
    Route::get('media-sosial', [SocialController::class, 'index'])->name('social.index');
    Route::post('media-sosial/tinjau', [SocialController::class, 'review'])->name('social.review');
    Route::post('media-sosial/opsi', [SocialController::class, 'options'])->name('social.options');
    Route::post('media-sosial/ambil', [SocialController::class, 'sync'])->middleware('throttle:6,1')->name('social.sync');
});
Route::middleware('can:manage-users')->group(function () {
    Route::get('media-sosial/sambungan', [SocialController::class, 'setup'])->name('social.setup');
    Route::put('media-sosial/aplikasi', [SocialController::class, 'saveApp'])->name('social.app');
    Route::post('media-sosial/sambungkan', [SocialController::class, 'connect'])->name('social.connect');
    Route::get('media-sosial/kembali', [SocialController::class, 'callback'])->name('social.callback');
    Route::post('media-sosial/pilih-halaman', [SocialController::class, 'choosePage'])->name('social.page');
    Route::delete('media-sosial/sambungan', [SocialController::class, 'disconnect'])->name('social.disconnect');
});

Route::get('log-aktivitas', ActivityLogController::class)
    ->middleware('can:view-activity-log')
    ->name('activity');

Route::middleware('can:manage-content')->group(function () {
    Route::get('guru-karyawan', [StaffController::class, 'index'])->name('staff.index');
    Route::get('guru-karyawan/tambah', [StaffController::class, 'create'])->name('staff.create');
    Route::post('guru-karyawan', [StaffController::class, 'store'])->name('staff.store');
    Route::get('guru-karyawan/{staff}/ubah', [StaffController::class, 'edit'])->name('staff.edit');
    Route::put('guru-karyawan/{staff}', [StaffController::class, 'update'])->name('staff.update');
    Route::delete('guru-karyawan/{staff}', [StaffController::class, 'destroy'])->name('staff.destroy');
    Route::post('guru-karyawan/{staff}/geser', [StaffController::class, 'move'])->name('staff.move');

    Route::get('halaman', [PageController::class, 'index'])->name('pages.index');
    Route::get('halaman/baru', [PageController::class, 'create'])->name('pages.create');
    Route::post('halaman', [PageController::class, 'store'])->name('pages.store');
    Route::post('halaman/unggah', [PageController::class, 'upload'])->middleware('throttle:120,1')->name('pages.upload');
    Route::get('halaman/{page}/ubah', [PageController::class, 'edit'])->name('pages.edit');
    Route::get('halaman/{page}/pratinjau', [PageController::class, 'preview'])->name('pages.preview');
    Route::put('halaman/{page}', [PageController::class, 'update'])->name('pages.update');
    Route::delete('halaman/{page}', [PageController::class, 'destroy'])->name('pages.destroy');

    Route::get('struktur-organisasi', [OrgStructureController::class, 'edit'])->name('structure.edit');
    Route::put('struktur-organisasi', [OrgStructureController::class, 'update'])->name('structure.update');

    Route::get('pengaturan', fn () => redirect()->route('admin.settings.edit', 'identitas'))->name('settings.index');
    Route::get('pengaturan/contoh-error/{code}', [SettingsController::class, 'previewError'])->whereIn('code', ['500', '503'])->name('settings.error-preview');
    Route::get('pengaturan/{section}', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('pengaturan/{section}', [SettingsController::class, 'update'])->name('settings.update');
});
