@php
    use App\Enums\PostStatus;
    use App\Models\Post;
    use App\Support\ImageStore;
    $editing = $post->exists;
    $canPublish = auth()->user()->can('manage-content');
    $status = $post->status ?? PostStatus::Draft;
    $isOwn = ! $editing || $post->author_id === auth()->id();
    $categories = array_unique(array_filter([...Post::categories(), $post->category]));
@endphp
<x-layouts.admin :title="$editing ? 'Ubah tulisan' : 'Tulis kabar'" :subtitle="$editing ? $status->label().($post->author && ! $isOwn ? ' · oleh '.$post->author->name : '') : 'Kegiatan, berita, pengumuman, atau prestasi'">
    @if ($editing)
        <x-slot:actions>
            <a href="{{ route('admin.posts.preview', $post) }}" target="_blank" rel="noopener" class="inline-flex h-11 items-center gap-2 rounded-xl border border-[#C9D2DE] bg-white px-4 text-sm font-bold text-navy-800 hover:bg-canvas">
                <x-ui.icon name="eye" class="size-4" /><span class="hidden sm:inline">Pratinjau</span>
            </a>
            @if ($post->isLive())
                <a href="{{ $post->url() }}" target="_blank" rel="noopener" class="hidden h-11 items-center gap-2 rounded-xl px-3 text-sm font-bold text-navy-700 hover:bg-canvas md:inline-flex">Lihat di website <x-ui.icon name="external" class="size-3.5" /></a>
            @endif
        </x-slot:actions>
    @endif

    <a href="{{ route('admin.posts.index') }}" class="mb-4 inline-flex min-h-11 items-center text-sm font-semibold text-navy-700 hover:underline">&larr; Semua tulisan</a>

    {{-- Catatan Editor untuk penulis --}}
    @if ($status === PostStatus::Revision && $post->review_note)
        <div class="mb-5 rounded-2xl border border-[#F3C9A3] bg-[#FFF6EE] p-5" role="note">
            <p class="text-sm font-bold uppercase tracking-[0.12em] text-[#A14A00]">Catatan dari {{ $post->reviewer?->name ?? 'Editor' }}</p>
            <p class="mt-2 whitespace-pre-line text-[15px] leading-relaxed text-ink">{{ $post->review_note }}</p>
            <p class="mt-3 text-sm text-muted">Perbaiki tulisan di bawah, lalu tekan <strong>Ajukan ulang</strong>.</p>
        </div>
    @endif

    {{-- Panel tinjauan untuk Editor --}}
    @if ($canPublish && $status === PostStatus::Pending)
        <section class="mb-5 rounded-2xl border border-gold-400/50 bg-gold-50 p-5" x-data="{ returning: {{ $errors->has('review_note') ? 'true' : 'false' }} }">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="font-extrabold text-navy-800">Menunggu tinjauan Anda</p>
                    <p class="text-sm text-muted">Diajukan {{ $post->author?->name ?? 'penulis' }} {{ $post->submitted_at?->diffForHumans() }}. Anda bisa merapikan isinya dulu sebelum menerbitkan.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('admin.posts.publish', $post) }}">
                        @csrf
                        <button type="submit" class="btn-navy h-11 rounded-xl px-5 text-sm font-bold text-white">Terbitkan sekarang</button>
                    </form>
                    <button type="button" @click="returning = !returning" class="h-11 rounded-xl border border-[#C9D2DE] bg-white px-4 text-sm font-bold text-navy-800 hover:bg-canvas">Kembalikan dengan catatan</button>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.posts.return', $post) }}" x-show="returning" x-cloak class="mt-4 border-t border-gold-400/30 pt-4">
                @csrf
                <x-admin.textarea name="review_note" label="Apa yang perlu diperbaiki?" rows="3" max="1000" placeholder="Contoh: Mohon tambahkan nama lomba dan tingkatnya, serta foto saat penyerahan piala." />
                <button type="submit" class="mt-3 h-11 rounded-xl bg-navy-800 px-5 text-sm font-bold text-white">Kirim ke penulis</button>
            </form>
        </section>
    @endif

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.posts.update', $post) : route('admin.posts.store') }}" novalidate
          class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
        @csrf
        @if ($editing) @method('PUT') @endif
        {{-- Tombol bawaan saat menekan Enter: selalu aksi yang aman (simpan), bukan menarik atau menerbitkan. --}}
        <button type="submit" name="action" value="{{ $canPublish ? ($status === PostStatus::Published || $status === PostStatus::Pending ? 'save' : 'draft') : 'draft' }}" class="sr-only" tabindex="-1" aria-hidden="true">Simpan</button>

        {{-- Kolom utama: tulisan --}}
        <div class="min-w-0 space-y-6">
            <div class="card space-y-6 p-5 sm:p-7">
                <div>
                    <label for="f-title" class="sr-only">Judul</label>
                    <textarea id="f-title" name="title" rows="1" maxlength="180" required placeholder="Judul kabar"
                        class="w-full resize-none border-0 bg-transparent p-0 text-[26px] font-extrabold leading-tight tracking-tight text-navy-800 placeholder:text-[#B4C0CF] outline-none focus:outline-none focus:ring-0 lg:text-[32px] @error('title') text-red-800 @enderror"
                        x-data x-init="$el.style.height = $el.scrollHeight + 'px'" @input="$el.style.height = 'auto'; $el.style.height = $el.scrollHeight + 'px'">{{ old('title', $post->title) }}</textarea>
                    @error('title')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>

                <div x-data="postEditor('{{ route('admin.posts.render') }}')" class="rounded-2xl border border-[#C9D2DE] focus-within:border-navy-600 focus-within:ring-4 focus-within:ring-navy-600/10 @error('body') border-red-500 @enderror">
                    <div class="flex flex-wrap items-center gap-1 border-b border-line px-2 py-1.5">
                        <div class="flex rounded-lg bg-canvas p-0.5" role="tablist">
                            <button type="button" role="tab" :aria-selected="tab === 'write'" @click="tab = 'write'" :class="tab === 'write' ? 'bg-white text-navy-800 shadow-sm' : 'text-muted'" class="h-8 rounded-md px-3 text-[13px] font-bold">Tulis</button>
                            <button type="button" role="tab" :aria-selected="tab === 'preview'" @click="preview()" :class="tab === 'preview' ? 'bg-white text-navy-800 shadow-sm' : 'text-muted'" class="h-8 rounded-md px-3 text-[13px] font-bold">Pratinjau</button>
                        </div>
                        <div class="ml-auto flex flex-wrap items-center" x-show="tab === 'write'" role="toolbar" aria-label="Format teks">
                            @foreach ([
                                ['prefix(\'## \')', 'Subjudul', 'H'],
                                ['wrap(\'**\')', 'Tebal', 'B'],
                                ['wrap(\'_\')', 'Miring', 'I'],
                                ['prefix(\'- \')', 'Daftar berpoin', '•'],
                                ['prefix(\'1. \')', 'Daftar bernomor', '1.'],
                                ['prefix(\'> \')', 'Kutipan', '“'],
                                ['link()', 'Tautan', '↗'],
                            ] as [$fn, $title, $glyph])
                                <button type="button" @click="{{ $fn }}" title="{{ $title }}" aria-label="{{ $title }}"
                                    class="flex h-9 min-w-9 items-center justify-center rounded-lg px-2 text-[15px] text-navy-800 hover:bg-canvas {{ $glyph === 'B' ? 'font-extrabold' : ($glyph === 'I' ? 'font-serif italic' : 'font-bold') }}">{{ $glyph }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div x-show="tab === 'write'">
                        <label for="f-body" class="sr-only">Isi tulisan</label>
                        <textarea id="f-body" name="body" x-ref="body" rows="16" maxlength="60000" required
                            placeholder="Ceritakan apa, siapa, kapan, dan di mana. Pisahkan paragraf dengan satu baris kosong."
                            class="block min-h-[320px] w-full resize-y rounded-b-2xl border-0 bg-transparent px-4 py-4 text-[16px] leading-[1.75] text-ink outline-none placeholder:text-[#9AA8B9] focus:outline-none focus:ring-0 sm:px-5">{{ old('body', $post->body) }}</textarea>
                    </div>
                    <div x-show="tab === 'preview'" x-cloak class="min-h-[320px] px-4 py-4 sm:px-5">
                        <p x-show="loading" class="text-sm text-muted">Memuat pratinjau…</p>
                        <div x-show="!loading" class="prose-site" x-html="html"></div>
                    </div>
                </div>
                @error('body')<p class="-mt-4 text-sm text-red-700">{{ $message }}</p>@enderror

                <x-admin.textarea name="excerpt" label="Ringkasan (opsional)" :value="$post->excerpt" rows="2" max="300"
                    help="Tampil di daftar kabar dan saat tautan dibagikan ke WhatsApp/media sosial. Jika kosong, diambil dari awal tulisan." />
            </div>

            {{-- Foto kegiatan --}}
            <div class="card p-5 sm:p-7">
                <h2 class="text-[17px] font-extrabold tracking-tight text-navy-800">Foto kegiatan</h2>
                <p class="mt-0.5 text-sm text-muted">Paling banyak {{ Post::MAX_PHOTOS }} foto, masing-masing maksimal {{ ImageStore::maxLabel() }}. Tampil sebagai galeri di bawah tulisan.</p>

                @if ($editing && $post->photos->isNotEmpty())
                    <ul class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ($post->photos as $photo)
                            <li x-data="{ remove: {{ in_array($photo->id, old('remove_photos', [])) ? 'true' : 'false' }} }" class="relative">
                                <div class="relative aspect-[4/3] overflow-hidden rounded-xl bg-canvas" :class="remove && 'opacity-40'">
                                    <img src="{{ media_url($photo->path) }}" alt="" class="size-full object-cover" loading="lazy">
                                    <label class="absolute right-2 top-2 flex h-9 cursor-pointer items-center gap-1.5 rounded-full bg-white/95 px-3 text-xs font-bold text-red-700 shadow">
                                        <input type="checkbox" name="remove_photos[]" value="{{ $photo->id }}" x-model="remove" class="size-3.5 accent-red-600">Hapus
                                    </label>
                                </div>
                                <label class="sr-only" for="cap-{{ $photo->id }}">Keterangan foto</label>
                                <input id="cap-{{ $photo->id }}" type="text" name="captions[{{ $photo->id }}]" value="{{ old('captions.'.$photo->id, $photo->caption) }}" maxlength="200" placeholder="Keterangan (opsional)" class="field mt-2 h-10 text-sm">
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div x-data="photoPicker" class="mt-5">
                    <label class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-[#B8C4D3] px-4 py-8 text-center hover:border-navy-600 hover:bg-canvas focus-within:border-navy-600 focus-within:ring-4 focus-within:ring-navy-600/10">
                        <x-ui.icon name="upload" class="size-6 text-gold-700" />
                        <span class="font-bold text-navy-800">Pilih foto dari galeri atau kamera</span>
                        <span class="text-[13px] text-muted">Bisa memilih beberapa sekaligus</span>
                        <input type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pick($event)" data-resize>
                    </label>
                    <ul class="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-4" x-show="files.length" x-cloak>
                        <template x-for="f in files" :key="f.url">
                            <li class="relative aspect-square overflow-hidden rounded-xl bg-canvas">
                                <img :src="f.url" alt="" class="size-full object-cover">
                                <span x-show="f.big" class="absolute inset-x-1 bottom-1 rounded bg-red-600 px-1 text-center text-[10px] font-bold text-white">Terlalu besar</span>
                            </li>
                        </template>
                    </ul>
                    <p class="mt-2 text-[13px] text-muted" x-show="files.length" x-cloak x-text="files.length + ' foto baru akan diunggah saat disimpan.'"></p>
                    @error('photos')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
                    @foreach ($errors->get('photos.*') as $messages)<p class="mt-1.5 text-sm text-red-700">{{ $messages[0] }}</p>@break @endforeach
                </div>
            </div>
        </div>

        {{-- Kolom samping: pengaturan tulisan --}}
        <aside class="space-y-6 xl:sticky xl:top-24 xl:self-start">
            <div class="card space-y-5 p-5 sm:p-6">
                <div>
                    <label for="f-category" class="mb-1.5 block text-sm font-semibold text-ink">Kategori</label>
                    <select id="f-category" name="category" class="field">
                        @foreach ($categories as $cat)<option value="{{ $cat }}" @selected(old('category', $post->category) === $cat)>{{ $cat }}</option>@endforeach
                    </select>
                    @error('category')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <x-ui.field name="event_date" label="Tanggal kegiatan (opsional)" type="date" :value="$post->event_date?->toDateString()" help="Untuk kegiatan yang sudah berlalu. Tampil sebagai tanggal tulisan." />
                @if ($canPublish)
                    <x-ui.field name="published_at" label="Jadwal terbit (opsional)" type="datetime-local" :value="$post->published_at?->format('Y-m-d\TH:i')"
                        help="Kosongkan agar terbit saat tombol Terbitkan ditekan. Isi tanggal mendatang untuk menjadwalkan." />
                    <x-admin.check name="is_featured" label="Jadikan sorotan" :checked="$post->is_featured" help="Tampil besar di urutan pertama halaman Kegiatan." />
                @endif
            </div>

            <div class="card p-5 sm:p-6">
                <x-admin.image-input name="cover" label="Foto sampul" shape="cover" :current="$post->cover_path" remove-name="remove_cover" remove-label="Hapus sampul"
                    :help="'Dipotong mendatar 16:9. Jika kosong, foto kegiatan pertama dipakai. Maksimal '.ImageStore::maxLabel().'.'" />
            </div>

            @if ($editing)
                <div class="card p-5 text-sm sm:p-6">
                    <dl class="space-y-2">
                        <div class="flex justify-between gap-4"><dt class="text-muted">Penulis</dt><dd class="text-right font-semibold">{{ $post->author?->name ?? '—' }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-muted">Status</dt><dd><span class="rounded-full px-2 py-0.5 text-xs font-bold {{ $status->badge() }}">{{ $post->isScheduled() ? 'Terjadwal' : $status->label() }}</span></dd></div>
                        @if ($post->published_at && $status === PostStatus::Published)<div class="flex justify-between gap-4"><dt class="text-muted">Terbit</dt><dd class="text-right font-semibold">{{ $post->published_at->translatedFormat('d M Y, H.i') }}</dd></div>@endif
                        <div class="flex justify-between gap-4"><dt class="text-muted">Diubah</dt><dd class="text-right font-semibold">{{ $post->updated_at->diffForHumans() }}</dd></div>
                    </dl>
                </div>
            @endif
        </aside>

        {{-- Tombol aksi, selalu terlihat --}}
        <div class="sticky bottom-[76px] z-20 flex flex-col-reverse gap-2 rounded-2xl border border-line bg-white/95 p-3 shadow-[0_10px_30px_-12px_color-mix(in_srgb,var(--color-navy-800)_25%,transparent)] backdrop-blur sm:flex-row sm:items-center sm:justify-end lg:bottom-4 xl:col-span-2">
            <p data-resize-note hidden class="text-sm font-semibold text-navy-700 sm:mr-auto sm:pl-2">Menyiapkan foto, tulisan terkirim otomatis sebentar lagi…</p>
            @if ($canPublish)
                @if ($status === PostStatus::Published)
                    <button type="submit" name="action" value="draft" class="h-12 rounded-xl px-5 text-[15px] font-bold text-navy-700 hover:bg-canvas" onclick="return confirm('Tarik tulisan ini dari website dan jadikan draf?')">Tarik dari website</button>
                    <button type="submit" name="action" value="save" class="btn-navy h-12 rounded-xl px-6 text-[15px] font-bold text-white">Simpan perubahan</button>
                @else
                    <button type="submit" name="action" value="{{ $status === PostStatus::Pending ? 'save' : 'draft' }}" class="h-12 rounded-xl border border-[#C9D2DE] bg-white px-5 text-[15px] font-bold text-navy-800 hover:bg-canvas">{{ $status === PostStatus::Pending ? 'Simpan' : 'Simpan draf' }}</button>
                    <button type="submit" name="action" value="publish" class="btn-gold h-12 rounded-xl px-6 text-[15px] font-bold text-navy-800">Terbitkan</button>
                @endif
            @else
                <button type="submit" name="action" value="draft" class="h-12 rounded-xl border border-[#C9D2DE] bg-white px-5 text-[15px] font-bold text-navy-800 hover:bg-canvas">{{ $status === PostStatus::Pending ? 'Tarik ke draf' : 'Simpan draf' }}</button>
                <button type="submit" name="action" value="submit" class="btn-gold h-12 rounded-xl px-6 text-[15px] font-bold text-navy-800">{{ $status === PostStatus::Revision ? 'Ajukan ulang' : ($status === PostStatus::Pending ? 'Simpan & tetap ajukan' : 'Ajukan untuk ditinjau') }}</button>
            @endif
        </div>
        @error('action')<p class="text-sm text-red-700 xl:col-span-2">{{ $message }}</p>@enderror
    </form>

    @if ($editing && auth()->user()->can('delete', $post))
        <form method="POST" action="{{ route('admin.posts.destroy', $post) }}" class="mt-8 flex justify-center" x-data @submit="if (!confirm({{ \Illuminate\Support\Js::from('Hapus "'.$post->title.'" beserta semua fotonya? Tindakan ini tidak bisa dibatalkan.') }})) $event.preventDefault()">
            @csrf @method('DELETE')
            <button type="submit" class="inline-flex h-11 items-center gap-2 rounded-xl px-4 text-sm font-bold text-red-700 hover:bg-red-50"><x-ui.icon name="trash" class="size-4" />Hapus tulisan</button>
        </form>
    @endif
</x-layouts.admin>
