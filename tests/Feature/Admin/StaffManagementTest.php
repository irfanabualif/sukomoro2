<?php

namespace Tests\Feature\Admin;

use App\Models\OrgPosition;
use App\Models\StaffMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    private function editor(): User
    {
        return User::factory()->editor()->withTwoFactor()->create();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso, S.Pd.',
            'type' => 'teacher',
            'employment_status' => 'PPPK',
            'subjects' => 'Seni Budaya',
            'education' => 'S1 Pendidikan Seni',
            'is_visible' => '1',
        ], $overrides);
    }

    public function test_kontributor_tidak_bisa_membuka_modul_guru_struktur_dan_pengaturan(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/guru-karyawan')->assertForbidden();
        $this->get('/admin/struktur-organisasi')->assertForbidden();
        $this->get('/admin/pengaturan/identitas')->assertForbidden();
        $this->post('/admin/guru-karyawan', $this->payload())->assertForbidden();
    }

    public function test_editor_melihat_daftar_guru(): void
    {
        $this->actingAs($this->editor())->get('/admin/guru-karyawan')
            ->assertOk()->assertSee('Wahid Ansori, S.Pd.')->assertSee('Belum ada foto');

        $this->get('/admin/guru-karyawan?jenis=staff')->assertSee('Bibit Mulyani')->assertDontSee('Wahid Ansori, S.Pd.');
        $this->get('/admin/guru-karyawan/tambah')->assertOk();
    }

    public function test_menambah_guru_dengan_foto_yang_diolah_menjadi_webp_potret(): void
    {
        Storage::fake('public');

        $this->actingAs($this->editor())->post('/admin/guru-karyawan', $this->payload([
            'nip' => '1990 0101 2020 121 001',
            'show_nip' => '1',
            'photo' => UploadedFile::fake()->image('foto.jpg', 1600, 1200),
        ]))->assertRedirect('/admin/guru-karyawan?jenis=teacher')->assertSessionHasNoErrors();

        $person = StaffMember::where('name', 'Budi Santoso, S.Pd.')->firstOrFail();
        $this->assertSame('199001012020121001', $person->nip);
        $this->assertTrue($person->show_nip);
        $this->assertStringEndsWith('.webp', $person->photo_path);
        Storage::disk('public')->assertExists($person->photo_path);

        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($person->photo_path));
        $this->assertSame([800, 1000], [$w, $h]);
        $this->assertSame(StaffMember::where('type', 'teacher')->max('sort_order'), $person->sort_order);
        $this->assertDatabaseHas('activity_logs', ['action' => 'staff_created']);

        $this->get('/guru-dan-karyawan')->assertSee('Budi Santoso, S.Pd.')->assertSee(media_url($person->photo_path));
    }

    public function test_berkas_palsu_ditolak_dan_nip_tanpa_angka_tidak_bisa_ditampilkan(): void
    {
        Storage::fake('public');

        $this->actingAs($this->editor())->post('/admin/guru-karyawan', $this->payload([
            'photo' => UploadedFile::fake()->create('foto.jpg', 20, 'image/jpeg'),
        ]))->assertSessionHasErrors('photo');

        $this->post('/admin/guru-karyawan', $this->payload(['nip' => '12-34', 'show_nip' => '1']))->assertSessionHasErrors('nip');

        $this->post('/admin/guru-karyawan', $this->payload(['show_nip' => '1']))->assertSessionHasNoErrors();
        $this->assertFalse(StaffMember::where('name', 'Budi Santoso, S.Pd.')->first()->show_nip);
    }

    public function test_mengganti_dan_menghapus_foto(): void
    {
        Storage::fake('public');
        $person = StaffMember::where('name', 'like', 'Anik Nurhayati%')->firstOrFail();
        $this->actingAs($this->editor());

        $this->put("/admin/guru-karyawan/{$person->id}", $this->payload(['name' => $person->name, 'photo' => UploadedFile::fake()->image('a.png', 900, 1200)]));
        $first = $person->fresh()->photo_path;
        Storage::disk('public')->assertExists($first);

        $this->put("/admin/guru-karyawan/{$person->id}", $this->payload(['name' => $person->name, 'photo' => UploadedFile::fake()->image('b.jpg', 900, 1200)]));
        $second = $person->fresh()->photo_path;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);

        $this->put("/admin/guru-karyawan/{$person->id}", $this->payload(['name' => $person->name, 'remove_photo' => '1']));
        $this->assertNull($person->fresh()->photo_path);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_menyembunyikan_guru_dari_website(): void
    {
        $person = StaffMember::where('name', 'like', 'Wawan Yudianto%')->firstOrFail();

        $this->actingAs($this->editor())->put("/admin/guru-karyawan/{$person->id}", $this->payload(['name' => $person->name, 'is_visible' => '0']));

        $this->get('/guru-dan-karyawan')->assertDontSee('Wawan Yudianto');
    }

    public function test_mengubah_urutan(): void
    {
        $teachers = fn () => StaffMember::where('type', 'teacher')->orderBy('sort_order')->orderBy('id')->pluck('id')->all();
        [$first, $second] = $teachers();

        $this->actingAs($this->editor())->post("/admin/guru-karyawan/{$second}/geser", ['direction' => 'up'])->assertRedirect();

        $this->assertSame([$second, $first], array_slice($teachers(), 0, 2));

        // Yang paling atas tidak bisa naik lagi.
        $this->post("/admin/guru-karyawan/{$second}/geser", ['direction' => 'up']);
        $this->assertSame($second, $teachers()[0]);
    }

    public function test_menghapus_pegawai_mengosongkan_jabatannya(): void
    {
        $person = StaffMember::where('name', 'like', 'Purwantini%')->firstOrFail();
        $position = $person->positions()->firstOrFail();

        $this->actingAs($this->editor())->delete("/admin/guru-karyawan/{$person->id}")->assertRedirect();

        $this->assertModelMissing($person);
        $this->assertNull($position->fresh()->staff_member_id);
    }

    public function test_menyimpan_struktur_organisasi(): void
    {
        $kepsek = OrgPosition::where('group', 'leadership')->firstOrFail();
        $bibit = StaffMember::where('name', 'Bibit Mulyani')->firstOrFail();

        $this->actingAs($this->editor())->put('/admin/struktur-organisasi', [
            'editor_ready' => '1',
            'positions' => [
                'p'.$kepsek->id => ['id' => $kepsek->id, 'group' => 'leadership', 'title' => 'Kepala Sekolah', 'staff_member_id' => (string) $kepsek->staff_member_id],
                'n1' => ['group' => 'committee', 'title' => 'Ketua Komite', 'staff_member_id' => 'other', 'person_name' => 'Hartono'],
                'n2' => ['group' => 'administration', 'title' => 'Bendahara', 'staff_member_id' => (string) $bibit->id],
            ],
        ])->assertRedirect('/admin/struktur-organisasi')->assertSessionHasNoErrors();

        $this->assertSame(3, OrgPosition::count());
        $this->assertDatabaseHas('org_positions', ['title' => 'Ketua Komite', 'person_name' => 'Hartono', 'staff_member_id' => null]);
        $this->assertDatabaseHas('org_positions', ['title' => 'Bendahara', 'staff_member_id' => $bibit->id]);

        $this->get('/guru-dan-karyawan')->assertSee('Hartono')->assertSee('Bendahara')->assertDontSee('Kaur Humas');
    }

    public function test_struktur_menolak_isian_tidak_lengkap_dan_form_tanpa_editor(): void
    {
        $this->actingAs($this->editor());
        $count = OrgPosition::count();

        $this->put('/admin/struktur-organisasi', [
            'editor_ready' => '1',
            'positions' => ['n1' => ['group' => 'committee', 'title' => 'Ketua Komite', 'staff_member_id' => 'other', 'person_name' => '']],
        ])->assertSessionHasErrors('positions.n1.person_name');

        $this->put('/admin/struktur-organisasi', ['positions' => []])->assertSessionHas('error');
        $this->assertSame($count, OrgPosition::count());
    }

    public function test_unggahan_melebihi_batas_server_kembali_dengan_pesan(): void
    {
        $this->actingAs($this->editor())->from('/admin/guru-karyawan/tambah')
            ->call('POST', '/admin/guru-karyawan', [], [], [], ['CONTENT_LENGTH' => (string) (200 * 1024 * 1024)])
            ->assertRedirect('/admin/guru-karyawan/tambah')
            ->assertSessionHas('error');
    }

    public function test_batas_unggahan_mengikuti_setelan_php(): void
    {
        $this->assertLessThanOrEqual(\App\Support\ImageStore::MAX_KB, \App\Support\ImageStore::maxKilobytes());
        $this->assertMatchesRegularExpression('/^\d+(,\d)? (MB|KB)$/', \App\Support\ImageStore::maxLabel());
    }
}
