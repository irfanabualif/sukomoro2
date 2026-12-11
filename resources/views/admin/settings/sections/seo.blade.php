@php
    use App\Support\Seo;
    $seo = array_merge(Seo::DEFAULTS, array_filter((array) $s->get('seo', []), fn ($v) => $v !== null));
    $name = $s->get('identity.name', config('app.name'));
@endphp
<x-admin.section title="Tampilan di hasil pencarian Google" description="Judul dan deskripsi yang muncul di Google dan saat tautan dibagikan ke WhatsApp atau media sosial.">
    <div x-data="{ format: @js(old('title_format', $seo['title_format'])), home: @js(old('home_title', $seo['home_title'] ?? '')), desc: @js(old('description', $seo['description'] ?? '')) }" class="space-y-5">
        <div class="rounded-xl border border-line bg-white p-4" aria-hidden="true">
            <p class="text-[12px] text-[#4D5156]">{{ preg_replace('#^https?://#', '', url('/')) }}</p>
            <p class="mt-0.5 truncate text-[19px] leading-snug text-[#1A0DAB]" x-text="home || @js(trim($name.' · '.$s->get('identity.level'), ' ·'))"></p>
            <p class="mt-1 line-clamp-2 text-[13.5px] leading-snug text-[#4D5156]" x-text="desc || @js($s->get('hero.subtitle') ?: 'Deskripsi website…')"></p>
            <p class="mt-3 border-t border-line pt-3 text-[12px] text-muted">Halaman lain: <span class="font-semibold text-[#1A0DAB]" x-text="format.replace('{judul}', 'Kegiatan & Berita').replace('{nama_sekolah}', @js($name)).replace('{nama_singkat}', @js($s->get('identity.short_name') ?: $name))"></span></p>
        </div>
        <div>
            <label for="f-home_title" class="mb-1.5 block text-sm font-semibold text-ink">Judul beranda (opsional)</label>
            <input id="f-home_title" type="text" name="home_title" x-model="home" maxlength="70" placeholder="{{ trim($name.' · '.$s->get('identity.level'), ' ·') }}" class="field @error('home_title') field-error @enderror">
            <p class="mt-1.5 text-[13px] text-muted">Ideal 50–60 karakter. <span x-text="home.length"></span>/70</p>
        </div>
        <div>
            <label for="f-title_format" class="mb-1.5 block text-sm font-semibold text-ink">Format judul halaman lain</label>
            <input id="f-title_format" type="text" name="title_format" x-model="format" maxlength="80" class="field @error('title_format') field-error @enderror">
            @error('title_format')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@else<p class="mt-1.5 text-[13px] text-muted">{judul} = judul halaman, {nama_sekolah}, {nama_singkat}.</p>@enderror
        </div>
        <div>
            <label for="f-description" class="mb-1.5 block text-sm font-semibold text-ink">Deskripsi website</label>
            <textarea id="f-description" name="description" x-model="desc" rows="3" maxlength="300" class="field min-h-24 resize-y py-3 leading-relaxed"></textarea>
            <p class="mt-1.5 text-[13px] text-muted">Dipakai untuk beranda dan halaman tanpa ringkasan sendiri. Ideal 120–160 karakter. <span x-text="desc.length"></span>/300</p>
        </div>
    </div>
    <x-admin.image-input name="share_image" label="Gambar saat dibagikan" shape="cover" :current="$seo['share_image']" remove-name="remove_share_image" remove-label="Hapus gambar (pakai logo)"
        :help="'Tampil saat tautan website dibagikan ke WhatsApp, Facebook, dan lainnya. Dipotong 1200×630. Jika kosong, logo yang dipakai. Artikel memakai foto sampulnya sendiri.'" />
</x-admin.section>

<x-admin.section title="Google Search Console & Bing" description="Agar sekolah bisa memantau dan mempercepat munculnya website di Google.">
    <ol class="list-decimal space-y-1 pl-5 text-sm leading-relaxed text-ink">
        <li>Buka <a href="https://search.google.com/search-console" target="_blank" rel="noopener" class="font-semibold text-navy-700 underline">Google Search Console</a>, tambahkan properti <strong>Awalan URL</strong> dengan alamat {{ preg_replace('#/$#', '', config('app.url')) }}.</li>
        <li>Pilih cara verifikasi <strong>Tag HTML</strong>, salin tag-nya, lalu tempel di kolom di bawah dan simpan.</li>
        <li>Kembali ke Search Console, tekan <strong>Verifikasi</strong>, lalu kirim peta situs: <code class="rounded bg-canvas px-1.5 py-0.5 text-[13px]">{{ route('seo.sitemap') }}</code></li>
    </ol>
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-ui.field name="google_verification" label="Kode verifikasi Google" :value="$seo['google_verification']" placeholder='<meta name="google-site-verification" …>' />
        <x-ui.field name="bing_verification" label="Kode verifikasi Bing (opsional)" :value="$seo['bing_verification']" placeholder='<meta name="msvalidate.01" …>' />
    </div>
    <x-admin.check name="indexing" label="Izinkan mesin pencari menampilkan website ini" :checked="$seo['indexing']"
        help="Matikan sementara jika website belum siap dilihat publik. Website staging selalu disembunyikan dari Google, apa pun pilihan ini." />
</x-admin.section>

<x-admin.section title="Google Analytics 4 (opsional)" description="Statistik bawaan di menu Statistik sudah berjalan tanpa Google. GA4 menambah laporan seperti kota dan minat pengunjung.">
    <x-ui.field name="ga4_id" label="ID pengukuran GA4" :value="$seo['ga4_id']" placeholder="G-XXXXXXXXXX"
        help="Di Google Analytics: Admin › Aliran data › Web › ID pengukuran. Kode hanya dipasang di website utama, bukan staging. GA4 memakai cookie; Kebijakan Privasi sebaiknya menyebutkannya." />
</x-admin.section>
