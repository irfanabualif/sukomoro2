<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Kebijakan Privasi dan Syarat Layanan. Isinya bisa diubah di Pengaturan > Halaman hukum;
 * bila kosong dipakai draf bawaan di bawah. Token {sekolah}, {email}, {alamat_situs} diisi otomatis.
 */
class LegalPages
{
    public const PAGES = [
        'privasi' => ['key' => 'privacy', 'title' => 'Kebijakan Privasi'],
        'syarat' => ['key' => 'terms', 'title' => 'Syarat Layanan'],
    ];

    public static function markdown(string $key): string
    {
        $custom = setting('legal.'.$key);

        return filled($custom) ? $custom : self::defaults()[$key];
    }

    public static function html(string $key): string
    {
        $text = strtr(self::markdown($key), [
            '{sekolah}' => setting('identity.name', 'sekolah'),
            '{email}' => setting('contact.email') ?: 'email resmi sekolah',
            '{alamat_situs}' => url('/'),
        ]);

        return Str::markdown($text, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    /** @return array<string, string> */
    public static function defaults(): array
    {
        return [
            'privacy' => <<<'MD'
Kebijakan ini menjelaskan data apa yang dikumpulkan dan diolah oleh website {sekolah} ({alamat_situs}), untuk apa, dan bagaimana meminta penghapusannya.

## Pengunjung website

Website ini tidak memakai iklan, pelacak, atau alat analitik pihak ketiga. Server mencatat data teknis standar (alamat IP, jenis peramban, waktu akses) untuk keamanan dan pemecahan masalah. Cookie hanya dipakai untuk menjaga sesi dan keamanan formulir.

Jenis huruf dimuat dari Google Fonts. Pada halaman yang berisi video, gambar pratinjau dimuat dari server YouTube, dan videonya baru diputar (mode privasi ditingkatkan YouTube) setelah pengunjung menekan tombol putar.

## Pengguna dashboard

Untuk guru dan staf yang memiliki akun, kami menyimpan nama, email, peran, password dalam bentuk terenkripsi satu arah, pengaturan verifikasi dua langkah, serta catatan aktivitas (misalnya login dan perubahan konten) beserta alamat IP. Data ini hanya dipakai untuk mengelola website dan menjaga keamanannya.

## Data guru dan karyawan

Website menampilkan nama, gelar, jabatan, mata pelajaran, status kepegawaian, pendidikan, dan foto yang diberikan sekolah. Tempat/tanggal lahir, nomor Karpeg, NPWP, golongan, dan TMT tidak disimpan. NIP hanya ditampilkan bila sekolah dan pegawai yang bersangkutan sama-sama mengizinkan.

## Instagram dan Facebook sekolah

Website tersambung ke Halaman Facebook dan akun Instagram resmi {sekolah} dengan izin hanya-baca. Yang diambil adalah postingan milik akun sekolah sendiri: teks keterangan, foto, waktu posting, dan tautan ke postingan aslinya. Postingan baru tampil setelah disetujui Editor. Website tidak mengambil data pengikut, komentar, pesan, atau data pribadi orang lain, dan tidak memposting apa pun atas nama sekolah. Token akses disimpan terenkripsi dan dihapus saat sambungan diputus.

## Penghapusan data

Siapa pun dapat meminta penghapusan atau perbaikan data tentang dirinya (misalnya foto atau nama pada postingan) dengan mengirim email ke {email}, dengan subjek "Permintaan penghapusan data". Kami menindaklanjuti paling lambat 14 hari kerja dan memberi kabar setelah selesai. Postingan media sosial yang dihapus dari website juga bisa dihapus dari akun asli sekolah atas permintaan yang sama.

## Kontak

Pertanyaan tentang kebijakan ini dapat dikirim ke {email}.
MD,
            'terms' => <<<'MD'
Syarat ini berlaku untuk penggunaan website {sekolah} ({alamat_situs}).

## Isi website

Seluruh teks, foto, dan video di website ini adalah milik {sekolah} atau dipakai dengan izin, kecuali disebutkan lain. Isi boleh dibagikan untuk keperluan non-komersial dengan menyebut sumber dan menautkan halaman aslinya. Foto yang memuat murid tidak boleh diunduh ulang untuk dipakai di tempat lain tanpa izin sekolah.

## Konten dari media sosial

Sebagian kabar berasal dari Instagram dan Facebook resmi sekolah dan ditampilkan setelah ditinjau Editor. Tautan pada setiap postingan menuju akun asli sekolah. Penggunaan Instagram dan Facebook tunduk pada ketentuan masing-masing layanan.

## Akun dashboard

Akun dashboard hanya diberikan kepada guru dan staf yang ditunjuk sekolah. Pemilik akun wajib menjaga kerahasiaan password dan kode verifikasi dua langkah, serta bertanggung jawab atas konten yang diunggahnya. Konten dari Kontributor tampil setelah disetujui Editor. Sekolah dapat menonaktifkan akun yang disalahgunakan.

## Ketersediaan

Kami berusaha menjaga website tetap tersedia dan informasinya akurat, tetapi informasi resmi yang bersifat mengikat (misalnya jadwal atau pengumuman penerimaan murid) tetap mengacu pada pengumuman resmi sekolah.

## Perubahan dan kontak

Syarat ini dapat diperbarui sewaktu-waktu; versi terbaru selalu ada di halaman ini. Pertanyaan dapat dikirim ke {email}.
MD,
        ];
    }
}
