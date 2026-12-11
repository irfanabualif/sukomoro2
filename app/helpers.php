<?php

use App\Support\SiteSettings;

if (! function_exists('setting')) {
    /** Ambil pengaturan situs, misal setting('identity.name'). */
    function setting(string $key, mixed $default = null): mixed
    {
        return app(SiteSettings::class)->get($key, $default);
    }
}
