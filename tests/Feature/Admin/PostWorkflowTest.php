<?php

namespace Tests\Feature\Admin;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function guru(): User
    {
        return User::factory()->create(['name' => 'Bu Amalia']);
    }

    private function editor(): User
    {
        return User::factory()->editor()->withTwoFactor()->create();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Juara 1 Lomba Pidato Bahasa Jawa',
            'category' => 'Prestasi',
            'body' => "Murid kelas VIII meraih juara pertama.\n\nLomba diadakan di Magetan.",
            'action' => 'draft',
        ], $overrides);
    }

    private function postBy(User $user, array $attributes = []): Post
    {
        $post = new Post(array_merge(['title' => 'Tulisan uji', 'category' => 'Kegiatan', 'body' => 'Isi.'], $attributes));
        $post->author_id = $user->id;
        $post->status = $attributes['status'] ?? PostStatus::Draft;
        $post->body_format = $attributes['body_format'] ?? 'html';
        $post->save();

        return $post;
    }

    public function test_alur_lengkap_kontributor_mengajukan_editor_menerbitkan(): void
    {
        $guru = $this->guru();

        $this->actingAs($guru)->post('/admin/kegiatan', $this->payload(['action' => 'submit']))->assertSessionHasNoErrors();
        $post = Post::firstOrFail();
        $this->assertSame(PostStatus::Pending, $post->status);
        $this->assertSame('juara-1-lomba-pidato-bahasa-jawa', $post->slug);
        $this->assertNotNull($post->submitted_at);

        // Belum tampil untuk umum.
        $this->get('/kegiatan/'.$post->slug)->assertNotFound();
        $this->get('/kegiatan')->assertDontSee('Juara 1 Lomba Pidato');

        $editor = $this->editor();
        $this->actingAs($editor)->get('/admin')->assertSee('Juara 1 Lomba Pidato Bahasa Jawa')->assertSee('Menunggu tinjauan');
        $this->post("/admin/kegiatan/{$post->id}/terbitkan")->assertRedirect();

        $post->refresh();
        $this->assertSame(PostStatus::Published, $post->status);
        $this->assertSame($editor->id, $post->reviewer_id);
        $this->assertDatabaseHas('activity_logs', ['action' => 'post_published', 'subject_id' => $post->id]);

        $this->get('/kegiatan')->assertOk()->assertSee('Juara 1 Lomba Pidato Bahasa Jawa');
        $this->get('/kegiatan/'.$post->slug)->assertOk()->assertSee('Lomba diadakan di Magetan.')->assertSee('Bu Amalia');
        $this->get('/')->assertSee('Kabar terbaru')->assertSee('Juara 1 Lomba Pidato Bahasa Jawa');
    }

    public function test_kontributor_tidak_bisa_menerbitkan_sendiri(): void
    {
        $this->actingAs($this->guru())->post('/admin/kegiatan', $this->payload(['action' => 'publish']))->assertSessionHasErrors('action');
        $this->assertSame(0, Post::count());

        $post = $this->postBy(auth()->user());
        $this->post("/admin/kegiatan/{$post->id}/terbitkan")->assertForbidden();
        $this->assertSame(PostStatus::Draft, $post->fresh()->status);
    }

    public function test_kontributor_hanya_mengelola_tulisan_sendiri_yang_belum_terbit(): void
    {
        $guru = $this->guru();
        $lain = $this->postBy(User::factory()->create(), ['title' => 'Tulisan guru lain']);
        $terbit = $this->postBy($guru, ['title' => 'Sudah terbit', 'status' => PostStatus::Published, 'published_at' => now()]);

        $this->actingAs($guru);
        $this->get('/admin/kegiatan')->assertOk()->assertSee('Sudah terbit')->assertDontSee('Tulisan guru lain');
        $this->get("/admin/kegiatan/{$lain->id}/ubah")->assertForbidden();
        $this->get("/admin/kegiatan/{$lain->id}/pratinjau")->assertForbidden();
        $this->put("/admin/kegiatan/{$lain->id}", $this->payload())->assertForbidden();
        $this->delete("/admin/kegiatan/{$lain->id}")->assertForbidden();
        $this->put("/admin/kegiatan/{$terbit->id}", $this->payload())->assertForbidden();
        $this->get("/admin/kegiatan/{$terbit->id}/pratinjau")->assertOk();
    }

    public function test_editor_mengembalikan_dengan_catatan_lalu_kontributor_mengajukan_ulang(): void
    {
        $guru = $this->guru();
        $post = $this->postBy($guru, ['status' => PostStatus::Pending]);
        $this->actingAs($this->editor());

        $this->post("/admin/kegiatan/{$post->id}/kembalikan", ['review_note' => ''])->assertSessionHasErrors('review_note');
        $this->post("/admin/kegiatan/{$post->id}/kembalikan", ['review_note' => 'Tambahkan foto penyerahan piala.'])->assertRedirect();
        $this->assertSame(PostStatus::Revision, $post->fresh()->status);

        $this->actingAs($guru)->get("/admin/kegiatan/{$post->id}/ubah")->assertSee('Tambahkan foto penyerahan piala.')->assertSee('Ajukan ulang');

        // Menyimpan draf tidak menghilangkan status "perlu perbaikan".
        $this->put("/admin/kegiatan/{$post->id}", $this->payload(['action' => 'draft']));
        $this->assertSame(PostStatus::Revision, $post->fresh()->status);

        $this->put("/admin/kegiatan/{$post->id}", $this->payload(['action' => 'submit']));
        $this->assertSame(PostStatus::Pending, $post->fresh()->status);
    }

    public function test_jadwal_terbit_dan_menarik_tulisan(): void
    {
        $this->actingAs($this->editor())->post('/admin/kegiatan', $this->payload([
            'action' => 'publish',
            'published_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ]))->assertSessionHasNoErrors();
        $post = Post::firstOrFail();

        $this->assertTrue($post->isScheduled());
        $this->get('/kegiatan/'.$post->slug)->assertNotFound();

        $this->travel(3)->days();
        $this->get('/kegiatan/'.$post->slug)->assertOk();

        $this->post("/admin/kegiatan/{$post->id}/tarik")->assertRedirect();
        $this->assertSame(PostStatus::Draft, $post->fresh()->status);
        $this->get('/kegiatan/'.$post->slug)->assertNotFound();
    }

    public function test_isi_tulisan_dibersihkan_dari_html_dan_tautan_berbahaya(): void
    {
        $post = $this->postBy($this->guru(), [
            'status' => PostStatus::Published, 'published_at' => now(), 'body_format' => 'markdown',
            'body' => "## Subjudul\n\n**Tebal** <script>alert(1)</script> <img src=x onerror=alert(1)>\n\n[klik](javascript:alert(1)) dan [aman](https://kemdikbud.go.id)",
        ]);

        $html = $this->get('/kegiatan/'.$post->slug)->assertOk()->getContent();
        $this->assertStringContainsString('<h2>Subjudul</h2>', $html);
        $this->assertStringContainsString('<strong>Tebal</strong>', $html);
        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringNotContainsString('onerror=alert', $html);
        $this->assertStringNotContainsString('href="javascript:', $html);
        $this->assertStringContainsString('href="https://kemdikbud.go.id"', $html);
    }

    public function test_editor_html_dibersihkan_di_server(): void
    {
        Storage::fake('public');
        $guru = $this->guru();
        $this->actingAs($guru);

        $image = $this->postJson('/admin/kegiatan/gambar', ['image' => UploadedFile::fake()->image('a.jpg', 2000, 1500)])->assertCreated()->json('url');
        $this->assertStringStartsWith('/storage/posts/body/', $image);

        $this->post('/admin/kegiatan', $this->payload([
            'body' => '<h2 style="text-align: center">Juara</h2><p onclick="x()">Isi <a href="javascript:alert(1)">jahat</a> dan <a href="https://kemdikbud.go.id">aman</a><script>alert(1)</script></p>'
                .'<img src="'.$image.'" alt="Piala"><img src="https://evil.example/x.png">'
                .'<div data-youtube-video><iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"></iframe></div><iframe src="https://evil.example"></iframe>'
                .'<table><tbody><tr><th><p>Nama</p></th></tr><tr><td><p>Ani</p></td></tr></tbody></table><blockquote><p>Kutipan</p></blockquote>',
        ]))->assertSessionHasNoErrors();

        $post = Post::latest('id')->firstOrFail();
        $this->assertSame('html', $post->body_format);
        $this->assertStringContainsString('<h2 data-align="center">Juara</h2>', $post->body);
        $this->assertStringNotContainsString('onclick', $post->body);
        $this->assertStringNotContainsString('javascript:', $post->body);
        $this->assertStringNotContainsString('<script', $post->body);
        $this->assertStringNotContainsString('evil.example', $post->body);
        $this->assertStringContainsString('<div data-youtube="dQw4w9WgXcQ"></div>', $post->body);

        $html = $post->bodyHtml();
        $this->assertStringContainsString('youtube-nocookie.com/embed/dQw4w9WgXcQ', $html);
        $this->assertStringContainsString('<div class="table-wrap"><table>', $html);
        $this->assertStringContainsString('alt="Piala"', $html);
        $this->assertStringContainsString('style="text-align: center"', $post->bodyForEditor());

        // Isi kosong ditolak; gambar sisipan yang dihapus dari isi ikut dihapus dari penyimpanan.
        $this->put('/admin/kegiatan/'.$post->id, $this->payload(['body' => '<p></p>']))->assertSessionHasErrors('body');
        $this->put('/admin/kegiatan/'.$post->id, $this->payload(['body' => '<p>Tanpa gambar.</p>']))->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing(substr($image, strlen('/storage/')));
    }

    public function test_tulisan_markdown_lama_tetap_tampil_dan_bisa_diedit(): void
    {
        $post = $this->postBy($this->guru(), ['status' => PostStatus::Published, 'published_at' => now(), 'body_format' => 'markdown', 'body' => "Paragraf **tebal**.\n\n- satu\n- dua"]);
        $this->get('/kegiatan/'.$post->slug)->assertOk()->assertSee('<strong>tebal</strong>', false)->assertSee('<li>satu</li>', false);
        $this->assertStringContainsString('<ul>', $post->bodyForEditor());
        $this->assertSame('Paragraf tebal. satu dua', $post->summary());
    }

    public function test_sampul_dan_foto_kegiatan(): void
    {
        Storage::fake('public');
        $guru = $this->guru();

        $this->actingAs($guru)->post('/admin/kegiatan', $this->payload([
            'photos' => [UploadedFile::fake()->image('a.jpg', 2400, 1800), UploadedFile::fake()->image('b.png', 800, 1200)],
        ]))->assertSessionHasNoErrors();

        $post = Post::firstOrFail();
        $this->assertNull($post->cover_path);
        $this->assertCount(2, $post->photos);
        $this->assertSame($post->photos->first()->path, $post->coverPath());
        [$w] = getimagesizefromstring(Storage::disk('public')->get($post->photos->first()->path));
        $this->assertSame(1600, $w);

        $first = $post->photos->first();
        $this->put("/admin/kegiatan/{$post->id}", $this->payload([
            'cover' => UploadedFile::fake()->image('cover.jpg', 1920, 1440),
            'remove_photos' => [$first->id],
            'captions' => [$post->photos->last()->id => 'Penyerahan piala'],
        ]))->assertSessionHasNoErrors();

        $post->refresh();
        Storage::disk('public')->assertMissing($first->path);
        [$cw, $ch] = getimagesizefromstring(Storage::disk('public')->get($post->cover_path));
        $this->assertSame([1600, 900], [$cw, $ch]);
        $this->assertSame('Penyerahan piala', $post->photos->first()->caption);

        $paths = [$post->cover_path, ...$post->photos->pluck('path')];
        $this->delete("/admin/kegiatan/{$post->id}")->assertRedirect('/admin/kegiatan');
        foreach ($paths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_alamat_tetap_setelah_terbit_dan_judul_ganda_dapat_alamat_unik(): void
    {
        $editor = $this->editor();
        $this->actingAs($editor)->post('/admin/kegiatan', $this->payload(['action' => 'publish']));
        $this->post('/admin/kegiatan', $this->payload());
        [$a, $b] = Post::orderBy('id')->get();
        $this->assertSame($a->slug.'-2', $b->slug);

        $this->put("/admin/kegiatan/{$a->id}", $this->payload(['title' => 'Judul diperbarui', 'action' => 'save']));
        $this->assertSame('juara-1-lomba-pidato-bahasa-jawa', $a->fresh()->slug);
        $this->assertSame(PostStatus::Published, $a->fresh()->status);

        $this->put("/admin/kegiatan/{$b->id}", $this->payload(['title' => 'Draf berganti judul', 'action' => 'draft']));
        $this->assertSame('draf-berganti-judul', $b->fresh()->slug);
    }

    public function test_kategori_mengikuti_pengaturan(): void
    {
        $editor = $this->editor();
        $this->actingAs($editor)->put('/admin/pengaturan/kategori', ['post_categories' => ['Kegiatan', 'kegiatan', 'Literasi', '']])->assertSessionHasNoErrors();
        $this->assertSame(['Kegiatan', 'Literasi'], Post::categories());

        $this->post('/admin/kegiatan', $this->payload(['category' => 'Prestasi']))->assertSessionHasErrors('category');
        $this->post('/admin/kegiatan', $this->payload(['category' => 'Literasi', 'action' => 'publish']))->assertSessionHasNoErrors();
        $this->put('/admin/pengaturan/kategori', ['post_categories' => []])->assertSessionHasErrors('post_categories');

        $this->get('/kegiatan?kategori=Literasi')->assertOk()->assertSee('Juara 1 Lomba Pidato');
    }
}
