@php
    use App\Http\Controllers\Admin\StatsController;
    $fmt = fn ($n) => number_format((float) $n, is_float($n) && floor($n) != $n ? 1 : 0, ',', '.');
    $change = function ($now, $before) {
        if (! $before) { return $now ? ['baru', 'up'] : null; }
        $pct = round(($now - $before) / $before * 100);
        return [($pct > 0 ? '+' : '').$pct.'%', $pct > 0 ? 'up' : ($pct < 0 ? 'down' : 'flat')];
    };
    $kpis = [
        ['Pengunjung', $summary['visitors'], $previous['visitors'], 'Orang berbeda per hari'],
        ['Tayangan halaman', $summary['views'], $previous['views'], 'Total halaman dibuka'],
        ['Halaman per pengunjung', $summary['per_visitor'], $previous['per_visitor'], 'Rata-rata'],
        ['Klik tautan & tombol', $summary['clicks'], $previous['clicks'], 'Telepon, WA, unduhan, tautan keluar'],
    ];
    $maxViews = max(1, max(array_column($series, 'views')));
    $n = count($series);
    $sourceTotal = max(1, $sources->sum('total'));
    $deviceTotal = max(1, $devices->sum('total'));
    $maxHour = max(1, max($hours));
    $kindLabels = ['telepon' => 'Telepon', 'whatsapp' => 'WhatsApp', 'email' => 'Email', 'unduhan' => 'Unduhan', 'keluar' => 'Tautan keluar', 'tombol' => 'Tombol'];
    $deviceLabels = ['hp' => 'HP', 'komputer' => 'Komputer', 'tablet' => 'Tablet'];
@endphp
<x-layouts.admin title="Statistik" :subtitle="'Pengunjung website · '.$from->translatedFormat('d M Y').' – '.$to->translatedFormat('d M Y')">
    <x-slot:actions>
        <a href="{{ route('admin.stats.export', ['periode' => $days]) }}" class="inline-flex h-11 items-center gap-2 rounded-xl border border-[#C9D2DE] bg-white px-4 text-sm font-bold text-navy-800 hover:bg-canvas"><x-ui.icon name="upload" class="size-4 rotate-180" /><span class="hidden sm:inline">Unduh CSV</span></a>
    </x-slot:actions>

    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <nav class="swipe -mx-4 flex gap-2 overflow-x-auto px-4 sm:mx-0 sm:px-0" aria-label="Rentang waktu">
            @foreach (StatsController::PERIODS as $value => $label)
                <a href="{{ route('admin.stats', ['periode' => $value]) }}" @class([
                    'inline-flex h-10 shrink-0 items-center rounded-full px-4 text-sm font-bold transition',
                    'bg-navy-800 text-white' => $days === $value,
                    'border border-line bg-white text-navy-800 hover:bg-canvas' => $days !== $value,
                ]) @if ($days === $value) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <p class="flex items-center gap-2 text-sm text-ink">
            <span class="relative flex size-2.5"><span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-60 motion-reduce:hidden"></span><span class="relative inline-flex size-2.5 rounded-full bg-emerald-500"></span></span>
            <strong>{{ $fmt($live) }}</strong> pengunjung dalam 30 menit terakhir · hari ini <strong>{{ $fmt($today->visitors ?? 0) }}</strong> pengunjung, <strong>{{ $fmt($today->views ?? 0) }}</strong> tayangan
        </p>
    </div>

    @unless ($hasData)
        <div class="card mb-6 p-6 sm:p-8">
            <p class="text-lg font-extrabold text-navy-800">Belum ada data kunjungan.</p>
            <p class="mt-1 max-w-2xl text-sm leading-relaxed text-muted">Statistik mulai terkumpul begitu website dibuka pengunjung. Kunjungan Anda sendiri saat sedang masuk ke dashboard tidak dihitung, begitu pula robot mesin pencari.</p>
        </div>
    @endunless

    {{-- Angka utama --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        @foreach ($kpis as [$label, $value, $before, $hint])
            @php $c = $change($value, $before); @endphp
            <div class="card p-4 sm:p-5">
                <p class="text-[13px] font-semibold text-muted">{{ $label }}</p>
                <p class="mt-2 text-[28px] font-extrabold leading-none tracking-tight text-navy-800 sm:text-[34px]">{{ $fmt($value) }}</p>
                <p class="mt-2 flex flex-wrap items-center gap-x-2 text-[12.5px]">
                    @if ($c)
                        <span @class(['font-bold', 'text-emerald-700' => $c[1] === 'up', 'text-red-700' => $c[1] === 'down', 'text-muted' => $c[1] === 'flat'])>{{ $c[1] === 'up' ? '▲' : ($c[1] === 'down' ? '▼' : '•') }} {{ $c[0] }}</span>
                        <span class="text-muted">dibanding {{ $days }} hari sebelumnya</span>
                    @else
                        <span class="text-muted">{{ $hint }}</span>
                    @endif
                </p>
            </div>
        @endforeach
    </div>

    {{-- Grafik --}}
    <section class="card mt-6 p-5 sm:p-6" aria-labelledby="grafik-h">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="grafik-h" class="text-[17px] font-extrabold text-navy-800">Kunjungan {{ $days > 90 ? 'per minggu' : 'per hari' }}</h2>
                <p class="text-sm text-muted">Arahkan kursor atau ketuk batang untuk melihat angkanya.</p>
            </div>
            <p class="flex gap-4 text-[13px] font-semibold text-ink">
                <span class="flex items-center gap-1.5"><span class="size-3 rounded-sm bg-navy-700/80"></span>Tayangan</span>
                <span class="flex items-center gap-1.5"><span class="h-[3px] w-4 rounded bg-gold-500"></span>Pengunjung</span>
            </p>
        </div>
        <div class="mt-5" x-data="{ tip: null }">
            <div class="relative h-56 sm:h-64">
                <div class="absolute inset-0 flex flex-col justify-between" aria-hidden="true">
                    @foreach ([1, 0.5, 0] as $g)
                        <div class="flex items-center gap-2"><span class="w-8 text-right text-[11px] text-muted">{{ $fmt(round($maxViews * $g)) }}</span><span class="h-px flex-1 bg-line"></span></div>
                    @endforeach
                </div>
                <svg class="absolute inset-y-0 left-10 right-0 h-full w-[calc(100%-2.5rem)] overflow-visible" viewBox="0 0 {{ $n * 10 }} 100" preserveAspectRatio="none" role="img" aria-label="Grafik tayangan dan pengunjung">
                    @foreach ($series as $i => $p)
                        @php $h = $p['views'] / $maxViews * 96; @endphp
                        <rect x="{{ $i * 10 + 1.5 }}" y="{{ 100 - $h }}" width="7" height="{{ max($h, $p['views'] ? 1 : 0) }}" rx="1.2" class="fill-navy-700/75 transition hover:fill-navy-800" @mouseenter="tip = {{ $i }}" @click="tip = {{ $i }}" />
                        <rect x="{{ $i * 10 }}" y="0" width="10" height="100" fill="transparent" @mouseenter="tip = {{ $i }}" @click="tip = {{ $i }}" />
                    @endforeach
                    <polyline fill="none" stroke="var(--color-gold-500)" stroke-width="2.2" vector-effect="non-scaling-stroke" stroke-linejoin="round"
                        points="{{ collect($series)->map(fn ($p, $i) => ($i * 10 + 5).','.(100 - $p['visitors'] / $maxViews * 96))->implode(' ') }}" />
                </svg>
                <template x-if="tip !== null">
                    <div class="pointer-events-none absolute -top-2 z-10 -translate-x-1/2 -translate-y-full rounded-lg bg-navy-900 px-3 py-2 text-xs text-white shadow-lg"
                         :style="'left: calc(2.5rem + (100% - 2.5rem) * ' + ((tip + 0.5) / {{ $n }}) + ')'">
                        <p class="font-bold" x-text="{{ \Illuminate\Support\Js::from(array_column($series, 'label')) }}[tip]"></p>
                        <p><span x-text="{{ \Illuminate\Support\Js::from(array_column($series, 'views')) }}[tip]"></span> tayangan · <span x-text="{{ \Illuminate\Support\Js::from(array_column($series, 'visitors')) }}[tip]"></span> pengunjung</p>
                    </div>
                </template>
            </div>
            <div class="ml-10 mt-2 flex justify-between text-[11px] text-muted" aria-hidden="true">
                <span>{{ $series[0]['label'] }}</span>
                <span class="hidden sm:inline">{{ $series[intdiv($n, 2)]['label'] }}</span>
                <span>{{ $series[$n - 1]['label'] }}</span>
            </div>
        </div>
    </section>

    {{-- Konten terpopuler --}}
    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
        <section class="card p-5 sm:p-6" aria-labelledby="artikel-h">
            <h2 id="artikel-h" class="text-[17px] font-extrabold text-navy-800">Artikel paling banyak dibaca</h2>
            @if ($topPosts->isEmpty())
                <p class="mt-3 text-sm text-muted">Belum ada artikel yang dibaca pada rentang ini.</p>
            @else
                <ol class="mt-4 divide-y divide-line">
                    @foreach ($topPosts as $row)
                        <li class="flex items-start gap-3 py-3">
                            <span class="w-6 shrink-0 pt-0.5 text-right text-[13px] font-extrabold text-gold-700">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <div class="min-w-0 flex-1">
                                @if ($row->edit)<a href="{{ $row->edit }}" class="line-clamp-2 font-semibold text-ink hover:text-navy-700 hover:underline">{{ $row->title }}</a>@else<p class="line-clamp-2 font-semibold text-muted">{{ $row->title }}</p>@endif
                                @if ($row->category)<p class="text-[12.5px] text-muted">{{ $row->category }}</p>@endif
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="font-extrabold text-navy-800">{{ $fmt($row->total) }}</p>
                                <p class="text-[12px] text-muted">{{ $fmt($row->visitors) }} pembaca</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <section class="card p-5 sm:p-6" aria-labelledby="halaman-h">
            <h2 id="halaman-h" class="text-[17px] font-extrabold text-navy-800">Halaman paling banyak dibuka</h2>
            @if ($topPages->isEmpty())
                <p class="mt-3 text-sm text-muted">Belum ada data.</p>
            @else
                @php $maxPage = max(1, $topPages->max('total')); @endphp
                <ol class="mt-4 space-y-2.5">
                    @foreach ($topPages as $row)
                        <li class="relative overflow-hidden rounded-lg px-3 py-2">
                            <span class="absolute inset-y-0 left-0 bg-navy-700/[0.07]" style="width: {{ $row->total / $maxPage * 100 }}%"></span>
                            <span class="relative flex items-center gap-3 text-sm">
                                <a href="{{ url($row->path) }}" target="_blank" rel="noopener" class="min-w-0 flex-1 truncate hover:underline">
                                    <span class="font-semibold text-ink">{{ $row->title ?: ($row->path === '/' ? 'Beranda' : $row->path) }}</span>
                                    @if ($row->title)<span class="ml-1 text-muted">{{ $row->path }}</span>@endif
                                </a>
                                <span class="shrink-0 font-bold text-navy-800">{{ $fmt($row->total) }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>

    {{-- Asal pengunjung, perangkat, jam ramai --}}
    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <section class="card p-5 sm:p-6" aria-labelledby="sumber-h">
            <h2 id="sumber-h" class="text-[17px] font-extrabold text-navy-800">Dari mana pengunjung datang</h2>
            <ul class="mt-4 space-y-3">
                @forelse ($sources as $row)
                    <li>
                        <div class="flex justify-between text-sm"><span class="font-semibold capitalize text-ink">{{ $row->source }}</span><span class="text-muted">{{ $fmt($row->total) }} · {{ round($row->total / $sourceTotal * 100) }}%</span></div>
                        <div class="mt-1 h-2 rounded-full bg-canvas"><div class="h-2 rounded-full {{ $loop->first ? 'bg-gold-500' : 'bg-navy-700/70' }}" style="width: {{ $row->total / $sourceTotal * 100 }}%"></div></div>
                    </li>
                @empty
                    <li class="text-sm text-muted">Belum ada data.</li>
                @endforelse
            </ul>
            <p class="mt-4 text-[12.5px] leading-snug text-muted">“Langsung” berarti alamat diketik atau dibuka dari aplikasi yang tidak mengirim asal kunjungan.</p>
        </section>

        <section class="card p-5 sm:p-6" aria-labelledby="perangkat-h">
            <h2 id="perangkat-h" class="text-[17px] font-extrabold text-navy-800">Perangkat</h2>
            @if ($devices->isEmpty())
                <p class="mt-3 text-sm text-muted">Belum ada data.</p>
            @else
                <div class="mt-5 flex h-4 overflow-hidden rounded-full">
                    @foreach ($devices as $row)
                        <span class="{{ ['hp' => 'bg-navy-700', 'komputer' => 'bg-gold-500', 'tablet' => 'bg-[#8FA2BA]'][$row->device] ?? 'bg-line' }}" style="width: {{ $row->total / $deviceTotal * 100 }}%"></span>
                    @endforeach
                </div>
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach ($devices as $row)
                        <li class="flex items-center gap-2"><span class="size-3 rounded-sm {{ ['hp' => 'bg-navy-700', 'komputer' => 'bg-gold-500', 'tablet' => 'bg-[#8FA2BA]'][$row->device] ?? 'bg-line' }}"></span><span class="font-semibold text-ink">{{ $deviceLabels[$row->device] ?? $row->device }}</span><span class="ml-auto text-muted">{{ round($row->total / $deviceTotal * 100) }}%</span></li>
                    @endforeach
                </ul>
            @endif

            <h2 class="mt-8 text-[17px] font-extrabold text-navy-800">Situs perujuk</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @forelse ($referrers as $row)
                    <li class="flex gap-3"><span class="min-w-0 flex-1 truncate text-ink">{{ $row->referrer_host }}</span><span class="shrink-0 font-bold text-navy-800">{{ $fmt($row->total) }}</span></li>
                @empty
                    <li class="text-muted">Belum ada kunjungan dari situs lain.</li>
                @endforelse
            </ul>
        </section>

        <section class="card p-5 sm:p-6" aria-labelledby="jam-h">
            <h2 id="jam-h" class="text-[17px] font-extrabold text-navy-800">Jam ramai</h2>
            <p class="text-sm text-muted">Waktu terbaik untuk menerbitkan kabar.</p>
            <div class="mt-5 flex h-36 items-end gap-[3px]" role="img" aria-label="Tayangan menurut jam">
                @foreach ($hours as $h => $total)
                    <span class="flex-1 rounded-t-[3px] {{ $total === $maxHour && $total > 0 ? 'bg-gold-500' : 'bg-navy-700/70' }}" style="height: {{ max(2, $total / $maxHour * 100) }}%" title="{{ str_pad($h, 2, '0', STR_PAD_LEFT) }}.00 – {{ $fmt($total) }} tayangan"></span>
                @endforeach
            </div>
            <div class="mt-1.5 flex justify-between text-[11px] text-muted" aria-hidden="true"><span>00</span><span>06</span><span>12</span><span>18</span><span>23</span></div>
            @if (max($hours) > 0)
                <p class="mt-4 text-sm text-ink">Paling ramai sekitar pukul <strong>{{ str_pad(array_search(max($hours), $hours), 2, '0', STR_PAD_LEFT) }}.00</strong>.</p>
            @endif
        </section>
    </div>

    {{-- Klik --}}
    <section class="card mt-6 p-5 sm:p-6" aria-labelledby="klik-h">
        <h2 id="klik-h" class="text-[17px] font-extrabold text-navy-800">Performa klik</h2>
        <p class="text-sm text-muted">Tombol telepon & WhatsApp, unduhan berkas, tautan ke situs lain, dan tombol pengumuman.</p>
        <div class="mt-4 flex flex-wrap gap-2">
            @foreach ($kindLabels as $kind => $label)
                <span class="inline-flex h-9 items-center gap-2 rounded-full border border-line px-3.5 text-sm"><span class="font-semibold text-ink">{{ $label }}</span><span class="font-extrabold text-navy-800">{{ $fmt($clickKinds[$kind] ?? 0) }}</span></span>
            @endforeach
        </div>
        @if ($topClicks->isNotEmpty())
            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[560px] text-left text-sm">
                    <thead><tr class="border-b border-line text-[12px] uppercase tracking-wide text-muted"><th class="py-2 pr-3 font-bold">Jenis</th><th class="py-2 pr-3 font-bold">Yang diklik</th><th class="py-2 pr-3 text-right font-bold">Klik</th><th class="py-2 text-right font-bold">Orang</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($topClicks as $row)
                            <tr>
                                <td class="py-2.5 pr-3 font-semibold text-ink">{{ $kindLabels[$row->kind] ?? $row->kind }}</td>
                                <td class="max-w-[420px] py-2.5 pr-3"><span class="block truncate font-semibold text-ink">{{ $row->label ?: '—' }}</span><span class="block truncate text-[12.5px] text-muted">{{ preg_replace('#^https?://#', '', $row->target) }}</span></td>
                                <td class="py-2.5 pr-3 text-right font-extrabold text-navy-800">{{ $fmt($row->total) }}</td>
                                <td class="py-2.5 text-right text-muted">{{ $fmt($row->visitors) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- Halaman buatan dan album --}}
    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
        @foreach ([['Halaman buatan terpopuler', $topPagesCustom], ['Album galeri terpopuler', $topAlbums]] as [$heading, $rows])
            <section class="card p-5 sm:p-6">
                <h2 class="text-[17px] font-extrabold text-navy-800">{{ $heading }}</h2>
                <ul class="mt-3 divide-y divide-line text-sm">
                    @forelse ($rows as $row)
                        <li class="flex gap-3 py-2.5">
                            @if ($row->edit)<a href="{{ $row->edit }}" class="min-w-0 flex-1 truncate font-semibold text-ink hover:underline">{{ $row->title }}</a>@else<span class="min-w-0 flex-1 truncate text-muted">{{ $row->title }}</span>@endif
                            <span class="shrink-0 font-bold text-navy-800">{{ $fmt($row->total) }}</span>
                        </li>
                    @empty
                        <li class="py-2.5 text-muted">Belum ada data.</li>
                    @endforelse
                </ul>
            </section>
        @endforeach
    </div>

    {{-- Google Analytics --}}
    <section class="tile-navy relative mt-6 overflow-hidden rounded-2xl p-6 sm:p-7">
        <div class="bg-dots pointer-events-none absolute inset-0"></div>
        <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-gold-200">Google Analytics 4</p>
                @if ($ga4)
                    <p class="mt-2 text-[17px] font-bold text-white">Tersambung dengan ID {{ $ga4 }}.</p>
                    <p class="mt-1 text-sm leading-relaxed text-[#C3CEDB]">Data demografi, kota pengunjung, dan laporan lanjutan tersedia di Google Analytics. Kode GA4 hanya dipasang di website utama, bukan di staging.</p>
                @else
                    <p class="mt-2 text-[17px] font-bold text-white">Belum disambungkan.</p>
                    <p class="mt-1 text-sm leading-relaxed text-[#C3CEDB]">Statistik di halaman ini sudah berjalan tanpa Google. Jika ingin laporan tambahan dari Google, isi ID pengukuran GA4 (diawali G-) di Pengaturan Situs › SEO & Google.</p>
                @endif
            </div>
            @if ($ga4)
                <a href="https://analytics.google.com/" target="_blank" rel="noopener" class="btn-gold inline-flex h-11 shrink-0 items-center gap-2 rounded-xl px-5 text-sm font-bold text-navy-800">Buka Google Analytics <x-ui.icon name="external" class="size-4" /></a>
            @else
                <a href="{{ route('admin.settings.edit', 'seo') }}" class="btn-gold inline-flex h-11 shrink-0 items-center gap-2 rounded-xl px-5 text-sm font-bold text-navy-800">Atur SEO & Google</a>
            @endif
        </div>
    </section>

    <p class="mt-6 text-[12.5px] leading-relaxed text-muted">Statistik ini tidak memakai cookie dan tidak menyimpan alamat IP. Setiap pengunjung dikenali dengan kode acak yang berganti setiap hari, sehingga pengunjung yang datang di dua hari berbeda dihitung dua kali. Kunjungan saat Anda masuk ke dashboard dan kunjungan robot tidak dihitung. Data disimpan 13 bulan.</p>
</x-layouts.admin>
