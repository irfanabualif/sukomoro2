{{-- ============ Kabar terbaru (editorial) ============ --}}
@if ($latest->isNotEmpty())
    @php [$lead, $others] = [$latest->first(), $latest->slice(1)]; @endphp
    <section class="py-16 lg:py-24" aria-labelledby="kabar">
        <div class="container-site">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="section-no"><span>{{ $no() }}</span> {{ $section['label'] }}</p>
                    <h2 id="kabar" class="display mt-3 text-[32px] leading-tight lg:text-[44px]">{{ $section['title'] }}</h2>
                </div>
                <a href="{{ route('news.index') }}" class="link-arrow">Semua kabar <x-ui.icon name="arrow-right" class="size-4" /></a>
            </div>
            <div @class(['mt-10 grid gap-10', 'lg:grid-cols-[minmax(0,1.45fr)_minmax(0,1fr)] lg:gap-12' => $others->isNotEmpty()])>
                <x-site.post-card :post="$lead" size="xl" />
                @if ($others->isNotEmpty())
                    <div class="space-y-6 lg:border-l lg:border-line lg:pl-12">
                        @foreach ($others as $item)
                            <x-site.post-card :post="$item" size="row" :class="$loop->first ? '' : 'rule pt-6'" style="--d:{{ $loop->iteration * 90 }}ms" />
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>
@endif
