<?php

namespace Tests\Feature\Admin;

use App\Enums\PostStatus;
use App\Models\Album;
use App\Models\AlbumItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AlbumWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function editor(): User
    {
        return User::factory()->editor()->withTwoFactor()->create();
    }

    private function albumBy(User $user, array $attributes = []): Album
    {
        $album = new Album(['title' => $attributes['title'] ?? 'Upacara HUT RI']);
        $album->author_id = $user->id;
        $album->status = $attributes['status'] ?? PostStatus::Draft;
        $album->published_at = $attributes['published_at'] ?? null;
        $album->save();

        return $album;
    }

    private function upload(Album $album, int $w = 1800, int $h = 1200)
    {
        return $this->postJson("/admin/galeri/{$album->id}/foto", ['photo' => UploadedFile::fake()->image('foto.jpg', $w, $h)]);
    }

    public function test_kontributor_membuat_album_mengunggah_dan_mengajukan_lalu_editor_menerbitkan(): void
    {
        $guru = User::factory()->create(['name' => 'Pak Wawan']);
        $this->actingAs($guru)->post('/admin/galeri', ['title' => 'Class Meeting Desember', 'event_date' => '2026-12-10'])->assertRedirect();
        $album = Album::firstOrFail();
        $this->assertSame('class-meeting-desember', $album->slug);

        // Album kosong tidak bisa diajukan.
        $this->put("/admin/galeri/{$album->id}", ['title' => $album->title, 'action' => 'submit'])->assertSessionHasErrors('items');

        $first = $this->upload($album)->assertCreated()->json();
        $this->upload($album, 900, 1600)->assertCreated();
        $item = AlbumItem::findOrFail($first['id']);
        $this->assertSame([1800, 1200], [$item->width, $item->height]);
        Storage::disk('public')->assertExists($item->path);

        $this->put("/admin/galeri/{$album->id}", [
            'title' => 'Class Meeting Desember', 'action' => 'submit',
            'captions' => [$item->id => 'Final futsal'],
            'new_videos' => ['https://youtu.be/dQw4w9WgXcQ'],
        ])->assertSessionHasNoErrors();
        $album->refresh();
        $this->assertSame(PostStatus::Pending, $album->status);
        $this->assertSame(3, $album->items()->count());
        $this->assertSame('Final futsal', $item->fresh()->caption);

        $this->get('/galeri/class-meeting-desember')->assertNotFound();
        $this->actingAs($guru)->post("/admin/galeri/{$album->id}/terbitkan")->assertForbidden();

        $this->actingAs($this->editor())->get('/admin/galeri')->assertSee('Class Meeting Desember');
        $this->post("/admin/galeri/{$album->id}/terbitkan")->assertRedirect();

        $this->get('/galeri')->assertOk()->assertSee('Class Meeting Desember')->assertSee('2 foto · 1 video');
        $this->get('/galeri/class-meeting-desember')->assertOk()->assertSee('Final futsal')->assertSee('Putar video')->assertSee('i.ytimg.com/vi/dQw4w9WgXcQ', false);
        $this->get('/')->assertSee('Momen yang kami simpan.');
    }

    public function test_hak_akses_kontributor_pada_album(): void
    {
        $guru = User::factory()->create();
        $lain = $this->albumBy(User::factory()->create(), ['title' => 'Album guru lain']);
        $terbit = $this->albumBy($guru, ['title' => 'Sudah terbit', 'status' => PostStatus::Published, 'published_at' => now()]);

        $this->actingAs($guru);
        $this->get('/admin/galeri')->assertSee('Sudah terbit')->assertDontSee('Album guru lain');
        $this->get("/admin/galeri/{$lain->id}/ubah")->assertForbidden();
        $this->upload($lain)->assertForbidden();
        $this->upload($terbit)->assertForbidden();
        $this->delete("/admin/galeri/{$lain->id}")->assertForbidden();
        $this->put("/admin/galeri/{$terbit->id}", ['title' => 'x', 'action' => 'draft'])->assertForbidden();
    }

    public function test_tautan_video_bukan_youtube_ditolak(): void
    {
        $album = $this->albumBy($editor = $this->editor());
        $this->actingAs($editor)->put("/admin/galeri/{$album->id}", [
            'title' => $album->title, 'action' => 'draft',
            'new_videos' => ['https://youtu.be/dQw4w9WgXcQ', 'https://evil.example/watch?v=dQw4w9WgXcQ'],
        ])->assertSessionHasErrors('new_videos.1');
        $this->assertSame(0, $album->items()->count());
    }

    public function test_urutan_sampul_dan_hapus_item(): void
    {
        $editor = $this->editor();
        $album = $this->albumBy($editor);
        $this->actingAs($editor);
        $ids = collect([$this->upload($album), $this->upload($album), $this->upload($album)])->map(fn ($r) => $r->json('id'))->all();
        $removedPath = AlbumItem::find($ids[0])->path;

        $this->put("/admin/galeri/{$album->id}", [
            'title' => $album->title, 'action' => 'publish',
            'order' => [$ids[2], $ids[1]],
            'remove' => [$ids[0]],
            'cover_item_id' => $ids[1],
        ])->assertSessionHasNoErrors();

        $album->refresh();
        $this->assertSame([$ids[2], $ids[1]], $album->items->pluck('id')->all());
        $this->assertSame($ids[1], $album->cover_item_id);
        Storage::disk('public')->assertMissing($removedPath);
        $this->assertTrue($album->isLive());

        // Sampul dari album lain diabaikan.
        $other = $this->albumBy($editor, ['title' => 'Lain']);
        $foreign = $this->upload($other)->json('id');
        $this->put("/admin/galeri/{$album->id}", ['title' => $album->title, 'action' => 'save', 'cover_item_id' => $foreign]);
        $this->assertNull($album->fresh()->cover_item_id);
    }

    public function test_unggahan_bukan_gambar_ditolak_dan_hapus_album_menghapus_berkas(): void
    {
        $editor = $this->editor();
        $album = $this->albumBy($editor);
        $this->actingAs($editor);

        $this->postJson("/admin/galeri/{$album->id}/foto", ['photo' => UploadedFile::fake()->create('virus.jpg', 10, 'image/jpeg')])->assertStatus(422);
        $path = AlbumItem::find($this->upload($album)->json('id'))->path;

        $this->delete("/admin/galeri/{$album->id}")->assertRedirect('/admin/galeri');
        $this->assertModelMissing($album);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_pengenal_tautan_youtube(): void
    {
        $this->assertSame('dQw4w9WgXcQ', AlbumItem::youtubeId('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=42s'));
        $this->assertSame('dQw4w9WgXcQ', AlbumItem::youtubeId('https://youtube.com/shorts/dQw4w9WgXcQ?si=abc'));
        $this->assertSame('dQw4w9WgXcQ', AlbumItem::youtubeId('youtu.be/dQw4w9WgXcQ'));
        $this->assertNull(AlbumItem::youtubeId('https://vimeo.com/123'));
        $this->assertNull(AlbumItem::youtubeId('https://notyoutube.com/watch?v=dQw4w9WgXcQ'));
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0', (new AlbumItem(['type' => 'video', 'video_id' => 'dQw4w9WgXcQ']))->embedUrl());
    }
}
