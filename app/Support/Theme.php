<?php

namespace App\Support;

/**
 * Warna tema: satu warna utama (gelap) dan satu warna aksen.
 * Tingkatan lain (lebih gelap/terang) dihitung otomatis lalu dipasang sebagai variabel CSS,
 * menggantikan nilai bawaan di resources/css/app.css.
 */
class Theme
{
    public const PRIMARY = '#0F2A4A';
    public const ACCENT = '#C9A227';

    public static function primary(): string
    {
        return self::valid(setting('theme.primary')) ?? self::PRIMARY;
    }

    public static function accent(): string
    {
        return self::valid(setting('theme.accent')) ?? self::ACCENT;
    }

    public static function isDefault(): bool
    {
        return strcasecmp(self::primary(), self::PRIMARY) === 0 && strcasecmp(self::accent(), self::ACCENT) === 0;
    }

    /** Variabel CSS untuk <style>; kosong bila tema bawaan dipakai. */
    public static function css(): string
    {
        if (self::isDefault()) {
            return '';
        }
        $p = self::primary();
        $a = self::accent();
        $vars = [
            'navy-950' => self::mix($p, '#000000', 0.58),
            'navy-900' => self::mix($p, '#000000', 0.3),
            'navy-800' => $p,
            'navy-700' => self::mix($p, '#ffffff', 0.12),
            'navy-600' => self::mix($p, '#ffffff', 0.2),
            'navy-500' => self::mix($p, '#ffffff', 0.35),
            'gold-50' => self::mix($a, '#ffffff', 0.88),
            'gold-200' => self::mix($a, '#ffffff', 0.45),
            'gold-400' => self::mix($a, '#ffffff', 0.12),
            'gold-500' => $a,
            'gold-700' => self::readableOnWhite(self::mix($a, '#000000', 0.32)),
        ];

        return ':root{'.collect($vars)->map(fn ($v, $k) => "--color-{$k}:{$v}")->implode(';').'}';
    }

    public static function valid(mixed $hex): ?string
    {
        return is_string($hex) && preg_match('/^#[0-9a-f]{6}$/i', $hex) ? strtoupper($hex) : null;
    }

    /** Rasio kontras WCAG antara dua warna. */
    public static function contrast(string $a, string $b): float
    {
        $l1 = self::luminance($a);
        $l2 = self::luminance($b);

        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }

    public static function mix(string $a, string $b, float $amount): string
    {
        [$r1, $g1, $b1] = self::rgb($a);
        [$r2, $g2, $b2] = self::rgb($b);

        return sprintf('#%02X%02X%02X', round($r1 + ($r2 - $r1) * $amount), round($g1 + ($g2 - $g1) * $amount), round($b1 + ($b2 - $b1) * $amount));
    }

    private static function readableOnWhite(string $hex): string
    {
        while (self::contrast($hex, '#FFFFFF') < 4.5) {
            $hex = self::mix($hex, '#000000', 0.1);
        }

        return $hex;
    }

    private static function luminance(string $hex): float
    {
        $c = array_map(function ($v) {
            $v /= 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    /** @return array{0:int,1:int,2:int} */
    private static function rgb(string $hex): array
    {
        return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
    }
}
