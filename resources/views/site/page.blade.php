@php
    use App\Support\PageBlocks;
    // Blok kosong (judul dan isi belum diisi) tidak ditampilkan.
    $blocks = collect($page->blocks ?? [])->reject(fn ($b) => match ($b['type']) {
        'text' => blank($b['data']['heading'] ?? null) && blank($b['data']['body'] ?? null),
        'image' => blank($b['data']['path'] ?? null),
        'image_text' => blank($b['data']['path'] ?? null) && blank($b['data']['body'] ?? null),
        'steps', 'faq', 'files' => empty($b['data']['items']),
        'cta' => blank($b['data']['heading'] ?? null),
        'video' => blank($b['data']['video_id'] ?? null),
        'album' => blank($b['data']['album_id'] ?? null),
        default => true,
    })->values()->all();
    $albumIds = collect($blocks)->where('type', 'album')->pluck('data.album_id')->filter();
    $albums = $albumIds->isNotEmpty()
        ? \App\Models\Album::public()->whereIn('id', $albumIds)->with(['coverItem', 'items'])
            ->withCount(['items as photos_count' => fn ($q) => $q->where('type', 'photo'), 'items as videos_count' => fn ($q) => $q->where('type', 'video')])->get()->keyBy('id')
        : collect();
    $firstImage = collect($blocks)->first(fn ($b) => filled($b['data']['path'] ?? null) && in_array($b['type'], ['image', 'image_text'], true));
@endphp
<x-layouts.site :title="$page->title" :description="$page->summary" :image="$firstImage ? media_url($firstImage['data']['path']) : null" :robots="$previewing ? 'noindex, nofollow' : null">
    @if ($previewing)
        <div class="sticky top-[68px] z-30 bg-gold-500 text-navy-800 lg:top-[84px]">
            <div class="container-site flex min-h-12 flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2 text-sm font-bold">
                <span>Pratinjau · {{ $page->isPublished() ? 'sudah tampil di '.$page->url() : 'draf, belum tampil untuk umum' }}</span>
                <a href="{{ route('admin.pages.edit', $page) }}" class="underline underline-offset-4">Kembali mengedit</a>
            </div>
        </div>
    @endif

    <x-site.page-hero :eyebrow="$page->label ?: setting('identity.short_name', 'Informasi')" :title="$page->title" :lead="$page->summary" />

    <div class="container-site space-y-14 pb-16 pt-12 lg:space-y-20 lg:pb-24 lg:pt-16">
        @forelse ($blocks as $block)
            @php $d = $block['data']; @endphp
            @switch($block['type'])
                @case('text')
                    <section class="grid gap-6 lg:grid-cols-[260px_minmax(0,1fr)] lg:gap-16" data-reveal>
                        <div>@if ($d['heading'])<h2 class="display text-[26px] leading-tight lg:sticky lg:top-32 lg:text-[30px]">{{ $d['heading'] }}</h2>@endif</div>
                        <div class="prose-site max-w-[68ch]">{!! PageBlocks::markdown($d['body']) !!}</div>
                    </section>
                    @break

                @case('image')
                    <figure @class(['mx-auto', 'max-w-4xl' => ! $d['wide']]) data-reveal>
                        <div class="portrait overflow-hidden rounded-[28px] bg-canvas"><img src="{{ media_url($d['path']) }}" alt="{{ $d['caption'] }}" class="w-full" loading="lazy"></div>
                        @if ($d['caption'])<figcaption class="mt-3 text-center text-sm text-muted">{{ $d['caption'] }}</figcaption>@endif
                    </figure>
                    @break

                @case('image_text')
                    <section class="grid items-center gap-8 lg:grid-cols-2 lg:gap-16" data-reveal>
                        <div @class(['portrait overflow-hidden rounded-[28px] bg-canvas', 'lg:order-2' => $d['side'] === 'right'])>
                            @if ($d['path'])<img src="{{ media_url($d['path']) }}" alt="" class="aspect-[4/3] w-full object-cover" loading="lazy">@endif
                        </div>
                        <div>
                            @if ($d['heading'])<h2 class="display text-[26px] leading-tight lg:text-[34px]">{{ $d['heading'] }}</h2>@endif
                            <div class="prose-site mt-4">{!! PageBlocks::markdown($d['body']) !!}</div>
                        </div>
                    </section>
                    @break

                @case('steps')
                    <section class="grid gap-6 lg:grid-cols-[260px_minmax(0,1fr)] lg:gap-16">
                        <div>@if ($d['heading'])<h2 class="display text-[26px] leading-tight lg:text-[30px]" data-reveal>{{ $d['heading'] }}</h2>@endif</div>
                        <ol class="relative ml-3 border-l-2 border-gold-500/40">
                            @foreach ($d['items'] as $item)
                                <li class="relative pb-9 pl-8 last:pb-0" data-reveal style="--d:{{ $loop->index * 70 }}ms">
                                    <span class="absolute -left-[9px] top-1.5 size-4 rounded-full border-[3px] border-white bg-gold-500 shadow-[0_0_0_2px_var(--color-gold-500)]" aria-hidden="true"></span>
                                    @if ($item['date'])<p class="text-[12.5px] font-bold uppercase tracking-[0.12em] text-gold-700">{{ $item['date'] }}</p>@endif
                                    <h3 class="mt-1 text-[19px] font-extrabold tracking-tight text-navy-800">{{ $item['title'] }}</h3>
                                    @if ($item['body'])<div class="prose-site mt-2 text-[16px]">{!! PageBlocks::markdown($item['body']) !!}</div>@endif
                                </li>
                            @endforeach
                        </ol>
                    </section>
                    @break

                @case('faq')
                    <section class="grid gap-6 lg:grid-cols-[260px_minmax(0,1fr)] lg:gap-16">
                        <div>@if ($d['heading'])<h2 class="display text-[26px] leading-tight lg:text-[30px]" data-reveal>{{ $d['heading'] }}</h2>@endif</div>
                        <div class="border-t border-line">
                            @foreach ($d['items'] as $item)
                                <details class="group border-b border-line" data-reveal style="--d:{{ $loop->index * 50 }}ms">
                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-6 py-5 text-[17px] font-bold text-navy-800 [&::-webkit-details-marker]:hidden">
                                        {{ $item['q'] }}
                                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full border border-line text-gold-700 transition group-open:rotate-45" aria-hidden="true"><x-ui.icon name="plus" class="size-4" /></span>
                                    </summary>
                                    <div class="prose-site pb-6 pr-12 text-[16px]">{!! PageBlocks::markdown($item['a']) !!}</div>
                                </details>
                            @endforeach
                        </div>
                    </section>
                    @break

                @case('files')
                    <section class="grid gap-6 lg:grid-cols-[260px_minmax(0,1fr)] lg:gap-16">
                        <div>@if ($d['heading'])<h2 class="display text-[26px] leading-tight lg:text-[30px]" data-reveal>{{ $d['heading'] }}</h2>@endif</div>
                        <ul class="border-t border-line">
                            @foreach ($d['items'] as $item)
                                <li class="border-b border-line" data-reveal style="--d:{{ $loop->index * 50 }}ms">
                                    <a href="{{ media_url($item['path']) }}" download class="group flex items-center gap-4 py-4">
                                        <span class="flex h-12 w-11 shrink-0 items-center justify-center rounded-lg bg-navy-800 text-[10.5px] font-extrabold uppercase tracking-wide text-gold-200">{{ $item['ext'] ?: 'file' }}</span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block font-bold text-navy-800 group-hover:underline group-hover:decoration-gold-500 group-hover:decoration-2 group-hover:underline-offset-4">{{ $item['label'] }}</span>
                                            @if ($item['size'])<span class="text-sm text-muted">{{ \Illuminate\Support\Number::fileSize($item['size'], precision: 1) }}</span>@endif
                                        </span>
                                        <x-ui.icon name="upload" class="size-5 rotate-180 text-gold-700" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                    @break

                @case('cta')
                    <section class="tile-navy p-8! sm:p-12!" data-reveal>
                        <div class="bg-dots pointer-events-none absolute inset-0"></div>
                        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                            <div class="max-w-2xl">
                                <h2 class="text-[28px] font-extrabold leading-tight tracking-tight lg:text-[36px]">{{ $d['heading'] }}</h2>
                                @if ($d['body'])<p class="mt-3 text-[16.5px] leading-relaxed text-[#D6DEE8]">{{ $d['body'] }}</p>@endif
                            </div>
                            @if ($d['button_label'] && $d['button_url'])
                                <a href="{{ $d['button_url'] }}" @if (str_starts_with($d['button_url'], 'https://')) target="_blank" rel="noopener" @endif class="btn-gold inline-flex h-13 shrink-0 items-center gap-2 self-start rounded-full px-7 text-[15px] font-bold text-navy-800 lg:self-auto">{{ $d['button_label'] }} <x-ui.icon name="arrow-right" class="size-4" /></a>
                            @endif
                        </div>
                    </section>
                    @break

                @case('video')
                    <figure class="mx-auto max-w-4xl" data-reveal x-data="{ play: false }">
                        <div class="relative aspect-video overflow-hidden rounded-[28px] bg-navy-950">
                            <template x-if="play"><iframe src="https://www.youtube-nocookie.com/embed/{{ $d['video_id'] }}?autoplay=1&rel=0" class="size-full" title="{{ $d['caption'] ?: 'Video' }}" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe></template>
                            <button type="button" x-show="!play" @click="play = true" class="group absolute inset-0" aria-label="Putar video {{ $d['caption'] }}">
                                <img src="https://i.ytimg.com/vi/{{ $d['video_id'] }}/hqdefault.jpg" alt="" class="size-full object-cover opacity-90" loading="lazy">
                                <span class="absolute inset-0 flex items-center justify-center"><span class="flex size-20 items-center justify-center rounded-full bg-white/95 shadow-2xl transition group-hover:scale-110"><svg viewBox="0 0 24 24" class="ml-1 size-8 fill-navy-800" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></span></span>
                            </button>
                        </div>
                        @if ($d['caption'])<figcaption class="mt-3 text-center text-sm text-muted">{{ $d['caption'] }}</figcaption>@endif
                    </figure>
                    @break

                @case('album')
                    @if ($album = $albums->get($d['album_id']))
                        <div class="mx-auto max-w-xl"><x-site.album-card :album="$album" size="lg" /></div>
                    @endif
                    @break
            @endswitch
        @empty
            <p class="text-muted">Halaman ini belum berisi.</p>
        @endforelse
    </div>
</x-layouts.site>
