<?php

namespace Tests\Feature\Admin;

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteBuilderTest extends TestCase
{
    use RefreshDatabase;

    private function editor(): User
    {
        return User::factory()->editor()->withTwoFactor()->create();
    }

    private function blocks(array $blocks): string
    {
        return json_encode($blocks);
    }

    public function test_spmb_tersedia_sebagai_draf_dan_rute_admin_tidak_tertutup(): void
    {
        $this->assertSame('draft', Page::where('slug', 'spmb')->value('status'));
        $this->get('/spmb')->assertNotFound();
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/halaman-tidak-ada')->assertNotFound()->assertSee('Halaman ini tidak ditemukan.');
    }

    public function test_membuat_halaman_dari_blok_dan_isi_dibersihkan(): void
    {
        Storage::fake('public');
        $this->actingAs($this->editor());
        $this->get('/admin/halaman/baru')->assertOk();

        $image = $this->postJson('/admin/halaman/unggah', ['kind' => 'image', 'file' => UploadedFile::fake()->image('a.jpg', 2400, 1600)])->assertCreated()->json();
        $file = $this->postJson('/admin/halaman/unggah', ['kind' => 'file', 'file' => UploadedFile::fake()->create('Brosur_SPMB.pdf', 200, 'application/pdf')])->assertCreated()->json();
        $this->assertSame('Brosur SPMB', $file['label']);
        $this->postJson('/admin/halaman/unggah', ['kind' => 'file', 'file' => UploadedFile::fake()->create('x.html', 1, 'text/html')])->assertStatus(422);

        $this->post('/admin/halaman', [
            'title' => 'Ekstrakurikuler', 'summary' => 'Kegiatan minat dan bakat.', 'action' => 'publish',
            'blocks' => $this->blocks([
                ['id' => 'abcdef1234', 'type' => 'text', 'data' => ['heading' => 'Pramuka', 'body' => "Setiap Jumat.\n\n<script>alert(1)</script> [x](javascript:alert(1))"]],
                ['type' => 'image', 'data' => ['path' => $image['path'], 'caption' => 'Latihan']],
                ['type' => 'image', 'data' => ['path' => '../../.env']],
                ['type' => 'files', 'data' => ['heading' => 'Unduhan', 'items' => [['label' => 'Brosur', 'path' => $file['path'], 'size' => 2048], ['label' => 'Curang', 'path' => '/etc/passwd']]]],
                ['type' => 'faq', 'data' => ['items' => [['q' => 'Wajib?', 'a' => 'Pramuka wajib untuk kelas VII.'], ['q' => '', 'a' => 'tanpa pertanyaan']]]],
                ['type' => 'cta', 'data' => ['heading' => 'Daftar', 'button_label' => 'Kontak', 'button_url' => '/#kontak']],
                ['type' => 'bukan_jenis', 'data' => []],
            ]),
        ])->assertSessionHasNoErrors();

        $page = Page::where('slug', 'ekstrakurikuler')->firstOrFail();
        $this->assertCount(6, $page->blocks);
        $this->assertSame('', $page->blocks[2]['data']['path']);
        $this->assertCount(1, $page->blocks[3]['data']['items']);
        $this->assertCount(1, $page->blocks[4]['data']['items']);

        $html = $this->get('/ekstrakurikuler')->assertOk()->assertSee('Pramuka')->assertSee('Brosur')->assertSee('Pramuka wajib untuk kelas VII.')->getContent();
        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringNotContainsString('href="javascript:', $html);
        $this->assertStringContainsString(media_url($image['path']), $html);

        // Gambar yang dikeluarkan dari halaman ikut dihapus dari server.
        $this->put("/admin/halaman/{$page->id}", ['title' => 'Ekstrakurikuler', 'slug' => 'ekstrakurikuler', 'action' => 'publish',
            'blocks' => $this->blocks([['type' => 'text', 'data' => ['heading' => 'Baru', 'body' => 'Isi']]])])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($image['path']);
        Storage::disk('public')->assertMissing($file['path']);
    }

    public function test_alamat_terlarang_dan_ganda_ditolak(): void
    {
        $this->actingAs($this->editor());
        $blocks = $this->blocks([]);
        $this->post('/admin/halaman', ['title' => 'A', 'slug' => 'admin', 'blocks' => $blocks, 'action' => 'draft'])->assertSessionHasErrors('slug');
        $this->post('/admin/halaman', ['title' => 'A', 'slug' => 'kegiatan', 'blocks' => $blocks, 'action' => 'draft'])->assertSessionHasErrors('slug');
        $this->post('/admin/halaman', ['title' => 'A', 'slug' => 'spmb', 'blocks' => $blocks, 'action' => 'draft'])->assertSessionHasErrors('slug');
        $this->post('/admin/halaman', ['title' => 'A', 'slug' => 'Huruf Besar', 'blocks' => $blocks, 'action' => 'draft'])->assertSessionHasErrors('slug');
        $this->post('/admin/halaman', ['title' => 'Video', 'blocks' => $this->blocks([['type' => 'video', 'data' => ['url' => 'https://vimeo.com/1']]]), 'action' => 'draft'])->assertSessionHasErrors('blocks');

        $this->actingAs(User::factory()->create())->get('/admin/halaman')->assertForbidden();
    }

    public function test_menu_bisa_diatur_termasuk_halaman_buatan(): void
    {
        $page = Page::where('slug', 'spmb')->first();
        $page->forceFill(['status' => 'published'])->save();
        $this->actingAs($this->editor())->put('/admin/pengaturan/menu', ['items' => [
            ['label' => 'Beranda', 'target' => 'home', 'bottom' => '1'],
            ['label' => 'Pendaftaran', 'target' => 'page:'.$page->id, 'bottom' => '1'],
            ['label' => 'Rapor Digital', 'target' => 'url', 'url' => 'https://rapor.example.sch.id'],
        ]])->assertSessionHasNoErrors();

        $this->get('/')->assertSee('Pendaftaran')->assertSee(url('/spmb'))->assertSee('https://rapor.example.sch.id')->assertDontSee('>Guru &amp; Karyawan</a>', false);

        $this->put('/admin/pengaturan/menu', ['items' => [['label' => 'X', 'target' => 'url', 'url' => 'javascript:alert(1)']]])->assertSessionHasErrors('items.0.url');
        $six = array_fill(0, 6, ['label' => 'A', 'target' => 'home', 'bottom' => '1']);
        $this->put('/admin/pengaturan/menu', ['items' => $six])->assertSessionHasErrors('items');
    }

    public function test_susunan_beranda_bisa_diubah(): void
    {
        $this->actingAs($this->editor())->put('/admin/pengaturan/susunan-beranda', ['sections' => [
            ['key' => 'hero', 'visible' => '1'],
            ['key' => 'contact', 'visible' => '1', 'label' => 'Alamat', 'title' => 'Datang ke {nama_singkat}.'],
            ['key' => 'overview', 'visible' => '1'],
            ['key' => 'staff', 'visible' => '0'],
        ]])->assertSessionHasNoErrors();

        $html = $this->get('/')->assertOk()->assertSee('Datang ke SMPN 2 Sukomoro.')->assertDontSee('Dibimbing pendidik yang berdedikasi.')->getContent();
        $this->assertLessThan(strpos($html, 'Mengenal SMPN 2 Sukomoro.'), strpos($html, 'Datang ke SMPN 2 Sukomoro.'));
    }

    public function test_warna_tema_dengan_pemeriksaan_kontras(): void
    {
        $this->actingAs($this->editor());
        $this->put('/admin/pengaturan/tema', ['primary' => '#FFEE88', 'accent' => '#C9A227'])->assertSessionHasErrors('primary');
        $this->put('/admin/pengaturan/tema', ['primary' => '#0F2A4A', 'accent' => '#1B3556'])->assertSessionHasErrors('accent');
        $this->put('/admin/pengaturan/tema', ['primary' => '1B4332', 'accent' => '#E9C46A'])->assertSessionHasNoErrors();

        $this->get('/')->assertSee('--color-navy-800:#1B4332', false)->assertSee('<meta name="theme-color" content="#1B4332">', false);
        $this->get('/admin')->assertSee('--color-gold-500:#E9C46A', false);
    }

    public function test_sitemap_dan_robots(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->assertSee(route('profile'))->assertDontSee('/spmb');
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
    }
}
