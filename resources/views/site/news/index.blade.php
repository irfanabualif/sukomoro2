<x-layouts.site title="Kegiatan & Berita" :description="'Kabar kegiatan, prestasi, dan pengumuman terbaru '.setting('identity.name').'.'">
    <x-site.page-hero eyebrow="Kabar sekolah" title="Kegiatan & Berita" lead="Cerita kegiatan, prestasi murid, dan pengumuman resmi sekolah." />

    <div class="container-site pb-16 lg:pb-24">
        @include('site.news._switch')
        @if ($categories->count() > 1)
            <nav class="swipe -mx-4 flex gap-2 overflow-x-auto border-b border-line px-4 py-5 sm:mx-0 sm:px-0" aria-label="Kategori">
                @foreach ([null, ...$categories] as $cat)
                    <a href="{{ route('news.index', array_filter(['kategori' => $cat])) }}" @class([
                        'inline-flex h-10 shrink-0 items-center rounded-full px-4 text-sm font-bold transition',
                        'bg-navy-800 text-white' => $category === $cat,
                        'border border-line text-navy-800 hover:border-navy-800' => $category !== $cat,
                    ]) @if ($category === $cat) aria-current="page" @endif>{{ $cat ?? 'Semua' }}</a>
                @endforeach
            </nav>
        @endif

        @if (! $featured && $posts->isEmpty())
            <div class="py-20 text-center">
                <p class="display text-[28px]">Belum ada kabar.</p>
                <p class="mt-2 text-muted">Kabar kegiatan sekolah akan tampil di sini.</p>
            </div>
        @else
            @if ($featured)
                <section class="py-10 lg:py-14" aria-label="Sorotan">
                    <x-site.post-card :post="$featured" size="lg" heading="h2" />
                </section>
            @endif

            @if ($posts->isNotEmpty())
                <section @class(['rule pt-10 lg:pt-14' => $featured, 'pt-10' => ! $featured]) aria-label="Daftar kabar">
                    <div class="grid gap-x-6 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($posts as $post)
                            <x-site.post-card :post="$post" style="--d:{{ ($loop->index % 3) * 80 }}ms" />
                        @endforeach
                    </div>
                    <div class="mt-14">{{ $posts->onEachSide(1)->links() }}</div>
                </section>
            @endif
        @endif

        @if ($social->isNotEmpty())
            <section class="rule mt-16 pt-10 lg:mt-24 lg:pt-14" aria-labelledby="sosmed-h">
                <p class="section-no"><span>&rarr;</span> Dari media sosial</p>
                <h2 id="sosmed-h" class="display mt-3 text-[28px] lg:text-[36px]">Kabar harian dari Instagram dan Facebook.</h2>
                <x-site.social-strip :posts="$social" class="mt-8" />
                <a href="{{ route('news.social') }}" class="btn-navy mt-8 inline-flex h-12 items-center gap-2 rounded-full px-6 text-[15px] font-bold text-white">Semua postingan media sosial <x-ui.icon name="arrow-right" class="size-4" /></a>
            </section>
        @endif
    </div>
</x-layouts.site>
