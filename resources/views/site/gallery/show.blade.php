@php
    $media = $album->items->map->toMedia()->values();
    $photos = $album->items->where('type', 'photo')->count();
    $videos = $album->items->where('type', 'video')->count();
    $date = $album->displayDate();
@endphp
<x-layouts.site :title="$album->title" :description="$album->description ?: 'Album '.$album->title.' — '.setting('identity.name')" :image="$album->coverUrl()" :robots="$previewing ? 'noindex, nofollow' : null">
    @if ($previewing)
        <div class="sticky top-[68px] z-30 bg-gold-500 text-navy-800 lg:top-[84px]">
            <div class="container-site flex min-h-12 flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2 text-sm font-bold">
                <span>Pratinjau · {{ $album->isLive() ? 'sudah terbit' : $album->status->label().', belum tampil untuk umum' }}</span>
                @can('update', $album)<a href="{{ route('admin.albums.edit', $album) }}" class="underline underline-offset-4">Kembali mengelola</a>@endcan
            </div>
        </div>
    @endif

    <header class="container-site pt-8 lg:pt-14">
        <nav aria-label="Remah roti" class="text-sm text-muted">
            <a href="{{ route('home') }}" class="hover:text-navy-800">Beranda</a><span class="mx-2 text-[#B4C0CF]">/</span><a href="{{ route('gallery.index') }}" class="hover:text-navy-800">Galeri</a>
        </nav>
        <div class="mt-8 grid gap-8 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
            <div class="max-w-4xl">
                <p class="flex items-center gap-3 text-[13px] font-bold uppercase tracking-[0.16em] text-gold-700">
                    <span class="grow-line h-px w-10 bg-gold-500"></span>{{ $date ? $date->translatedFormat('d F Y') : 'Album' }}
                </p>
                <h1 class="mt-4 text-[34px] font-extrabold leading-[1.08] tracking-[-0.035em] text-navy-800 sm:text-[44px] lg:text-[56px]" data-split>{{ $album->title }}</h1>
                @if ($album->description)<p class="mt-5 max-w-3xl whitespace-pre-line text-[18px] leading-relaxed text-muted" data-reveal style="--d:200ms">{{ $album->description }}</p>@endif
            </div>
            <dl class="flex gap-8 border-t border-line pt-5 lg:border-0 lg:pt-0" data-reveal>
                @if ($photos)<div><dt class="text-xs font-bold uppercase tracking-[0.14em] text-muted">Foto</dt><dd class="text-[34px] font-extrabold leading-none text-navy-800" data-count="{{ $photos }}">{{ $photos }}</dd></div>@endif
                @if ($videos)<div><dt class="text-xs font-bold uppercase tracking-[0.14em] text-muted">Video</dt><dd class="text-[34px] font-extrabold leading-none text-navy-800" data-count="{{ $videos }}">{{ $videos }}</dd></div>@endif
            </dl>
        </div>
    </header>

    <section class="container-site mt-10 lg:mt-14" aria-label="Isi album">
        @if ($media->isEmpty())
            <p class="rounded-2xl bg-canvas p-8 text-center text-muted">Album ini belum berisi foto.</p>
        @else
            <x-site.media-gallery :items="$media" :label="$album->title" />
        @endif
    </section>

    @if ($others->isNotEmpty())
        <section class="container-site mt-20 pb-16 lg:mt-28 lg:pb-24" aria-labelledby="lainnya">
            <div class="rule flex flex-wrap items-end justify-between gap-4 pt-8">
                <div>
                    <p class="section-no"><span>&rarr;</span> Lihat juga</p>
                    <h2 id="lainnya" class="display mt-3 text-[28px] lg:text-[36px]">Album lainnya</h2>
                </div>
                <a href="{{ route('gallery.index') }}" class="link-arrow">Semua album <x-ui.icon name="arrow-right" class="size-4" /></a>
            </div>
            <div class="mt-10 grid gap-x-6 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($others as $item)<x-site.album-card :album="$item" style="--d:{{ $loop->index * 80 }}ms" />@endforeach
            </div>
        </section>
    @else
        <div class="pb-16 lg:pb-24"></div>
    @endif
</x-layouts.site>
