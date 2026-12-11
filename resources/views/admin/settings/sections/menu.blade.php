@php
    use App\Support\SiteMenu;
    $pages = \App\Models\Page::orderBy('title')->get(['id', 'title', 'status']);
    $rows = collect(old('items', collect(SiteMenu::stored())->map(fn ($i) => [
        'label' => $i['label'],
        'target' => match ($i['type']) { 'page' => 'page:'.$i['value'], 'url' => 'url', default => $i['value'] },
        'url' => $i['type'] === 'url' ? $i['value'] : '',
        'bottom' => (bool) ($i['bottom'] ?? false),
    ])))->map(fn ($r) => $r + ['k' => uniqid('', true), 'bottom' => (bool) ($r['bottom'] ?? false)])->values();
    $menuErrors = collect($errors->getMessages())->filter(fn ($m, $k) => str_starts_with($k, 'items'))->flatten();
@endphp
<x-admin.section title="Menu navigasi" description="Urutan menu di bagian atas website, di laci menu HP, dan di footer. Centang “Di HP” untuk item yang juga muncul di navigasi bawah HP (maksimal 5).">
    <div x-data="{ rows: {{ \Illuminate\Support\Js::from($rows) }}, max: {{ SiteMenu::MAX }},
            move(i, d) { const j = i + d; if (j < 0 || j >= this.rows.length) return; [this.rows[i], this.rows[j]] = [this.rows[j], this.rows[i]]; },
            get bottomCount() { return this.rows.filter(r => r.bottom).length } }">
        <ol class="space-y-3">
            <template x-for="(row, i) in rows" :key="row.k">
                <li class="flex items-start gap-2 rounded-xl border border-line bg-white p-3">
                    <span class="mt-3 w-6 shrink-0 text-right text-[13px] font-extrabold text-gold-700" x-text="String(i + 1).padStart(2, '0')"></span>
                    <div class="grid min-w-0 flex-1 gap-2 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
                        <input type="text" :name="'items[' + i + '][label]'" x-model="row.label" maxlength="40" placeholder="Nama di menu" class="field h-11 font-semibold" aria-label="Nama menu">
                        <select :name="'items[' + i + '][target]'" x-model="row.target" class="field h-11" aria-label="Tujuan">
                            <optgroup label="Halaman bawaan">
                                @foreach (SiteMenu::BUILT_IN as $key => [$label])<option value="{{ $key }}">{{ $label }}</option>@endforeach
                            </optgroup>
                            @if ($pages->isNotEmpty())
                                <optgroup label="Halaman buatan">
                                    @foreach ($pages as $page)<option value="page:{{ $page->id }}">{{ $page->title }}{{ $page->status === 'published' ? '' : ' (draf, belum tampil)' }}</option>@endforeach
                                </optgroup>
                            @endif
                            <option value="url">Tautan luar…</option>
                        </select>
                        <input x-show="row.target === 'url'" type="url" :name="'items[' + i + '][url]'" x-model="row.url" maxlength="255" placeholder="https://..." class="field h-11 sm:col-span-2" aria-label="Tautan luar">
                        <label class="flex h-8 items-center gap-2 text-sm text-ink">
                            <input type="hidden" :name="'items[' + i + '][bottom]'" value="0">
                            <input type="checkbox" :name="'items[' + i + '][bottom]'" value="1" x-model="row.bottom" :disabled="!row.bottom && bottomCount >= 5" class="size-4 accent-navy-800"> Di HP
                        </label>
                    </div>
                    <div class="flex shrink-0 flex-col sm:flex-row">
                        <button type="button" @click="move(i, -1)" :disabled="i === 0" class="flex size-9 items-center justify-center rounded-lg text-muted hover:bg-canvas disabled:opacity-25" aria-label="Naikkan"><x-ui.icon name="arrow-up" class="size-4" /></button>
                        <button type="button" @click="move(i, 1)" :disabled="i === rows.length - 1" class="flex size-9 items-center justify-center rounded-lg text-muted hover:bg-canvas disabled:opacity-25" aria-label="Turunkan"><x-ui.icon name="arrow-down" class="size-4" /></button>
                        <button type="button" @click="rows.splice(i, 1)" :disabled="rows.length === 1" class="flex size-9 items-center justify-center rounded-lg text-muted hover:bg-red-50 hover:text-red-700 disabled:opacity-25" aria-label="Hapus"><x-ui.icon name="trash" class="size-4" /></button>
                    </div>
                </li>
            </template>
        </ol>
        <button type="button" x-show="rows.length < max" @click="rows.push({ k: Date.now() + Math.random(), label: '', target: 'home', url: '', bottom: false })" class="mt-3 inline-flex h-11 items-center gap-2 rounded-xl border border-dashed border-[#B8C4D3] px-4 text-sm font-bold text-navy-700 hover:border-navy-700 hover:bg-canvas"><x-ui.icon name="plus" class="size-4" />Tambah item menu</button>
        @foreach ($menuErrors->unique() as $message)<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@endforeach
        <p class="mt-3 text-[13px] text-muted">Halaman buatan yang masih draf tidak akan muncul di menu sampai ditampilkan.</p>
    </div>
</x-admin.section>
