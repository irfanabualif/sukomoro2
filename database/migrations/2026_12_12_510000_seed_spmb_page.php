<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Halaman contoh SPMB (penerimaan murid baru) sebagai DRAF: kerangka siap diisi operator.
 * Tidak menimpa apa pun; dilewati bila alamat /spmb sudah ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('pages')->where('slug', 'spmb')->exists()) {
            return;
        }
        $id = fn () => Str::lower(Str::random(10));
        $blocks = [
            ['id' => $id(), 'type' => 'text', 'data' => ['heading' => 'Tentang SPMB', 'body' => "Sistem Penerimaan Murid Baru (SPMB) dilaksanakan mengikuti petunjuk teknis Dinas Pendidikan Kabupaten Magetan. Halaman ini memuat jadwal, persyaratan, dan dokumen yang perlu disiapkan orang tua.\n\nInformasi resmi yang bersifat mengikat tetap mengacu pada pengumuman dinas dan sekolah."]],
            ['id' => $id(), 'type' => 'steps', 'data' => ['heading' => 'Jadwal', 'items' => [
                ['title' => 'Sosialisasi kepada orang tua', 'date' => 'Tanggal menyusul', 'body' => ''],
                ['title' => 'Pendaftaran', 'date' => 'Tanggal menyusul', 'body' => 'Isi sesuai juknis dinas, termasuk tempat dan cara mendaftar.'],
                ['title' => 'Verifikasi berkas', 'date' => 'Tanggal menyusul', 'body' => ''],
                ['title' => 'Pengumuman hasil', 'date' => 'Tanggal menyusul', 'body' => ''],
                ['title' => 'Daftar ulang', 'date' => 'Tanggal menyusul', 'body' => ''],
            ]]],
            ['id' => $id(), 'type' => 'text', 'data' => ['heading' => 'Persyaratan umum', 'body' => "- Lulus SD/MI atau sederajat\n- Usia sesuai ketentuan juknis\n- Kartu Keluarga dan akta kelahiran\n- Dokumen pendukung sesuai jalur yang dipilih"]],
            ['id' => $id(), 'type' => 'files', 'data' => ['heading' => 'Dokumen', 'items' => []]],
            ['id' => $id(), 'type' => 'faq', 'data' => ['heading' => 'Pertanyaan umum', 'items' => [
                ['q' => 'Kapan pendaftaran dibuka?', 'a' => 'Jadwal resmi diumumkan setelah juknis dari Dinas Pendidikan terbit. Pantau halaman ini dan media sosial sekolah.'],
                ['q' => 'Ke mana bertanya jika ada kendala?', 'a' => 'Hubungi tata usaha sekolah pada jam layanan, atau datang langsung ke sekolah.'],
            ]]],
            ['id' => $id(), 'type' => 'cta', 'data' => ['heading' => 'Ada pertanyaan tentang pendaftaran?', 'body' => 'Tim tata usaha siap membantu pada jam layanan sekolah.', 'button_label' => 'Lihat kontak sekolah', 'button_url' => '/#kontak']],
        ];

        DB::table('pages')->insert([
            'title' => 'SPMB',
            'slug' => 'spmb',
            'label' => 'Penerimaan murid baru',
            'summary' => 'Informasi Sistem Penerimaan Murid Baru: jadwal, persyaratan, dan dokumen.',
            'blocks' => json_encode($blocks),
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('pages')->where('slug', 'spmb')->where('status', 'draft')->delete();
    }
};
