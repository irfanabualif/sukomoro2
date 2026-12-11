{{-- ============ Galeri ============ --}}
@if ($albums->isNotEmpty())
    <section class="py-16 lg:py-24" aria-labelledby="galeri-h">
        <div class="container-site">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="section-no"><span>{{ $no() }}</span> {{ $section['label'] }}</p>
                    <h2 id="galeri-h" class="display mt-3 text-[32px] leading-tight lg:text-[44px]">{{ $section['title'] }}</h2>
                </div>
                <a href="{{ route('gallery.index') }}" class="link-arrow">Semua album <x-ui.icon name="arrow-right" class="size-4" /></a>
            </div>
            <div class="mt-10 grid gap-x-6 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($albums as $album)
                    <x-site.album-card :album="$album" style="--d:{{ $loop->index * 80 }}ms" />
                @endforeach
            </div>
        </div>
    </section>
@endif
