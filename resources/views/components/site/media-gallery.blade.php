{{-- Grid foto/video bergaya masonry dengan tampilan diperbesar (lightbox). $items: array dari AlbumItem::toMedia(). --}}
@props(['items', 'label' => 'Galeri'])
@php $items = collect($items)->values(); @endphp
<div x-data="{ items: {{ \Illuminate\Support\Js::from($items) }}, open: null,
        show(i) { this.open = i; document.body.style.overflow = 'hidden'; this.$nextTick(() => this.$refs.close.focus()) },
        close() { this.open = null; document.body.style.overflow = '' },
        step(d) { this.open = (this.open + d + this.items.length) % this.items.length } }"
     @keydown.escape.window="open !== null && close()" @keydown.arrow-right.window="open !== null && step(1)" @keydown.arrow-left.window="open !== null && step(-1)"
     {{ $attributes }}>
    <ul class="columns-2 gap-3 sm:gap-4 lg:columns-3">
        @foreach ($items as $i => $item)
            <li class="mb-3 break-inside-avoid sm:mb-4" data-reveal style="--d:{{ ($i % 3) * 70 }}ms">
                <button type="button" @click="show({{ $i }})" class="group relative block w-full overflow-hidden rounded-[18px] bg-canvas text-left focus-visible:ring-4 focus-visible:ring-gold-400"
                        @if ($item['ratio']) style="aspect-ratio: {{ $item['ratio'] }}" @endif
                        aria-label="{{ $item['type'] === 'video' ? 'Putar video' : 'Perbesar foto' }} {{ $i + 1 }}{{ $item['caption'] ? ': '.$item['caption'] : '' }}">
                    <img src="{{ $item['thumb'] }}" alt="{{ $item['caption'] ?? '' }}" class="size-full object-cover transition duration-700 ease-out group-hover:scale-[1.03]" loading="lazy">
                    @if ($item['type'] === 'video')
                        <span class="absolute inset-0 flex items-center justify-center bg-navy-950/25 transition group-hover:bg-navy-950/40">
                            <span class="flex size-16 items-center justify-center rounded-full bg-white/95 shadow-xl transition group-hover:scale-110">
                                <svg viewBox="0 0 24 24" class="ml-1 size-7 fill-navy-800" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                            </span>
                        </span>
                    @endif
                </button>
                @if ($item['caption'])<p class="mt-2 text-[13.5px] leading-snug text-muted">{{ $item['caption'] }}</p>@endif
            </li>
        @endforeach
    </ul>

    <div x-show="open !== null" x-cloak x-transition.opacity.duration.300ms class="fixed inset-0 z-[70] flex flex-col bg-navy-950/95 backdrop-blur" role="dialog" aria-modal="true" aria-label="{{ $label }} diperbesar">
        <div class="flex items-center justify-between px-4 py-3 text-sm text-[#C3CEDB] sm:px-6">
            <span x-text="(open + 1) + ' / ' + items.length"></span>
            <button type="button" x-ref="close" @click="close()" class="flex size-11 items-center justify-center rounded-full text-white hover:bg-white/10" aria-label="Tutup"><x-ui.icon name="x" /></button>
        </div>
        <div class="relative flex min-h-0 flex-1 items-center justify-center px-2 sm:px-16" @click.self="close()">
            <template x-if="open !== null && items[open].type === 'photo'">
                <img :src="items[open].src" :alt="items[open].caption || ''" class="max-h-full max-w-full rounded-xl object-contain">
            </template>
            <template x-if="open !== null && items[open].type === 'video'">
                <div class="aspect-video w-full max-w-5xl overflow-hidden rounded-xl bg-black">
                    <iframe :src="items[open].embed" class="size-full" title="Video" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                </div>
            </template>
            <button type="button" x-show="items.length > 1" @click="step(-1)" class="absolute left-2 top-1/2 flex size-12 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-2xl text-white hover:bg-white/20 sm:left-4" aria-label="Sebelumnya">&larr;</button>
            <button type="button" x-show="items.length > 1" @click="step(1)" class="absolute right-2 top-1/2 flex size-12 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-2xl text-white hover:bg-white/20 sm:right-4" aria-label="Berikutnya">&rarr;</button>
        </div>
        <p class="min-h-14 px-6 py-4 text-center text-sm text-[#D6DEE8]" x-text="open !== null ? (items[open].caption || '') : ''"></p>
    </div>
</div>
