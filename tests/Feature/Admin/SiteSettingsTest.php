<?php

namespace Tests\Feature\Admin;

use App\Models\StaffMember;
use App\Models\User;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function editor(): User
    {
        return User::factory()->editor()->withTwoFactor()->create();
    }

    private function setting(string $key): mixed
    {
        return app(SiteSettings::class)->get($key);
    }

    public function test_semua_bagian_pengaturan_bisa_dibuka(): void
    {
        $this->actingAs($this->editor());
        $this->get('/admin/pengaturan')->assertRedirect('/admin/pengaturan/identitas');

        foreach (['identitas', 'kontak', 'beranda', 'sambutan', 'visi-misi', 'program', 'data-sekolah', 'tampilan'] as $section) {
            $this->get("/admin/pengaturan/{$section}")->assertOk();
        }
        $this->get('/admin/pengaturan/rahasia')->assertNotFound();
    }

    public function test_mengubah_identitas_dan_mengunggah_logo(): void
    {
        Storage::fake('public');

        $this->actingAs($this->editor())->put('/admin/pengaturan/identitas', [
            'name' => 'SMP Negeri 2 Sukomoro Magetan',
            'short_name' => 'SMPN 2 Sukomoro',
            'npsn' => '20509346',
            'accreditation' => 'A',
            'founded_year' => '1982',
            'logo' => UploadedFile::fake()->image('logo.png', 900, 1000),
        ])->assertRedirect('/admin/pengaturan/identitas')->assertSessionHasNoErrors();

        $identity = $this->setting('identity');
        $this->assertSame('SMP Negeri 2 Sukomoro Magetan', $identity['name']);
        $this->assertSame(1982, $identity['founded_year']);
        $this->assertSame('0299/O/1982', $identity['sk_number'] ?? '0299/O/1982');
        foreach ([$identity['logo_path'], $identity['logo_large_path'], ...array_values($identity['icon_paths'])] as $path) {
            Storage::disk('public')->assertExists($path);
        }
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($identity['icon_paths']['apple']));
        $this->assertSame([180, 180], [$w, $h]);

        $this->get('/')->assertSee('SMP Negeri 2 Sukomoro Magetan')->assertSee(media_url($identity['icon_paths']['32']));

        // Kembali ke logo bawaan menghapus berkas unggahan.
        $this->put('/admin/pengaturan/identitas', ['name' => 'SMP Negeri 2 Sukomoro', 'reset_logo' => '1']);
        $this->assertSame('images/logo-smpn2-sukomoro-160.png', $this->setting('identity.logo_path'));
        Storage::disk('public')->assertMissing($identity['logo_large_path']);
    }

    public function test_validasi_identitas_dan_kontak(): void
    {
        $this->actingAs($this->editor());

        $this->put('/admin/pengaturan/identitas', ['name' => '', 'npsn' => '123'])->assertSessionHasErrors(['name', 'npsn']);
        $this->put('/admin/pengaturan/kontak', [
            'instagram' => 'instagram.com/sekolah',
            'email' => 'bukan-email',
            'latitude' => '-7.65',
        ])->assertSessionHasErrors(['instagram', 'email', 'longitude']);
    }

    public function test_kontak_dan_media_sosial_tampil_di_website(): void
    {
        $this->actingAs($this->editor())->put('/admin/pengaturan/kontak', [
            'village' => 'Tambakmas', 'district' => 'Sukomoro', 'regency' => 'Kabupaten Magetan', 'province' => 'Jawa Timur',
            'phone' => '(0351) 892893', 'email' => 'smpn2sukomoro@gmail.com',
            'latitude' => '-7.6539', 'longitude' => '111.3716',
            'instagram' => 'https://instagram.com/smpn2sukomoro',
        ])->assertSessionHasNoErrors();

        $this->get('/')->assertSee('https://instagram.com/smpn2sukomoro')->assertSee('Instagram')->assertDontSee('>TikTok', false);
    }

    public function test_beranda_dan_sambutan(): void
    {
        $this->actingAs($this->editor());

        $this->put('/admin/pengaturan/beranda', ['eyebrow' => 'Sejak 1982', 'title' => 'Tumbuh bersama,', 'highlight' => 'berprestasi bersama', 'subtitle' => 'Kalimat baru.'])
            ->assertSessionHasNoErrors();
        $this->put('/admin/pengaturan/sambutan', [
            'heading' => 'Selamat datang',
            'greeting' => 'Assalamu\'alaikum.',
            'body' => "Paragraf pertama.\r\n\r\nParagraf kedua yang jadi cuplikan.\n\n\nParagraf ketiga.",
            'closing' => 'Wassalam.',
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Paragraf pertama.', 'Paragraf kedua yang jadi cuplikan.', 'Paragraf ketiga.'], $this->setting('welcome.paragraphs'));
        $this->get('/')->assertSee('Tumbuh bersama,')->assertSee('berprestasi bersama')->assertSee('Paragraf kedua yang jadi cuplikan.');
        $this->get('/profil')->assertSee('Paragraf ketiga.');
    }

    public function test_visi_misi_dan_program_sebagai_daftar(): void
    {
        $this->actingAs($this->editor());

        $this->put('/admin/pengaturan/visi-misi', [
            'vision' => 'Visi baru sekolah.',
            'vision_indicators' => ['Indikator satu', '  ', 'Indikator   dua'],
            'missions' => ['Misi tunggal'],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Indikator satu', 'Indikator dua'], $this->setting('vision_indicators'));
        $this->assertSame([], $this->setting('goals'));

        $this->put('/admin/pengaturan/program', [
            'programs' => [['title' => 'Literasi pagi', 'description' => 'Membaca 15 menit.'], ['title' => '', 'description' => 'tanpa judul']],
        ])->assertSessionHasErrors('programs.1.title');

        $this->put('/admin/pengaturan/program', [
            'programs' => [['title' => 'Literasi pagi', 'description' => 'Membaca 15 menit.']],
            'jumat_bermakna' => ['Literasi', 'Religi'],
        ])->assertSessionHasNoErrors();

        $this->get('/')->assertSee('Literasi pagi')->assertSee('Visi baru sekolah.')->assertDontSee('Pramuka &amp; ekstrakurikuler', false);
    }

    public function test_nip_hanya_tampil_jika_pengaturan_situs_dan_per_orang_aktif(): void
    {
        $person = StaffMember::where('name', 'like', 'Wahid Ansori%')->firstOrFail();
        $person->update(['show_nip' => true]);
        $this->get('/guru-dan-karyawan')->assertDontSee($person->nip);

        $this->actingAs($this->editor())->put('/admin/pengaturan/tampilan', ['show_nip' => '1'])->assertSessionHasNoErrors();
        $this->get('/guru-dan-karyawan')->assertSee($person->nip);

        $other = StaffMember::where('name', 'like', 'Anik Nurhayati%')->firstOrFail();
        $this->get('/guru-dan-karyawan')->assertDontSee($other->nip);
    }

    public function test_data_sekolah(): void
    {
        $this->actingAs($this->editor())->put('/admin/pengaturan/data-sekolah', [
            'students_male' => '50', 'students_female' => '20', 'study_groups' => '3', 'classrooms' => '12',
            'source_url' => 'https://sekolah.data.kemendikdasmen.go.id/',
        ])->assertSessionHasNoErrors();

        $this->assertSame(50, $this->setting('stats.students_male'));
        $this->get('/')->assertSee('data-count="70"', false);
    }
}
