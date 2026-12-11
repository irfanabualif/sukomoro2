@php
    use App\Enums\PostStatus;
    use App\Models\Album;
    use App\Support\ImageStore;
    $canPublish = auth()->user()->can('manage-content');
    $status = $album->status;
    $removed = array_map('intval', old('remove', []));
    $captionsOld = old('captions', []);
    $items = $album->items->map(fn ($i) => [
        'id' => $i->id,
        'type' => $i->type,
        'thumb' => $i->thumbnail(),
        'caption' => $captionsOld[$i->id] ?? (string) $i->caption,
        'removed' => in_array($i->id, $removed, true),
    ])->values();
    $newVideos = array_values(array_filter(old('new_videos', []), 'filled')) ?: [''];
@endphp
<x-layouts.admin title="Kelola album" :subtitle="$album->title.' · '.($album->isScheduled() ? 'Terjadwal' : $status->label())">
    <x-slot:actions>
        <a href="{{ route('admin.albums.preview', $album) }}" target="_blank" rel="noopener" class="inline-flex h-11 items-center gap-2 rounded-xl border border-[#C9D2DE] bg-white px-4 text-sm font-bold text-navy-800 hover:bg-canvas">
            <x-ui.icon name="eye" class="size-4" /><span class="hidden sm:inline">Pratinjau</span>
        </a>
    </x-slot:actions>

    <a href="{{ route('admin.albums.index') }}" class="mb-4 inline-flex min-h-11 items-center text-sm font-semibold text-navy-700 hover:underline">&larr; Semua album</a>

    <x-admin.review-banner :model="$album" :publish-route="route('admin.albums.publish', $album)" :return-route="route('admin.albums.return', $album)" noun="album" />

    <form method="POST" action="{{ route('admin.albums.update', $album) }}" novalidate
          x-data="albumUploader('{{ route('admin.albums.upload', $album) }}', {{ \Illuminate\Support\Js::from($items) }}, {{ Album::MAX_ITEMS }})"
          @submit="if (busy) $event.preventDefault()"
          class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
        @csrf @method('PUT')
        <button type="submit" name="action" value="{{ $canPublish && in_array($status, [PostStatus::Published, PostStatus::Pending], true) ? 'save' : 'draft' }}" class="sr-only" tabindex="-1" aria-hidden="true">Simpan</button>

        <div class="min-w-0 space-y-6">
            {{-- Foto --}}
            <section class="card p-5 sm:p-7">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="text-[17px] font-extrabold tracking-tight text-navy-800">Foto & video</h2>
                    <p class="text-sm text-muted"><span x-text="items.filter(i => !i.removed).length"></span> dari {{ Album::MAX_ITEMS }}</p>
                </div>
                <p class="mt-0.5 text-sm text-muted">Foto diperkecil otomatis di perangkat Anda lalu langsung tersimpan ke album saat selesai diunggah. Keterangan, urutan, dan sampul tersimpan setelah tombol Simpan ditekan.</p>

                <label class="mt-5 flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed px-4 py-9 text-center transition focus-within:ring-4 focus-within:ring-navy-600/10"
                       :class="dragging ? 'border-navy-600 bg-[#F3F6FB]' : 'border-[#B8C4D3] hover:border-navy-600 hover:bg-canvas'"
                       @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="dragging = false; add($event.dataTransfer.files)">
                    <x-ui.icon name="upload" class="size-7 text-gold-700" />
                    <span class="font-bold text-navy-800">Pilih foto dari galeri atau kamera</span>
                    <span class="text-[13px] text-muted">Bisa puluhan sekaligus · di komputer bisa juga diseret ke sini</span>
                    <input type="file" multiple accept="image/jpeg,image/png,image/webp" class="sr-only" @change="add($event.target.files); $event.target.value = ''">
                </label>

                {{-- Antrean unggah --}}
                <ul class="mt-4 grid grid-cols-4 gap-2 sm:grid-cols-6" x-show="queue.length" x-cloak aria-live="polite">
                    <template x-for="job in queue" :key="job.key">
                        <li class="relative aspect-square overflow-hidden rounded-xl bg-canvas" :title="job.message || job.name">
                            <img :src="job.preview" alt="" class="size-full object-cover" :class="job.state !== 'done' && 'opacity-50'">
                            <span class="absolute inset-x-1.5 bottom-1.5 h-1.5 overflow-hidden rounded-full bg-white/80" x-show="job.state === 'uploading' || job.state === 'waiting'">
                                <span class="block h-full rounded-full bg-navy-700 transition-all" :style="`width: ${job.progress}%`"></span>
                            </span>
                            <span x-show="job.state === 'done'" class="absolute inset-0 flex items-center justify-center bg-emerald-600/40 text-white"><x-ui.icon name="check" class="size-7" /></span>
                            <span x-show="job.state === 'error'" class="absolute inset-0 flex items-center justify-center bg-red-600/70 p-1 text-center text-[10px] font-bold leading-tight text-white" x-text="job.message"></span>
                        </li>
                    </template>
                </ul>
                <div class="mt-3 flex flex-wrap items-center gap-3 text-sm" x-show="failed" x-cloak>
                    <span class="font-semibold text-red-700"><span x-text="failed"></span> foto gagal diunggah.</span>
                    <button type="button" @click="retry()" class="font-bold text-navy-700 underline">Coba lagi</button>
                </div>

                {{-- Isi album --}}
                <ol class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 2xl:grid-cols-4" x-show="items.length">
                    <template x-for="(item, i) in items" :key="item.id">
                        <li class="relative">
                            <input type="hidden" name="order[]" :value="item.id" :disabled="item.removed">
                            <input type="hidden" name="remove[]" :value="item.id" :disabled="!item.removed">
                            <div class="relative aspect-[4/3] overflow-hidden rounded-xl bg-canvas" :class="item.removed && 'opacity-35 grayscale'">
                                <img :src="item.thumb" alt="" class="size-full object-cover" loading="lazy">
                                <span x-show="item.type === 'video'" class="absolute left-2 top-2 rounded-full bg-navy-950/80 px-2 py-0.5 text-[11px] font-bold text-white">Video</span>
                                <label class="absolute bottom-2 left-2 flex h-8 cursor-pointer items-center gap-1.5 rounded-full bg-white/95 px-2.5 text-[11px] font-bold text-navy-800 shadow" x-show="!item.removed">
                                    <input type="radio" name="cover_item_id" :value="item.id" class="size-3.5 accent-navy-800" :checked="item.id === {{ (int) $album->cover_item_id }}"> Sampul
                                </label>
                                <div class="absolute right-1.5 top-1.5 flex gap-1">
                                    <button type="button" @click="move(i, -1)" :disabled="i === 0" class="flex size-8 items-center justify-center rounded-full bg-white/95 text-navy-800 shadow disabled:opacity-30" :aria-label="'Geser ke depan, item ' + (i + 1)"><x-ui.icon name="arrow-up" class="size-3.5 -rotate-90" /></button>
                                    <button type="button" @click="move(i, 1)" :disabled="i === items.length - 1" class="flex size-8 items-center justify-center rounded-full bg-white/95 text-navy-800 shadow disabled:opacity-30" :aria-label="'Geser ke belakang, item ' + (i + 1)"><x-ui.icon name="arrow-down" class="size-3.5 -rotate-90" /></button>
                                    <button type="button" @click="item.removed = !item.removed" class="flex size-8 items-center justify-center rounded-full shadow" :class="item.removed ? 'bg-navy-800 text-white' : 'bg-white/95 text-red-700'" :aria-label="item.removed ? 'Batal hapus item ' + (i + 1) : 'Hapus item ' + (i + 1)">
                                        <x-ui.icon name="trash" class="size-3.5" />
                                    </button>
                                </div>
                                <span x-show="item.removed" class="absolute inset-x-0 bottom-0 bg-red-600 py-1 text-center text-[11px] font-bold text-white">Dihapus saat disimpan</span>
                            </div>
                            <input type="text" :name="'captions[' + item.id + ']'" x-model="item.caption" maxlength="200" placeholder="Keterangan (opsional)" class="field mt-2 h-10 text-sm" :disabled="item.removed" :aria-label="'Keterangan item ' + (i + 1)">
                        </li>
                    </template>
                </ol>
                <p x-show="!items.length && !queue.length" class="mt-6 rounded-xl bg-canvas p-4 text-center text-sm text-muted">Album masih kosong.</p>
                @error('items')<p class="mt-3 text-sm text-red-700">{{ $message }}</p>@enderror
            </section>

            {{-- Video YouTube --}}
            <section class="card p-5 sm:p-7" x-data="{ videos: {{ \Illuminate\Support\Js::from($newVideos) }} }">
                <h2 class="text-[17px] font-extrabold tracking-tight text-navy-800">Tambah video YouTube</h2>
                <p class="mt-0.5 text-sm text-muted">Unggah video ke kanal YouTube sekolah, lalu tempel tautannya di sini (dari tombol Bagikan). Video tampil langsung di album tanpa membebani hosting.</p>
                <div class="mt-4 space-y-2">
                    <template x-for="(v, i) in videos" :key="i">
                        <div class="flex gap-2">
                            <input type="url" :name="'new_videos[' + i + ']'" x-model="videos[i]" inputmode="url" placeholder="https://youtu.be/…" class="field h-11 flex-1" :aria-label="'Tautan video ' + (i + 1)">
                            <button type="button" x-show="videos.length > 1" @click="videos.splice(i, 1)" class="flex size-11 shrink-0 items-center justify-center rounded-xl text-muted hover:bg-red-50 hover:text-red-700" aria-label="Hapus baris"><x-ui.icon name="trash" class="size-4" /></button>
                        </div>
                    </template>
                </div>
                <button type="button" @click="videos.push('')" x-show="videos.length < 20" class="mt-3 inline-flex h-10 items-center gap-2 rounded-xl border border-dashed border-[#B8C4D3] px-4 text-sm font-bold text-navy-700 hover:border-navy-700 hover:bg-canvas"><x-ui.icon name="plus" class="size-4" />Tautan lain</button>
                @foreach ($errors->get('new_videos.*') as $messages)<p class="mt-2 text-sm text-red-700">{{ $messages[0] }}</p>@break @endforeach
            </section>
        </div>

        <aside class="space-y-6 xl:sticky xl:top-24 xl:self-start">
            <div class="card space-y-5 p-5 sm:p-6">
                <x-ui.field name="title" label="Judul album" :value="$album->title" maxlength="150" required />
                <x-ui.field name="event_date" label="Tanggal kegiatan (opsional)" type="date" :value="$album->event_date?->toDateString()" />
                <x-admin.textarea name="description" label="Keterangan (opsional)" :value="$album->description" rows="3" max="1000" />
                @if ($canPublish)
                    <x-ui.field name="published_at" label="Jadwal terbit (opsional)" type="datetime-local" :value="$album->published_at?->format('Y-m-d\TH:i')" help="Kosongkan agar terbit saat tombol Terbitkan ditekan." />
                @endif
            </div>
            <div class="card p-5 text-sm sm:p-6">
                <dl class="space-y-2">
                    <div class="flex justify-between gap-4"><dt class="text-muted">Pengunggah</dt><dd class="text-right font-semibold">{{ $album->author?->name ?? '—' }}</dd></div>
                    @if ($album->isLive())<div class="flex justify-between gap-4"><dt class="text-muted">Di website</dt><dd><a href="{{ $album->url() }}" target="_blank" rel="noopener" class="font-semibold text-navy-700 underline">Buka</a></dd></div>@endif
                    <div class="flex justify-between gap-4"><dt class="text-muted">Diubah</dt><dd class="text-right font-semibold">{{ $album->updated_at->diffForHumans() }}</dd></div>
                </dl>
            </div>
        </aside>

        <div class="sticky bottom-[76px] z-20 flex flex-col-reverse gap-2 rounded-2xl border border-line bg-white/95 p-3 shadow-[0_10px_30px_-12px_color-mix(in_srgb,var(--color-navy-800)_25%,transparent)] backdrop-blur sm:flex-row sm:items-center sm:justify-end lg:bottom-4 xl:col-span-2">
            <p x-show="busy" x-cloak class="text-sm font-semibold text-navy-700 sm:mr-auto sm:pl-2">Masih mengunggah foto… tunggu sampai selesai sebelum menyimpan.</p>
            @if ($canPublish)
                @if ($status === PostStatus::Published)
                    <button type="submit" name="action" value="draft" :disabled="busy" class="h-12 rounded-xl px-5 text-[15px] font-bold text-navy-700 hover:bg-canvas disabled:opacity-50" onclick="return confirm('Tarik album ini dari website dan jadikan draf?')">Tarik dari website</button>
                    <button type="submit" name="action" value="save" :disabled="busy" class="btn-navy h-12 rounded-xl px-6 text-[15px] font-bold text-white disabled:opacity-50">Simpan perubahan</button>
                @else
                    <button type="submit" name="action" value="{{ $status === PostStatus::Pending ? 'save' : 'draft' }}" :disabled="busy" class="h-12 rounded-xl border border-[#C9D2DE] bg-white px-5 text-[15px] font-bold text-navy-800 hover:bg-canvas disabled:opacity-50">{{ $status === PostStatus::Pending ? 'Simpan' : 'Simpan draf' }}</button>
                    <button type="submit" name="action" value="publish" :disabled="busy" class="btn-gold h-12 rounded-xl px-6 text-[15px] font-bold text-navy-800 disabled:opacity-50">Terbitkan</button>
                @endif
            @else
                <button type="submit" name="action" value="draft" :disabled="busy" class="h-12 rounded-xl border border-[#C9D2DE] bg-white px-5 text-[15px] font-bold text-navy-800 hover:bg-canvas disabled:opacity-50">{{ $status === PostStatus::Pending ? 'Tarik ke draf' : 'Simpan draf' }}</button>
                <button type="submit" name="action" value="submit" :disabled="busy" class="btn-gold h-12 rounded-xl px-6 text-[15px] font-bold text-navy-800 disabled:opacity-50">{{ $status === PostStatus::Revision ? 'Ajukan ulang' : ($status === PostStatus::Pending ? 'Simpan & tetap ajukan' : 'Ajukan untuk ditinjau') }}</button>
            @endif
        </div>
        @error('action')<p class="text-sm text-red-700 xl:col-span-2">{{ $message }}</p>@enderror
    </form>

    @can('delete', $album)
        <form method="POST" action="{{ route('admin.albums.destroy', $album) }}" class="mt-8 flex justify-center" x-data @submit="if (!confirm({{ \Illuminate\Support\Js::from('Hapus album "'.$album->title.'" beserta semua fotonya? Tindakan ini tidak bisa dibatalkan.') }})) $event.preventDefault()">
            @csrf @method('DELETE')
            <button type="submit" class="inline-flex h-11 items-center gap-2 rounded-xl px-4 text-sm font-bold text-red-700 hover:bg-red-50"><x-ui.icon name="trash" class="size-4" />Hapus album</button>
        </form>
    @endcan
</x-layouts.admin>
