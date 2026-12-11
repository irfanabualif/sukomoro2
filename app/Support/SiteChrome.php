<?php

namespace App\Support;

use App\Models\Page;
use Illuminate\Support\Carbon;

/**
 * Pengaturan header, footer (termasuk kredit), dan bar pengumuman.
 */
class SiteChrome
{
    public const HEADER = [
        'subtitle_mode' => 'location',   // location | custom | none
        'subtitle' => null,
        'sticky' => true,
        'cta_show' => true,
        'cta_label' => 'Hubungi kami',
        'cta_target' => 'phone',         // phone | whatsapp | contact | page:ID | url
        'cta_url' => null,
        'drawer_call' => true,
    ];

    public const FOOTER = [
        'show_logo' => true,
        'about' => null,
        'show_address' => true,
        'show_identity' => true,
        'show_nav' => true,
        'nav_title' => 'Jelajahi',
        'show_contact' => true,
        'contact_title' => 'Kontak',
        'show_socials' => true,
        'links_title' => 'Tautan penting',
        'links' => [],
        'copyright' => '© {tahun} {nama_sekolah}',
        'show_source' => true,
        'credit_show' => false,
        'credit_prefix' => 'Dikelola oleh',
        'credit_name' => null,
        'credit_url' => null,
    ];

    public const ANNOUNCEMENT = [
        'enabled' => false,
        'message' => null,
        'link_label' => null,
        'link_url' => null,
        'style' => 'gold',               // gold | navy | red | green
        'starts_at' => null,
        'ends_at' => null,
        'dismissible' => true,
        'scope' => 'all',                // all | home
    ];

    public const STYLES = ['gold' => 'Emas (sorotan)', 'navy' => 'Warna utama', 'red' => 'Merah (darurat)', 'green' => 'Hijau (kabar baik)'];

    public static function header(): array
    {
        return array_merge(self::HEADER, array_filter((array) setting('header', []), fn ($v) => $v !== null));
    }

    public static function footer(): array
    {
        return array_merge(self::FOOTER, array_filter((array) setting('footer', []), fn ($v) => $v !== null));
    }

    public static function announcementSettings(): array
    {
        return array_merge(self::ANNOUNCEMENT, array_filter((array) setting('announcement', []), fn ($v) => $v !== null));
    }

    /** Pengumuman yang sedang berlaku untuk halaman ini, atau null. */
    public static function announcement(): ?array
    {
        $a = self::announcementSettings();
        if (! $a['enabled'] || blank($a['message'])) {
            return null;
        }
        $now = now();
        if ($a['starts_at'] && $now->lt(Carbon::parse($a['starts_at']))) {
            return null;
        }
        if ($a['ends_at'] && $now->gt(Carbon::parse($a['ends_at']))) {
            return null;
        }
        if ($a['scope'] === 'home' && ! request()->routeIs('home')) {
            return null;
        }
        $a['link_url'] = self::safeLink($a['link_url']);
        // Pengumuman yang diubah muncul lagi walau versi sebelumnya sudah ditutup pengunjung.
        $a['key'] = substr(sha1($a['message'].'|'.$a['link_url'].'|'.$a['starts_at']), 0, 12);

        return $a;
    }

    /** [label, href, external] untuk tombol di header, atau null. */
    public static function headerButton(): ?array
    {
        $h = self::header();
        if (! $h['cta_show'] || blank($h['cta_label'])) {
            return null;
        }
        $contact = (array) setting('contact', []);
        $href = match (true) {
            $h['cta_target'] === 'phone' => filled($contact['phone'] ?? null) ? 'tel:'.preg_replace('/[^0-9+]/', '', $contact['phone']) : null,
            $h['cta_target'] === 'whatsapp' => filled($contact['whatsapp'] ?? null) ? 'https://wa.me/'.self::waNumber($contact['whatsapp']) : null,
            $h['cta_target'] === 'contact' => route('home').'#kontak',
            str_starts_with((string) $h['cta_target'], 'page:') => Page::published()->find((int) substr($h['cta_target'], 5))?->url(),
            $h['cta_target'] === 'url' => self::safeLink($h['cta_url']),
            default => null,
        };

        return $href ? [$h['cta_label'], $href, str_starts_with($href, 'https://wa.me') || (str_starts_with($href, 'https://') && ! str_starts_with($href, url('/')))] : null;
    }

    public static function subtitle(): ?string
    {
        $h = self::header();
        $c = (array) setting('contact', []);

        return match ($h['subtitle_mode']) {
            'custom' => $h['subtitle'],
            'none' => null,
            default => collect([$c['regency'] ?? null, $c['province'] ?? null])->filter()->implode(' · ') ?: null,
        };
    }

    public static function copyright(): string
    {
        return strtr((string) self::footer()['copyright'], [
            '{tahun}' => now()->year,
            '{nama_sekolah}' => setting('identity.name', config('app.name')),
            '{nama_singkat}' => setting('identity.short_name', setting('identity.name', config('app.name'))),
        ]);
    }

    /** Tautan aman: https:// atau alamat di website ini (/...). */
    public static function safeLink(?string $url): ?string
    {
        $url = trim((string) $url);
        if (preg_match('#^https://[^\s"<>]+$#', $url)) {
            return $url;
        }
        if (preg_match('#^/(?!/)[^\s"<>]*$#', $url)) {
            return url($url);
        }

        return null;
    }

    public static function isSafeLink(?string $url): bool
    {
        return self::safeLink($url) !== null;
    }

    public static function waNumber(string $number): string
    {
        $digits = preg_replace('/\D/', '', $number);

        return str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits;
    }
}
