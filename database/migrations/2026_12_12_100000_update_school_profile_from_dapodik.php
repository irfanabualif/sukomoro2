<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Arr;

/**
 * Melengkapi profil dengan data resmi Data Pokok Kemendikdasmen (semester 2026/2027 Gasal),
 * logo sekolah, dan draf sambutan kepala sekolah.
 * Hanya mengisi kolom yang masih kosong, jadi tidak menimpa isian dari dashboard.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->fill('identity', [
            'npsn' => '20509346',
            'accreditation' => 'A',
            'study_time' => 'Pagi, 5 hari sekolah',
            'curriculum' => null,
            'logo_path' => 'images/logo-smpn2-sukomoro-160.png',
            'logo_large_path' => 'images/logo-smpn2-sukomoro.webp',
        ]);

        $this->fill('contact', [
            'email' => 'smpn2sukomoro@gmail.com',
            'latitude' => -7.6539,
            'longitude' => 111.3716,
        ]);

        $this->fill('stats', [
            'students_male' => 43,
            'students_female' => 13,
            'study_groups' => 3,
            'source' => 'Data Pokok Pendidikan Kemendikdasmen',
            'source_url' => 'https://sekolah.data.kemendikdasmen.go.id/profil-sekolah/002967F4-8B18-E111-8DCC-7972D9349854',
            'period' => 'Semester 2026/2027 Gasal',
        ]);

        $this->fill('facilities', [
            'classrooms' => 12,
            'laboratories' => 4,
            'libraries' => 1,
            'land_area_m2' => 15965,
            'electricity' => 'PLN 5.500 VA',
            'internet' => 'Dedicated',
        ]);

        $this->fill('welcome', [
            'heading' => 'Bersama membangun generasi berbudi pekerti luhur',
            'greeting' => 'Assalamu\'alaikum warahmatullahi wabarakatuh, salam sejahtera bagi kita semua.',
            'paragraphs' => [
                'Puji syukur kami panjatkan ke hadirat Tuhan Yang Maha Esa. Selamat datang di website resmi SMP Negeri 2 Sukomoro. Melalui laman ini kami ingin berbagi informasi tentang sekolah, kegiatan, dan perkembangan putra-putri kita secara terbuka kepada orang tua, alumni, dan masyarakat.',
                'Sejak berdiri pada tahun 1982, SMP Negeri 2 Sukomoro terus berupaya mewujudkan sekolah yang berbudi pekerti luhur, unggul dalam prestasi, berteknologi kreatif, dan berbudaya lingkungan. Pembiasaan pagi, Jumat Bermakna, tahfidz, dan pembelajaran berbasis projek kami jalankan agar setiap murid tumbuh cerdas sekaligus berakhlak mulia.',
                'Kami percaya pendidikan adalah kerja bersama. Terima kasih atas kepercayaan dan dukungan Bapak/Ibu orang tua serta seluruh pihak. Mari terus bergandengan tangan mendampingi anak-anak kita menjadi generasi yang siap menghadapi masa depan.',
            ],
            'closing' => 'Wassalamu\'alaikum warahmatullahi wabarakatuh.',
        ]);
    }

    public function down(): void
    {
        // Data konten tidak dihapus otomatis.
    }

    /** Isi hanya kunci yang belum ada atau masih kosong. */
    private function fill(string $key, array $defaults): void
    {
        $setting = Setting::firstOrNew(['key' => $key]);
        $current = $setting->value ?? [];

        foreach ($defaults as $field => $value) {
            if (Arr::get($current, $field) === null || Arr::get($current, $field) === '' || Arr::get($current, $field) === []) {
                Arr::set($current, $field, $value);
            }
        }

        $setting->value = $current;
        $setting->save();
    }
};
