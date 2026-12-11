{{-- Kartu album: sampul dengan efek tumpukan foto saat disorot. $size: md | lg --}}
@props(['album', 'size' => 'md', 'heading' => 'h3'])
@php
    $cover = $album->coverUrl();
    $date = $album->displayDate();
    $count = collect([$album->photos_count ? $album->photos_count.' foto' : null, $album->videos_count ? $album->videos_count.' video' : null])->filter()->implode(' · ');
@endphp
<article {{ $attributes->class(['album-card group relative']) }} data-reveal>
    <div class="relative">
        <span class="album-layer album-layer-1" aria-hidden="true"></span>
        <span class="album-layer album-layer-2" aria-hidden="true"></span>
        <div @class(['portrait relative overflow-hidden rounded-[22px] bg-gradient-to-br from-[#EEF2F8] to-[#D9E2EF]', 'aspect-[4/3]' => $size === 'md', 'aspect-[4/3] lg:aspect-auto lg:h-full lg:min-h-[420px]' => $size === 'lg'])>
            @if ($cover)<img src="{{ $cover }}" alt="" class="absolute inset-0 size-full object-cover transition duration-700 ease-out group-hover:scale-[1.04]" loading="lazy">@endif
            <span class="absolute inset-x-0 bottom-0 h-1/2 bg-gradient-to-t from-navy-950/55 to-transparent"></span>
            @if ($count)<span class="absolute bottom-3 left-3 rounded-full bg-white/95 px-3 py-1 text-xs font-bold text-navy-800 backdrop-blur">{{ $count }}</span>@endif
        </div>
    </div>
    <div class="mt-4">
        @if ($date)<p class="text-[12.5px] font-bold uppercase tracking-[0.12em] text-gold-700"><time datetime="{{ $date->toDateString() }}">{{ $date->translatedFormat('d F Y') }}</time></p>@endif
        <{{ $heading }} @class(['mt-1.5 font-extrabold tracking-tight text-navy-800', 'text-[18px] leading-snug' => $size === 'md', 'text-[24px] leading-tight lg:text-[30px]' => $size === 'lg'])>
            <a href="{{ $album->url() }}" class="after:absolute after:inset-0 after:content-['']">{{ $album->title }}</a>
        </{{ $heading }}>
    </div>
</article>
