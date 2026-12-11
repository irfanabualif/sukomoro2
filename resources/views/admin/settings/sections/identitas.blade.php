@php $id = $s->get('identity', []); @endphp
<x-admin.section title="Logo" description="Satu unggahan dipakai untuk header, beranda, footer, halaman login, dan ikon di tab browser.">
    <div x-data="{ reset: false }">
        <x-admin.image-input name="logo" label="Logo sekolah" shape="logo" :resize="false" :current="$id['logo_large_path'] ?? $id['logo_path'] ?? null"
            help="Sebaiknya PNG berlatar transparan, minimal 600 piksel, maksimal {{ \App\Support\ImageStore::maxLabel() }}. Bagian kosong di sekeliling logo sebaiknya dipotong dulu." />
        @if (! str_starts_with((string) ($id['logo_path'] ?? 'images/'), 'images/'))
            <label class="mt-3 flex min-h-10 cursor-pointer items-center gap-2 text-sm text-muted">
                <input type="checkbox" name="reset_logo" value="1" class="size-4 accent-navy-800"> Kembalikan ke logo bawaan
            </label>
        @endif
    </div>
</x-admin.section>

<x-admin.section title="Nama sekolah">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-ui.field name="name" label="Nama resmi" :value="$id['name'] ?? ''" required />
        <x-ui.field name="short_name" label="Nama singkat" :value="$id['short_name'] ?? ''" help="Dipakai di judul pendek, misalnya SMPN 2 Sukomoro." />
        <x-ui.field name="level" label="Jenjang" :value="$id['level'] ?? ''" />
        <x-ui.field name="status" label="Status" :value="$id['status'] ?? ''" placeholder="Negeri" />
    </div>
</x-admin.section>

<x-admin.section title="Data resmi" description="Tampil di halaman Profil bagian Identitas.">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-ui.field name="npsn" label="NPSN" :value="$id['npsn'] ?? ''" inputmode="numeric" maxlength="8" />
        <x-ui.field name="nss" label="NSS" :value="$id['nss'] ?? ''" />
        <x-ui.field name="accreditation" label="Akreditasi" :value="$id['accreditation'] ?? ''" placeholder="A" />
        <x-ui.field name="founded_year" label="Tahun berdiri" type="number" :value="$id['founded_year'] ?? ''" inputmode="numeric" />
        <x-ui.field name="sk_number" label="Nomor SK pendirian" :value="$id['sk_number'] ?? ''" />
        <x-ui.field name="sk_date" label="Tanggal SK pendirian" type="date" :value="$id['sk_date'] ?? ''" />
        <x-ui.field name="study_time" label="Waktu belajar" :value="$id['study_time'] ?? ''" placeholder="Pagi, 5 hari sekolah" />
        <x-ui.field name="building" label="Status gedung" :value="$id['building'] ?? ''" placeholder="Milik sendiri" />
    </div>
</x-admin.section>
