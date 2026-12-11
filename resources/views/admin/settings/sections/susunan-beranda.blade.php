@php
    $sections = \App\Support\HomeSections::all(resolveTokens: false);
    $rows = collect(old('sections', $sections))->map(fn ($s) => collect($sections)->firstWhere('key', $s['key']) ? array_merge(collect($sections)->firstWhere('key', $s['key']), $s, ['visible' => (bool) ($s['visible'] ?? false)]) : null)->filter()->values();
@endphp
<x-admin.section title="Susunan beranda" description="Atur urutan blok di beranda, ganti label dan judulnya, atau sembunyikan blok yang belum diperlukan. Pembuka selalu di paling atas.">
    <div x-data="{ rows: {{ \Illuminate\Support\Js::from($rows) }}, move(i, d) { const j = i + d; if (j < 1 || j >= this.rows.length) return; [this.rows[i], this.rows[j]] = [this.rows[j], this.rows[i]]; } }">
        <ol class="space-y-3">
            <template x-for="(row, i) in rows" :key="row.key">
                <li class="rounded-xl border border-line p-4" :class="row.visible ? 'bg-white' : 'bg-canvas/70'">
                    <input type="hidden" :name="'sections[' + i + '][key]'" :value="row.key">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 w-6 shrink-0 text-[13px] font-extrabold text-gold-700" x-text="String(i + 1).padStart(2, '0')"></span>
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-navy-800" x-text="row.name"></p>
                            <p class="text-[13px] text-muted" x-text="row.hint"></p>
                        </div>
                        <template x-if="row.key !== 'hero'">
                            <div class="flex shrink-0 items-center">
                                <label class="mr-2 flex h-9 cursor-pointer items-center gap-2 text-sm font-semibold text-ink">
                                    <input type="hidden" :name="'sections[' + i + '][visible]'" value="0">
                                    <input type="checkbox" :name="'sections[' + i + '][visible]'" value="1" x-model="row.visible" class="size-4 accent-navy-800"> Tampil
                                </label>
                                <button type="button" @click="move(i, -1)" :disabled="i <= 1" class="flex size-9 items-center justify-center rounded-lg text-muted hover:bg-canvas disabled:opacity-25" aria-label="Naikkan"><x-ui.icon name="arrow-up" class="size-4" /></button>
                                <button type="button" @click="move(i, 1)" :disabled="i === rows.length - 1" class="flex size-9 items-center justify-center rounded-lg text-muted hover:bg-canvas disabled:opacity-25" aria-label="Turunkan"><x-ui.icon name="arrow-down" class="size-4" /></button>
                            </div>
                        </template>
                        <template x-if="row.key === 'hero'"><input type="hidden" :name="'sections[' + i + '][visible]'" value="1"></template>
                    </div>
                    <template x-if="row.key !== 'hero'">
                        <div class="mt-3 grid gap-2 pl-9 sm:grid-cols-[200px_minmax(0,1fr)]" x-show="row.visible">
                            <input type="text" :name="'sections[' + i + '][label]'" x-model="row.label" maxlength="60" placeholder="Label kecil" class="field h-10 text-sm" aria-label="Label kecil">
                            <input type="text" :name="'sections[' + i + '][title]'" x-model="row.title" maxlength="150" placeholder="Judul" class="field h-10 text-sm" aria-label="Judul">
                        </div>
                    </template>
                </li>
            </template>
        </ol>
        <p class="mt-3 text-[13px] text-muted">Di judul, {nama_sekolah} dan {nama_singkat} diganti otomatis dengan nama sekolah.</p>
    </div>
</x-admin.section>
