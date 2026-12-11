@php
    $editing = $page->exists;
    // Untuk pratinjau gambar/berkas di editor, setiap path diberi url.
    $initial = collect(old('blocks') ? json_decode(old('blocks'), true) ?? [] : ($page->blocks ?? []))->map(function ($b) {
        if (! empty($b['data']['path'])) {
            $b['data']['url'] = media_url($b['data']['path']);
        }
        if (isset($b['data']['items'])) {
            $b['data']['items'] = array_map(fn ($it) => isset($it['path']) ? $it + ['url' => media_url($it['path'])] : $it, $b['data']['items']);
        }

        return $b;
    })->values();
    $field = 'field h-11';
    $area = 'field min-h-24 resize-y py-3 leading-relaxed';
@endphp
<x-layouts.admin :title="$editing ? 'Ubah halaman' : 'Halaman baru'" :subtitle="$editing ? $page->url() : 'Susun dari blok, simpan sebagai draf, lalu tampilkan'">
    @if ($editing)
        <x-slot:actions>
            <a href="{{ route('admin.pages.preview', $page) }}" target="_blank" rel="noopener" class="inline-flex h-11 items-center gap-2 rounded-xl border border-[#C9D2DE] bg-white px-4 text-sm font-bold text-navy-800 hover:bg-canvas"><x-ui.icon name="eye" class="size-4" /><span class="hidden sm:inline">Pratinjau</span></a>
        </x-slot:actions>
    @endif

    <a href="{{ route('admin.pages.index') }}" class="mb-4 inline-flex min-h-11 items-center text-sm font-semibold text-navy-700 hover:underline">&larr; Semua halaman</a>

    <form method="POST" action="{{ $editing ? route('admin.pages.update', $page) : route('admin.pages.store') }}" novalidate
          x-data="pageBuilder({{ \Illuminate\Support\Js::from($initial) }}, {{ \Illuminate\Support\Js::from($blanks) }}, '{{ route('admin.pages.upload') }}')"
          @submit="if (busy) $event.preventDefault()" class="space-y-6">
        @csrf
        @if ($editing) @method('PUT') @endif
        <input type="hidden" name="blocks" :value="serialized()">
        <button type="submit" name="action" value="{{ $page->isPublished() ? 'publish' : 'draft' }}" class="sr-only" tabindex="-1" aria-hidden="true">Simpan</button>

        <div class="card space-y-5 p-5 sm:p-7">
            <div>
                <label for="f-title" class="sr-only">Judul halaman</label>
                <input id="f-title" name="title" value="{{ old('title', $page->title) }}" maxlength="150" required placeholder="Judul halaman, misalnya SPMB 2027"
                    class="w-full border-0 bg-transparent p-0 text-[26px] font-extrabold tracking-tight text-navy-800 outline-none placeholder:text-[#B4C0CF] focus:ring-0 lg:text-[32px]">
                @error('title')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
                <div>
                    <label for="f-slug" class="mb-1.5 block text-sm font-semibold text-ink">Alamat</label>
                    <div class="flex items-center rounded-xl border border-[#C9D2DE] bg-white focus-within:border-navy-600 focus-within:ring-4 focus-within:ring-navy-600/15 @error('slug') border-red-400 @enderror">
                        <span class="pl-4 text-[15px] text-muted">/</span>
                        <input id="f-slug" name="slug" value="{{ old('slug', $page->slug) }}" maxlength="80" placeholder="otomatis dari judul" class="h-11 min-w-0 flex-1 border-0 bg-transparent px-1 text-[15px] outline-none focus:ring-0">
                    </div>
                    @error('slug')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@else<p class="mt-1.5 text-[13px] text-muted">Huruf kecil dan tanda hubung.</p>@enderror
                </div>
                <x-ui.field name="label" label="Label kecil di atas judul (opsional)" :value="$page->label" maxlength="60" placeholder="Misalnya: Penerimaan murid baru" />
                <x-ui.field name="summary" label="Ringkasan (opsional)" :value="$page->summary" maxlength="300" help="Tampil di bawah judul dan saat tautan dibagikan." />
            </div>
        </div>

        <p x-show="error" x-cloak class="rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm text-red-800" role="alert" x-text="error"></p>
        @error('blocks')<p class="rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror

        {{-- Daftar blok --}}
        <ol class="space-y-4">
            <template x-for="(block, i) in blocks" :key="block.key">
                <li :id="'blk-' + block.key" class="card overflow-hidden">
                    <div class="flex items-center gap-2 border-b border-line bg-canvas/60 px-4 py-2.5">
                        <span class="text-[13px] font-extrabold text-gold-700" x-text="String(i + 1).padStart(2, '0')"></span>
                        <span class="text-sm font-bold text-navy-800" x-text="({{ \Illuminate\Support\Js::from(collect($types)->map(fn ($t) => $t[0])) }})[block.type]"></span>
                        <div class="ml-auto flex">
                            <button type="button" @click="move(i, -1)" :disabled="i === 0" class="flex size-9 items-center justify-center rounded-lg text-muted hover:bg-white hover:text-navy-800 disabled:opacity-25" aria-label="Naikkan blok"><x-ui.icon name="arrow-up" class="size-4" /></button>
                            <button type="button" @click="move(i, 1)" :disabled="i === blocks.length - 1" class="flex size-9 items-center justify-center rounded-lg text-muted hover:bg-white hover:text-navy-800 disabled:opacity-25" aria-label="Turunkan blok"><x-ui.icon name="arrow-down" class="size-4" /></button>
                            <button type="button" @click="if (confirm('Hapus blok ini?')) blocks.splice(i, 1)" class="flex size-9 items-center justify-center rounded-lg text-muted hover:bg-red-50 hover:text-red-700" aria-label="Hapus blok"><x-ui.icon name="trash" class="size-4" /></button>
                        </div>
                    </div>
                    <div class="space-y-4 p-4 sm:p-5">
                        {{-- Teks --}}
                        <template x-if="block.type === 'text'">
                            <div class="space-y-3">
                                <input type="text" x-model="block.data.heading" maxlength="150" placeholder="Subjudul (opsional)" class="{{ $field }} font-semibold" aria-label="Subjudul">
                                <textarea x-model="block.data.body" rows="7" placeholder="Isi. Pisahkan paragraf dengan baris kosong. **tebal**, - daftar, [tautan](https://...)" class="{{ $area }}" aria-label="Isi teks"></textarea>
                            </div>
                        </template>

                        {{-- Gambar & gambar + teks --}}
                        <template x-if="block.type === 'image' || block.type === 'image_text'">
                            <div class="grid gap-4" :class="block.type === 'image_text' && 'sm:grid-cols-[220px_minmax(0,1fr)]'">
                                <div>
                                    <label class="relative flex aspect-[4/3] cursor-pointer items-center justify-center overflow-hidden rounded-xl border-2 border-dashed border-[#B8C4D3] bg-canvas text-center hover:border-navy-600">
                                        <template x-if="block.data.url"><img :src="block.data.url" alt="" class="absolute inset-0 size-full object-cover"></template>
                                        <span x-show="!block.data.url" class="px-3 text-sm font-bold text-navy-700">Pilih gambar</span>
                                        <span x-show="block.data.url" class="absolute bottom-2 right-2 rounded-full bg-white/95 px-3 py-1 text-xs font-bold text-navy-800 shadow">Ganti</span>
                                        <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="uploadImage(block, $event)">
                                    </label>
                                </div>
                                <div class="space-y-3">
                                    <template x-if="block.type === 'image'">
                                        <div class="space-y-3">
                                            <input type="text" x-model="block.data.caption" maxlength="200" placeholder="Keterangan gambar (opsional)" class="{{ $field }}" aria-label="Keterangan gambar">
                                            <label class="flex min-h-10 items-center gap-2 text-sm text-ink"><input type="checkbox" x-model="block.data.wide" class="size-4 accent-navy-800"> Tampilkan selebar halaman</label>
                                        </div>
                                    </template>
                                    <template x-if="block.type === 'image_text'">
                                        <div class="space-y-3">
                                            <input type="text" x-model="block.data.heading" maxlength="150" placeholder="Judul" class="{{ $field }} font-semibold" aria-label="Judul">
                                            <textarea x-model="block.data.body" rows="5" placeholder="Isi tulisan" class="{{ $area }}" aria-label="Isi tulisan"></textarea>
                                            <div class="flex gap-4 text-sm">
                                                <label class="flex items-center gap-2"><input type="radio" value="left" x-model="block.data.side" class="size-4 accent-navy-800"> Gambar di kiri</label>
                                                <label class="flex items-center gap-2"><input type="radio" value="right" x-model="block.data.side" class="size-4 accent-navy-800"> Gambar di kanan</label>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        {{-- Jadwal / langkah & tanya jawab --}}
                        <template x-if="block.type === 'steps' || block.type === 'faq'">
                            <div class="space-y-3">
                                <input type="text" x-model="block.data.heading" maxlength="150" :placeholder="block.type === 'steps' ? 'Judul, misalnya Jadwal SPMB' : 'Judul, misalnya Pertanyaan umum'" class="{{ $field }} font-semibold" aria-label="Judul blok">
                                <template x-for="(item, j) in block.data.items" :key="j">
                                    <div class="flex gap-2 rounded-xl border border-line bg-canvas/50 p-3">
                                        <div class="grid min-w-0 flex-1 gap-2">
                                            <template x-if="block.type === 'steps'">
                                                <div class="grid gap-2 sm:grid-cols-[180px_minmax(0,1fr)]">
                                                    <input type="text" x-model="item.date" maxlength="60" placeholder="Tanggal, mis. 2–6 Juni 2027" class="{{ $field }}" aria-label="Tanggal">
                                                    <input type="text" x-model="item.title" maxlength="150" placeholder="Tahapan" class="{{ $field }} font-semibold" aria-label="Tahapan">
                                                </div>
                                            </template>
                                            <template x-if="block.type === 'faq'">
                                                <input type="text" x-model="item.q" maxlength="250" placeholder="Pertanyaan" class="{{ $field }} font-semibold" aria-label="Pertanyaan">
                                            </template>
                                            <textarea x-show="block.type === 'steps'" x-model="item.body" rows="2" maxlength="1000" placeholder="Keterangan (opsional)" class="{{ $area }} min-h-12" aria-label="Keterangan"></textarea>
                                            <textarea x-show="block.type === 'faq'" x-model="item.a" rows="3" maxlength="3000" placeholder="Jawaban" class="{{ $area }} min-h-12" aria-label="Jawaban"></textarea>
                                        </div>
                                        <div class="flex shrink-0 flex-col">
                                            <button type="button" @click="moveItem(block.data.items, j, -1)" class="flex size-8 items-center justify-center rounded-lg text-muted hover:bg-white" aria-label="Naikkan"><x-ui.icon name="arrow-up" class="size-4" /></button>
                                            <button type="button" @click="moveItem(block.data.items, j, 1)" class="flex size-8 items-center justify-center rounded-lg text-muted hover:bg-white" aria-label="Turunkan"><x-ui.icon name="arrow-down" class="size-4" /></button>
                                            <button type="button" @click="block.data.items.splice(j, 1)" class="flex size-8 items-center justify-center rounded-lg text-muted hover:bg-red-50 hover:text-red-700" aria-label="Hapus"><x-ui.icon name="trash" class="size-4" /></button>
                                        </div>
                                    </div>
                                </template>
                                <button type="button" @click="block.data.items.push(block.type === 'steps' ? { date: '', title: '', body: '' } : { q: '', a: '' })" class="inline-flex h-10 items-center gap-2 rounded-xl border border-dashed border-[#B8C4D3] px-4 text-sm font-bold text-navy-700 hover:border-navy-700 hover:bg-canvas">
                                    <x-ui.icon name="plus" class="size-4" /><span x-text="block.type === 'steps' ? 'Tambah tahapan' : 'Tambah pertanyaan'"></span>
                                </button>
                            </div>
                        </template>

                        {{-- Berkas unduhan --}}
                        <template x-if="block.type === 'files'">
                            <div class="space-y-3">
                                <input type="text" x-model="block.data.heading" maxlength="150" placeholder="Judul, misalnya Dokumen pendaftaran" class="{{ $field }} font-semibold" aria-label="Judul blok">
                                <template x-for="(item, j) in block.data.items" :key="item.path">
                                    <div class="flex items-center gap-2 rounded-xl border border-line bg-canvas/50 p-2.5">
                                        <span class="flex h-10 w-9 shrink-0 items-center justify-center rounded-md bg-navy-800 text-[9.5px] font-extrabold uppercase text-gold-200" x-text="item.path.split('.').pop()"></span>
                                        <input type="text" x-model="item.label" maxlength="150" class="{{ $field }} min-w-0 flex-1" aria-label="Nama berkas">
                                        <a :href="item.url" target="_blank" rel="noopener" class="hidden h-10 items-center px-2 text-sm font-semibold text-navy-700 hover:underline sm:inline-flex">Buka</a>
                                        <button type="button" @click="moveItem(block.data.items, j, -1)" class="flex size-8 shrink-0 items-center justify-center rounded-lg text-muted hover:bg-white" aria-label="Naikkan"><x-ui.icon name="arrow-up" class="size-4" /></button>
                                        <button type="button" @click="block.data.items.splice(j, 1)" class="flex size-8 shrink-0 items-center justify-center rounded-lg text-muted hover:bg-red-50 hover:text-red-700" aria-label="Hapus"><x-ui.icon name="trash" class="size-4" /></button>
                                    </div>
                                </template>
                                <label class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-xl border border-dashed border-[#B8C4D3] px-4 text-sm font-bold text-navy-700 hover:border-navy-700 hover:bg-canvas">
                                    <x-ui.icon name="upload" class="size-4" />Unggah berkas
                                    <input type="file" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png" class="sr-only" @change="uploadFiles(block, $event)">
                                </label>
                                <p class="text-[13px] text-muted">PDF, Word, Excel, PowerPoint, JPG, atau PNG; maksimal {{ \App\Support\ImageStore::maxLabel() }} per berkas.</p>
                            </div>
                        </template>

                        {{-- Ajakan --}}
                        <template x-if="block.type === 'cta'">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <input type="text" x-model="block.data.heading" maxlength="150" placeholder="Judul, misalnya Pendaftaran dibuka" class="{{ $field }} font-semibold sm:col-span-2" aria-label="Judul">
                                <textarea x-model="block.data.body" rows="2" maxlength="500" placeholder="Kalimat pendek (opsional)" class="{{ $area }} min-h-12 sm:col-span-2" aria-label="Kalimat"></textarea>
                                <input type="text" x-model="block.data.button_label" maxlength="40" placeholder="Teks tombol, mis. Daftar sekarang" class="{{ $field }}" aria-label="Teks tombol">
                                <input type="text" x-model="block.data.button_url" maxlength="255" placeholder="https://... atau /halaman-lain" class="{{ $field }}" aria-label="Alamat tombol">
                            </div>
                        </template>

                        {{-- Video --}}
                        <template x-if="block.type === 'video'">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <input type="url" x-model="block.data.url" maxlength="255" placeholder="Tautan YouTube, mis. https://youtu.be/..." class="{{ $field }}" aria-label="Tautan YouTube">
                                <input type="text" x-model="block.data.caption" maxlength="200" placeholder="Keterangan (opsional)" class="{{ $field }}" aria-label="Keterangan video">
                            </div>
                        </template>

                        {{-- Album --}}
                        <template x-if="block.type === 'album'">
                            <div>
                                <select x-model.number="block.data.album_id" class="{{ $field }}" aria-label="Pilih album">
                                    <option :value="null">Pilih album…</option>
                                    @foreach ($albums as $album)<option value="{{ $album->id }}">{{ $album->title }}{{ $album->isLive() ? '' : ' (belum terbit)' }}</option>@endforeach
                                </select>
                                <p class="mt-1.5 text-[13px] text-muted">Hanya tampil di website bila albumnya sudah terbit.</p>
                            </div>
                        </template>
                    </div>
                </li>
            </template>
        </ol>

        {{-- Tambah blok --}}
        <div class="relative" @click.outside="adding = false">
            <button type="button" @click="adding = !adding" class="flex w-full items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-[#B8C4D3] bg-white py-5 font-bold text-navy-800 hover:border-navy-600 hover:bg-canvas">
                <x-ui.icon name="plus" class="size-5" /> Tambah blok
            </button>
            <div x-show="adding" x-cloak x-transition class="mt-3 grid grid-cols-1 gap-2 rounded-2xl border border-line bg-white p-3 shadow-xl sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($types as $type => [$name, $hint])
                    <button type="button" @click="add('{{ $type }}')" class="rounded-xl p-3 text-left hover:bg-canvas">
                        <span class="block font-bold text-navy-800">{{ $name }}</span>
                        <span class="block text-[13px] text-muted">{{ $hint }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <div class="sticky bottom-[76px] z-20 flex flex-col-reverse gap-2 rounded-2xl border border-line bg-white/95 p-3 shadow-[0_10px_30px_-12px_color-mix(in_srgb,var(--color-navy-800)_25%,transparent)] backdrop-blur sm:flex-row sm:items-center sm:justify-end lg:bottom-4">
            <p x-show="busy" x-cloak class="text-sm font-semibold text-navy-700 sm:mr-auto sm:pl-2">Mengunggah… tunggu sebentar.</p>
            @if ($page->isPublished())
                <button type="submit" name="action" value="draft" :disabled="busy > 0" class="h-12 rounded-xl px-5 text-[15px] font-bold text-navy-700 hover:bg-canvas disabled:opacity-50" onclick="return confirm('Sembunyikan halaman ini dari website?')">Jadikan draf</button>
                <button type="submit" name="action" value="publish" :disabled="busy > 0" class="btn-navy h-12 rounded-xl px-6 text-[15px] font-bold text-white disabled:opacity-50">Simpan perubahan</button>
            @else
                <button type="submit" name="action" value="draft" :disabled="busy > 0" class="h-12 rounded-xl border border-[#C9D2DE] bg-white px-5 text-[15px] font-bold text-navy-800 hover:bg-canvas disabled:opacity-50">Simpan draf</button>
                <button type="submit" name="action" value="publish" :disabled="busy > 0" class="btn-gold h-12 rounded-xl px-6 text-[15px] font-bold text-navy-800 disabled:opacity-50">Tampilkan di website</button>
            @endif
        </div>
    </form>

    @if ($editing)
        <form method="POST" action="{{ route('admin.pages.destroy', $page) }}" class="mt-8 flex justify-center" x-data @submit="if (!confirm({{ \Illuminate\Support\Js::from('Hapus halaman "'.$page->title.'" beserta berkasnya?') }})) $event.preventDefault()">
            @csrf @method('DELETE')
            <button type="submit" class="inline-flex h-11 items-center gap-2 rounded-xl px-4 text-sm font-bold text-red-700 hover:bg-red-50"><x-ui.icon name="trash" class="size-4" />Hapus halaman</button>
        </form>
    @endif
</x-layouts.admin>
