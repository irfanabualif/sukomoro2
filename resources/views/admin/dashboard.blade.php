<x-layouts.admin title="Ringkasan" :subtitle="'Selamat datang, '.$user->name">
    {{-- Sambutan --}}
    <section class="bg-navy-rich relative overflow-hidden rounded-3xl px-6 py-7 text-white sm:px-8 lg:px-10 lg:py-9">
        <div class="bg-dots pointer-events-none absolute inset-0"></div>
        <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="eyebrow text-gold-200!">{{ $user->role->label() }}</p>
                <h2 class="mt-3 text-2xl font-extrabold tracking-tight lg:text-[32px]">Halo, {{ \Illuminate\Support\Str::before($user->name.' ', ' ') }}.</h2>
                <p class="mt-2 max-w-xl text-[15px] leading-relaxed text-[#D6DEE8]">{{ $user->role->description() }}</p>
            </div>
            <a href="{{ url('/') }}" target="_blank" rel="noopener" class="btn-gold inline-flex h-12 shrink-0 items-center justify-center gap-2 self-start rounded-xl px-5 text-[15px] font-bold text-navy-800 lg:self-auto">
                Lihat website <x-ui.icon name="external" class="size-4" />
            </a>
        </div>
    </section>

    {{-- Status singkat --}}
    <section class="mt-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4" aria-label="Status">
        <div class="card p-4 sm:p-5">
            <p class="text-sm font-semibold text-muted">Verifikasi dua langkah</p>
            @if ($user->hasConfirmedTwoFactor())
                <p class="mt-2 flex items-center gap-2 text-lg font-extrabold text-emerald-700"><x-ui.icon name="shield" /> Aktif</p>
            @else
                <p class="mt-2 text-lg font-extrabold text-gold-700">Belum aktif</p>
                <a href="{{ route('admin.security') }}" class="mt-1 inline-block text-sm font-semibold text-navy-700 hover:underline">Aktifkan sekarang</a>
            @endif
        </div>
        <div class="card p-4 sm:p-5">
            <p class="text-sm font-semibold text-muted">Login sebelumnya</p>
            @php $prev = session('previous_login_at') ? \Illuminate\Support\Carbon::parse(session('previous_login_at'))->timezone(config('app.timezone')) : null; @endphp
            <p class="mt-2 text-lg font-extrabold text-navy-800">{{ $prev?->translatedFormat('d M Y, H.i') ?? 'Ini login pertama' }}</p>
        </div>
        @isset($activeUsers)
            <div class="card p-4 sm:p-5">
                <p class="text-sm font-semibold text-muted">Pengguna aktif</p>
                <p class="mt-2 text-lg font-extrabold text-navy-800">{{ $activeUsers }} orang</p>
                <a href="{{ route('admin.users.index') }}" class="mt-1 inline-block text-sm font-semibold text-navy-700 hover:underline">Kelola pengguna</a>
            </div>
        @endisset
        @isset($failedLogins)
            <div class="card p-4 sm:p-5">
                <p class="text-sm font-semibold text-muted">Login gagal 24 jam terakhir</p>
                <p @class(['mt-2 text-lg font-extrabold', 'text-red-700' => $failedLogins > 5, 'text-navy-800' => $failedLogins <= 5])>{{ $failedLogins }} kali</p>
                <a href="{{ route('admin.activity', ['jenis' => 'keamanan']) }}" class="mt-1 inline-block text-sm font-semibold text-navy-700 hover:underline">Lihat detail</a>
            </div>
        @endisset
    </section>

    @if ($visits)
        <a href="{{ route('admin.stats', ['periode' => 7]) }}" class="card mt-4 flex flex-wrap items-center gap-x-6 gap-y-2 px-5 py-4 transition hover:border-navy-700/30">
            <span class="flex items-center gap-2 text-sm font-bold text-navy-800"><x-ui.icon name="chart" class="size-5 text-gold-700" />Website 7 hari terakhir</span>
            <span class="text-sm text-ink"><strong class="text-lg font-extrabold text-navy-800">{{ number_format($visits->visitors ?? 0, 0, ',', '.') }}</strong> pengunjung</span>
            <span class="text-sm text-ink"><strong class="text-lg font-extrabold text-navy-800">{{ number_format($visits->views ?? 0, 0, ',', '.') }}</strong> tayangan</span>
            <span class="ml-auto text-sm font-semibold text-navy-700">Lihat statistik &rarr;</span>
        </a>
    @endif

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
        {{-- Aktivitas terbaru --}}
        <section class="card">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 class="text-base font-extrabold text-navy-800">Aktivitas terbaru</h2>
                @can('view-activity-log')
                    <a href="{{ route('admin.activity') }}" class="text-sm font-semibold text-navy-700 hover:underline">Semua</a>
                @endcan
            </div>
            <ul class="divide-y divide-line">
                @forelse ($recentActivity as $log)
                    <li class="flex items-start gap-3 px-5 py-3.5">
                        <span @class(['mt-1.5 size-2 shrink-0 rounded-full', 'bg-red-500' => $log->isWarning(), 'bg-gold-500' => ! $log->isWarning()])></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm text-ink"><span class="font-bold">{{ $log->user?->name ?? 'Tamu' }}</span> · {{ $log->description }}</p>
                            <p class="mt-0.5 text-xs text-muted">{{ $log->created_at->diffForHumans() }}</p>
                        </div>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-muted">Belum ada aktivitas.</li>
                @endforelse
            </ul>
        </section>

        <div class="space-y-6">
            {{-- Kegiatan & Berita --}}
            <section class="card">
                <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-4">
                    <div>
                        <h2 class="text-base font-extrabold text-navy-800">{{ $user->can('manage-content') ? 'Menunggu tinjauan' : 'Tulisan saya' }}</h2>
                        <p class="text-xs text-muted">{{ $publishedCount }} {{ $user->can('manage-content') ? 'kabar sudah terbit' : 'tulisan Anda sudah terbit' }}</p>
                    </div>
                    <a href="{{ route('admin.posts.create') }}" class="btn-gold inline-flex h-10 shrink-0 items-center gap-1.5 rounded-xl px-3.5 text-sm font-bold text-navy-800"><x-ui.icon name="plus" class="size-4" />Tulis</a>
                </div>
                <ul class="divide-y divide-line">
                    @forelse ($postQueue as $post)
                        <li>
                            <a href="{{ route('admin.posts.edit', $post) }}" class="flex items-center gap-3 px-5 py-3.5 hover:bg-canvas/60">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-bold text-ink">{{ $post->title }}</p>
                                    <p class="mt-0.5 text-xs text-muted">
                                        @if ($user->can('manage-content')){{ $post->author?->name }} · diajukan {{ $post->submitted_at?->diffForHumans() }}@else{{ $post->category }} · diubah {{ $post->updated_at->diffForHumans() }}@endif
                                    </p>
                                </div>
                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-bold {{ $post->status->badge() }}">{{ $post->status->label() }}</span>
                            </a>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-muted">{{ $user->can('manage-content') ? 'Tidak ada tulisan yang menunggu. Semua sudah ditinjau.' : 'Belum ada draf. Ceritakan kegiatan kelas atau prestasi murid Anda.' }}</li>
                    @endforelse
                </ul>
                <div class="border-t border-line px-5 py-3"><a href="{{ route('admin.posts.index') }}" class="text-sm font-semibold text-navy-700 hover:underline">Semua tulisan &rarr;</a></div>
            </section>

            @can('manage-content')
                <section class="card p-5">
                    <h2 class="text-base font-extrabold text-navy-800">Modul berikutnya</h2>
                    <ol class="mt-4 space-y-3 text-sm">
                        @foreach (['Galeri foto & video', 'Sinkron Instagram, TikTok, Facebook', 'Page builder (halaman dari blok)', 'PPDB'] as $i => $item)
                            <li class="flex items-center gap-3">
                                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-canvas text-xs font-bold text-navy-800">{{ $i + 1 }}</span>
                                <span class="text-ink">{{ $item }}</span>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endcan
        </div>
    </div>
</x-layouts.admin>
