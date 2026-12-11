<?php

use Database\Seeders\SchoolProfileSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Mengisi data awal profil sekolah (dari Bahan_Profil_Sekolah.pdf) satu kali.
 * Tidak menimpa apa pun jika data sudah ada, jadi aman dijalankan di staging dan production.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('settings')->exists() || DB::table('staff_members')->exists()) {
            return;
        }

        (new SchoolProfileSeeder)->run();
    }

    public function down(): void
    {
        // Data konten tidak dihapus otomatis.
    }
};
