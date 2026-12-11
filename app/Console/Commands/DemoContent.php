<?php

namespace App\Console\Commands;

use App\Enums\PostStatus;
use App\Models\Album;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Support\PageBlocks;
use App\Support\RichText;
use App\Support\SiteSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Konten contoh untuk pratinjau (kabar, galeri, halaman, pengumuman, menu).
 * Semua yang dibuat dicatat di setting('demo') sehingga bisa dihapus bersih dengan demo:hapus,
 * dan pengaturan yang diubah dikembalikan seperti semula.
 */
class DemoContent extends Command
{
    protected $signature = 'demo:isi {--hapus : Hapus konten contoh dan kembalikan pengaturan} {--jika-belum : Lewati jika konten contoh sudah pernah diisi} {--paksa : Izinkan di produksi}';

    protected $description = 'Isi atau hapus konten contoh untuk pratinjau website';

    private const SOURCE = 'database/demo';

    public function handle(SiteSettings $settings): int
    {
        if (app()->isProduction() && ! $this->option('paksa')) {
            $this->error('Konten contoh tidak diisi di website produksi. Tambahkan --paksa jika memang disengaja.');

            return self::FAILURE;
        }
        if ($this->option('hapus')) {
            return $this->remove($settings);
        }
        $json = (string) file_get_contents(base_path(self::SOURCE.'/content.json'));
        $version = md5($json);
        if ($settings->get('demo')) {
            // --jika-belum: lewati jika versi konten sama; versi baru menggantikan yang lama.
            if ($this->option('jika-belum') && $settings->get('demo.version') === $version) {
                $this->line('Konten contoh sudah terbaru, dilewati.');

                return self::SUCCESS;
            }
            $this->remove($settings);
        }

        $data = json_decode($json, true);
        $author = User::whereIn('role', ['super_admin', 'editor'])->orderBy('id')->value('id');
        $record = ['posts' => [], 'albums' => [], 'pages' => [], 'files' => [], 'previous' => []];

        DB::transaction(function () use ($data, $author, $settings, $version, &$record) {
            foreach ($data['posts'] as $p) {
                $date = Carbon::parse($p['date']);
                $post = new Post([
                    'title' => $p['title'],
                    'category' => $p['category'],
                    'excerpt' => $p['excerpt'],
                    'body' => RichText::clean($p['body']),
                    'event_date' => $p['event'],
                ]);
                $post->body_format = 'html';
                $post->author_id = $author;
                $post->status = PostStatus::Published;
                $post->published_at = $date;
                $post->is_featured = (bool) $p['featured'];
                $post->cover_path = $this->copy($p['cover'], 'demo/kabar', $record);
                $post->save();
                foreach ($p['photos'] as $i => $photo) {
                    $post->photos()->create(['path' => $this->copy($photo['file'], 'demo/kabar', $record), 'caption' => $photo['caption'], 'sort_order' => $i + 1]);
                }
                DB::table('posts')->where('id', $post->id)->update(['created_at' => $date, 'updated_at' => $date]);
                $record['posts'][] = $post->id;
            }

            foreach ($data['albums'] as $a) {
                $date = Carbon::parse($a['date']);
                $album = new Album(['title' => $a['title'], 'description' => $a['description'], 'event_date' => $a['date']]);
                $album->author_id = $author;
                $album->status = PostStatus::Published;
                $album->published_at = $date->copy()->setTime(15, 0);
                $album->save();
                foreach ($a['items'] as $i => $item) {
                    $album->items()->create([
                        'type' => 'photo',
                        'path' => $this->copy($item['file'], 'demo/galeri', $record),
                        'caption' => $item['caption'],
                        'width' => $item['width'],
                        'height' => $item['height'],
                        'sort_order' => $i + 1,
                    ]);
                }
                $album->forceFill(['cover_item_id' => $album->items()->orderBy('sort_order')->value('id')])->save();
                DB::table('albums')->where('id', $album->id)->update(['created_at' => $date, 'updated_at' => $date]);
                $record['albums'][] = $album->id;
            }

            // Halaman Ekstrakurikuler (blok dari content.json; berkas gambar disalin ke disk public)
            $blocks = [];
            foreach ($data['ekskul_blocks'] as $b) {
                $type = $b['type'];
                $d = collect($b)->except(['type', 'file'])->all();
                if (isset($b['file'])) {
                    $d['path'] = $this->copy($b['file'], 'pages/demo', $record);
                }
                $blocks[] = ['id' => Str::lower(Str::random(10)), 'type' => $type, 'data' => $d];
            }
            $blocks[] = ['id' => Str::lower(Str::random(10)), 'type' => 'cta', 'data' => ['heading' => 'Ingin bergabung?', 'body' => 'Tanyakan jadwal latihan kepada wali kelas atau pembina ekstrakurikuler.', 'button_label' => 'Lihat kontak sekolah', 'button_url' => '/#kontak']];
            $page = new Page(['title' => 'Ekstrakurikuler', 'slug' => 'ekstrakurikuler', 'label' => 'Kegiatan murid', 'summary' => 'Pramuka, karawitan, drumband, music band, tari, PMR, serta atletik dan futsal untuk mengembangkan bakat murid.', 'blocks' => PageBlocks::clean($blocks)]);
            $page->status = 'published';
            $page->published_at = now();
            $page->save();
            $record['pages'][] = $page->id;

            // SPMB: tampilkan dengan jadwal contoh
            if ($spmb = Page::where('slug', 'spmb')->first()) {
                $record['previous']['spmb'] = ['status' => $spmb->status, 'blocks' => $spmb->blocks, 'published_at' => $spmb->published_at?->toIso8601String()];
                $dates = ['Senin, 3 Mei 2027', '2–6 Juni 2027', '7–9 Juni 2027', 'Kamis, 10 Juni 2027', '11–14 Juni 2027'];
                $spmb->blocks = collect($spmb->blocks)->map(function ($b) use ($dates) {
                    if ($b['type'] === 'steps') {
                        foreach ($b['data']['items'] as $i => $item) {
                            $b['data']['items'][$i]['date'] = $dates[$i] ?? $item['date'];
                        }
                    }

                    return $b;
                })->all();
                $spmb->status = 'published';
                $spmb->published_at ??= now();
                $spmb->save();
            }

            // Bar pengumuman dan menu
            $record['previous']['announcement'] = $settings->get('announcement');
            $record['previous']['menu'] = $settings->get('menu');
            $sas = Post::whereIn('id', $record['posts'])->where('title', 'like', '%Semester Ganjil 2026/2027%')->first();
            $settings->set('announcement', [
                'enabled' => true,
                'message' => 'Sumatif Akhir Semester ganjil 2026/2027: kelas VII–VIII 1–8 Desember, kelas IX 7–10 Desember 2026.',
                'link_label' => 'Lihat jadwal',
                'link_url' => $sas ? '/kegiatan/'.$sas->slug : '/kegiatan',
                'style' => 'gold', 'starts_at' => null, 'ends_at' => null, 'dismissible' => true, 'scope' => 'all',
            ]);
            $menu = [
                ['type' => 'route', 'value' => 'home', 'label' => 'Beranda', 'bottom' => true],
                ['type' => 'route', 'value' => 'profile', 'label' => 'Profil', 'bottom' => true],
                ['type' => 'route', 'value' => 'news', 'label' => 'Kegiatan', 'bottom' => true],
                ['type' => 'route', 'value' => 'gallery', 'label' => 'Galeri', 'bottom' => true],
                ['type' => 'route', 'value' => 'staff', 'label' => 'Guru & Karyawan', 'bottom' => false],
                ['type' => 'page', 'value' => (string) $page->id, 'label' => 'Ekstrakurikuler', 'bottom' => false],
            ];
            if ($spmb) {
                $menu[] = ['type' => 'page', 'value' => (string) $spmb->id, 'label' => 'SPMB', 'bottom' => false];
            }
            $menu[] = ['type' => 'route', 'value' => 'contact', 'label' => 'Kontak', 'bottom' => true];
            $settings->set('menu', $menu);

            $settings->set('demo', $record + ['version' => $version, 'created_at' => now()->toIso8601String()]);
        });

        $this->info(sprintf('Konten contoh diisi: %d kabar, %d album, %d halaman, bar pengumuman, dan menu.', count($record['posts']), count($record['albums']), count($record['pages']) + 1));

        return self::SUCCESS;
    }

    private function remove(SiteSettings $settings): int
    {
        $record = $settings->get('demo');
        if (! $record) {
            $this->line('Tidak ada konten contoh.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($record, $settings) {
            Post::whereIn('id', $record['posts'] ?? [])->get()->each->delete();
            Album::whereIn('id', $record['albums'] ?? [])->get()->each->delete();
            Page::whereIn('id', $record['pages'] ?? [])->delete();

            if (($prev = $record['previous']['spmb'] ?? null) && ($spmb = Page::where('slug', 'spmb')->first())) {
                $spmb->blocks = $prev['blocks'];
                $spmb->status = $prev['status'];
                $spmb->published_at = $prev['published_at'] ? Carbon::parse($prev['published_at']) : null;
                $spmb->save();
            }
            foreach (['announcement', 'menu'] as $key) {
                $value = $record['previous'][$key] ?? null;
                $value === null ? Setting::where('key', $key)->delete() : $settings->set($key, $value);
            }
            Setting::where('key', 'demo')->delete();
        });
        Storage::disk('public')->delete($record['files'] ?? []);
        $settings->flush();

        $this->info('Konten contoh dihapus dan pengaturan dikembalikan.');

        return self::SUCCESS;
    }

    private function copy(string $file, string $dir, array &$record): string
    {
        $path = $dir.'/'.$file;
        Storage::disk('public')->put($path, file_get_contents(base_path(self::SOURCE.'/img/'.$file)));
        $record['files'][] = $path;

        return $path;
    }
}
