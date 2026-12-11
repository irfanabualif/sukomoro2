<?php

namespace App\Support;

/**
 * Susunan blok beranda: urutan, tampil/sembunyi, label kecil, dan judul tiap blok.
 * Disimpan di setting('home.sections'); blok baru di kode otomatis ditambahkan di akhir.
 * Token {nama_sekolah} dan {nama_singkat} di judul diisi otomatis.
 */
class HomeSections
{
    /** key => [nama di dashboard, label kecil, judul bawaan, keterangan] */
    public const DEFAULTS = [
        'hero' => ['Pembuka', null, null, 'Judul besar dan logo. Isinya diatur di Pengaturan > Beranda.'],
        'overview' => ['Sekilas sekolah', 'Sekilas sekolah', 'Mengenal {nama_singkat}.', 'Angka murid, akreditasi, guru, fasilitas, sambutan, dan visi.'],
        'news' => ['Kabar terbaru', 'Kabar terbaru', 'Dari sekolah, untuk orang tua dan masyarakat.', 'Tampil jika sudah ada kabar terbit.'],
        'staff' => ['Guru & karyawan', 'Guru & karyawan', 'Dibimbing pendidik yang berdedikasi.', 'Kepala urusan dan foto guru.'],
        'programs' => ['Program sekolah', 'Program sekolah', 'Karakter dibangun setiap hari, bukan sekali setahun.', 'Isi diatur di Pengaturan > Program sekolah.'],
        'gallery' => ['Galeri', 'Galeri', 'Momen yang kami simpan.', 'Tampil jika sudah ada album terbit.'],
        'social' => ['Media sosial', 'Dari media sosial', 'Kabar harian dari Instagram dan Facebook sekolah.', 'Tampil jika ada postingan yang disetujui.'],
        'contact' => ['Lokasi & kontak', 'Lokasi & kontak', 'Kunjungi atau hubungi kami.', 'Alamat, telepon, email, dan peta.'],
    ];

    /** @return array<int, array{key:string, name:string, visible:bool, label:?string, title:?string, hint:string}> */
    public static function all(bool $resolveTokens = true): array
    {
        $saved = collect(setting('home.sections', []))->keyBy('key');
        $order = $saved->keys()->filter(fn ($k) => isset(self::DEFAULTS[$k]))
            ->merge(array_keys(self::DEFAULTS))->unique()->values();
        // Pembuka selalu di paling atas.
        $order = collect(['hero'])->merge($order->reject(fn ($k) => $k === 'hero'));

        return $order->map(function ($key) use ($saved, $resolveTokens) {
            [$name, $label, $title, $hint] = self::DEFAULTS[$key];
            $row = $saved->get($key, []);
            $title = filled($row['title'] ?? null) ? $row['title'] : $title;

            return [
                'key' => $key,
                'name' => $name,
                'visible' => $key === 'hero' ? true : (bool) ($row['visible'] ?? true),
                'label' => filled($row['label'] ?? null) ? $row['label'] : $label,
                'title' => $resolveTokens ? self::tokens($title) : $title,
                'hint' => $hint,
            ];
        })->all();
    }

    public static function tokens(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        return strtr($text, [
            '{nama_sekolah}' => (string) setting('identity.name', ''),
            '{nama_singkat}' => (string) (setting('identity.short_name') ?: setting('identity.name', '')),
        ]);
    }
}
