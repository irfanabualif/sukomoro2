<?php

namespace App\Services\Social;

use App\Models\SocialConnection;
use App\Models\SocialPost;
use App\Support\ImageStore;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Mengambil postingan terbaru dari Halaman Facebook dan Instagram sekolah.
 * Postingan baru langsung tampil (bawaan), atau masuk antrean jika "tayang otomatis" dimatikan.
 */
class SocialSync
{
    /** Foto per postingan yang disalin (karusel bisa berisi banyak). */
    private const MAX_IMAGES = 6;

    public function __construct(private ImageStore $images) {}

    /** @return array{new:int, updated:int} */
    public function run(SocialConnection $connection): array
    {
        $client = MetaClient::for($connection);
        $result = ['new' => 0, 'updated' => 0];

        try {
            foreach ($client->instagramPosts() as $item) {
                $this->import('instagram', $item['id'], [
                    'permalink' => $item['permalink'] ?? null,
                    'caption' => $item['caption'] ?? null,
                    'media_type' => $item['media_type'] ?? null,
                    'posted_at' => $item['timestamp'] ?? null,
                ], fn () => $this->instagramImages($item), $result);
            }
            foreach ($client->facebookPosts() as $item) {
                // Postingan tanpa teks dan tanpa gambar (misalnya ganti foto profil) dilewati.
                if (blank($item['message'] ?? null) && blank($item['full_picture'] ?? null)) {
                    continue;
                }
                $this->import('facebook', $item['id'], [
                    'permalink' => $item['permalink_url'] ?? null,
                    'caption' => $item['message'] ?? null,
                    'media_type' => strtoupper((string) ($item['attachments']['data'][0]['media_type'] ?? (isset($item['full_picture']) ? 'photo' : 'status'))),
                    'posted_at' => $item['created_time'] ?? null,
                ], fn () => $this->facebookImages($item), $result);
            }
            $connection->forceFill(['last_synced_at' => now(), 'last_error' => null])->save();
        } catch (Throwable $e) {
            $connection->forceFill(['last_error' => $e->getMessage()])->save();
            throw $e;
        }

        return $result;
    }

    private function import(string $platform, string $id, array $data, callable $images, array &$result): void
    {
        $post = SocialPost::firstOrNew(['platform' => $platform, 'external_id' => $id]);
        $data['posted_at'] = isset($data['posted_at']) ? Carbon::parse($data['posted_at']) : null;
        $post->fill($data);

        if (! $post->exists) {
            $post->status = SocialPost::autoPublish() ? SocialPost::APPROVED : SocialPost::PENDING;
            $post->images = $images();
            $post->save();
            $result['new']++;
        } elseif ($post->isDirty()) {
            $post->save();
            $result['updated']++;
        }
    }

    /** @return array<int, string> */
    private function instagramImages(array $item): array
    {
        $sources = ($item['media_type'] ?? '') === 'CAROUSEL_ALBUM'
            ? array_map(fn ($c) => $c['media_type'] === 'VIDEO' ? ($c['thumbnail_url'] ?? null) : ($c['media_url'] ?? null), $item['children']['data'] ?? [])
            : [($item['media_type'] ?? '') === 'VIDEO' ? ($item['thumbnail_url'] ?? null) : ($item['media_url'] ?? null)];

        return $this->download($sources);
    }

    /** @return array<int, string> */
    private function facebookImages(array $item): array
    {
        $attachment = $item['attachments']['data'][0] ?? [];
        $subs = array_map(fn ($s) => $s['media']['image']['src'] ?? null, $attachment['subattachments']['data'] ?? []);

        return $this->download($subs ?: [$item['full_picture'] ?? ($attachment['media']['image']['src'] ?? null)]);
    }

    /** @return array<int, string> */
    private function download(array $urls): array
    {
        $paths = [];
        foreach (array_slice(array_filter($urls), 0, self::MAX_IMAGES) as $url) {
            // Hanya dari server gambar milik Meta, lewat HTTPS.
            if (! preg_match('#^https://[a-z0-9.-]+\.(fbcdn\.net|cdninstagram\.com)/#i', $url)) {
                continue;
            }
            try {
                $response = Http::timeout(20)->withOptions(['allow_redirects' => false])->get($url);
                if ($response->ok() && strlen($response->body()) < 15 * 1024 * 1024
                    && ($path = $this->images->storeBinary($response->body(), 'social', 1600, 1600))) {
                    $paths[] = $path;
                }
            } catch (Throwable) {
                // Satu foto gagal tidak menggagalkan postingan; teks dan tautan tetap tersimpan.
            }
        }

        return $paths;
    }
}
