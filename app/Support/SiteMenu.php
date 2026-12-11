<?php

namespace App\Support;

use App\Models\Page;

/**
 * Menu utama website (header, laci HP, navigasi bawah, footer). Diatur di Pengaturan > Menu.
 * Tujuan: halaman bawaan (route:...), halaman buatan (page:id), atau tautan luar (url).
 */
class SiteMenu
{
    /** key => [label bawaan, nama route atau fragmen, ikon] */
    public const BUILT_IN = [
        'home' => ['Beranda', 'home', 'home'],
        'profile' => ['Profil Sekolah', 'profile', 'building'],
        'news' => ['Kegiatan', 'news.index', 'news'],
        'gallery' => ['Galeri', 'gallery.index', 'image'],
        'staff' => ['Guru & Karyawan', 'staff', 'users'],
        'contact' => ['Kontak', 'home#kontak', 'call'],
        'social' => ['Media Sosial', 'news.social', 'share'],
    ];

    /** Pilihan yang tersedia tetapi tidak masuk menu bawaan. */
    private const OPTIONAL = ['social'];

    public const MAX = 8;

    /** @return array<int, array{type:string, value:string, label:string}> */
    public static function stored(): array
    {
        $saved = setting('menu');
        if (is_array($saved) && $saved !== []) {
            return $saved;
        }

        return collect(self::BUILT_IN)->except(self::OPTIONAL)->map(fn ($v, $k) => ['type' => 'route', 'value' => $k, 'label' => $v[0], 'bottom' => $k !== 'staff'])->values()->all();
    }

    /** @return array<int, array{0:string, 1:string, 2:bool, 3:string, 4:bool, 5:bool}> [label, href, aktif, ikon, keluar, navigasi bawah] */
    public static function items(): array
    {
        $pages = Page::published()->whereIn('id', collect(self::stored())->where('type', 'page')->pluck('value'))->get()->keyBy('id');

        return collect(self::stored())->map(function ($item) use ($pages) {
            $label = $item['label'];
            $bottom = (bool) ($item['bottom'] ?? false);
            if ($item['type'] === 'route' && isset(self::BUILT_IN[$item['value']])) {
                [, $route, $icon] = self::BUILT_IN[$item['value']];
                [$name, $fragment] = array_pad(explode('#', $route, 2), 2, null);
                $active = ! $fragment && (request()->routeIs($name) || ($name !== 'home' && request()->routeIs(str_replace('.index', '', $name).'.*')));

                return [$label, route($name).($fragment ? '#'.$fragment : ''), $active, $icon, false, $bottom];
            }
            if ($item['type'] === 'page' && ($page = $pages->get((int) $item['value']))) {
                return [$label, $page->url(), request()->is($page->slug), 'file', false, $bottom];
            }
            if ($item['type'] === 'url' && str_starts_with((string) $item['value'], 'https://')) {
                return [$label, $item['value'], false, 'external', true, $bottom];
            }

            return null;
        })->filter()->values()->all();
    }
}
