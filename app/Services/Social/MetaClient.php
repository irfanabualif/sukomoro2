<?php

namespace App\Services\Social;

use App\Models\SocialConnection;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Pemanggil Graph API Meta untuk MEMBACA Halaman Facebook dan Instagram profesional milik sekolah.
 * Tidak ada izin menulis/menerbitkan yang diminta.
 */
class MetaClient
{
    public const VERSION = 'v25.0';

    /** Izin yang diminta saat menyambungkan; semuanya hanya-baca. */
    public const SCOPES = ['pages_show_list', 'pages_read_engagement', 'instagram_basic', 'business_management'];

    public function __construct(private SocialConnection $connection) {}

    public static function for(SocialConnection $connection): self
    {
        return new self($connection);
    }

    public function loginUrl(string $redirectUri, string $state): string
    {
        return 'https://www.facebook.com/'.self::VERSION.'/dialog/oauth?'.http_build_query([
            'client_id' => $this->connection->app_id,
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'response_type' => 'code',
            'scope' => implode(',', self::SCOPES),
        ]);
    }

    /** Kode dari Facebook → token pengguna berumur panjang. */
    public function exchangeCode(string $code, string $redirectUri): string
    {
        $short = $this->get('oauth/access_token', [
            'client_id' => $this->connection->app_id,
            'client_secret' => $this->connection->app_secret,
            'redirect_uri' => $redirectUri,
            'code' => $code,
        ])['access_token'] ?? null;

        $long = $this->get('oauth/access_token', [
            'grant_type' => 'fb_exchange_token',
            'client_id' => $this->connection->app_id,
            'client_secret' => $this->connection->app_secret,
            'fb_exchange_token' => $short,
        ])['access_token'] ?? null;

        if (! $long) {
            throw new RuntimeException('Facebook tidak memberikan token akses. Coba sambungkan ulang.');
        }

        return $long;
    }

    /**
     * Halaman yang dikelola pengguna, beserta token Halaman dan akun Instagram yang tertaut.
     *
     * @return array<int, array{id:string, name:string, token:string, ig_id:?string, ig_username:?string}>
     */
    public function pages(string $userToken): array
    {
        $data = $this->get('me/accounts', [
            'fields' => 'id,name,access_token,instagram_business_account{id,username}',
            'limit' => 50,
            'access_token' => $userToken,
        ])['data'] ?? [];

        return array_values(array_map(fn ($p) => [
            'id' => (string) $p['id'],
            'name' => (string) ($p['name'] ?? 'Halaman'),
            'token' => (string) ($p['access_token'] ?? ''),
            'ig_id' => isset($p['instagram_business_account']['id']) ? (string) $p['instagram_business_account']['id'] : null,
            'ig_username' => $p['instagram_business_account']['username'] ?? null,
        ], array_filter($data, fn ($p) => ! empty($p['access_token']))));
    }

    /** @return array<int, array<string, mixed>> */
    public function facebookPosts(int $limit = 25): array
    {
        return $this->get($this->connection->page_id.'/published_posts', [
            'fields' => 'id,message,created_time,permalink_url,full_picture,attachments{media_type,media,subattachments{media,media_type}}',
            'limit' => $limit,
            'access_token' => $this->connection->page_token,
        ])['data'] ?? [];
    }

    /** @return array<int, array<string, mixed>> */
    public function instagramPosts(int $limit = 25): array
    {
        if (! $this->connection->ig_user_id) {
            return [];
        }

        return $this->get($this->connection->ig_user_id.'/media', [
            'fields' => 'id,caption,media_type,media_url,thumbnail_url,permalink,timestamp,children{media_type,media_url,thumbnail_url}',
            'limit' => $limit,
            'access_token' => $this->connection->page_token,
        ])['data'] ?? [];
    }

    /** @return array<string, mixed> */
    private function get(string $path, array $query): array
    {
        // Ulangi hanya bila koneksi putus atau server Meta bermasalah, bukan saat permintaan ditolak.
        $response = Http::timeout(20)->retry(2, 500, fn ($e) => $e instanceof \Illuminate\Http\Client\ConnectionException
                || ($e instanceof \Illuminate\Http\Client\RequestException && $e->response->serverError()), throw: false)
            ->get('https://graph.facebook.com/'.self::VERSION.'/'.ltrim($path, '/'), $query);

        if ($response->failed()) {
            throw new RuntimeException($this->explain($response));
        }

        return (array) $response->json();
    }

    /** Pesan galat Meta diterjemahkan ke bahasa yang bisa ditindaklanjuti operator. Token tidak pernah ikut dicatat. */
    private function explain(Response $response): string
    {
        $error = (array) $response->json('error', []);
        $code = (int) ($error['code'] ?? 0);

        return match (true) {
            $code === 190 => 'Sambungan ke Facebook kedaluwarsa atau dicabut. Tekan "Sambungkan ulang".',
            in_array($code, [10, 200], true) || ($code >= 200 && $code < 300) => 'Izin akses belum lengkap. Sambungkan ulang dan centang semua izin yang diminta.',
            in_array($code, [4, 17, 32, 613], true) => 'Batas permintaan Meta sedang tercapai. Sistem akan mencoba lagi nanti.',
            $code === 100 => 'Halaman atau akun Instagram tidak ditemukan. Pastikan Instagram sudah profesional dan tertaut ke Halaman.',
            default => 'Meta menolak permintaan (kode '.($code ?: $response->status()).'). '.str($error['message'] ?? '')->limit(160),
        };
    }
}
