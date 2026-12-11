{{-- Kartu kabar bergaya editorial: foto, label kategori & tanggal, judul. $size: md | xl | lg | row --}}
@props(['post', 'size' => 'md', 'heading' => 'h3'])
@php $cover = $post->coverPath(); $date = $post->displayDate(); @endphp
<article {{ $attributes->class(['group relative', 'grid gap-5 sm:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)] sm:items-center lg:gap-10' => $size === 'lg', 'grid grid-cols-[112px_minmax(0,1fr)] gap-4 sm:grid-cols-[160px_minmax(0,1fr)]' => $size === 'row']) }} data-reveal>
    <div @class(['portrait relative overflow-hidden bg-gradient-to-br from-[#EEF2F8] to-[#D9E2EF]', 'aspect-[16/10] rounded-[22px]' => $size === 'md',
        'aspect-[16/10] rounded-[28px]' => $size === 'xl', 'aspect-[16/10] rounded-[28px]' => in_array($size, ['xl', 'lg']), 'aspect-[4/3] rounded-[16px]' => $size === 'row'])>
        @if ($cover)
            <img src="{{ media_url($cover) }}" alt="" class="size-full object-cover transition duration-700 ease-out group-hover:scale-[1.04]" loading="lazy">
        @else
            {{-- Tanpa foto (misalnya pengumuman): blok biru tua bertipografi --}}
            <span class="tile-navy absolute inset-0 flex flex-col justify-end rounded-none! p-5 sm:p-6" aria-hidden="true">
                <span class="bg-dots absolute inset-0"></span>
                <span class="relative block h-px w-10 bg-gold-400"></span>
                <span @class(['relative mt-3 font-extrabold leading-none tracking-[-0.04em] text-gold-200', 'text-[34px] sm:text-[40px]' => in_array($size, ['md', 'xl', 'lg']), 'text-[15px]' => $size === 'row'])>{{ $post->category }}</span>
            </span>
        @endif
    </div>
    <div @class(['mt-4' => in_array($size, ['md', 'xl']), 'min-w-0' => ! in_array($size, ['md', 'xl'])])>
        <p class="flex flex-wrap items-center gap-x-2 text-[12.5px] font-bold uppercase tracking-[0.12em]">
            <span class="text-gold-700">{{ $post->category }}</span>
            @if ($date)<span class="text-[#B4C0CF]" aria-hidden="true">/</span><time datetime="{{ $date->toDateString() }}" class="text-muted">{{ $date->translatedFormat('d M Y') }}</time>@endif
        </p>
        <{{ $heading }} @class([
            'mt-2 font-extrabold tracking-tight text-navy-800',
            'text-[19px] leading-snug' => $size === 'md',
            'text-[24px] leading-[1.2] lg:text-[30px]' => $size === 'xl',
            'text-[28px] leading-[1.15] lg:text-[38px]' => $size === 'lg',
            'line-clamp-3 text-[16px] leading-snug sm:text-[17px]' => $size === 'row',
        ])>
            <a href="{{ $post->url() }}" class="bg-[linear-gradient(var(--color-gold-500),var(--color-gold-500))] bg-[length:0%_2px] bg-left-bottom bg-no-repeat pb-0.5 transition-[background-size] duration-500 group-hover:bg-[length:100%_2px] after:absolute after:inset-0 after:content-['']">{{ $post->title }}</a>
        </{{ $heading }}>
        @if ($size !== 'row')
            <p @class(['mt-2 text-muted', 'line-clamp-2 text-[15px] leading-relaxed' => in_array($size, ['md', 'xl']), 'line-clamp-3 text-[16.5px] leading-relaxed lg:mt-4' => $size === 'lg'])>{{ $post->summary() }}</p>
        @endif
        @if ($size === 'lg')
            <span class="link-arrow mt-6">Baca selengkapnya <x-ui.icon name="arrow-right" class="size-4" /></span>
        @endif
    </div>
</article>
