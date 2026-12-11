<x-layouts.site title="Media Sosial" :description="'Postingan terbaru Instagram dan Facebook '.setting('identity.name').'.'">
    <x-site.page-hero eyebrow="Kabar sekolah" title="Kegiatan & Berita" lead="Cerita kegiatan, prestasi murid, dan pengumuman resmi sekolah." />

    <div class="container-site pb-16 lg:pb-24">
        @include('site.news._switch')

        <div class="flex flex-col gap-4 pt-10 sm:flex-row sm:items-end sm:justify-between lg:pt-14">
            <div>
                <p class="section-no"><span>&rarr;</span> Dari media sosial</p>
                <h2 class="display mt-3 text-[28px] lg:text-[36px]">Kabar harian dari Instagram dan Facebook.</h2>
            </div>
            @if ($platforms->count() > 1)
                <nav class="flex gap-2" aria-label="Saring platform">
                    @foreach ([null => 'Semua', 'instagram' => 'Instagram', 'facebook' => 'Facebook'] as $key => $label)
                        <a href="{{ route('news.social', array_filter(['dari' => $key ?: null])) }}" @class([
                            'inline-flex h-10 shrink-0 items-center rounded-full px-4 text-sm font-bold transition',
                            'bg-navy-800 text-white' => $platform === ($key ?: null),
                            'border border-line text-navy-800 hover:border-navy-800' => $platform !== ($key ?: null),
                        ])>{{ $label }}</a>
                    @endforeach
                </nav>
            @endif
        </div>

        @if ($posts->isEmpty())
            <div class="py-20 text-center">
                <p class="display text-[28px]">Belum ada postingan.</p>
                <p class="mt-2 text-muted">Postingan Instagram dan Facebook sekolah akan tampil di sini.</p>
            </div>
        @else
            <x-site.social-strip :posts="$posts" grid class="mt-8" />
            <div class="mt-14">{{ $posts->onEachSide(1)->links() }}</div>
        @endif
    </div>
</x-layouts.site>
