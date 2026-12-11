@php $h = $s->get('hero', []); @endphp
<x-admin.section title="Bagian pembuka beranda" description="Teks besar pertama yang dilihat pengunjung.">
    <x-ui.field name="eyebrow" label="Label kecil di atas judul" :value="$h['eyebrow'] ?? ''" maxlength="60" />
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-ui.field name="title" label="Judul (putih)" :value="$h['title'] ?? ''" maxlength="80" required />
        <x-ui.field name="highlight" label="Lanjutan judul (emas)" :value="$h['highlight'] ?? ''" maxlength="80" />
    </div>
    <x-admin.textarea name="subtitle" label="Kalimat pembuka" :value="$h['subtitle'] ?? ''" rows="3" max="300" />
</x-admin.section>

<div class="overflow-hidden rounded-2xl bg-navy-rich p-6 text-white" aria-hidden="true"
     x-data="{ e: '', t: '', h: '', s: '' }" x-init="
        const f = $el.closest('form');
        const v = (n) => f.elements[n]?.value ?? ''; const sync = () => { e = v('eyebrow'); t = v('title'); h = v('highlight'); s = v('subtitle') };
        sync(); f.addEventListener('input', sync)">
    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#9FB0C6]">Pratinjau</p>
    <p class="mt-4 flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.18em] text-gold-200"><span class="h-px w-6 bg-gold-400"></span><span x-text="e"></span></p>
    <p class="mt-3 text-[28px] font-extrabold leading-[1.05] tracking-[-0.03em] sm:text-[34px]"><span x-text="t"></span> <span class="block bg-gradient-to-r from-[#F6DE8D] via-gold-400 to-gold-500 bg-clip-text text-transparent" x-text="h"></span></p>
    <p class="mt-3 max-w-lg text-sm leading-relaxed text-[#D6DEE8]" x-text="s"></p>
</div>
