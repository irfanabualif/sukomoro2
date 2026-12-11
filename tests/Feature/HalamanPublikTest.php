<?php

namespace Tests\Feature;

use App\Models\StaffMember;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HalamanPublikTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_menampilkan_data_sekolah_dari_database(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('SMP Negeri 2 Sukomoro')
            ->assertSee('Siti Nurhasanah, M.Pd.')
            ->assertSee('Mewujudkan Sekolah yang Berbudi Pekerti Luhur')
            ->assertSee('Jumat Bermakna')
            ->assertSee('(0351) 892893');
    }

    public function test_profil_menampilkan_identitas_visi_misi_tujuan(): void
    {
        $this->get('/profil')
            ->assertOk()
            ->assertSee('201 251 001 052')
            ->assertSee('0299/O/1982')
            ->assertSee('Indikator visi')
            ->assertSee('Meningkatkan prestasi akademik maupun non akademik.')
            ->assertSee('program pembiasaan dan program 7K');
    }

    public function test_halaman_guru_menampilkan_struktur_dan_semua_pegawai(): void
    {
        $response = $this->get('/guru-dan-karyawan')->assertOk()
            ->assertSee('Ketua Komite')
            ->assertSee('Muhamad Rifai H')
            ->assertSee('Kaur Kurikulum');

        foreach (StaffMember::all() as $person) {
            $response->assertSee($person->name);
        }
    }

    public function test_nip_tidak_tampil_sebelum_diizinkan(): void
    {
        $this->get('/guru-dan-karyawan')->assertDontSee('197105072008012017');

        // Setelah diizinkan global dan per orang, NIP tampil.
        app(SiteSettings::class)->set('display', ['show_nip' => true]);
        StaffMember::where('name', 'like', 'Siti%')->update(['show_nip' => true]);

        $this->get('/guru-dan-karyawan')->assertSee('197105072008012017');
    }

    public function test_pegawai_tersembunyi_tidak_tampil(): void
    {
        StaffMember::where('name', 'Suwito')->update(['is_visible' => false]);

        $this->get('/guru-dan-karyawan')->assertDontSee('>Suwito<', false);
    }

    public function test_data_awal_tidak_dobel_jika_migrasi_dijalankan_ulang(): void
    {
        $count = StaffMember::count();
        (include database_path('migrations/2026_12_12_000300_seed_initial_school_profile.php'))->up();

        $this->assertSame($count, StaffMember::count());
    }

    public function test_data_dapodik_logo_dan_sambutan_tampil(): void
    {
        $this->get('/')
            ->assertSee('20509346')
            ->assertSee('smpn2sukomoro@gmail.com')
            ->assertSee('images/logo-smpn2-sukomoro-160.png')
            ->assertSee('favicon.ico')
            ->assertSee('data-count="56"', false);

        $this->get('/profil')
            ->assertSee('Sambutan kepala sekolah')
            ->assertSee('Puji syukur kami panjatkan')
            ->assertSee('15.965');
    }

    public function test_migrasi_dapodik_tidak_menimpa_isian_yang_sudah_ada(): void
    {
        app(SiteSettings::class)->set('identity', array_merge(setting('identity'), ['accreditation' => 'Unggul']));

        (include database_path('migrations/2026_12_12_100000_update_school_profile_from_dapodik.php'))->up();

        $this->assertSame('Unggul', app(SiteSettings::class)->get('identity.accreditation'));
    }

    public function test_favicon_dan_logo_tersedia(): void
    {
        foreach (['favicon.ico', 'apple-touch-icon.png', 'site.webmanifest', 'images/logo-smpn2-sukomoro-160.png', 'images/logo-smpn2-sukomoro.webp'] as $file) {
            $this->assertFileExists(public_path($file));
        }
    }
}
