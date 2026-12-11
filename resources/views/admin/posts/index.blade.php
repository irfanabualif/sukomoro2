@php
    use App\Enums\PostStatus;
    $tabs = [null => 'Semua', ...collect(PostStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()];
    $count = fn ($key) => $key ? (int) ($counts[$key] ?? 0) : (int) $counts->sum();
@endphp
<x-layouts.admin title="Kegiatan & Berita" :subtitle="$canPublish ? 'Tulis, tinjau, dan terbitkan kabar sekolah' : 'Tulisan Anda terbit setelah ditinjau Editor'">
    <x-slot:actions>
        <a href="{{ route('admin.posts.create') }}" class="btn-gold inline-flex h-11 items-center gap-2 rounded-xl px-4 text-sm font-bold text-navy-800">
            <x-ui.icon name="plus" class="size-4" /><span class="hidden sm:inline">Tulis kabar</span><span class="sm:hidden">Tulis</span>
        </a>
    </x-slot:actions>

    @if ($canPublish && ($counts['pending'] ?? 0) > 0 && $status?->value !== 'pending')
        <a href="{{ route('admin.posts.index', ['status' => 'pending']) }}" class="mb-5 flex items-center gap-3 rounded-2xl border border-gold-400/40 bg-gold-50 p-4 text-sm">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-gold-500 font-extrabold text-navy-800">{{ $counts['pending'] }}</span>
            <span class="flex-1 font-semibold text-navy-800">tulisan menunggu tinjauan Anda.</span>
            <span class="font-bold text-navy-700">Tinjau &rarr;</span>
        </a>
    @endif

    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <nav class="swipe -mx-4 flex gap-2 overflow-x-auto px-4 sm:mx-0 sm:px-0" aria-label="Saring status">
            @foreach ($tabs as $key => $label)
                @php $active = ($status?->value ?? null) === ($key ?: null); @endphp
                <a href="{{ route('admin.posts.index', array_filter(['status' => $key ?: null, 'cari' => $search ?: null])) }}" @class([
                    'inline-flex h-10 shrink-0 items-center gap-2 rounded-full px-4 text-sm font-bold transition',
                    'bg-navy-800 text-white' => $active,
                    'border border-line bg-white text-navy-800 hover:bg-canvas' => ! $active,
                ]) @if ($active) aria-current="page" @endif>
                    {{ $label }} <span class="{{ $active ? 'text-gold-200' : 'text-muted' }}">{{ $count($key ?: null) }}</span>
                </a>
            @endforeach
        </nav>
        <form method="GET" class="lg:w-80" role="search">
            @if ($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif
            <label class="relative block">
                <span class="sr-only">Cari judul</span>
                <x-ui.icon name="search" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-muted" />
                <input type="search" name="cari" value="{{ $search }}" placeholder="Cari judul" class="field pl-12">
            </label>
        </form>
    </div>

    @if ($posts->isEmpty())
        <div class="card px-6 py-14 text-center">
            <p class="font-bold text-navy-800">{{ $search || $status ? 'Tidak ada tulisan yang cocok.' : 'Belum ada tulisan.' }}</p>
            <p class="mx-auto mt-1 max-w-md text-sm text-muted">{{ $search || $status ? 'Ubah filter atau kata kunci.' : 'Ceritakan kegiatan, prestasi, atau pengumuman terbaru sekolah. Cukup judul, beberapa paragraf, dan foto dari HP.' }}</p>
            @unless ($search || $status)
                <a href="{{ route('admin.posts.create') }}" class="btn-navy mt-5 inline-flex h-11 items-center rounded-xl px-5 text-sm font-bold text-white">Tulis kabar pertama</a>
            @endunless
        </div>
    @else
        <ul class="card divide-y divide-line overflow-hidden">
            @foreach ($posts as $post)
                <li @class(['bg-gold-50/40' => $post->status === PostStatus::Pending && $canPublish])>
                    <a href="{{ auth()->user()->can('update', $post) ? route('admin.posts.edit', $post) : route('admin.posts.preview', $post) }}" class="flex items-center gap-3 p-3 hover:bg-canvas/60 sm:gap-4 sm:px-5">
                        <span class="relative aspect-video w-24 shrink-0 overflow-hidden rounded-xl bg-gradient-to-br from-[#EEF2F8] to-[#D9E2EF] sm:w-32">
                            @if ($post->cover_path)<img src="{{ media_url($post->cover_path) }}" alt="" class="size-full object-cover" loading="lazy">@endif
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="line-clamp-2 font-bold leading-snug text-ink">{{ $post->title }}</span>
                            <span class="mt-1 block truncate text-[13px] text-muted">
                                {{ $post->category }} · {{ $post->author?->name ?? 'Penulis dihapus' }} ·
                                @if ($post->isScheduled()) terjadwal {{ $post->published_at->translatedFormat('d M, H.i') }}
                                @elseif ($post->published_at && $post->status === PostStatus::Published) {{ $post->published_at->translatedFormat('d M Y') }}
                                @else diubah {{ $post->updated_at->diffForHumans() }} @endif
                            </span>
                            <span class="mt-1.5 flex flex-wrap gap-1.5 text-[11.5px] font-bold">
                                <span class="rounded-full px-2 py-0.5 {{ $post->status->badge() }}">{{ $post->isScheduled() ? 'Terjadwal' : $post->status->label() }}</span>
                                @if ($post->is_featured)<span class="rounded-full bg-navy-800 px-2 py-0.5 text-gold-200">Sorotan</span>@endif
                            </span>
                        </span>
                        <x-ui.icon name="chevron-right" class="hidden size-5 shrink-0 text-muted sm:block" />
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-5">{{ $posts->links() }}</div>
    @endif
</x-layouts.admin>
