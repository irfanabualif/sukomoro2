@php
    use App\Models\SocialPost;
    $auto = SocialPost::autoPublish();
    $tabs = array_filter([
        SocialPost::APPROVED => 'Tampil di website',
        SocialPost::PENDING => ! $auto || ($counts[SocialPost::PENDING] ?? 0) > 0 ? 'Antrean' : null,
        SocialPost::HIDDEN => 'Disembunyikan',
    ]);
    $isAdmin = auth()->user()->can('manage-users');
@endphp
<x-layouts.admin title="Media Sosial" subtitle="Bagian dari Kegiatan & Berita · postingan Instagram & Facebook sekolah">
    <x-slot:actions>
        @if ($connection->isConnected())
            <form method="POST" action="{{ route('admin.social.sync') }}" x-data="{ busy: false }" @submit="busy = true">
                @csrf
                <button type="submit" class="btn-gold inline-flex h-11 items-center gap-2 rounded-xl px-4 text-sm font-bold text-navy-800 disabled:opacity-60" :disabled="busy">
                    <x-ui.icon name="upload" class="size-4 rotate-180" /><span x-text="busy ? 'Mengambil…' : 'Ambil sekarang'">Ambil sekarang</span>
                </button>
            </form>
        @endif
        @if ($isAdmin)
            <a href="{{ route('admin.social.setup') }}" class="inline-flex h-11 items-center rounded-xl border border-[#C9D2DE] bg-white px-4 text-sm font-bold text-navy-800 hover:bg-canvas">Sambungan</a>
        @endif
    </x-slot:actions>

    {{-- Status sambungan --}}
    @if (! $connection->isConnected())
        <section class="card mb-6 p-6 sm:p-8">
            <h2 class="text-lg font-extrabold text-navy-800">Instagram & Facebook belum disambungkan</h2>
            <p class="mt-1 max-w-2xl text-sm leading-relaxed text-muted">Setelah tersambung, postingan baru dari Halaman Facebook dan Instagram sekolah diambil otomatis setiap 30 menit dan langsung tampil di bagian Kegiatan › Media sosial di website. Postingan yang tidak cocok bisa disembunyikan kapan saja.</p>
            @if ($isAdmin)
                <a href="{{ route('admin.social.setup') }}" class="btn-navy mt-5 inline-flex h-11 items-center rounded-xl px-5 text-sm font-bold text-white">Siapkan sambungan</a>
            @else
                <p class="mt-4 text-sm font-semibold text-navy-700">Minta Super Admin untuk menyambungkan akun sekolah.</p>
            @endif
        </section>
    @else
        <div class="mb-5 flex flex-wrap items-center gap-x-5 gap-y-2 rounded-2xl border border-line bg-white px-5 py-3.5 text-sm">
            <span class="flex items-center gap-2 font-semibold text-emerald-700"><span class="size-2 rounded-full bg-emerald-500"></span>Tersambung</span>
            <span class="text-ink">Facebook: <strong>{{ $connection->page_name }}</strong></span>
            <span class="text-ink">Instagram: <strong>{{ $connection->ig_username ? '@'.$connection->ig_username : 'belum tertaut' }}</strong></span>
            <span class="text-muted sm:ml-auto">Terakhir diambil {{ $connection->last_synced_at?->diffForHumans() ?? 'belum pernah' }}</span>
        </div>
        @if ($connection->last_error)
            <div class="mb-5 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                <strong>Pengambilan terakhir gagal.</strong> {{ $connection->last_error }}
                @if ($isAdmin) <a href="{{ route('admin.social.setup') }}" class="font-bold underline">Buka Sambungan</a>@endif
            </div>
        @endif
        @unless ($cronAlive)
            <div class="mb-5 rounded-2xl border border-gold-400/50 bg-gold-50 p-4 text-sm text-navy-800" role="note">
                <strong>Pengambilan otomatis belum berjalan:</strong> jadwal server (cron) belum aktif{{ $heartbeat ? ', terakhir terdeteksi '.$heartbeat->diffForHumans() : '' }}. Tombol <strong>Ambil sekarang</strong> tetap bisa dipakai.
            </div>
        @endunless
    @endif

    {{-- Tayang otomatis --}}
    <form method="POST" action="{{ route('admin.social.options') }}" class="mb-5 flex flex-col gap-3 rounded-2xl border border-line bg-white p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5" x-data>
        @csrf
        <input type="hidden" name="auto_publish" value="{{ $auto ? 0 : 1 }}">
        <div>
            <p class="font-bold text-navy-800">Tayang otomatis: <span class="{{ $auto ? 'text-emerald-700' : 'text-gold-700' }}">{{ $auto ? 'Aktif' : 'Nonaktif' }}</span></p>
            <p class="text-sm text-muted">{{ $auto ? 'Postingan baru langsung tampil di website. Sembunyikan yang tidak cocok dari daftar di bawah.' : 'Postingan baru masuk antrean dan tampil setelah Anda setujui.' }}</p>
        </div>
        <button type="submit" class="h-11 shrink-0 rounded-xl border border-[#C9D2DE] bg-white px-4 text-sm font-bold text-navy-800 hover:bg-canvas">{{ $auto ? 'Minta persetujuan dulu' : 'Nyalakan tayang otomatis' }}</button>
    </form>

    <nav class="swipe -mx-4 mb-5 flex gap-2 overflow-x-auto px-4 sm:mx-0 sm:px-0" aria-label="Saring status">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('admin.social.index', ['status' => $key]) }}" @class([
                'inline-flex h-10 shrink-0 items-center gap-2 rounded-full px-4 text-sm font-bold transition',
                'bg-navy-800 text-white' => $status === $key,
                'border border-line bg-white text-navy-800 hover:bg-canvas' => $status !== $key,
            ]) @if ($status === $key) aria-current="page" @endif>{{ $label }} <span class="{{ $status === $key ? 'text-gold-200' : 'text-muted' }}">{{ (int) ($counts[$key] ?? 0) }}</span></a>
        @endforeach
    </nav>

    @if ($posts->isEmpty())
        <div class="card px-6 py-14 text-center">
            <p class="font-bold text-navy-800">{{ $status === SocialPost::PENDING ? 'Antrean kosong.' : 'Belum ada postingan di sini.' }}</p>
            <p class="mt-1 text-sm text-muted">{{ $status === SocialPost::PENDING ? 'Postingan baru dari Instagram & Facebook akan muncul di sini untuk ditinjau.' : '' }}</p>
        </div>
    @else
        <form method="POST" action="{{ route('admin.social.review') }}" x-data="{ picked: [], all: {{ \Illuminate\Support\Js::from($posts->pluck('id')) }}, toggleAll() { this.picked = this.picked.length === this.all.length ? [] : [...this.all] } }">
            @csrf
            <div class="mb-3 flex items-center gap-3 text-sm">
                <label class="flex min-h-10 cursor-pointer items-center gap-2 font-semibold text-navy-800">
                    <input type="checkbox" class="size-4 accent-navy-800" :checked="picked.length && picked.length === all.length" @change="toggleAll()"> Pilih semua di halaman ini
                </label>
            </div>
            <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($posts as $post)
                    <li class="card flex flex-col overflow-hidden" :class="picked.includes({{ $post->id }}) && 'ring-2 ring-navy-600'">
                        <label class="relative block aspect-square cursor-pointer bg-canvas">
                            @if ($post->cover())
                                <img src="{{ $post->cover() }}" alt="" class="size-full object-cover" loading="lazy">
                            @else
                                <span class="tile-navy absolute inset-0 flex items-end rounded-none! p-5 text-[15px] leading-snug">{{ $post->excerpt(180) }}</span>
                            @endif
                            <input type="checkbox" name="ids[]" value="{{ $post->id }}" x-model.number="picked" class="absolute left-3 top-3 size-5 accent-navy-800">
                            <span class="absolute right-3 top-3 rounded-full bg-white/95 px-2.5 py-0.5 text-[11px] font-bold text-navy-800">{{ $post->platformLabel() }}{{ $post->isVideo() ? ' · Video' : '' }}{{ count($post->images ?? []) > 1 ? ' · '.count($post->images).' foto' : '' }}</span>
                        </label>
                        <div class="flex flex-1 flex-col p-4">
                            <p class="text-xs font-semibold text-muted">{{ $post->posted_at?->translatedFormat('d M Y, H.i') }}</p>
                            <p class="mt-1 line-clamp-3 text-sm leading-relaxed text-ink">{{ $post->excerpt(220) ?: 'Tanpa keterangan' }}</p>
                            <div class="mt-auto flex flex-wrap items-center gap-2 pt-4">
                                @if ($status !== SocialPost::APPROVED)
                                    <button type="submit" name="one" value="approve:{{ $post->id }}" class="h-10 rounded-xl bg-navy-800 px-4 text-sm font-bold text-white">Tampilkan</button>
                                @endif
                                @if ($status !== SocialPost::HIDDEN)
                                    <button type="submit" name="one" value="hide:{{ $post->id }}" class="h-10 rounded-xl border border-[#C9D2DE] px-4 text-sm font-bold text-navy-800 hover:bg-canvas">Sembunyikan</button>
                                @endif
                                @if ($post->safePermalink())
                                    <a href="{{ $post->safePermalink() }}" target="_blank" rel="noopener" class="ml-auto inline-flex h-10 items-center gap-1 text-sm font-semibold text-navy-700 hover:underline">Lihat asli <x-ui.icon name="external" class="size-3.5" /></a>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="sticky bottom-[76px] z-20 mt-5 flex flex-wrap items-center gap-2 rounded-2xl border border-line bg-white/95 p-3 shadow-[0_10px_30px_-12px_color-mix(in_srgb,var(--color-navy-800)_25%,transparent)] backdrop-blur lg:bottom-4" x-show="picked.length" x-cloak>
                <span class="mr-auto pl-2 text-sm font-semibold text-navy-800"><span x-text="picked.length"></span> dipilih</span>
                @if ($status !== SocialPost::APPROVED)<button type="submit" name="action" value="approve" class="btn-gold h-11 rounded-xl px-5 text-sm font-bold text-navy-800">Tampilkan</button>@endif
                @if ($status !== SocialPost::HIDDEN)<button type="submit" name="action" value="hide" class="h-11 rounded-xl border border-[#C9D2DE] bg-white px-4 text-sm font-bold text-navy-800">Sembunyikan</button>@endif
                @if ($status !== SocialPost::PENDING)<button type="submit" name="action" value="pending" class="h-11 rounded-xl px-4 text-sm font-bold text-navy-700 hover:bg-canvas">Kembalikan ke antrean</button>@endif
            </div>
        </form>
        <div class="mt-5">{{ $posts->links() }}</div>
    @endif
</x-layouts.admin>
