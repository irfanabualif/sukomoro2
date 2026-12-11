@php
    use App\Support\SiteChrome;
    $f = SiteChrome::footer();
    $links = collect(old('links', $f['links']))->map(fn ($l) => ['label' => $l['label'] ?? '', 'url' => $l['url'] ?? '', 'k' => uniqid('', true)])->values();
    $linkErrors = collect($errors->getMessages())->filter(fn ($m, $k) => str_starts_with($k, 'links'))->flatten();
@endphp
<x-admin.section title="Kolom identitas" description="Kolom kiri: logo, nama sekolah, dan keterangan singkat.">
    <x-admin.textarea name="about" label="Kalimat singkat tentang sekolah (opsional)" :value="$f['about']" rows="2" max="300" help="Tampil di bawah nama sekolah." />
    <div class="grid gap-3 sm:grid-cols-3">
        <x-admin.check name="show_logo" label="Logo" :checked="$f['show_logo']" />
        <x-admin.check name="show_address" label="Alamat" :checked="$f['show_address']" />
        <x-admin.check name="show_identity" label="NPSN & akreditasi" :checked="$f['show_identity']" />
    </div>
</x-admin.section>

<x-admin.section title="Kolom menu dan kontak">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div class="space-y-3">
            <x-admin.check name="show_nav" label="Kolom menu" :checked="$f['show_nav']" help="Isinya sama dengan menu navigasi." />
            <x-ui.field name="nav_title" label="Judul kolom menu" :value="$f['nav_title']" maxlength="40" />
        </div>
        <div class="space-y-3">
            <x-admin.check name="show_contact" label="Kolom kontak" :checked="$f['show_contact']" help="Telepon, WhatsApp, email, jam layanan." />
            <x-ui.field name="contact_title" label="Judul kolom kontak" :value="$f['contact_title']" maxlength="40" />
        </div>
    </div>
    <x-admin.check name="show_socials" label="Tautan media sosial sekolah" :checked="$f['show_socials']" help="Instagram, TikTok, Facebook, YouTube dari pengaturan Kontak." />
</x-admin.section>

<x-admin.section title="Kolom tautan penting" description="Misalnya Dapodik, Dinas Pendidikan, SPMB, atau e-rapor. Kolom ini muncul jika ada isinya.">
    <x-ui.field name="links_title" label="Judul kolom" :value="$f['links_title']" maxlength="40" />
    <div x-data="{ rows: {{ \Illuminate\Support\Js::from($links) }} }">
        <ol class="space-y-2">
            <template x-for="(row, i) in rows" :key="row.k">
                <li class="flex items-start gap-2">
                    <div class="grid min-w-0 flex-1 gap-2 sm:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)]">
                        <input type="text" :name="'links[' + i + '][label]'" x-model="row.label" maxlength="60" placeholder="Nama tautan" class="field h-11" aria-label="Nama tautan">
                        <input type="text" :name="'links[' + i + '][url]'" x-model="row.url" maxlength="255" placeholder="https://… atau /halaman" class="field h-11" aria-label="Alamat tautan">
                    </div>
                    <button type="button" @click="rows.splice(i, 1)" class="flex size-11 shrink-0 items-center justify-center rounded-lg text-muted hover:bg-red-50 hover:text-red-700" aria-label="Hapus tautan"><x-ui.icon name="trash" class="size-4" /></button>
                </li>
            </template>
        </ol>
        <button type="button" x-show="rows.length < 8" @click="rows.push({ k: Date.now() + Math.random(), label: '', url: '' })" class="mt-3 inline-flex h-11 items-center gap-2 rounded-xl border border-dashed border-[#B8C4D3] px-4 text-sm font-bold text-navy-700 hover:border-navy-700 hover:bg-canvas"><x-ui.icon name="plus" class="size-4" />Tambah tautan</button>
        @foreach ($linkErrors->unique() as $message)<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@endforeach
    </div>
</x-admin.section>

<x-admin.section title="Baris paling bawah" description="Hak cipta, sumber data, dan kredit pengelola website. Tautan Kebijakan Privasi dan Syarat Layanan selalu tampil.">
    <x-ui.field name="copyright" label="Teks hak cipta" :value="$f['copyright']" maxlength="150" help="Gunakan {tahun} untuk tahun berjalan dan {nama_sekolah} untuk nama sekolah. Kosongkan untuk menyembunyikan." />
    <x-admin.check name="show_source" label="Tampilkan sumber data sekolah" :checked="$f['show_source']" help="Teks “Data sekolah: …” dari pengaturan Data sekolah." />
    <div x-data="{ on: {{ old('credit_show', $f['credit_show']) ? 'true' : 'false' }} }" class="space-y-4 rounded-xl border border-line p-4">
        <label class="flex min-h-11 cursor-pointer items-center gap-3 font-semibold text-ink">
            <input type="hidden" name="credit_show" value="0"><input type="checkbox" name="credit_show" value="1" x-model="on" class="size-5 accent-navy-800"> Tampilkan kredit pengelola website
        </label>
        <div x-show="on" x-cloak class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-ui.field name="credit_prefix" label="Kata pengantar" :value="$f['credit_prefix']" maxlength="60" placeholder="Dikelola oleh" />
            <x-ui.field name="credit_name" label="Nama" :value="$f['credit_name']" maxlength="80" placeholder="Tim TIK SMPN 2 Sukomoro" />
            <x-ui.field name="credit_url" label="Tautan (opsional)" :value="$f['credit_url']" placeholder="https://…" />
        </div>
        <p x-show="on" x-cloak class="text-[13px] text-muted">Contoh tampilan: <em>Dikelola oleh <u>Tim TIK SMPN 2 Sukomoro</u></em></p>
    </div>
</x-admin.section>
