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
        $this->assertSame(22, Post::count());
        $this->assertSame(8, Album::count());
        $this->assertSame('published', Page::where('slug', 'spmb')->value('status'));
        Storage::disk('public')->assertExists(Post::first()->cover_path);

        $this->get('/')->assertOk()->assertSee('Sumatif Akhir Semester ganjil')->assertSee('Ekstrakurikuler');
        $this->get('/kegiatan')->assertOk()->assertSee('Tim Voli Putri Raih Juara 2');
        $this->get('/galeri')->assertOk()->assertSee('Persami Pramuka 2025');
        $this->get('/ekstrakurikuler')->assertOk()->assertSee('Klub koding');
        $this->get('/spmb')->assertOk()->assertSee('2–6 Juni 2027');

        $this->artisan('demo:isi --jika-belum')->assertSuccessful();
        $this->assertSame(22, Post::count());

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
