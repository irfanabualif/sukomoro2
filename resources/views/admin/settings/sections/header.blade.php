@php
    use App\Support\SiteChrome;
    $h = SiteChrome::header();
    $pages = \App\Models\Page::orderBy('title')->get(['id', 'title', 'status']);
    $c = $s->get('contact', []);
@endphp
<x-admin.section title="Keterangan di bawah nama sekolah" description="Baris kecil di samping logo pada bagian atas website.">
    <div x-data="{ mode: @js(old('subtitle_mode', $h['subtitle_mode'])) }" class="space-y-4">
        <div class="grid gap-2 sm:grid-cols-3">
            @foreach (['location' => ['Lokasi sekolah', collect([$c['regency'] ?? null, $c['province'] ?? null])->filter()->implode(' · ') ?: 'Dari pengaturan Kontak'], 'custom' => ['Tulisan sendiri', 'Misalnya semboyan sekolah'], 'none' => ['Tidak ada', 'Hanya nama sekolah']] as $value => [$label, $hint])
                <label class="flex cursor-pointer flex-col rounded-xl border border-line bg-white p-4 has-checked:border-navy-700/40 has-checked:bg-[#F3F6FB]">
                    <span class="flex items-center gap-2 font-semibold text-ink"><input type="radio" name="subtitle_mode" value="{{ $value }}" x-model="mode" class="size-4 accent-navy-800">{{ $label }}</span>
                    <span class="mt-1 pl-6 text-[13px] text-muted">{{ $hint }}</span>
                </label>
            @endforeach
        </div>
        <div x-show="mode === 'custom'" x-cloak>
            <x-ui.field name="subtitle" label="Tulisan keterangan" :value="$h['subtitle']" maxlength="80" placeholder="Berkarakter, Berprestasi, Berbudaya" />
        </div>
    </div>
</x-admin.section>

<x-admin.section title="Tombol di kanan atas" description="Tampil di layar komputer. Pilih ke mana tombol ini mengarah.">
    <div x-data="{ show: {{ old('cta_show', $h['cta_show']) ? 'true' : 'false' }}, target: @js(old('cta_target', $h['cta_target'])) }" class="space-y-5">
        <label class="flex min-h-11 cursor-pointer items-center gap-3 font-semibold text-ink">
            <input type="hidden" name="cta_show" value="0"><input type="checkbox" name="cta_show" value="1" x-model="show" class="size-5 accent-navy-800"> Tampilkan tombol
        </label>
        <div x-show="show" x-cloak class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-ui.field name="cta_label" label="Tulisan tombol" :value="$h['cta_label']" maxlength="30" placeholder="Hubungi kami" />
            <div>
                <label for="f-cta_target" class="mb-1.5 block text-sm font-semibold text-ink">Tujuan</label>
                <select id="f-cta_target" name="cta_target" x-model="target" class="field">
                    <option value="phone">Telepon sekolah{{ empty($c['phone']) ? ' (nomor belum diisi)' : '' }}</option>
                    <option value="whatsapp">WhatsApp sekolah{{ empty($c['whatsapp']) ? ' (nomor belum diisi)' : '' }}</option>
                    <option value="contact">Bagian Kontak di beranda</option>
                    @foreach ($pages as $page)<option value="page:{{ $page->id }}">Halaman: {{ $page->title }}{{ $page->status === 'published' ? '' : ' (draf)' }}</option>@endforeach
                    <option value="url">Tautan lain…</option>
                </select>
                @error('cta_target')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            <div x-show="target === 'url'" x-cloak class="sm:col-span-2">
                <x-ui.field name="cta_url" label="Tautan tombol" :value="$h['cta_url']" placeholder="https://… atau /spmb" />
            </div>
        </div>
    </div>
</x-admin.section>

<x-admin.section title="Perilaku">
    <x-admin.check name="sticky" label="Header tetap terlihat saat halaman digulir" :checked="$h['sticky']" help="Jika dimatikan, header ikut tergulir ke atas." />
    <x-admin.check name="drawer_call" label="Tombol telepon di menu HP" :checked="$h['drawer_call']" help="Tombol besar “Telepon …” di bagian bawah laci menu pada HP." />
    <p class="text-[13px] text-muted">Isi menu diatur di <a href="{{ route('admin.settings.edit', 'menu') }}" class="font-semibold text-navy-700 underline">Menu navigasi</a>, logo di <a href="{{ route('admin.settings.edit', 'identitas') }}" class="font-semibold text-navy-700 underline">Identitas & logo</a>.</p>
</x-admin.section>
