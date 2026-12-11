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

                <div x-data="richEditor('{{ route('admin.posts.media') }}')" class="rich-editor relative rounded-2xl border border-[#C9D2DE] bg-white focus-within:border-navy-600 focus-within:ring-4 focus-within:ring-navy-600/10 @error('body') border-red-500 @enderror">
                    <textarea x-ref="input" name="body" hidden>{{ old('body', $post->exists ? $post->bodyForEditor() : '') }}</textarea>

                    {{-- Bilah alat: menempel di atas saat menggulir --}}
                    <div class="sticky top-[64px] z-10 flex flex-wrap items-center gap-0.5 rounded-t-2xl border-b border-line bg-white/95 px-2 py-1.5 backdrop-blur lg:top-[72px]" role="toolbar" aria-label="Format tulisan">
                        <label class="sr-only" for="f-block">Gaya teks</label>
                        <select id="f-block" class="h-9 rounded-lg border border-line bg-white pl-2 pr-7 text-[13px] font-bold text-navy-800" :value="state.block" @change="setBlock($event.target.value)">
                            <option value="p">Paragraf</option>
                            <option value="h2">Subjudul</option>
                            <option value="h3">Subjudul kecil</option>
                            <option value="h4">Judul bagian</option>
                        </select>
                        <span class="tb-sep"></span>
                        <button type="button" class="tb-btn font-extrabold" :aria-pressed="!!state.bold" @click="run(c => c.toggleBold())" title="Tebal (Ctrl+B)" aria-label="Tebal">B</button>
                        <button type="button" class="tb-btn font-serif italic" :aria-pressed="!!state.italic" @click="run(c => c.toggleItalic())" title="Miring (Ctrl+I)" aria-label="Miring">I</button>
                        <button type="button" class="tb-btn underline underline-offset-2" :aria-pressed="!!state.underline" @click="run(c => c.toggleUnderline())" title="Garis bawah (Ctrl+U)" aria-label="Garis bawah">U</button>
                        <button type="button" class="tb-btn line-through" :aria-pressed="!!state.strike" @click="run(c => c.toggleStrike())" title="Coret" aria-label="Coret">S</button>
                        <button type="button" class="tb-btn" :aria-pressed="!!state.highlight" @click="run(c => c.toggleHighlight())" title="Stabilo" aria-label="Stabilo"><x-ui.icon name="highlight" class="size-[18px]" /></button>
                        <button type="button" class="tb-btn" :aria-pressed="!!state.link" @click="openLink()" title="Sisipkan tautan (Ctrl+K)" aria-label="Tautan" @keydown.window.ctrl.k.prevent="openLink()"><x-ui.icon name="link" class="size-[18px]" /></button>
                        <span class="tb-sep"></span>
                        <button type="button" class="tb-btn" :aria-pressed="!!state.bullet" @click="run(c => c.toggleBulletList())" title="Daftar berpoin" aria-label="Daftar berpoin"><x-ui.icon name="list" class="size-[18px]" /></button>
                        <button type="button" class="tb-btn" :aria-pressed="!!state.ordered" @click="run(c => c.toggleOrderedList())" title="Daftar bernomor" aria-label="Daftar bernomor"><x-ui.icon name="list-ordered" class="size-[18px]" /></button>
                        <button type="button" class="tb-btn" :aria-pressed="!!state.quote" @click="run(c => c.toggleBlockquote())" title="Kutipan" aria-label="Kutipan"><x-ui.icon name="quote" class="size-[18px]" /></button>
                        <span class="tb-sep"></span>
                        @foreach (['left' => 'Rata kiri', 'center' => 'Rata tengah', 'right' => 'Rata kanan', 'justify' => 'Rata kiri-kanan'] as $align => $alignLabel)
                            <button type="button" class="tb-btn {{ $align === 'justify' ? 'hidden sm:inline-flex' : '' }}" :aria-pressed="!!state.{{ $align }}" @click="run(c => c.setTextAlign('{{ $align }}'))" title="{{ $alignLabel }}" aria-label="{{ $alignLabel }}"><x-ui.icon name="align-{{ $align }}" class="size-[18px]" /></button>
                        @endforeach
                        <span class="tb-sep"></span>
                        <button type="button" class="tb-btn" @click="imageAlt = ''; error = ''; dialog = 'image'" title="Sisipkan gambar" aria-label="Gambar"><x-ui.icon name="image" class="size-[18px]" /></button>
                        <button type="button" class="tb-btn" @click="insertTable()" :disabled="state.table" title="Sisipkan tabel" aria-label="Tabel"><x-ui.icon name="table" class="size-[18px]" /></button>
                        <button type="button" class="tb-btn" @click="videoUrl = ''; error = ''; dialog = 'video'; $nextTick(() => $refs.videoInput.focus())" title="Sisipkan video YouTube" aria-label="Video YouTube"><x-ui.icon name="video" class="size-[18px]" /></button>
                        <button type="button" class="tb-btn" @click="run(c => c.setHorizontalRule())" title="Garis pemisah" aria-label="Garis pemisah"><x-ui.icon name="minus" class="size-[18px]" /></button>
                        <span class="tb-sep"></span>
                        <button type="button" class="tb-btn" @click="run(c => c.unsetAllMarks().clearNodes())" title="Hapus format" aria-label="Hapus format"><x-ui.icon name="eraser" class="size-[18px]" /></button>
                        <button type="button" class="tb-btn" :disabled="!state.canUndo" @click="run(c => c.undo())" title="Urungkan (Ctrl+Z)" aria-label="Urungkan"><x-ui.icon name="undo" class="size-[18px]" /></button>
                        <button type="button" class="tb-btn" :disabled="!state.canRedo" @click="run(c => c.redo())" title="Ulangi (Ctrl+Y)" aria-label="Ulangi"><x-ui.icon name="redo" class="size-[18px]" /></button>
                    </div>

                    {{-- Alat tabel: muncul saat kursor ada di dalam tabel --}}
                    <div x-show="state.table" x-cloak class="flex flex-wrap items-center gap-1 border-b border-line bg-gold-50 px-3 py-1.5 text-[13px] font-bold text-navy-800">
                        <span class="mr-1 text-gold-700">Tabel:</span>
                        <button type="button" class="h-8 rounded-lg px-2.5 hover:bg-white" @click="run(c => c.addRowAfter())">+ Baris</button>
                        <button type="button" class="h-8 rounded-lg px-2.5 hover:bg-white" @click="run(c => c.addColumnAfter())">+ Kolom</button>
                        <button type="button" class="h-8 rounded-lg px-2.5 hover:bg-white" @click="run(c => c.deleteRow())">− Baris</button>
                        <button type="button" class="h-8 rounded-lg px-2.5 hover:bg-white" @click="run(c => c.deleteColumn())">− Kolom</button>
                        <button type="button" class="h-8 rounded-lg px-2.5 hover:bg-white" @click="run(c => c.toggleHeaderRow())">Baris judul</button>
                        <button type="button" class="h-8 rounded-lg px-2.5 hover:bg-white" @click="run(c => c.mergeOrSplit())">Gabung/pisah sel</button>
                        <button type="button" class="ml-auto h-8 rounded-lg px-2.5 text-red-700 hover:bg-white" @click="run(c => c.deleteTable())">Hapus tabel</button>
                    </div>

                    {{-- Kotak dialog kecil: tautan, video, gambar --}}
                    <div x-show="dialog" x-cloak @keydown.escape.stop="dialog = null" class="border-b border-line bg-canvas px-3 py-3 sm:px-4">
                        <div x-show="dialog === 'link'" @keydown.enter.prevent="saveLink()" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                            <label for="f-link" class="text-sm font-bold text-navy-800 sm:w-20">Tautan</label>
                            <input id="f-link" x-ref="linkInput" type="text" x-model="linkUrl" placeholder="https://… , email, atau /halaman" class="field h-10 min-w-0 flex-1 text-sm">
                            <div class="flex gap-2">
                                <button type="button" @click="saveLink()" class="btn-navy h-10 rounded-lg px-4 text-sm font-bold text-white">Pasang</button>
                                <button type="button" x-show="state.link" @click="linkUrl = ''; saveLink()" class="h-10 rounded-lg px-3 text-sm font-bold text-red-700 hover:bg-white">Lepas</button>
                                <button type="button" @click="dialog = null" class="h-10 rounded-lg px-3 text-sm font-bold text-muted hover:bg-white">Batal</button>
                            </div>
                        </div>
                        <div x-show="dialog === 'video'" @keydown.enter.prevent="saveVideo()" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                            <label for="f-video" class="text-sm font-bold text-navy-800 sm:w-20">YouTube</label>
                            <input id="f-video" x-ref="videoInput" type="url" x-model="videoUrl" placeholder="https://youtu.be/…" class="field h-10 min-w-0 flex-1 text-sm">
                            <div class="flex gap-2">
                                <button type="button" @click="saveVideo()" class="btn-navy h-10 rounded-lg px-4 text-sm font-bold text-white">Sisipkan</button>
                                <button type="button" @click="dialog = null" class="h-10 rounded-lg px-3 text-sm font-bold text-muted hover:bg-white">Batal</button>
                            </div>
                        </div>
                        <div x-show="dialog === 'image'" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                            <label for="f-alt" class="text-sm font-bold text-navy-800 sm:w-20">Gambar</label>
                            <input id="f-alt" type="text" x-model="imageAlt" maxlength="150" placeholder="Keterangan singkat isi gambar (untuk pembaca layar)" class="field h-10 min-w-0 flex-1 text-sm">
                            <div class="flex gap-2">
                                <label class="btn-navy inline-flex h-10 cursor-pointer items-center gap-2 rounded-lg px-4 text-sm font-bold text-white" :class="uploading && 'opacity-60 pointer-events-none'">
                                    <x-ui.icon name="upload" class="size-4" /><span x-text="uploading ? 'Mengunggah…' : 'Pilih gambar'">Pilih gambar</span>
                                    <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="uploadImage($event)">
                                </label>
                                <button type="button" @click="dialog = null" class="h-10 rounded-lg px-3 text-sm font-bold text-muted hover:bg-white">Batal</button>
                            </div>
                        </div>
                        <p x-show="error" x-text="error" class="mt-2 text-sm font-semibold text-red-700"></p>
                    </div>

                    <div x-ref="editor" class="text-[16px]"></div>
                    <p x-show="!ready" class="px-5 py-6 text-sm text-muted">Memuat editor…</p>
                    <div class="flex items-center justify-between gap-3 rounded-b-2xl border-t border-line px-4 py-2 text-[12.5px] text-muted">
                        <span>Tempel dari Word/Google Docs juga bisa; format yang tidak aman otomatis dibuang.</span>
                        <span class="shrink-0 font-semibold" x-text="words + ' kata'"></span>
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
