<x-layouts.site title="Galeri" :description="'Album foto dan video kegiatan '.setting('identity.name').'.'">
    <x-site.page-hero eyebrow="Momen sekolah" title="Galeri" lead="Foto dan video dari kegiatan, upacara, lomba, dan keseharian di sekolah." />

    <div class="container-site pb-16 pt-10 lg:pb-24 lg:pt-14">
        @if ($albums->isEmpty())
            <div class="py-20 text-center">
                <p class="display text-[28px]">Belum ada album.</p>
                <p class="mt-2 text-muted">Album foto kegiatan sekolah akan tampil di sini.</p>
            </div>
        @else
            {{-- Halaman pertama: album terbaru tampil besar (bento), sisanya grid --}}
            <div class="grid gap-x-6 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($albums as $album)
                    @php $big = $loop->first && $albums->onFirstPage() && $albums->count() >= 3; @endphp
                    <x-site.album-card :album="$album" :size="$big ? 'lg' : 'md'" :heading="$big ? 'h2' : 'h3'"
                        :class="$big ? 'sm:col-span-2 lg:row-span-2 lg:flex lg:flex-col [&>div:first-child]:lg:flex-1' : ''" style="--d:{{ ($loop->index % 3) * 80 }}ms" />
                @endforeach
            </div>
            <div class="mt-14">{{ $albums->links() }}</div>
        @endif
    </div>
</x-layouts.site>
