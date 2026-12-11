<?php

use App\Support\SiteSettings;

if (! function_exists('setting')) {
    /** Ambil pengaturan situs, misal setting('identity.name'). */
    function setting(string $key, mixed $default = null): mixed
    {
        return app(SiteSettings::class)->get($key, $default);
    }
}

if (! function_exists('media_url')) {
    /**
     * URL untuk berkas gambar dari pengaturan/konten.
     * 'images/...' = berkas bawaan di public/, selain itu = unggahan di storage.
     */
    function media_url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return str_starts_with($path, 'images/') ? asset($path) : asset('storage/'.$path);
    }
}
