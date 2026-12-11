@php
    use App\Enums\PostStatus;
    $tabs = [null => 'Semua', ...collect(PostStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()];
    $count = fn ($key) => $key ? (int) ($counts[$key] ?? 0) : (int) $counts->sum();
@endphp
<x-layouts.admin title="Galeri" :subtitle="$canPublish ? 'Album foto dan video kegiatan sekolah' : 'Album Anda tampil setelah ditinjau Editor'">
    <x-slot:actions>
        <a href="{{ route('admin.albums.create') }}" class="btn-gold inline-flex h-11 items-center gap-2 rounded-xl px-4 text-sm font-bold text-navy-800">
            <x-ui.icon name="plus" class="size-4" /><span class="hidden sm:inline">Album baru</span><span class="sm:hidden">Baru</span>
        </a>
    </x-slot:actions>

    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <nav class="swipe -mx-4 flex gap-2 overflow-x-auto px-4 sm:mx-0 sm:px-0" aria-label="Saring status">
            @foreach ($tabs as $key => $label)
                @php $active = ($status?->value ?? null) === ($key ?: null); @endphp
                <a href="{{ route('admin.albums.index', array_filter(['status' => $key ?: null, 'cari' => $search ?: null])) }}" @class([
                    'inline-flex h-10 shrink-0 items-center gap-2 rounded-full px-4 text-sm font-bold transition',
                    'bg-navy-800 text-white' => $active,
                    'border border-line bg-white text-navy-800 hover:bg-canvas' => ! $active,
                ]) @if ($active) aria-current="page" @endif>{{ $label }} <span class="{{ $active ? 'text-gold-200' : 'text-muted' }}">{{ $count($key ?: null) }}</span></a>
            @endforeach
        </nav>
        <form method="GET" class="lg:w-80" role="search">
            @if ($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif
            <label class="relative block">
                <span class="sr-only">Cari album</span>
                <x-ui.icon name="search" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-muted" />
                <input type="search" name="cari" value="{{ $search }}" placeholder="Cari album" class="field pl-12">
            </label>
        </form>
    </div>

    @if ($albums->isEmpty())
        <div class="card px-6 py-14 text-center">
            <p class="font-bold text-navy-800">{{ $search || $status ? 'Tidak ada album yang cocok.' : 'Belum ada album.' }}</p>
            <p class="mx-auto mt-1 max-w-md text-sm text-muted">{{ $search || $status ? 'Ubah filter atau kata kunci.' : 'Kumpulkan foto satu kegiatan dalam satu album, misalnya "Upacara HUT RI 2026".' }}</p>
            @unless ($search || $status)
                <a href="{{ route('admin.albums.create') }}" class="btn-navy mt-5 inline-flex h-11 items-center rounded-xl px-5 text-sm font-bold text-white">Buat album pertama</a>
            @endunless
        </div>
    @else
        <ul class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($albums as $album)
                <li>
                    <a href="{{ auth()->user()->can('update', $album) ? route('admin.albums.edit', $album) : route('admin.albums.preview', $album) }}" @class(['card group block overflow-hidden', 'ring-2 ring-gold-400' => $album->status === PostStatus::Pending && $canPublish])>
                        <span class="relative block aspect-[4/3] bg-gradient-to-br from-[#EEF2F8] to-[#D9E2EF]">
                            @if ($cover = $album->coverUrl())<img src="{{ $cover }}" alt="" class="size-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">@endif
                            <span class="absolute left-2 top-2 rounded-full px-2 py-0.5 text-[11px] font-bold {{ $album->status->badge() }}">{{ $album->isScheduled() ? 'Terjadwal' : $album->status->label() }}</span>
                        </span>
                        <span class="block p-3 sm:p-4">
                            <span class="line-clamp-2 text-[15px] font-bold leading-snug text-ink">{{ $album->title }}</span>
                            <span class="mt-1 block truncate text-xs text-muted">{{ $album->photos_count }} foto{{ $album->videos_count ? ' · '.$album->videos_count.' video' : '' }} · {{ $album->author?->name ?? '—' }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-5">{{ $albums->links() }}</div>
    @endif
</x-layouts.admin>
