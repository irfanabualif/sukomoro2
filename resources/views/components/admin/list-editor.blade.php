{{-- Daftar teks yang bisa ditambah, dihapus, dan diurutkan (misi, tujuan, tema, dsb.). --}}
@props(['name', 'label', 'items' => [], 'help' => null, 'placeholder' => '', 'addLabel' => 'Tambah baris', 'max' => 20, 'rows' => 2, 'numbered' => true])
@php
    $values = array_values(old($name, $items ?? []));
    $listError = $errors->first($name) ?: collect($errors->getMessages())->filter(fn ($m, $k) => str_starts_with($k, $name.'.'))->flatten()->first();
@endphp
<fieldset x-data="{ items: {{ \Illuminate\Support\Js::from(array_map(fn ($v) => ['k' => uniqid('', true), 'v' => (string) $v], $values)) }}, max: {{ $max }},
        add() { if (this.items.length < this.max) { this.items.push({ k: Date.now() + Math.random(), v: '' }); this.$nextTick(() => this.$el.querySelectorAll('textarea')[this.items.length - 1]?.focus()); } },
        move(i, d) { const j = i + d; if (j < 0 || j >= this.items.length) return; [this.items[i], this.items[j]] = [this.items[j], this.items[i]]; } }">
    <legend class="text-sm font-semibold text-ink">{{ $label }}</legend>
    @if ($help)<p class="mt-0.5 text-[13px] text-muted">{{ $help }}</p>@endif
    <ol class="mt-3 space-y-2.5">
        <template x-for="(item, i) in items" :key="item.k">
            <li class="flex items-start gap-2">
                @if ($numbered)<span class="mt-3.5 w-6 shrink-0 text-right text-[13px] font-extrabold text-gold-700" x-text="String(i + 1).padStart(2, '0')"></span>@endif
                <textarea name="{{ $name }}[]" x-model="item.v" rows="{{ $rows }}" placeholder="{{ $placeholder }}" :aria-label="'{{ $label }} ' + (i + 1)"
                    class="field min-h-12 flex-1 resize-y py-3 leading-relaxed"></textarea>
                <div class="flex shrink-0 flex-col sm:flex-row">
                    <button type="button" @click="move(i, -1)" :disabled="i === 0" class="flex size-10 items-center justify-center rounded-lg text-muted hover:bg-canvas hover:text-navy-800 disabled:opacity-30" :aria-label="'Naikkan baris ' + (i + 1)"><x-ui.icon name="arrow-up" class="size-4" /></button>
                    <button type="button" @click="move(i, 1)" :disabled="i === items.length - 1" class="flex size-10 items-center justify-center rounded-lg text-muted hover:bg-canvas hover:text-navy-800 disabled:opacity-30" :aria-label="'Turunkan baris ' + (i + 1)"><x-ui.icon name="arrow-down" class="size-4" /></button>
                    <button type="button" @click="items.splice(i, 1)" class="flex size-10 items-center justify-center rounded-lg text-muted hover:bg-red-50 hover:text-red-700" :aria-label="'Hapus baris ' + (i + 1)"><x-ui.icon name="trash" class="size-4" /></button>
                </div>
            </li>
        </template>
    </ol>
    <button type="button" @click="add()" x-show="items.length < max" class="mt-3 inline-flex h-11 items-center gap-2 rounded-xl border border-dashed border-[#B8C4D3] px-4 text-sm font-bold text-navy-700 hover:border-navy-700 hover:bg-canvas">
        <x-ui.icon name="plus" class="size-4" />{{ $addLabel }}
    </button>
    @if ($listError)<p class="mt-1.5 text-sm text-red-700">{{ $listError }}</p>@endif
</fieldset>
