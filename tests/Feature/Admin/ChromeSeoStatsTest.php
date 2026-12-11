<?php

namespace Tests\Feature\Admin;

use App\Models\Post;
use App\Models\User;
use App\Support\ErrorPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ChromeSeoStatsTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148';

    protected function tearDown(): void
    {
        File::delete(ErrorPages::path());
        parent::tearDown();
    }

    private function editor(): User
    {
        return User::factory()->editor()->withTwoFactor()->create();
    }

    public function test_header_footer_dan_kredit_bisa_diatur(): void
    {
        $this->actingAs($this->editor());
        $this->put('/admin/pengaturan/header', [
            'subtitle_mode' => 'custom', 'subtitle' => 'Berkarakter dan Berprestasi', 'sticky' => 0,
            'cta_show' => 1, 'cta_label' => 'Daftar SPMB', 'cta_target' => 'url', 'cta_url' => '/spmb', 'drawer_call' => 1,
        ])->assertSessionHasNoErrors();
        $this->put('/admin/pengaturan/footer', [
            'about' => 'Sekolah ramah anak di Magetan.', 'show_logo' => 1, 'show_address' => 0, 'show_identity' => 1,
            'show_nav' => 1, 'nav_title' => 'Menu', 'show_contact' => 1, 'contact_title' => 'Hubungi', 'show_socials' => 1,
            'links_title' => 'Tautan', 'links' => [['label' => 'Dapodik', 'url' => 'https://dapo.kemendikdasmen.go.id'], ['label' => '', 'url' => '']],
            'copyright' => 'Hak cipta {tahun} {nama_sekolah}', 'show_source' => 1,
            'credit_show' => 1, 'credit_prefix' => 'Dikelola oleh', 'credit_name' => 'Tim TIK Sekolah', 'credit_url' => 'https://example.sch.id',
        ])->assertSessionHasNoErrors();
        auth()->logout();

        $this->get('/')->assertOk()
            ->assertSee('Berkarakter dan Berprestasi')->assertSee('Daftar SPMB')->assertSee(url('/spmb'), false)
            ->assertSee('Sekolah ramah anak di Magetan.')->assertSee('Dapodik')->assertSee('Hak cipta '.now()->year)
            ->assertSee('Tim TIK Sekolah')->assertSee('Kebijakan Privasi');

        // Tautan berbahaya ditolak.
        $this->actingAs($this->editor())->put('/admin/pengaturan/footer', ['links' => [['label' => 'X', 'url' => 'javascript:alert(1)']]])->assertSessionHasErrors('links.0.url');
    }

    public function test_bar_pengumuman_terjadwal_dan_sesuai_cakupan(): void
    {
        $this->actingAs($this->editor())->put('/admin/pengaturan/pengumuman', [
            'enabled' => 1, 'message' => 'Pendaftaran SPMB dibuka.', 'link_label' => 'Selengkapnya', 'link_url' => '/spmb',
            'style' => 'red', 'starts_at' => now()->subHour()->format('Y-m-d\TH:i'), 'ends_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'dismissible' => 0, 'scope' => 'home',
        ])->assertSessionHasNoErrors();
        auth()->logout();

        $this->get('/')->assertSee('Pendaftaran SPMB dibuka.')->assertSee('announcement-red', false)->assertDontSee('Tutup pengumuman');
        $this->get('/kegiatan')->assertDontSee('Pendaftaran SPMB dibuka.');

        $this->actingAs($this->editor())->put('/admin/pengaturan/pengumuman', [
            'enabled' => 1, 'message' => 'Sudah lewat.', 'style' => 'gold', 'ends_at' => now()->subMinute()->format('Y-m-d\TH:i'), 'scope' => 'all',
        ])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get('/')->assertDontSee('Sudah lewat.');

        $this->actingAs($this->editor())->put('/admin/pengaturan/pengumuman', ['enabled' => 1, 'message' => 'X', 'style' => 'gold', 'scope' => 'all', 'link_label' => 'Klik', 'link_url' => 'javascript:x'])
            ->assertSessionHasErrors('link_url');
    }

    public function test_seo_dan_verifikasi_google(): void
    {
        $this->actingAs($this->editor())->put('/admin/pengaturan/seo', [
            'title_format' => '{judul} | {nama_singkat}', 'home_title' => 'SMPN 2 Sukomoro Magetan',
            'description' => 'Website resmi sekolah.', 'google_verification' => '<meta name="google-site-verification" content="abc_DEF-123" />',
            'ga4_id' => 'g-ab12cd34', 'indexing' => 1,
        ])->assertSessionHasNoErrors();
        auth()->logout();

        $this->get('/')->assertSee('<title>SMPN 2 Sukomoro Magetan</title>', false)
            ->assertSee('content="abc_DEF-123"', false)->assertSee('Website resmi sekolah.')
            ->assertSee('application/ld+json', false)
            ->assertDontSee('googletagmanager', false); // GA4 hanya di produksi
        $this->assertSame('G-AB12CD34', setting('seo.ga4_id'));

        $this->actingAs($this->editor())->put('/admin/pengaturan/seo', ['title_format' => 'tanpa judul'])->assertSessionHasErrors('title_format');
    }

    public function test_teks_halaman_error_bisa_diubah_dan_tersedia_tanpa_database(): void
    {
        $pages = [];
        foreach (ErrorPages::EDITABLE as $code) {
            $pages[$code] = ['title' => "Judul $code", 'message' => "Pesan $code", 'button' => "Tombol $code"];
        }
        $this->actingAs($this->editor())->put('/admin/pengaturan/halaman-error', ['pages' => $pages])->assertSessionHasNoErrors();
        $this->get('/admin/pengaturan/contoh-error/503')->assertOk()->assertSee('Judul 503')->assertSee('Pesan 503');
        auth()->logout();

        $this->get('/tidak-ada-halaman-ini')->assertNotFound()->assertSee('Judul 404')->assertSee('Tombol 404');
        $this->assertSame('Judul 500', ErrorPages::get(500)['title']);
        $this->assertStringContainsString('"Judul 500"', File::get(ErrorPages::path()));
    }

    public function test_kunjungan_dicatat_tanpa_ip_dan_statistik_tampil(): void
    {
        $post = new Post(['title' => 'Juara Pidato', 'category' => 'Prestasi', 'body' => '<p>Isi.</p>']);
        $post->author_id = User::factory()->create()->id;
        $post->status = \App\Enums\PostStatus::Published;
        $post->published_at = now()->subDay();
        $post->save();

        $this->withHeaders(['User-Agent' => self::PHONE_UA, 'Referer' => 'https://www.google.com/'])->get('/kegiatan/'.$post->slug)->assertOk();
        $this->withHeaders(['User-Agent' => self::PHONE_UA])->get('/')->assertOk();
        $this->withHeaders(['User-Agent' => 'Googlebot/2.1 (+http://www.google.com/bot.html)'])->get('/')->assertOk();
        $this->withHeaders(['User-Agent' => self::PHONE_UA])->get('/tidak-ada')->assertNotFound();

        $this->assertSame(2, DB::table('page_views')->count());
        $view = DB::table('page_views')->where('subject_type', 'post')->first();
        $this->assertSame($post->id, (int) $view->subject_id);
        $this->assertSame('google', $view->source);
        $this->assertSame('hp', $view->device);
        $this->assertSame(16, strlen($view->visitor));
        $this->assertSame(1, DB::table('page_views')->distinct()->count('visitor'));

        // Klik telepon dari halaman website.
        $this->withHeaders(['User-Agent' => self::PHONE_UA, 'Origin' => url('/')])
            ->post('/t/klik', ['kind' => 'telepon', 'target' => 'tel:0351892893', 'label' => 'Telepon', 'page' => url('/')])->assertNoContent();
        $this->withHeaders(['User-Agent' => self::PHONE_UA, 'Origin' => 'https://evil.example'])
            ->post('/t/klik', ['kind' => 'telepon', 'target' => 'tel:1', 'page' => '/'])->assertNoContent();
        $this->post('/t/klik', ['kind' => 'aneh', 'target' => 'x', 'page' => '/'])->assertSessionHasErrors('kind');
        $this->assertSame(1, DB::table('click_events')->count());

        $editor = $this->editor();
        $this->actingAs($editor)->withHeaders(['User-Agent' => self::PHONE_UA])->get('/')->assertOk();
        $this->assertSame(2, DB::table('page_views')->count()); // pengguna yang masuk tidak dihitung

        $this->get('/admin/statistik?periode=7')->assertOk()
            ->assertSee('Artikel paling banyak dibaca')->assertSee('Juara Pidato')->assertSee('google')->assertSee('Telepon');
        $this->get('/admin/statistik/unduh?periode=30')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $kontributor = User::factory()->create();
        $this->actingAs($kontributor)->get('/admin/statistik')->assertForbidden();
    }
}
