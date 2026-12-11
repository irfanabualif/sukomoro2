<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Page;
use App\Support\HomeSections;
use App\Support\ImageStore;
use App\Support\SiteMenu;
use App\Support\Theme;
use App\Support\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /** slug => [judul, keterangan] */
    public const SECTIONS = [
        'identitas' => ['Identitas & logo', 'Nama, data resmi, dan logo sekolah'],
        'kontak' => ['Kontak & media sosial', 'Alamat, telepon, peta, dan akun resmi'],
        'beranda' => ['Beranda', 'Judul besar dan kalimat pembuka'],
        'susunan-beranda' => ['Susunan beranda', 'Urutan, judul, dan tampil/sembunyi blok'],
        'menu' => ['Menu navigasi', 'Menu di atas, di HP, dan di footer'],
        'tema' => ['Warna tema', 'Warna utama dan warna aksen'],
        'sambutan' => ['Sambutan kepala sekolah', 'Teks sambutan di Profil dan Beranda'],
        'visi-misi' => ['Visi, misi & tujuan', 'Visi, indikator, misi, dan tujuan sekolah'],
        'program' => ['Program sekolah', 'Program unggulan dan tema Jumat Bermakna'],
        'data-sekolah' => ['Data sekolah', 'Jumlah murid, rombel, dan sarana'],
        'kategori' => ['Kategori kabar', 'Pengelompokan Kegiatan & Berita'],
        'tampilan' => ['Tampilan & privasi', 'Apa yang boleh tampil di website'],
        'halaman-hukum' => ['Kebijakan & syarat', 'Kebijakan Privasi dan Syarat Layanan'],
    ];

    private const DEFAULT_LOGO = ['logo_path' => 'images/logo-smpn2-sukomoro-160.png', 'logo_large_path' => 'images/logo-smpn2-sukomoro.webp'];

    public function __construct(private SiteSettings $settings, private ImageStore $images) {}

    public function edit(string $section): View
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);

        return view('admin.settings.edit', [
            'section' => $section,
            'sections' => self::SECTIONS,
            's' => $this->settings,
        ]);
    }

    public function update(Request $request, string $section): RedirectResponse
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);

        $this->{Str::camel('save-'.$section)}($request);
        ActivityLog::record('settings_updated', 'Mengubah pengaturan: '.self::SECTIONS[$section][0]);

        return redirect()->route('admin.settings.edit', $section)->with('success', self::SECTIONS[$section][0].' tersimpan. Perubahan langsung tampil di website.');
    }

    private function saveIdentitas(Request $request): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'short_name' => ['nullable', 'string', 'max:60'],
            'level' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'string', 'max:30'],
            'npsn' => ['nullable', 'digits:8'],
            'nss' => ['nullable', 'string', 'max:30'],
            'accreditation' => ['nullable', 'string', 'max:20'],
            'founded_year' => ['nullable', 'integer', 'min:1900', 'max:'.now()->year],
            'sk_number' => ['nullable', 'string', 'max:60'],
            'sk_date' => ['nullable', 'date'],
            'study_time' => ['nullable', 'string', 'max:60'],
            'building' => ['nullable', 'string', 'max:60'],
            'logo' => ImageStore::rules(),
            'reset_logo' => ['nullable', 'boolean'],
        ], [], [
            'name' => 'nama sekolah', 'short_name' => 'nama singkat', 'level' => 'jenjang', 'founded_year' => 'tahun berdiri',
            'sk_number' => 'nomor SK pendirian', 'sk_date' => 'tanggal SK', 'study_time' => 'waktu belajar', 'building' => 'status gedung',
        ]);

        $identity = $this->settings->get('identity', []);
        $old = array_filter([$identity['logo_path'] ?? null, $identity['logo_large_path'] ?? null, ...array_values($identity['icon_paths'] ?? [])]);

        foreach (['name', 'short_name', 'level', 'status', 'npsn', 'nss', 'accreditation', 'founded_year', 'sk_number', 'sk_date', 'study_time', 'building'] as $key) {
            $identity[$key] = $data[$key] ?? null;
        }
        if ($identity['founded_year'] !== null) {
            $identity['founded_year'] = (int) $identity['founded_year'];
        }

        if ($request->hasFile('logo')) {
            $identity = array_merge($identity, $this->processLogo($request));
            array_map(fn ($p) => $this->images->delete($p), $old);
        } elseif ($request->boolean('reset_logo')) {
            $identity = array_merge($identity, self::DEFAULT_LOGO, ['icon_paths' => null]);
            array_map(fn ($p) => $this->images->delete($p), $old);
        }

        $this->settings->set('identity', $identity);
    }

    /** Satu unggahan logo menjadi logo besar, logo header, dan ikon tab/aplikasi. */
    private function processLogo(Request $request): array
    {
        $image = $this->images->open($request->file('logo'));
        $large = $this->images->fit($image, 640, 640);

        return [
            'logo_large_path' => $this->images->save($large, 'branding'),
            'logo_path' => $this->images->save($this->images->fit($image, 320, 160), 'branding', 'png'),
            'icon_paths' => [
                '32' => $this->images->save($this->images->square($large, 32, 0.02), 'branding', 'png'),
                '192' => $this->images->save($this->images->square($large, 192, 0.06), 'branding', 'png'),
                '512' => $this->images->save($this->images->square($large, 512, 0.06), 'branding', 'png'),
                'apple' => $this->images->save($this->images->square($large, 180, 0.12, '#0F2A4A'), 'branding', 'png'),
            ],
        ];
    }

    private function saveKontak(Request $request): void
    {
        $url = ['nullable', 'url:https', 'max:255'];
        $data = $request->validate([
            'street' => ['nullable', 'string', 'max:150'],
            'village' => ['nullable', 'string', 'max:80'],
            'district' => ['nullable', 'string', 'max:80'],
            'regency' => ['nullable', 'string', 'max:80'],
            'province' => ['nullable', 'string', 'max:80'],
            'postal_code' => ['nullable', 'digits:5'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9()+\-\s]+$/'],
            'whatsapp' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]+$/'],
            'email' => ['nullable', 'email', 'max:120'],
            'hours' => ['nullable', 'string', 'max:80'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'maps_query' => ['nullable', 'string', 'max:200'],
            'instagram' => $url, 'tiktok' => $url, 'facebook' => $url, 'youtube' => $url,
        ], [
            'url' => 'Tulis alamat lengkap yang diawali https://',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, tanda kurung, +, dan -.',
            'whatsapp.regex' => 'Nomor WhatsApp hanya boleh berisi angka, spasi, +, dan -.',
        ], [
            'street' => 'jalan', 'village' => 'desa', 'district' => 'kecamatan', 'regency' => 'kabupaten', 'province' => 'provinsi',
            'postal_code' => 'kode pos', 'phone' => 'telepon', 'hours' => 'jam layanan', 'latitude' => 'lintang', 'longitude' => 'bujur',
        ]);

        $contact = $this->settings->get('contact', []);
        foreach (['street', 'village', 'district', 'regency', 'province', 'postal_code', 'phone', 'whatsapp', 'email', 'hours', 'maps_query'] as $key) {
            $contact[$key] = $data[$key] ?? null;
        }
        $contact['latitude'] = isset($data['latitude']) ? round((float) $data['latitude'], 6) : null;
        $contact['longitude'] = isset($data['longitude']) ? round((float) $data['longitude'], 6) : null;
        if ($contact['latitude'] === null) {
            unset($contact['latitude'], $contact['longitude']);
        }
        $this->settings->set('contact', $contact);

        $this->settings->set('social', collect(['instagram', 'tiktok', 'facebook', 'youtube'])->mapWithKeys(fn ($k) => [$k => $data[$k] ?? null])->all());
    }

    private function saveBeranda(Request $request): void
    {
        $data = $request->validate([
            'eyebrow' => ['nullable', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:80'],
            'highlight' => ['nullable', 'string', 'max:80'],
            'subtitle' => ['nullable', 'string', 'max:300'],
        ], [], ['eyebrow' => 'label kecil', 'title' => 'judul', 'highlight' => 'judul berwarna emas', 'subtitle' => 'kalimat pembuka']);

        $this->settings->set('hero', $data + $this->settings->get('hero', []));
    }

    private function saveSambutan(Request $request): void
    {
        $data = $request->validate([
            'heading' => ['nullable', 'string', 'max:150'],
            'greeting' => ['nullable', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:8000'],
            'closing' => ['nullable', 'string', 'max:200'],
        ], [], ['heading' => 'judul', 'greeting' => 'salam pembuka', 'body' => 'isi sambutan', 'closing' => 'salam penutup']);

        $this->settings->set('welcome', [
            'heading' => $data['heading'] ?? null,
            'greeting' => $data['greeting'] ?? null,
            'paragraphs' => $this->paragraphs($data['body']),
            'closing' => $data['closing'] ?? null,
        ]);
    }

    private function saveVisiMisi(Request $request): void
    {
        $list = ['array', 'max:20'];
        $item = ['nullable', 'string', 'max:500'];
        $data = $request->validate([
            'vision' => ['required', 'string', 'max:500'],
            'vision_indicators' => $list, 'vision_indicators.*' => $item,
            'missions' => $list, 'missions.*' => $item,
            'goals' => $list, 'goals.*' => $item,
        ], [], ['vision' => 'visi', 'vision_indicators.*' => 'indikator', 'missions.*' => 'misi', 'goals.*' => 'tujuan']);

        $this->settings->set('vision', trim($data['vision']));
        foreach (['vision_indicators', 'missions', 'goals'] as $key) {
            $this->settings->set($key, $this->cleanList($data[$key] ?? []));
        }
    }

    private function saveProgram(Request $request): void
    {
        $data = $request->validate([
            'programs' => ['array', 'max:12'],
            'programs.*.title' => ['required', 'string', 'max:80'],
            'programs.*.description' => ['nullable', 'string', 'max:300'],
            'jumat_bermakna' => ['array', 'max:8'],
            'jumat_bermakna.*' => ['nullable', 'string', 'max:40'],
        ], ['programs.*.title.required' => 'Nama program wajib diisi, atau hapus barisnya.']);

        $this->settings->set('programs', collect($data['programs'] ?? [])->map(fn ($p) => [
            'title' => trim($p['title']),
            'description' => trim((string) ($p['description'] ?? '')),
        ])->values()->all());
        $this->settings->set('jumat_bermakna', $this->cleanList($data['jumat_bermakna'] ?? []));
    }

    private function saveDataSekolah(Request $request): void
    {
        $count = ['nullable', 'integer', 'min:0', 'max:100000'];
        $data = $request->validate([
            'students_male' => $count, 'students_female' => $count, 'study_groups' => $count,
            'period' => ['nullable', 'string', 'max:60'],
            'source' => ['nullable', 'string', 'max:120'],
            'source_url' => ['nullable', 'url:https', 'max:255'],
            'classrooms' => $count, 'laboratories' => $count, 'libraries' => $count, 'land_area_m2' => $count,
            'electricity' => ['nullable', 'string', 'max:60'],
            'internet' => ['nullable', 'string', 'max:60'],
        ], ['url' => 'Tulis alamat lengkap yang diawali https://'], [
            'students_male' => 'murid laki-laki', 'students_female' => 'murid perempuan', 'study_groups' => 'rombongan belajar',
            'classrooms' => 'ruang kelas', 'laboratories' => 'laboratorium', 'libraries' => 'perpustakaan', 'land_area_m2' => 'luas lahan',
        ]);

        $int = fn ($v) => $v === null ? null : (int) $v;
        $this->settings->set('stats', [
            'students_male' => $int($data['students_male'] ?? null),
            'students_female' => $int($data['students_female'] ?? null),
            'study_groups' => $int($data['study_groups'] ?? null),
            'period' => $data['period'] ?? null,
            'source' => $data['source'] ?? null,
            'source_url' => $data['source_url'] ?? null,
        ]);
        $this->settings->set('facilities', [
            'classrooms' => $int($data['classrooms'] ?? null),
            'laboratories' => $int($data['laboratories'] ?? null),
            'libraries' => $int($data['libraries'] ?? null),
            'land_area_m2' => $int($data['land_area_m2'] ?? null),
            'electricity' => $data['electricity'] ?? null,
            'internet' => $data['internet'] ?? null,
        ]);
    }

    private function saveKategori(Request $request): void
    {
        $data = $request->validate([
            'post_categories' => ['required', 'array', 'min:1', 'max:12'],
            'post_categories.*' => ['nullable', 'string', 'max:40'],
        ], ['post_categories.required' => 'Sisakan minimal satu kategori.', 'post_categories.min' => 'Sisakan minimal satu kategori.']);

        $list = collect($this->cleanList($data['post_categories']))->unique(fn ($c) => mb_strtolower($c))->values()->all();
        if ($list === []) {
            throw \Illuminate\Validation\ValidationException::withMessages(['post_categories' => 'Sisakan minimal satu kategori.']);
        }
        $this->settings->set('post_categories', $list);
    }

    private function saveSusunanBeranda(Request $request): void
    {
        $data = $request->validate([
            'sections' => ['required', 'array'],
            'sections.*.key' => ['required', Rule::in(array_keys(HomeSections::DEFAULTS))],
            'sections.*.visible' => ['nullable', 'boolean'],
            'sections.*.label' => ['nullable', 'string', 'max:60'],
            'sections.*.title' => ['nullable', 'string', 'max:150'],
        ], ['sections.*.title.max' => 'Judul blok paling panjang 150 karakter.']);

        $this->settings->set('home', array_merge($this->settings->get('home', []), [
            'sections' => collect($data['sections'])->unique('key')->map(fn ($s) => [
                'key' => $s['key'],
                'visible' => (bool) ($s['visible'] ?? false),
                'label' => filled($s['label'] ?? null) ? trim($s['label']) : null,
                'title' => filled($s['title'] ?? null) ? trim($s['title']) : null,
            ])->values()->all(),
        ]));
    }

    private function saveMenu(Request $request): void
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:'.SiteMenu::MAX],
            'items.*.label' => ['required', 'string', 'max:40'],
            'items.*.target' => ['required', 'string', 'max:255'],
            'items.*.url' => ['nullable', 'string', 'max:255'],
            'items.*.bottom' => ['nullable', 'boolean'],
        ], [
            'items.min' => 'Menu minimal berisi satu item.',
            'items.max' => 'Menu paling banyak '.SiteMenu::MAX.' item agar tetap rapi di layar.',
            'items.*.label.required' => 'Setiap item menu perlu nama.',
        ]);

        $items = [];
        foreach ($data['items'] as $i => $item) {
            $target = $item['target'];
            if ($target === 'url') {
                $url = trim((string) ($item['url'] ?? ''));
                if (! preg_match('#^https://[^\s"<>]+$#', $url)) {
                    throw ValidationException::withMessages(["items.$i.url" => 'Tautan luar harus diawali https://']);
                }
                $items[] = ['type' => 'url', 'value' => $url];
            } elseif (str_starts_with($target, 'page:') && Page::whereKey((int) substr($target, 5))->exists()) {
                $items[] = ['type' => 'page', 'value' => (string) (int) substr($target, 5)];
            } elseif (isset(SiteMenu::BUILT_IN[$target])) {
                $items[] = ['type' => 'route', 'value' => $target];
            } else {
                throw ValidationException::withMessages(["items.$i.target" => 'Tujuan menu tidak dikenal.']);
            }
            $items[array_key_last($items)] += ['label' => trim($item['label']), 'bottom' => (bool) ($item['bottom'] ?? false)];
        }
        if (collect($items)->where('bottom', true)->count() > 5) {
            throw ValidationException::withMessages(['items' => 'Navigasi bawah di HP paling banyak 5 item. Kurangi centang "Di HP".']);
        }

        $this->settings->set('menu', $items);
    }

    private function saveTema(Request $request): void
    {
        $request->merge([
            'primary' => strtoupper('#'.ltrim((string) $request->input('primary'), '#')),
            'accent' => strtoupper('#'.ltrim((string) $request->input('accent'), '#')),
        ]);
        $data = $request->validate([
            'primary' => ['required', 'regex:/^#[0-9A-F]{6}$/'],
            'accent' => ['required', 'regex:/^#[0-9A-F]{6}$/'],
        ], ['regex' => 'Tulis kode warna 6 digit, misalnya #0F2A4A.'], ['primary' => 'warna utama', 'accent' => 'warna aksen']);

        // Teks putih harus tetap terbaca di atas warna utama, dan tombol aksen tetap terbaca dengan teks warna utama.
        if (Theme::contrast($data['primary'], '#FFFFFF') < 7) {
            throw ValidationException::withMessages(['primary' => 'Warna utama terlalu terang; teks putih di atasnya sulit dibaca. Pilih warna yang lebih gelap.']);
        }
        if (Theme::contrast($data['accent'], $data['primary']) < 4.5) {
            throw ValidationException::withMessages(['accent' => 'Warna aksen terlalu mirip dengan warna utama; tulisan pada tombol akan sulit dibaca. Pilih aksen yang lebih terang.']);
        }

        $this->settings->set('theme', ['primary' => $data['primary'], 'accent' => $data['accent']]);
    }

    private function saveHalamanHukum(Request $request): void
    {
        $data = $request->validate([
            'privacy' => ['required', 'string', 'max:20000'],
            'terms' => ['required', 'string', 'max:20000'],
        ], [], ['privacy' => 'Kebijakan Privasi', 'terms' => 'Syarat Layanan']);

        $this->settings->set('legal', ['privacy' => trim($data['privacy']), 'terms' => trim($data['terms'])]);
    }

    private function saveTampilan(Request $request): void
    {
        $display = $this->settings->get('display', []);
        $display['show_nip'] = $request->boolean('show_nip');
        $this->settings->set('display', $display);
    }

    /** @return array<int, string> */
    private function paragraphs(string $text): array
    {
        $text = trim(str_replace("\r\n", "\n", $text));
        $parts = preg_split('/\n\s*\n/', $text);
        if (count($parts) === 1) {
            $parts = preg_split('/\n/', $text);
        }

        return $this->cleanList($parts);
    }

    /** @return array<int, string> */
    private function cleanList(array $items): array
    {
        return collect($items)->map(fn ($v) => trim(preg_replace('/\s+/', ' ', (string) $v)))->filter()->values()->all();
    }
}
