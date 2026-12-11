<?php

namespace Tests\Feature\Admin;

use App\Models\SocialConnection;
use App\Models\SocialPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SocialSyncTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = '0123456789abcdef0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function admin(): User
    {
        return User::factory()->superAdmin()->withTwoFactor()->create();
    }

    private function jpeg(int $w = 1080, int $h = 1080): string
    {
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, 30, 60, 110));
        ob_start();
        imagejpeg($img);

        return (string) ob_get_clean();
    }

    private function connected(): SocialConnection
    {
        $c = SocialConnection::meta();
        $c->fill(['app_id' => '1234567890', 'app_secret' => self::SECRET, 'page_id' => '111', 'page_name' => 'SMPN 2 Sukomoro',
            'page_token' => 'PAGE-TOKEN', 'ig_user_id' => '999', 'ig_username' => 'smpn2sukomoro', 'connected_at' => now()])->save();

        return $c;
    }

    private function fakeMeta(): void
    {
        Http::fake([
            'graph.facebook.com/*/999/media*' => Http::response(['data' => [
                ['id' => 'ig1', 'caption' => "Upacara Hari Guru #harigurunasional #smpn2sukomoro", 'media_type' => 'IMAGE',
                    'media_url' => 'https://scontent.cdninstagram.com/a.jpg', 'permalink' => 'https://www.instagram.com/p/AAA/', 'timestamp' => '2026-11-25T01:00:00+0000'],
                ['id' => 'ig2', 'caption' => 'Class meeting', 'media_type' => 'CAROUSEL_ALBUM', 'permalink' => 'https://www.instagram.com/p/BBB/', 'timestamp' => '2026-12-08T02:00:00+0000',
                    'children' => ['data' => [
                        ['media_type' => 'IMAGE', 'media_url' => 'https://scontent.cdninstagram.com/b1.jpg'],
                        ['media_type' => 'VIDEO', 'media_url' => 'https://scontent.cdninstagram.com/v.mp4', 'thumbnail_url' => 'https://scontent.cdninstagram.com/b2.jpg'],
                    ]]],
                ['id' => 'ig3', 'caption' => 'Video lomba', 'media_type' => 'VIDEO', 'media_url' => 'https://scontent.cdninstagram.com/v2.mp4',
                    'thumbnail_url' => 'https://evil.example/steal.jpg', 'permalink' => 'https://www.instagram.com/reel/CCC/', 'timestamp' => '2026-12-01T02:00:00+0000'],
            ]]),
            'graph.facebook.com/*/111/published_posts*' => Http::response(['data' => [
                ['id' => '111_1', 'message' => 'Pengumuman libur semester.', 'created_time' => '2026-12-10T03:00:00+0000', 'permalink_url' => 'https://www.facebook.com/111/posts/1'],
                ['id' => '111_2', 'created_time' => '2026-12-09T03:00:00+0000', 'permalink_url' => 'https://www.facebook.com/111/posts/2'],
                ['id' => '111_3', 'message' => 'Juara pramuka', 'full_picture' => 'https://scontent.xx.fbcdn.net/p.jpg', 'created_time' => '2026-12-05T03:00:00+0000',
                    'permalink_url' => 'https://www.facebook.com/111/posts/3', 'attachments' => ['data' => [['media_type' => 'photo', 'media' => ['image' => ['src' => 'https://scontent.xx.fbcdn.net/p.jpg']]]]]],
            ]]),
            'scontent.cdninstagram.com/*' => Http::response($this->jpeg()),
            'scontent.xx.fbcdn.net/*' => Http::response($this->jpeg(1600, 900)),
            'evil.example/*' => Http::response($this->jpeg()),
        ]);
    }

    public function test_hak_akses_media_sosial(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/media-sosial')->assertForbidden();

        $editor = User::factory()->editor()->withTwoFactor()->create();
        $this->actingAs($editor)->get('/admin/media-sosial')->assertOk()->assertSee('belum disambungkan');
        $this->get('/admin/media-sosial/sambungan')->assertForbidden();
        $this->put('/admin/media-sosial/aplikasi', ['app_id' => '1', 'app_secret' => self::SECRET])->assertForbidden();

        $this->actingAs($this->admin())->get('/admin/media-sosial/sambungan')->assertOk()->assertSee(route('admin.social.callback'));
    }

    public function test_kunci_aplikasi_disimpan_terenkripsi(): void
    {
        $this->actingAs($this->admin());
        $this->put('/admin/media-sosial/aplikasi', ['app_id' => 'abc', 'app_secret' => 'pendek'])->assertSessionHasErrors(['app_id', 'app_secret']);
        $this->put('/admin/media-sosial/aplikasi', ['app_id' => '1234567890', 'app_secret' => self::SECRET])->assertSessionHasNoErrors();

        $raw = DB::table('social_connections')->value('app_secret');
        $this->assertNotSame(self::SECRET, $raw);
        $this->assertStringNotContainsString(self::SECRET, $raw);
        $this->assertSame(self::SECRET, SocialConnection::meta()->app_secret);
        $this->get('/admin/media-sosial/sambungan')->assertDontSee(self::SECRET);
    }

    public function test_menyambungkan_satu_halaman_lewat_facebook(): void
    {
        $this->actingAs($this->admin());
        SocialConnection::meta()->fill(['app_id' => '1234567890', 'app_secret' => self::SECRET])->save();

        $redirect = $this->post('/admin/media-sosial/sambungkan')->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('https://www.facebook.com/v25.0/dialog/oauth?', $redirect);
        $this->assertStringContainsString('instagram_basic', urldecode($redirect));
        $this->assertStringNotContainsString('publish', $redirect);
        parse_str(parse_url($redirect, PHP_URL_QUERY), $q);

        // State yang salah ditolak.
        $this->get('/admin/media-sosial/kembali?state=salah&code=x')->assertRedirect('/admin/media-sosial/sambungan')->assertSessionHas('error');

        $this->post('/admin/media-sosial/sambungkan');
        $state = session('social.state');
        Http::fake([
            'graph.facebook.com/*/oauth/access_token*' => Http::sequence()->push(['access_token' => 'SHORT'])->push(['access_token' => 'LONG']),
            'graph.facebook.com/*/me/accounts*' => Http::response(['data' => [
                ['id' => '111', 'name' => 'SMP Negeri 2 Sukomoro', 'access_token' => 'PAGE-TOKEN', 'instagram_business_account' => ['id' => '999', 'username' => 'smpn2sukomoro']],
            ]]),
        ]);

        $this->get("/admin/media-sosial/kembali?state={$state}&code=KODE")->assertRedirect('/admin/media-sosial');

        $c = SocialConnection::meta();
        $this->assertTrue($c->isConnected());
        $this->assertSame(['111', '999', 'smpn2sukomoro'], [$c->page_id, $c->ig_user_id, $c->ig_username]);
        $this->assertSame('PAGE-TOKEN', $c->page_token);
        $this->assertStringNotContainsString('PAGE-TOKEN', DB::table('social_connections')->value('page_token'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'social_connected']);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'fb_exchange_token=SHORT'));

        $this->delete('/admin/media-sosial/sambungan');
        $this->assertFalse(SocialConnection::meta()->isConnected());
        $this->assertNull(DB::table('social_connections')->value('page_token'));
    }

    public function test_beberapa_halaman_dipilih_dulu(): void
    {
        $this->actingAs($this->admin());
        SocialConnection::meta()->fill(['app_id' => '1234567890', 'app_secret' => self::SECRET])->save();
        $this->post('/admin/media-sosial/sambungkan');
        Http::fake([
            'graph.facebook.com/*/oauth/access_token*' => Http::response(['access_token' => 'T']),
            'graph.facebook.com/*/me/accounts*' => Http::response(['data' => [
                ['id' => '1', 'name' => 'Halaman Pribadi', 'access_token' => 'A'],
                ['id' => '111', 'name' => 'SMP Negeri 2 Sukomoro', 'access_token' => 'B', 'instagram_business_account' => ['id' => '999', 'username' => 'smpn2sukomoro']],
            ]]),
        ]);

        $this->get('/admin/media-sosial/kembali?state='.session('social.state').'&code=K')->assertRedirect('/admin/media-sosial/sambungan');
        $this->get('/admin/media-sosial/sambungan')->assertSee('Halaman Pribadi')->assertDontSee('"B"', false);
        $this->post('/admin/media-sosial/pilih-halaman', ['page_id' => '111'])->assertRedirect('/admin/media-sosial');
        $this->assertSame('B', SocialConnection::meta()->page_token);
    }

    public function test_sinkron_mengambil_postingan_langsung_tayang_tanpa_duplikat(): void
    {
        $this->connected();
        $this->fakeMeta();

        $this->artisan('sosmed:sinkron')->assertSuccessful();

        $this->assertSame(5, SocialPost::count()); // FB tanpa teks dan gambar dilewati
        $this->assertSame(5, SocialPost::where('status', 'approved')->count());

        $carousel = SocialPost::where('external_id', 'ig2')->first();
        $this->assertCount(2, $carousel->images);
        Storage::disk('public')->assertExists($carousel->images[0]);

        // Gambar dari luar server Meta tidak diunduh.
        $this->assertSame([], SocialPost::where('external_id', 'ig3')->first()->images);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'evil.example'));

        $this->assertSame('Upacara Hari Guru', SocialPost::where('external_id', 'ig1')->first()->excerpt());
        $this->assertNotNull(SocialConnection::meta()->last_synced_at);

        $this->artisan('sosmed:sinkron')->assertSuccessful();
        $this->assertSame(5, SocialPost::count());
    }

    public function test_postingan_tampil_otomatis_di_bagian_media_sosial_dan_bisa_disembunyikan(): void
    {
        $this->connected();
        $this->fakeMeta();
        $this->artisan('sosmed:sinkron');

        $this->get('/kegiatan')->assertSee('Media sosial')->assertSee('Semua postingan media sosial')->assertSee('/kegiatan/media-sosial', false);
        $this->get('/kegiatan/media-sosial')->assertOk()->assertSee('Upacara Hari Guru')->assertSee('Class meeting');
        $this->get('/kegiatan/media-sosial?dari=facebook')->assertOk()->assertSee('Pengumuman libur semester.')->assertDontSee('Upacara Hari Guru');

        $editor = User::factory()->editor()->withTwoFactor()->create();
        $this->actingAs($editor)->get('/admin/media-sosial')->assertOk()->assertSee('Tayang otomatis');
        $this->post('/admin/media-sosial/tinjau', ['one' => 'hide:'.SocialPost::where('external_id', 'ig2')->value('id')]);
        auth()->logout();
        $this->get('/kegiatan/media-sosial')->assertDontSee('Class meeting');
    }

    public function test_postingan_tampil_setelah_disetujui_jika_tayang_otomatis_dimatikan(): void
    {
        $this->connected();
        $this->fakeMeta();
        $editor = User::factory()->editor()->withTwoFactor()->create();
        $this->actingAs($editor)->post('/admin/media-sosial/opsi', ['auto_publish' => 0])->assertSessionHas('success');
        auth()->logout();
        $this->artisan('sosmed:sinkron');
        $this->assertSame(5, SocialPost::where('status', 'pending')->count());

        $this->get('/')->assertDontSee('Dari media sosial');

        $editor = User::factory()->editor()->withTwoFactor()->create();
        $ig1 = SocialPost::where('external_id', 'ig1')->first();
        $fb = SocialPost::where('external_id', '111_1')->first();
        $this->actingAs($editor)->post('/admin/media-sosial/tinjau', ['action' => 'approve', 'ids' => [$ig1->id, $fb->id]])->assertSessionHas('success');
        $this->post('/admin/media-sosial/tinjau', ['one' => 'hide:'.SocialPost::where('external_id', 'ig2')->value('id')]);

        $this->get('/')->assertSee('Dari media sosial')->assertSee('Upacara Hari Guru')->assertSee('Pengumuman libur semester.')
            ->assertSee('https://www.instagram.com/p/AAA/')->assertDontSee('Class meeting')->assertSee('Ikuti @smpn2sukomoro di Instagram');
        $this->get('/kegiatan')->assertSee('Upacara Hari Guru');
        $this->assertSame('hidden', SocialPost::where('external_id', 'ig2')->value('status'));
    }

    public function test_token_kedaluwarsa_dicatat_dengan_pesan_jelas(): void
    {
        $this->connected();
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['code' => 190, 'message' => 'Error validating access token']], 400)]);

        $this->artisan('sosmed:sinkron')->assertFailed();
        $this->assertStringContainsString('Sambungkan ulang', SocialConnection::meta()->last_error);

        $this->actingAs($this->admin())->get('/admin/media-sosial')->assertSee('Pengambilan terakhir gagal')->assertDontSee('PAGE-TOKEN');
    }

    public function test_halaman_kebijakan_privasi_dan_syarat(): void
    {
        $this->get('/kebijakan-privasi')->assertOk()->assertSee('hanya-baca')->assertSee('smpn2sukomoro@gmail.com');
        $this->get('/syarat-layanan')->assertOk()->assertSee('Syarat Layanan');
        $this->get('/')->assertSee(route('legal.privacy'))->assertSee(route('legal.terms'));

        $this->actingAs($this->admin())->put('/admin/pengaturan/halaman-hukum', ['privacy' => "## Baru\n\nIsi kebijakan {sekolah}.", 'terms' => 'Syarat baru.'])->assertSessionHasNoErrors();
        $this->get('/kebijakan-privasi')->assertSee('Isi kebijakan SMP Negeri 2 Sukomoro.');
    }
}
