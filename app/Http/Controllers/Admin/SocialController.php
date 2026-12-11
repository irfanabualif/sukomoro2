<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SocialConnection;
use App\Models\SocialPost;
use App\Services\Social\MetaClient;
use App\Services\Social\SocialSync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class SocialController extends Controller
{
    public function index(Request $request): View
    {
        $default = SocialPost::autoPublish() && ! SocialPost::where('status', SocialPost::PENDING)->exists() ? SocialPost::APPROVED : SocialPost::PENDING;
        $status = in_array($request->query('status'), [SocialPost::PENDING, SocialPost::APPROVED, SocialPost::HIDDEN], true) ? $request->query('status') : $default;

        $posts = SocialPost::where('status', $status)->orderByDesc('posted_at')->paginate(24)->withQueryString();
        $counts = SocialPost::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $heartbeat = Cache::get('scheduler.heartbeat');

        return view('admin.social.index', [
            'posts' => $posts,
            'status' => $status,
            'counts' => $counts,
            'connection' => SocialConnection::meta(),
            'cronAlive' => $heartbeat && Carbon::parse($heartbeat)->gt(now()->subMinutes(5)),
            'heartbeat' => $heartbeat ? Carbon::parse($heartbeat) : null,
        ]);
    }

    /** Setujui, sembunyikan, atau kembalikan ke antrean; satu atau banyak sekaligus. */
    public function review(Request $request): RedirectResponse
    {
        // Tombol per kartu mengirim "aksi:id"; tombol massal mengirim ids[] + action.
        if (preg_match('/^(approve|hide|pending):(\d+)$/', (string) $request->input('one'), $m)) {
            $request->merge(['action' => $m[1], 'ids' => [(int) $m[2]]]);
        }
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:100'],
            'ids.*' => ['integer'],
            'action' => ['required', Rule::in(['approve', 'hide', 'pending'])],
        ], ['ids.required' => 'Pilih minimal satu postingan.']);

        $status = ['approve' => SocialPost::APPROVED, 'hide' => SocialPost::HIDDEN, 'pending' => SocialPost::PENDING][$data['action']];
        $count = SocialPost::whereIn('id', $data['ids'])->update([
            'status' => $status,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $label = ['approve' => 'menampilkan', 'hide' => 'menyembunyikan', 'pending' => 'mengembalikan ke antrean'][$data['action']];
        ActivityLog::record('social_reviewed', ucfirst($label)." {$count} postingan media sosial");

        return back()->with('success', match ($data['action']) {
            'approve' => "{$count} postingan sekarang tampil di website.",
            'hide' => "{$count} postingan disembunyikan.",
            'pending' => "{$count} postingan dikembalikan ke antrean.",
        });
    }

    /** Tayang otomatis: postingan baru langsung tampil, atau masuk antrean dulu. */
    public function options(Request $request, \App\Support\SiteSettings $settings): RedirectResponse
    {
        $auto = $request->boolean('auto_publish');
        $settings->set('social_feed', array_merge((array) $settings->get('social_feed', []), ['auto_publish' => $auto]));
        ActivityLog::record('settings_updated', $auto ? 'Menyalakan tayang otomatis media sosial' : 'Mematikan tayang otomatis media sosial');

        return back()->with('success', $auto
            ? 'Postingan baru dari Instagram & Facebook sekarang langsung tampil di website.'
            : 'Postingan baru akan masuk antrean dan tampil setelah Anda setujui.');
    }

    public function sync(SocialSync $sync): RedirectResponse
    {
        $connection = SocialConnection::meta();
        abort_unless($connection->isConnected(), 404);

        try {
            $result = $sync->run($connection);
        } catch (Throwable $e) {
            return back()->with('error', 'Sinkron gagal: '.$e->getMessage());
        }

        return redirect()->route('admin.social.index')->with('success', $result['new']
            ? "{$result['new']} postingan baru masuk antrean."
            : 'Tidak ada postingan baru. Semua sudah terambil.');
    }

    // ---------- Pengaturan aplikasi & sambungan (Super Admin) ----------

    public function setup(): View
    {
        return view('admin.social.setup', [
            'connection' => SocialConnection::meta(),
            'redirectUri' => route('admin.social.callback'),
            'pages' => session('social.pages', []),
        ]);
    }

    public function saveApp(Request $request): RedirectResponse
    {
        $connection = SocialConnection::meta();
        $data = $request->validate([
            'app_id' => ['required', 'digits_between:5,30'],
            'app_secret' => [$connection->app_secret ? 'nullable' : 'required', 'string', 'regex:/^[a-f0-9]{32}$/i'],
        ], [
            'app_id.digits_between' => 'App ID berisi angka saja, salin dari Meta for Developers.',
            'app_secret.regex' => 'App Secret berupa 32 karakter huruf/angka. Salin dari Pengaturan > Dasar di aplikasi Meta.',
        ], ['app_id' => 'App ID', 'app_secret' => 'App Secret']);

        $changedApp = $connection->app_id !== $data['app_id'];
        $connection->app_id = $data['app_id'];
        if (filled($data['app_secret'] ?? null)) {
            $connection->app_secret = $data['app_secret'];
        }
        $connection->save();
        if ($changedApp && $connection->isConnected()) {
            $connection->disconnect();
        }
        ActivityLog::record('social_app_saved', 'Menyimpan pengaturan aplikasi Meta');

        return redirect()->route('admin.social.setup')->with('success', 'Pengaturan aplikasi tersimpan. Sekarang tekan "Sambungkan Facebook & Instagram".');
    }

    public function connect(Request $request): RedirectResponse
    {
        $connection = SocialConnection::meta();
        if (! $connection->hasApp()) {
            return redirect()->route('admin.social.setup')->with('error', 'Isi App ID dan App Secret terlebih dahulu.');
        }

        $state = Str::random(40);
        $request->session()->put('social.state', $state);

        return redirect()->away(MetaClient::for($connection)->loginUrl(route('admin.social.callback'), $state));
    }

    public function callback(Request $request): RedirectResponse
    {
        $expected = $request->session()->pull('social.state');
        if (! $expected || ! hash_equals($expected, (string) $request->query('state'))) {
            return redirect()->route('admin.social.setup')->with('error', 'Sesi penyambungan tidak valid atau kedaluwarsa. Coba tekan Sambungkan lagi.');
        }
        if ($request->filled('error')) {
            return redirect()->route('admin.social.setup')->with('error', 'Penyambungan dibatalkan di Facebook.');
        }

        $connection = SocialConnection::meta();
        try {
            $client = MetaClient::for($connection);
            $pages = $client->pages($client->exchangeCode((string) $request->query('code'), route('admin.social.callback')));
        } catch (Throwable $e) {
            return redirect()->route('admin.social.setup')->with('error', $e->getMessage());
        }

        if ($pages === []) {
            return redirect()->route('admin.social.setup')->with('error', 'Akun Facebook ini tidak mengelola Halaman mana pun, atau izin Halaman tidak dicentang.');
        }
        if (count($pages) === 1) {
            $this->attach($connection, $pages[0], $request);

            return redirect()->route('admin.social.index')->with('success', $this->connectedMessage($connection));
        }

        // Lebih dari satu Halaman: pilih dulu. Token disimpan di sesi server yang terenkripsi, tidak dikirim ke browser.
        $request->session()->put('social.pages', $pages);

        return redirect()->route('admin.social.setup')->with('success', 'Pilih Halaman Facebook sekolah.');
    }

    public function choosePage(Request $request): RedirectResponse
    {
        $pages = collect($request->session()->get('social.pages', []));
        $page = $pages->firstWhere('id', (string) $request->input('page_id'));
        if (! $page) {
            return redirect()->route('admin.social.setup')->with('error', 'Pilihan Halaman kedaluwarsa. Tekan Sambungkan lagi.');
        }

        $request->session()->forget('social.pages');
        $connection = SocialConnection::meta();
        $this->attach($connection, $page, $request);

        return redirect()->route('admin.social.index')->with('success', $this->connectedMessage($connection));
    }

    public function disconnect(Request $request): RedirectResponse
    {
        SocialConnection::meta()->disconnect();
        $request->session()->forget('social.pages');
        ActivityLog::record('social_disconnected', 'Memutus sambungan Facebook & Instagram');

        return redirect()->route('admin.social.setup')->with('success', 'Sambungan diputus. Postingan yang sudah tampil tetap ada sampai disembunyikan.');
    }

    private function attach(SocialConnection $connection, array $page, Request $request): void
    {
        $connection->fill([
            'page_id' => $page['id'],
            'page_name' => $page['name'],
            'page_token' => $page['token'],
            'ig_user_id' => $page['ig_id'],
            'ig_username' => $page['ig_username'],
            'connected_by' => $request->user()->id,
            'connected_at' => now(),
            'last_error' => null,
        ])->save();
        ActivityLog::record('social_connected', 'Menyambungkan Halaman Facebook "'.$page['name'].'"'.($page['ig_username'] ? ' dan Instagram @'.$page['ig_username'] : ''));
    }

    private function connectedMessage(SocialConnection $connection): string
    {
        $ig = $connection->ig_username
            ? ' dan Instagram @'.$connection->ig_username
            : '. Instagram belum tertaut ke Halaman ini; pastikan Instagram sudah akun profesional lalu tautkan di pengaturan Halaman';

        return 'Tersambung ke Halaman '.$connection->page_name.$ig.'. Tekan "Ambil sekarang" untuk menarik postingan terbaru.';
    }
}
