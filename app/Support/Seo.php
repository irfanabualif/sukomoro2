<?php

namespace App\Support;

/**
 * Pengaturan mesin pencari dan Google (setting('seo')).
 */
class Seo
{
    public const DEFAULTS = [
        'title_format' => '{judul} · {nama_sekolah}',
        'home_title' => null,
        'description' => null,
        'share_image' => null,
        'google_verification' => null,
        'bing_verification' => null,
        'ga4_id' => null,
        'indexing' => true,
    ];

    public static function get(string $key): mixed
    {
        $seo = setting('seo', []);

        return is_array($seo) && array_key_exists($key, $seo) && $seo[$key] !== null && $seo[$key] !== ''
            ? $seo[$key]
            : self::DEFAULTS[$key];
    }

    public static function title(?string $pageTitle): string
    {
        $name = (string) setting('identity.name', config('app.name'));
        if ($pageTitle === null) {
            return (string) (self::get('home_title') ?: trim($name.' · '.setting('identity.level'), ' ·'));
        }

        return strtr((string) self::get('title_format'), [
            '{judul}' => $pageTitle,
            '{nama_sekolah}' => $name,
            '{nama_singkat}' => (string) setting('identity.short_name', $name),
        ]);
    }

    public static function description(?string $pageDescription): string
    {
        $text = $pageDescription ?: self::get('description') ?: setting('hero.subtitle') ?: setting('identity.name', config('app.name'));

        return \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $text))), 300);
    }

    public static function shareImage(?string $pageImage): ?string
    {
        return $pageImage ?: media_url(self::get('share_image') ?: setting('identity.logo_large_path'));
    }

    /** Situs boleh diindeks hanya di produksi dan jika tidak dimatikan dari pengaturan. */
    public static function indexable(): bool
    {
        return app()->isProduction() && (bool) self::get('indexing');
    }

    /** ID GA4 hanya dipasang di website produksi agar data uji tidak tercampur. */
    public static function ga4(): ?string
    {
        $id = self::get('ga4_id');

        return app()->isProduction() && is_string($id) && preg_match('/^G-[A-Z0-9]{4,16}$/', $id) ? $id : null;
    }
}
