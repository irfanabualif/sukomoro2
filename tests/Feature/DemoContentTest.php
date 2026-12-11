<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_konten_contoh_bisa_diisi_dan_dihapus_bersih(): void
    {
        Storage::fake('public');
        User::factory()->editor()->create();
        $menuBefore = setting('menu');

        $this->artisan('demo:isi')->assertSuccessful();
        $this->assertSame(23, Post::count());
        $this->assertSame(7, Album::count());
        $this->assertSame('published', Page::where('slug', 'spmb')->value('status'));
        Storage::disk('public')->assertExists(Post::first()->cover_path);

        $this->get('/')->assertOk()->assertSee('Sumatif Akhir Semester ganjil 2026/2027')->assertSee('Ekstrakurikuler');
        $this->get('/kegiatan')->assertOk()->assertSee('Alfian Arsandhi Lolos OSN-K IPA');
        $this->get('/galeri')->assertOk()->assertSee('Verifikasi Lapang Adiwiyata 2024');
        $this->get('/ekstrakurikuler')->assertOk()->assertSee('Karawitan');
        $this->get('/spmb')->assertOk()->assertSee('2–6 Juni 2027');

        $firstId = Post::min('id');
        $this->artisan('demo:isi --jika-belum')->expectsOutputToContain('sudah terbaru')->assertSuccessful();
        $this->assertSame($firstId, Post::min('id'));

        // Versi lama (misalnya dari deploy sebelumnya) diganti dengan versi baru.
        $demo = setting('demo'); $demo['version'] = 'lama';
        app(\App\Support\SiteSettings::class)->set('demo', $demo);
        $this->artisan('demo:isi --jika-belum')->assertSuccessful();
        $this->assertSame(23, Post::count());
        $this->assertNotSame($firstId, Post::min('id'));

        $files = setting('demo.files');
        $this->artisan('demo:isi --hapus')->assertSuccessful();
        $this->assertSame(0, Post::count());
        $this->assertSame(0, Album::count());
        $this->assertSame('draft', Page::where('slug', 'spmb')->value('status'));
        $this->assertNull(Page::where('slug', 'ekstrakurikuler')->first());
        $this->assertSame($menuBefore, setting('menu'));
        $this->assertNull(setting('demo'));
        Storage::disk('public')->assertMissing($files[0]);
    }
}
