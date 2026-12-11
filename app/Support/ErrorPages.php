<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * Teks halaman error. Disimpan di setting('errors') dan disalin ke berkas,
 * karena halaman 500/503 harus tetap tampil saat database tidak bisa diakses.
 */
class ErrorPages
{
    public const EDITABLE = [404, 500, 503];

    public const DEFAULTS = [
        404 => ['title' => 'Halaman tidak ditemukan', 'message' => 'Alamat yang Anda buka mungkin salah ketik, sudah dipindah, atau dihapus. Silakan kembali ke beranda atau gunakan menu di atas.', 'button' => 'Kembali ke beranda'],
        403 => ['title' => 'Akses ditolak', 'message' => 'Anda tidak memiliki izin untuk membuka halaman ini.', 'button' => 'Kembali ke beranda'],
        419 => ['title' => 'Sesi berakhir', 'message' => 'Halaman terlalu lama dibiarkan terbuka. Buka kembali halamannya lalu coba lagi.', 'button' => 'Buka kembali'],
        429 => ['title' => 'Terlalu banyak permintaan', 'message' => 'Mohon tunggu sebentar sebelum mencoba lagi.', 'button' => 'Kembali ke beranda'],
        500 => ['title' => 'Terjadi gangguan', 'message' => 'Website sedang mengalami gangguan teknis. Silakan coba lagi beberapa saat lagi.', 'button' => 'Coba lagi'],
        503 => ['title' => 'Sedang dalam perawatan', 'message' => 'Website sedang diperbarui dan akan kembali sebentar lagi. Terima kasih atas kesabarannya.', 'button' => 'Coba lagi'],
    ];

    public static function path(): string
    {
        return storage_path('app/error-pages.json');
    }

    /** @return array{title:string, message:string, button:string, name:string} */
    public static function get(int $code): array
    {
        $saved = [];
        try {
            if (File::exists(self::path())) {
                $saved = json_decode((string) File::get(self::path()), true) ?: [];
            }
        } catch (\Throwable) {
            $saved = [];
        }
        $default = self::DEFAULTS[$code] ?? self::DEFAULTS[500];
        $page = array_filter((array) ($saved['pages'][$code] ?? []), fn ($v) => is_string($v) && $v !== '');

        return $page + $default + ['name' => (string) ($saved['name'] ?? config('app.name'))];
    }

    /** Salin teks, nama sekolah, dan warna tema ke berkas agar halaman 500/503 tidak butuh database. */
    public static function sync(): void
    {
        try {
            File::ensureDirectoryExists(dirname(self::path()));
            File::put(self::path(), json_encode([
                'name' => (string) setting('identity.name', config('app.name')),
                'primary' => Theme::primary(),
                'accent' => Theme::accent(),
                'pages' => (array) setting('errors', []),
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        } catch (\Throwable) {
            // Berkas cadangan gagal ditulis: halaman error memakai teks bawaan.
        }
    }

    /** @return array{name:string, primary:string, accent:string} */
    public static function brand(): array
    {
        $saved = [];
        try {
            $saved = File::exists(self::path()) ? (json_decode((string) File::get(self::path()), true) ?: []) : [];
        } catch (\Throwable) {
        }
        $hex = fn ($v, $d) => is_string($v) && preg_match('/^#[0-9A-Fa-f]{6}$/', $v) ? $v : $d;

        return [
            'name' => (string) ($saved['name'] ?? config('app.name')),
            'primary' => $hex($saved['primary'] ?? null, Theme::PRIMARY),
            'accent' => $hex($saved['accent'] ?? null, Theme::ACCENT),
        ];
    }
}
