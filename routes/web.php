<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $releaseFile = base_path('RELEASE');

    return view('segera', [
        'release' => is_file($releaseFile) ? trim(file_get_contents($releaseFile)) : null,
    ]);
})->name('beranda');
