@php
    $w = $s->get('welcome', []);
    $head = \App\Models\OrgPosition::with('staffMember')->where('group', 'leadership')->orderBy('sort_order')->first();
@endphp
<x-admin.section title="Sambutan kepala sekolah" description="Tampil utuh di Profil > Sambutan, dan cuplikannya di beranda.">
    <x-ui.field name="heading" label="Judul" :value="$w['heading'] ?? ''" maxlength="150" />
    <x-ui.field name="greeting" label="Salam pembuka" :value="$w['greeting'] ?? ''" maxlength="200" />
    <x-admin.textarea name="body" label="Isi sambutan" :value="implode(PHP_EOL.PHP_EOL, $w['paragraphs'] ?? [])" rows="14"
        help="Pisahkan paragraf dengan satu baris kosong. Paragraf kedua dipakai sebagai cuplikan di beranda." />
    <x-ui.field name="closing" label="Salam penutup" :value="$w['closing'] ?? ''" maxlength="200" />
</x-admin.section>

<div class="flex items-center gap-4 rounded-2xl bg-canvas p-4">
    <span class="flex aspect-[4/5] w-14 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-gradient-to-br from-[#EEF2F8] to-[#D9E2EF]">
        @if ($head?->staffMember?->photo_path)<img src="{{ media_url($head->staffMember->photo_path) }}" alt="" class="size-full object-cover">@else<span class="text-sm font-extrabold text-navy-800/35">{{ $head?->staffMember?->initials() }}</span>@endif
    </span>
    <p class="text-sm text-muted">Nama dan foto penanda tangan diambil dari <strong class="text-ink">{{ $head?->holderName() ?: 'Kepala Sekolah di struktur organisasi' }}</strong>.
        @if ($head?->staffMember)<a href="{{ route('admin.staff.edit', $head->staffMember) }}" class="font-bold text-navy-700 hover:underline">Ubah foto</a>@endif
    </p>
</div>
