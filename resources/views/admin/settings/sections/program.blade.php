@php
    $programs = array_values(old('programs', $s->get('programs', [])));
    $programErrors = collect($errors->getMessages())->filter(fn ($m, $k) => str_starts_with($k, 'programs'))->flatten()->first();
@endphp
<x-admin.section title="Program sekolah" description="Tampil sebagai blok bernomor di beranda. Program bernama Jumat Bermakna otomatis memakai blok besar dengan tema mingguan di bawah.">
    <div x-data="{ items: {{ \Illuminate\Support\Js::from(array_map(fn ($p) => ['k' => uniqid('', true), 'title' => $p['title'] ?? '', 'description' => $p['description'] ?? ''], $programs)) }},
            move(i, d) { const j = i + d; if (j < 0 || j >= this.items.length) return; [this.items[i], this.items[j]] = [this.items[j], this.items[i]]; } }">
        <ol class="space-y-3">
            <template x-for="(item, i) in items" :key="item.k">
                <li class="flex items-start gap-2 rounded-xl border border-line bg-canvas/50 p-3">
                    <span class="mt-2.5 w-7 shrink-0 text-right text-[15px] font-extrabold text-gold-700" x-text="String(i + 1).padStart(2, '0')"></span>
                    <div class="grid min-w-0 flex-1 gap-2">
                        <input type="text" :name="'programs[' + i + '][title]'" x-model="item.title" maxlength="80" placeholder="Nama program" class="field h-11 font-semibold" :aria-label="'Nama program ' + (i + 1)">
                        <textarea :name="'programs[' + i + '][description]'" x-model="item.description" rows="3" maxlength="300" placeholder="Keterangan singkat" class="field min-h-12 resize-y py-2.5 text-sm leading-relaxed" :aria-label="'Keterangan program ' + (i + 1)"></textarea>
                    </div>
                    <div class="flex shrink-0 flex-col">
                        <button type="button" @click="move(i, -1)" :disabled="i === 0" class="flex size-9 items-center justify-center rounded-lg text-muted hover:bg-white hover:text-navy-800 disabled:opacity-25" aria-label="Naikkan"><x-ui.icon name="arrow-up" class="size-4" /></button>
                        <button type="button" @click="move(i, 1)" :disabled="i === items.length - 1" class="flex size-9 items-center justify-center rounded-lg text-muted hover:bg-white hover:text-navy-800 disabled:opacity-25" aria-label="Turunkan"><x-ui.icon name="arrow-down" class="size-4" /></button>
                        <button type="button" @click="items.splice(i, 1)" class="flex size-9 items-center justify-center rounded-lg text-muted hover:bg-red-50 hover:text-red-700" aria-label="Hapus program"><x-ui.icon name="trash" class="size-4" /></button>
                    </div>
                </li>
            </template>
        </ol>
        <button type="button" x-show="items.length < 12" @click="items.push({ k: Date.now() + Math.random(), title: '', description: '' })" class="mt-3 inline-flex h-11 items-center gap-2 rounded-xl border border-dashed border-[#B8C4D3] px-4 text-sm font-bold text-navy-700 hover:border-navy-700 hover:bg-canvas">
            <x-ui.icon name="plus" class="size-4" />Tambah program
        </button>
        @if ($programErrors)<p class="mt-1.5 text-sm text-red-700">{{ $programErrors }}</p>@endif
    </div>
</x-admin.section>

<x-admin.section title="Tema Jumat Bermakna" description="Tema bergilir tiap pekan. Kosongkan semua jika blok Jumat Bermakna tidak ingin ditampilkan.">
    <x-admin.list-editor name="jumat_bermakna" label="Tema per pekan" :items="$s->get('jumat_bermakna', [])" :rows="1" :max="8" add-label="Tambah tema" placeholder="Contoh: Literasi" />
</x-admin.section>
