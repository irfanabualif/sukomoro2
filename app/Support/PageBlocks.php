<?php

namespace App\Support;

use App\Models\Album;
use App\Models\AlbumItem;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Jenis blok halaman, nilai awalnya, dan pembersih isian dari editor.
 * Semua isian dari browser dianggap tidak tepercaya: diketik ulang ke bentuk yang diizinkan saja.
 */
class PageBlocks
{
    /** type => [nama, keterangan] — urutan ini dipakai di menu "Tambah blok". */
    public const TYPES = [
        'text' => ['Teks', 'Subjudul dan paragraf'],
        'image' => ['Gambar', 'Satu foto dengan keterangan'],
        'image_text' => ['Gambar + teks', 'Foto di samping tulisan'],
        'steps' => ['Jadwal / langkah', 'Urutan tanggal atau tahapan'],
        'faq' => ['Tanya jawab', 'Pertanyaan yang bisa dibuka-tutup'],
        'files' => ['Berkas unduhan', 'PDF, Word, Excel, dan sebagainya'],
        'cta' => ['Ajakan', 'Kotak sorotan dengan tombol'],
        'video' => ['Video YouTube', 'Tempel tautan video'],
        'album' => ['Album galeri', 'Tampilkan album dari Galeri'],
    ];

    public const FILE_TYPES = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png'];

    /** @return array<string, mixed> */
    public static function blank(string $type): array
    {
        return match ($type) {
            'text' => ['heading' => '', 'body' => ''],
            'image' => ['path' => '', 'caption' => '', 'wide' => false],
            'image_text' => ['path' => '', 'heading' => '', 'body' => '', 'side' => 'left'],
            'steps', 'faq', 'files' => ['heading' => '', 'items' => []],
            'cta' => ['heading' => '', 'body' => '', 'button_label' => '', 'button_url' => ''],
            'video' => ['url' => '', 'caption' => ''],
            'album' => ['album_id' => null],
        };
    }

    /**
     * @param  mixed  $raw  JSON dari editor
     * @return array<int, array{id:string, type:string, data:array}>
     */
    public static function clean(mixed $raw): array
    {
        $blocks = is_string($raw) ? json_decode($raw, true) : $raw;
        if (! is_array($blocks)) {
            throw ValidationException::withMessages(['blocks' => 'Isi halaman tidak terbaca. Muat ulang halaman lalu coba lagi.']);
        }
        if (count($blocks) > 60) {
            throw ValidationException::withMessages(['blocks' => 'Paling banyak 60 blok per halaman.']);
        }

        $clean = [];
        foreach (array_values($blocks) as $i => $block) {
            $type = $block['type'] ?? null;
            if (! is_array($block) || ! isset(self::TYPES[$type])) {
                continue;
            }
            $d = (array) ($block['data'] ?? []);
            $data = match ($type) {
                'text' => ['heading' => self::str($d, 'heading', 150), 'body' => self::str($d, 'body', 20000)],
                'image' => ['path' => self::path($d['path'] ?? null), 'caption' => self::str($d, 'caption', 200), 'wide' => (bool) ($d['wide'] ?? false)],
                'image_text' => ['path' => self::path($d['path'] ?? null), 'heading' => self::str($d, 'heading', 150), 'body' => self::str($d, 'body', 5000),
                    'side' => ($d['side'] ?? '') === 'right' ? 'right' : 'left'],
                'steps' => ['heading' => self::str($d, 'heading', 150), 'items' => self::items($d, 30, fn ($it) => [
                    'title' => self::str($it, 'title', 150), 'date' => self::str($it, 'date', 60), 'body' => self::str($it, 'body', 1000)], 'title')],
                'faq' => ['heading' => self::str($d, 'heading', 150), 'items' => self::items($d, 40, fn ($it) => [
                    'q' => self::str($it, 'q', 250), 'a' => self::str($it, 'a', 3000)], 'q')],
                'files' => ['heading' => self::str($d, 'heading', 150), 'items' => self::items($d, 40, fn ($it) => [
                    'label' => self::str($it, 'label', 150), 'path' => self::path($it['path'] ?? null, 'pages/files/'),
                    'size' => max(0, (int) ($it['size'] ?? 0)), 'ext' => self::ext($it['path'] ?? '')], 'path')],
                'cta' => ['heading' => self::str($d, 'heading', 150), 'body' => self::str($d, 'body', 500),
                    'button_label' => self::str($d, 'button_label', 40), 'button_url' => self::link($d['button_url'] ?? null)],
                'video' => ['url' => self::str($d, 'url', 255), 'video_id' => AlbumItem::youtubeId($d['url'] ?? null), 'caption' => self::str($d, 'caption', 200)],
                'album' => ['album_id' => Album::whereKey((int) ($d['album_id'] ?? 0))->exists() ? (int) $d['album_id'] : null],
            };

            if ($type === 'video' && $data['url'] !== '' && ! $data['video_id']) {
                throw ValidationException::withMessages(['blocks' => 'Blok video nomor '.($i + 1).': tautan bukan video YouTube.']);
            }
            if ($type === 'cta' && ($d['button_url'] ?? '') !== '' && ! $data['button_url']) {
                throw ValidationException::withMessages(['blocks' => 'Blok ajakan nomor '.($i + 1).': alamat tombol harus diawali https:// atau / (halaman di website ini).']);
            }

            $clean[] = ['id' => preg_match('/^[a-z0-9]{6,20}$/', (string) ($block['id'] ?? '')) ? $block['id'] : Str::lower(Str::random(10)), 'type' => $type, 'data' => $data];
        }

        return $clean;
    }

    public static function markdown(?string $text): string
    {
        return Str::markdown((string) $text, ['html_input' => 'strip', 'allow_unsafe_links' => false, 'max_nesting_level' => 10]);
    }

    /** @return array<int, string> semua berkas yang dipakai blok, untuk membersihkan berkas yatim */
    public static function paths(array $blocks): array
    {
        $paths = [];
        foreach ($blocks as $b) {
            $paths[] = $b['data']['path'] ?? null;
            foreach ($b['data']['items'] ?? [] as $it) {
                $paths[] = $it['path'] ?? null;
            }
        }

        return array_values(array_filter($paths));
    }

    private static function str(array $d, string $key, int $max): string
    {
        return Str::limit(trim(str_replace("\r\n", "\n", (string) ($d[$key] ?? ''))), $max, '');
    }

    /** Hanya berkas unggahan modul Halaman; selain itu dibuang. */
    private static function path(mixed $path, string $prefix = 'pages/'): string
    {
        $path = (string) $path;

        return str_starts_with($path, $prefix) && ! str_contains($path, '..') && preg_match('#^[a-z0-9/_.-]+$#i', $path) ? $path : '';
    }

    private static function ext(string $path): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($ext, self::FILE_TYPES, true) ? $ext : '';
    }

    private static function link(mixed $url): string
    {
        $url = trim((string) $url);

        return preg_match('#^(https://[^\s"<>]+|/[a-z0-9/_\#?=&.-]*)$#i', $url) ? Str::limit($url, 255, '') : '';
    }

    private static function items(array $d, int $max, callable $map, string $required): array
    {
        return collect(array_slice((array) ($d['items'] ?? []), 0, $max))
            ->filter(fn ($it) => is_array($it))->map($map)
            ->filter(fn ($it) => $it[$required] !== '')->values()->all();
    }
}
