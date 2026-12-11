{{-- Postingan Instagram/Facebook yang tampil di website. Geser di HP (atau grid jika $grid), grid di desktop. --}}
@props(['posts', 'grid' => false])
@php
    $ig = \App\Models\SocialConnection::meta()->ig_username;
    $fb = setting('social.facebook');
@endphp
<div {{ $attributes }}>
    <ul @class(['grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-5 lg:grid-cols-4' => $grid, 'swipe -mx-4 flex snap-x gap-4 overflow-x-auto px-4 pb-2 sm:mx-0 sm:grid sm:grid-cols-2 sm:overflow-visible sm:px-0 lg:grid-cols-4' => ! $grid])>
        @foreach ($posts as $post)
            <li class="{{ $grid ? 'min-w-0' : 'w-[78%] shrink-0 snap-start sm:w-auto' }}" data-reveal style="--d:{{ ($loop->index % 4) * 70 }}ms">
                <a href="{{ $post->safePermalink() ?? '#' }}" target="_blank" rel="noopener" class="group block">
                    <span class="portrait relative block aspect-square overflow-hidden rounded-[22px] bg-canvas">
                        @if ($post->cover())
                            <img src="{{ $post->cover() }}" alt="{{ $post->excerpt(100) }}" class="size-full object-cover transition duration-700 ease-out group-hover:scale-[1.04]" loading="lazy">
                        @else
                            <span class="tile-navy absolute inset-0 flex flex-col justify-end rounded-none! p-6">
                                <span class="bg-dots absolute inset-0"></span>
                                <span class="quote-mark relative" aria-hidden="true">&ldquo;</span>
                                <span class="relative mt-2 line-clamp-6 text-[17px] font-semibold leading-snug">{{ $post->excerpt(220) }}</span>
                            </span>
                        @endif
                        <span class="absolute left-3 top-3 rounded-full bg-white/95 px-3 py-1 text-xs font-bold text-navy-800">{{ $post->platformLabel() }}</span>
                        @if ($post->isVideo())
                            <span class="absolute inset-0 flex items-center justify-center"><span class="flex size-14 items-center justify-center rounded-full bg-white/95 shadow-xl transition group-hover:scale-110"><svg viewBox="0 0 24 24" class="ml-1 size-6 fill-navy-800" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></span></span>
                        @endif
                        @if (count($post->images ?? []) > 1)
                            <span class="absolute right-3 top-3 rounded-full bg-navy-950/70 px-2.5 py-1 text-xs font-bold text-white">{{ count($post->images) }} foto</span>
                        @endif
                    </span>
                    @if ($post->cover())
                        <span class="mt-3 line-clamp-2 block text-[15px] leading-snug text-ink">{{ $post->excerpt(160) }}</span>
                    @endif
                    <span class="mt-1.5 block text-[12.5px] font-bold uppercase tracking-[0.12em] text-gold-700">{{ $post->posted_at?->translatedFormat('d M Y') }} <span class="text-[#B4C0CF]">/</span> <span class="text-muted group-hover:text-navy-800">Lihat di {{ $post->platformLabel() }} &nearr;</span></span>
                </a>
            </li>
        @endforeach
    </ul>
    @if ($ig || $fb)
        <p class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm font-bold">
            @if ($ig)<a href="https://www.instagram.com/{{ $ig }}/" target="_blank" rel="noopener me" class="link-arrow">Ikuti {{ '@'.$ig }} di Instagram</a>@endif
            @if ($fb)<a href="{{ $fb }}" target="_blank" rel="noopener me" class="link-arrow">Halaman Facebook sekolah</a>@endif
        </p>
    @endif
</div>
