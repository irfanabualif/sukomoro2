@php
    $cover = $post->coverPath();
    $date = $post->displayDate();
    $gallery = $post->photos->map(fn ($p) => ['src' => media_url($p->path), 'caption' => $p->caption])->values();
    $shareText = rawurlencode($post->title.' — '.$post->url());
@endphp
<x-layouts.site :title="$post->title" :description="$post->summary(200)" :image="$cover ? media_url($cover) : null" type="article" :robots="$previewing ? 'noindex, nofollow' : null">
    @if ($previewing)
        <div class="sticky top-[68px] z-30 bg-gold-500 text-navy-800 lg:top-[84px]">
            <div class="container-site flex min-h-12 flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2 text-sm font-bold">
                <span>Pratinjau · {{ $post->isLive() ? 'sudah terbit' : ($post->isScheduled() ? 'terjadwal '.$post->published_at->translatedFormat('d M Y, H.i') : $post->status->label().', belum tampil untuk umum') }}</span>
                @can('update', $post)<a href="{{ route('admin.posts.edit', $post) }}" class="underline underline-offset-4">Kembali mengedit</a>@endcan
            </div>
        </div>
    @endif

    <article>
        {{-- Kepala artikel --}}
        <header class="container-site pt-8 lg:pt-14">
            <nav aria-label="Remah roti" class="text-sm text-muted">
                <a href="{{ route('home') }}" class="hover:text-navy-800">Beranda</a>
                <span class="mx-2 text-[#B4C0CF]">/</span>
                <a href="{{ route('news.index') }}" class="hover:text-navy-800">Kegiatan</a>
            </nav>
            <div class="mt-8 max-w-4xl">
                <p class="flex flex-wrap items-center gap-3 text-[13px] font-bold uppercase tracking-[0.16em] text-gold-700">
                    <span class="grow-line h-px w-10 bg-gold-500"></span>
                    <a href="{{ route('news.index', ['kategori' => $post->category]) }}" class="hover:text-navy-800">{{ $post->category }}</a>
                </p>
                <h1 class="mt-4 text-[34px] font-extrabold leading-[1.08] tracking-[-0.035em] text-navy-800 sm:text-[44px] lg:text-[56px]" data-split>{{ $post->title }}</h1>
                @if (filled($post->excerpt))
                    <p class="mt-5 max-w-3xl text-[18px] leading-relaxed text-muted lg:text-[20px]" data-reveal style="--d:200ms">{{ $post->excerpt }}</p>
                @endif
            </div>
        </header>

        @if ($cover)
            <figure class="container-site mt-10 lg:mt-14" data-reveal>
                <div class="portrait aspect-[16/9] overflow-hidden rounded-[28px] bg-canvas">
                    <img src="{{ media_url($cover) }}" alt="" class="size-full object-cover" fetchpriority="high">
                </div>
            </figure>
        @endif

        {{-- Badan artikel: keterangan di kiri, tulisan di kanan --}}
        <div class="container-site mt-10 grid gap-10 lg:mt-16 lg:grid-cols-[260px_minmax(0,1fr)] lg:gap-16">
            <aside class="lg:sticky lg:top-32 lg:self-start">
                <dl class="grid grid-cols-2 gap-x-6 gap-y-5 border-y border-line py-5 text-sm lg:grid-cols-1 lg:border-b-0">
                    @if ($date)
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-[0.14em] text-muted">{{ $post->event_date ? 'Tanggal kegiatan' : 'Terbit' }}</dt>
                            <dd class="mt-1 font-bold text-navy-800"><time datetime="{{ $date->toDateString() }}">{{ $date->translatedFormat('l, d F Y') }}</time></dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-[0.14em] text-muted">Ditulis oleh</dt>
                        <dd class="mt-1 font-bold text-navy-800">{{ $post->author?->name ?? setting('identity.name') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-[0.14em] text-muted">Lama baca</dt>
                        <dd class="mt-1 font-bold text-navy-800">{{ $post->readingMinutes() }} menit</dd>
                    </div>
                    @if ($gallery->isNotEmpty())
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-[0.14em] text-muted">Galeri</dt>
                            <dd class="mt-1"><a href="#galeri" class="font-bold text-navy-800 underline decoration-gold-500 decoration-2 underline-offset-4">{{ $gallery->count() }} foto</a></dd>
                        </div>
                    @endif
                </dl>
                <div class="mt-6 hidden lg:block" x-data="{ copied: false }">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-muted">Bagikan</p>
                    <ul class="mt-3 space-y-2 text-sm font-bold">
                        <li><a href="https://wa.me/?text={{ $shareText }}" target="_blank" rel="noopener" class="text-navy-800 hover:text-gold-700">WhatsApp <span class="text-gold-500" aria-hidden="true">&nearr;</span></a></li>
                        <li><a href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($post->url()) }}" target="_blank" rel="noopener" class="text-navy-800 hover:text-gold-700">Facebook <span class="text-gold-500" aria-hidden="true">&nearr;</span></a></li>
                        <li><button type="button" class="text-navy-800 hover:text-gold-700" @click="navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($post->url()) }}).then(() => { copied = true; setTimeout(() => copied = false, 2000) })" x-text="copied ? 'Tautan tersalin' : 'Salin tautan'">Salin tautan</button></li>
                    </ul>
                </div>
            </aside>

            <div class="min-w-0">
                <div class="prose-site prose-lead max-w-[68ch]">{!! $post->bodyHtml() !!}</div>

                {{-- Bagikan (HP) --}}
                <div class="mt-10 flex flex-wrap items-center gap-3 border-t border-line pt-6 lg:hidden">
                    <span class="text-xs font-bold uppercase tracking-[0.14em] text-muted">Bagikan</span>
                    <a href="https://wa.me/?text={{ $shareText }}" target="_blank" rel="noopener" class="inline-flex h-11 items-center rounded-full bg-navy-800 px-5 text-sm font-bold text-white">WhatsApp</a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($post->url()) }}" target="_blank" rel="noopener" class="inline-flex h-11 items-center rounded-full border border-line px-5 text-sm font-bold text-navy-800">Facebook</a>
                </div>
            </div>
        </div>

        {{-- Galeri dengan tampilan diperbesar --}}
        @if ($gallery->isNotEmpty())
            <section id="galeri" class="container-site mt-16 scroll-mt-28 lg:mt-24" aria-labelledby="galeri-h"
                     x-data="{ photos: {{ \Illuminate\Support\Js::from($gallery) }}, open: null,
                        show(i) { this.open = i; document.body.style.overflow = 'hidden'; this.$nextTick(() => this.$refs.close.focus()) },
                        close() { this.open = null; document.body.style.overflow = '' },
                        step(d) { this.open = (this.open + d + this.photos.length) % this.photos.length } }"
                     @keydown.escape.window="open !== null && close()" @keydown.arrow-right.window="open !== null && step(1)" @keydown.arrow-left.window="open !== null && step(-1)">
                <div class="rule pt-8">
                    <p class="section-no"><span>{{ str_pad($gallery->count(), 2, '0', STR_PAD_LEFT) }}</span> Foto kegiatan</p>
                    <h2 id="galeri-h" class="display mt-3 text-[28px] lg:text-[36px]">Galeri</h2>
                </div>
                <ul class="mt-8 columns-2 gap-3 sm:gap-4 lg:columns-3">
                    @foreach ($gallery as $i => $photo)
                        <li class="mb-3 break-inside-avoid sm:mb-4" data-reveal style="--d:{{ ($i % 3) * 70 }}ms">
                            <button type="button" @click="show({{ $i }})" class="group block w-full overflow-hidden rounded-[18px] bg-canvas text-left focus-visible:ring-4 focus-visible:ring-gold-400" aria-label="Perbesar foto {{ $i + 1 }}{{ $photo['caption'] ? ': '.$photo['caption'] : '' }}">
                                <img src="{{ $photo['src'] }}" alt="{{ $photo['caption'] ?? '' }}" class="w-full transition duration-700 ease-out group-hover:scale-[1.03]" loading="lazy">
                            </button>
                            @if ($photo['caption'])<p class="mt-2 text-[13.5px] leading-snug text-muted">{{ $photo['caption'] }}</p>@endif
                        </li>
                    @endforeach
                </ul>

                <div x-show="open !== null" x-cloak x-transition.opacity.duration.300ms class="fixed inset-0 z-[70] flex flex-col bg-navy-950/95 backdrop-blur" role="dialog" aria-modal="true" aria-label="Foto diperbesar">
                    <div class="flex items-center justify-between px-4 py-3 text-sm text-[#C3CEDB] sm:px-6">
                        <span x-text="(open + 1) + ' / ' + photos.length"></span>
                        <button type="button" x-ref="close" @click="close()" class="flex size-11 items-center justify-center rounded-full text-white hover:bg-white/10" aria-label="Tutup"><x-ui.icon name="x" /></button>
                    </div>
                    <div class="relative flex min-h-0 flex-1 items-center justify-center px-2 sm:px-16" @click.self="close()">
                        <template x-if="open !== null">
                            <img :src="photos[open].src" :alt="photos[open].caption || ''" class="max-h-full max-w-full rounded-xl object-contain">
                        </template>
                        <button type="button" x-show="photos.length > 1" @click="step(-1)" class="absolute left-2 top-1/2 flex size-12 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-2xl text-white hover:bg-white/20 sm:left-4" aria-label="Foto sebelumnya">&larr;</button>
                        <button type="button" x-show="photos.length > 1" @click="step(1)" class="absolute right-2 top-1/2 flex size-12 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-2xl text-white hover:bg-white/20 sm:right-4" aria-label="Foto berikutnya">&rarr;</button>
                    </div>
                    <p class="min-h-14 px-6 py-4 text-center text-sm text-[#D6DEE8]" x-text="open !== null ? (photos[open].caption || '') : ''"></p>
                </div>
            </section>
        @endif
    </article>

    @if ($related->isNotEmpty())
        <section class="container-site mt-20 pb-16 lg:mt-28 lg:pb-24" aria-labelledby="lainnya">
            <div class="rule flex flex-wrap items-end justify-between gap-4 pt-8">
                <div>
                    <p class="section-no"><span>&rarr;</span> Baca juga</p>
                    <h2 id="lainnya" class="display mt-3 text-[28px] lg:text-[36px]">Kabar lainnya</h2>
                </div>
                <a href="{{ route('news.index') }}" class="link-arrow">Semua kabar <x-ui.icon name="arrow-right" class="size-4" /></a>
            </div>
            <div class="mt-10 grid gap-x-6 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($related as $item)
                    <x-site.post-card :post="$item" style="--d:{{ $loop->index * 80 }}ms" />
                @endforeach
            </div>
        </section>
    @else
        <div class="pb-16 lg:pb-24"></div>
    @endif
</x-layouts.site>
