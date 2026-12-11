@php
    $id = setting('identity', []);
    $c = setting('contact', []);
    $hero = setting('hero', []);
    $stats = setting('stats', []);
    $fac = setting('facilities', []);
    $welcome = setting('welcome', []);
    $head = $positions->get('leadership')?->first();
    $vices = $positions->get('vice', collect());
    $students = (int) ($stats['students_male'] ?? 0) + (int) ($stats['students_female'] ?? 0);
    $mapsUrl = isset($c['latitude'], $c['longitude'])
        ? 'https://www.google.com/maps?q='.$c['latitude'].','.$c['longitude']
        : 'https://www.google.com/maps/search/?api=1&query='.urlencode($c['maps_query'] ?? ($id['name'] ?? ''));
    $years = ! empty($id['founded_year']) ? now()->year - (int) $id['founded_year'] : null;
    // Nomor bagian menyesuaikan: blok Kabar terbaru hanya muncul jika sudah ada tulisan terbit.
    $sectionNo = 0;
    $no = function () use (&$sectionNo) { return str_pad(++$sectionNo, 2, '0', STR_PAD_LEFT); };
    $address = collect([$c['street'] ?? null, isset($c['village']) ? 'Desa '.$c['village'] : null, isset($c['district']) ? 'Kecamatan '.$c['district'] : null, $c['regency'] ?? null, trim(($c['province'] ?? '').' '.($c['postal_code'] ?? ''))])->filter()->implode(', ');
@endphp
<x-layouts.site>

{{-- ============ Hero ============ --}}
<section class="bg-navy-rich relative overflow-hidden text-white">
    <div class="bg-dots pointer-events-none absolute inset-0"></div>
    <div class="pointer-events-none absolute -right-40 -top-40 size-[560px] rounded-full bg-gold-500/10 blur-3xl"></div>
    <div class="container-site relative grid items-center gap-10 pb-16 pt-12 lg:grid-cols-[minmax(0,1.75fr)_minmax(0,1fr)] lg:pb-24 lg:pt-20">
        <div>
            @if (! empty($hero['eyebrow']))
                <p class="flex items-center gap-3 text-[13px] font-bold uppercase tracking-[0.18em] text-gold-200" data-reveal>
                    <span class="grow-line h-px w-10 bg-gold-400"></span>{{ $hero['eyebrow'] }}
                </p>
            @endif
            <h1 class="mt-6 text-[40px] font-extrabold leading-[1.02] tracking-[-0.04em] sm:text-[54px] lg:text-[62px] xl:text-[68px]" data-split style="--d:80ms">
                {{ $hero['title'] ?? $id['name'] }}
                @if (! empty($hero['highlight']))<span data-split-unit class="block bg-gradient-to-r from-[#F6DE8D] via-gold-400 to-gold-500 bg-clip-text text-transparent">{{ $hero['highlight'] }}</span>@endif
            </h1>
            @if (! empty($hero['subtitle']))
                <p class="mt-6 max-w-xl text-[16.5px] leading-relaxed text-[#D6DEE8] lg:text-lg" data-reveal style="--d:160ms">{{ $hero['subtitle'] }}</p>
            @endif
            <div class="mt-9 flex flex-wrap gap-3" data-reveal style="--d:240ms">
                <a href="{{ route('profile') }}" class="btn-gold inline-flex h-12 items-center gap-2 rounded-full px-6 text-[15px] font-bold text-navy-800">Kenali sekolah kami <x-ui.icon name="arrow-right" class="size-4" /></a>
                <a href="#kontak" class="inline-flex h-12 items-center rounded-full border border-white/40 px-6 text-[15px] font-bold text-white transition hover:bg-white/10">Lokasi & kontak</a>
            </div>
            <dl class="mt-12 grid max-w-xl grid-cols-3 divide-x divide-white/15 border-t border-white/15 pt-6" data-reveal style="--d:320ms">
                @foreach (array_filter(['NPSN' => $id['npsn'] ?? null, 'Akreditasi' => $id['accreditation'] ?? null, 'Berdiri' => $id['founded_year'] ?? null]) as $label => $value)
                    <div class="px-4 first:pl-0">
                        <dt class="text-xs uppercase tracking-[0.14em] text-[#9FB0C6]">{{ $label }}</dt>
                        <dd class="mt-1 text-[18px] font-extrabold sm:text-[22px]">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
        @if (! empty($id['logo_large_path']))
            <div class="relative mx-auto hidden w-full max-w-[380px] lg:block" aria-hidden="true" data-parallax="0.12">
                <div class="absolute inset-[8%] rounded-full bg-[radial-gradient(circle,rgb(201_162_39/0.35),transparent_70%)] blur-2xl"></div>
                <img src="{{ media_url($id['logo_large_path']) }}" alt="" class="float-slow relative mx-auto w-[78%] drop-shadow-[0_30px_40px_rgb(0_0_0/0.45)]">
            </div>
        @endif
    </div>
</section>

{{-- ============ Bento sekilas ============ --}}
<section class="bg-canvas py-14 lg:py-20" aria-labelledby="sekilas">
    <div class="container-site">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
            <div>
                <p class="section-no"><span>{{ $no() }}</span> Sekilas sekolah</p>
                <h2 id="sekilas" class="display mt-3 text-[32px] leading-tight lg:text-[44px]">Mengenal {{ $id['short_name'] ?? $id['name'] }}.</h2>
            </div>
            @if (! empty($stats['period']))
                <p class="text-sm text-muted">Data {{ $stats['period'] }} · <a href="{{ $stats['source_url'] ?? '#' }}" target="_blank" rel="noopener" class="underline underline-offset-4 hover:text-navy-800">{{ $stats['source'] ?? '' }}</a></p>
            @endif
        </div>

        <div class="mt-10 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4 lg:grid-rows-[auto_auto_auto]">
            {{-- Sambutan (besar) --}}
            @if (! empty($welcome['paragraphs']) && $head?->staffMember)
                <a href="{{ route('profile') }}#sambutan" class="tile-navy group col-span-2 flex flex-col lg:row-span-2" data-reveal>
                    <div class="bg-dots pointer-events-none absolute inset-0"></div>
                    <span class="quote-mark relative" aria-hidden="true">&ldquo;</span>
                    <p class="relative mt-4 text-[20px] font-bold leading-snug tracking-tight lg:text-[26px]">{{ $welcome['heading'] ?? '' }}</p>
                    <p class="relative mt-4 line-clamp-4 text-[15px] leading-relaxed text-[#D6DEE8] lg:line-clamp-5">{{ $welcome['paragraphs'][1] ?? $welcome['paragraphs'][0] }}</p>
                    <div class="relative mt-auto flex items-center gap-4 pt-8">
                        <x-site.person :person="$head->staffMember" />
                        <div class="min-w-0 flex-1">
                            <p class="font-extrabold">{{ $head->staffMember->name }}</p>
                            <p class="text-sm text-gold-200">{{ $head->title }}</p>
                        </div>
                        <span class="flex size-11 items-center justify-center rounded-full bg-white/10 transition group-hover:bg-gold-500 group-hover:text-navy-800"><x-ui.icon name="arrow-right" class="size-5" /></span>
                    </div>
                </a>
            @endif

            {{-- Siswa --}}
            @if ($students)
                <div class="tile-light flex flex-col" data-reveal style="--d:80ms">
                    <p class="text-sm font-semibold text-muted">Peserta didik</p>
                    <p class="mt-auto pt-6 text-[44px] font-extrabold leading-none tracking-tight text-navy-800 lg:text-[56px]" data-count="{{ $students }}">{{ $students }}</p>
                    <div class="mt-4 flex h-2 overflow-hidden rounded-full bg-[#E6EBF2]" role="img" aria-label="{{ $stats['students_male'] }} laki-laki, {{ $stats['students_female'] }} perempuan">
                        <span class="bg-navy-600" style="width: {{ round($stats['students_male'] / $students * 100) }}%"></span>
                        <span class="bg-gold-500" style="width: {{ round($stats['students_female'] / $students * 100) }}%"></span>
                    </div>
                    <p class="mt-2 text-xs text-muted">{{ $stats['students_male'] }} laki-laki · {{ $stats['students_female'] }} perempuan</p>
                </div>
            @endif

            {{-- Akreditasi --}}
            @if (! empty($id['accreditation']))
                <div class="tile-gold flex flex-col" data-reveal style="--d:140ms">
                    <p class="text-sm font-bold">Akreditasi</p>
                    <p class="mt-auto pt-6 text-[64px] font-extrabold leading-none tracking-tight lg:text-[80px]">{{ $id['accreditation'] }}</p>
                    <p class="mt-1 text-xs font-semibold opacity-80">BAN-PDM</p>
                </div>
            @endif

            {{-- Guru --}}
            <div class="tile-light flex flex-col" data-reveal style="--d:200ms">
                <p class="text-sm font-semibold text-muted">Guru</p>
                <p class="mt-auto pt-6 text-[44px] font-extrabold leading-none tracking-tight text-navy-800 lg:text-[56px]" data-count="{{ $teachers->count() }}">{{ $teachers->count() }}</p>
                <p class="mt-2 text-xs text-muted">dan {{ $staffCount }} tenaga kependidikan</p>
            </div>

            {{-- Fasilitas --}}
            @if (! empty($fac))
                <div class="tile-soft flex flex-col" data-reveal style="--d:260ms">
                    <p class="text-sm font-semibold text-muted">Fasilitas</p>
                    <ul class="mt-auto space-y-1.5 pt-5 text-[14.5px] font-bold text-navy-800">
                        @if (! empty($fac['classrooms']))<li><span class="text-[22px]">{{ $fac['classrooms'] }}</span> ruang kelas</li>@endif
                        @if (! empty($fac['laboratories']))<li><span class="text-[22px]">{{ $fac['laboratories'] }}</span> laboratorium</li>@endif
                        @if (! empty($fac['libraries']))<li><span class="text-[22px]">{{ $fac['libraries'] }}</span> perpustakaan</li>@endif
                    </ul>
                </div>
            @endif

            {{-- Visi --}}
            @if (setting('vision'))
                <a href="{{ route('profile') }}#visi" class="tile-light group col-span-2 flex flex-col" data-reveal style="--d:80ms">
                    <p class="text-sm font-semibold text-muted">Visi</p>
                    <p class="mt-3 text-[18px] font-bold leading-snug tracking-tight text-navy-800 lg:text-[21px]">{{ setting('vision') }}</p>
                    <span class="link-arrow mt-5 text-sm">Misi & tujuan <x-ui.icon name="arrow-right" class="size-4 transition group-hover:translate-x-1" /></span>
                </a>
            @endif

            {{-- Sejak --}}
            @if ($years)
                <div class="tile-soft col-span-2 flex items-end justify-between gap-6" data-reveal style="--d:160ms">
                    <div>
                        <p class="text-sm font-semibold text-muted">Melayani pendidikan</p>
                        <p class="mt-3 text-[18px] font-bold leading-snug text-navy-800">Sejak {{ $id['founded_year'] }} di Desa {{ $c['village'] ?? '' }}, {{ \Illuminate\Support\Str::after($c['regency'] ?? '', 'Kabupaten ') }}.</p>
                    </div>
                    <p class="shrink-0 text-right"><span class="block text-[56px] font-extrabold leading-none tracking-tight text-navy-800 lg:text-[72px]" data-count="{{ $years }}">{{ $years }}</span><span class="text-sm font-semibold text-muted">tahun</span></p>
                </div>
            @endif
        </div>
    </div>
</section>

{{-- ============ Kabar terbaru (editorial) ============ --}}
@if ($latest->isNotEmpty())
    @php [$lead, $others] = [$latest->first(), $latest->slice(1)]; @endphp
    <section class="py-16 lg:py-24" aria-labelledby="kabar">
        <div class="container-site">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="section-no"><span>{{ $no() }}</span> Kabar terbaru</p>
                    <h2 id="kabar" class="display mt-3 text-[32px] leading-tight lg:text-[44px]">Dari sekolah, untuk orang tua dan masyarakat.</h2>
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

{{-- ============ Guru & struktur (editorial) ============ --}}
<section class="py-16 lg:py-24" aria-labelledby="guru">
    <div class="container-site grid grid-cols-[minmax(0,1fr)] gap-12 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.6fr)] lg:gap-16">
        <div class="lg:sticky lg:top-32 lg:self-start">
            <p class="section-no"><span>{{ $no() }}</span> Guru & karyawan</p>
            <h2 id="guru" class="display mt-3 text-[32px] leading-tight lg:text-[44px]">Dibimbing pendidik yang berdedikasi.</h2>
            <p class="mt-4 text-[16px] leading-relaxed text-muted">{{ $teachers->count() }} guru dan {{ $staffCount }} tenaga kependidikan melayani murid setiap hari, dipimpin oleh kepala sekolah dan empat kepala urusan.</p>
            <a href="{{ route('staff') }}" class="link-arrow mt-6">Lihat struktur lengkap <x-ui.icon name="arrow-right" class="size-4" /></a>
        </div>
        <div>
            @if ($vices->isNotEmpty())
                <ul class="grid grid-cols-1 sm:grid-cols-2">
                    @foreach ($vices as $i => $v)
                        <li class="rule flex items-center gap-4 py-4 pr-4" data-reveal style="--d:{{ $loop->index * 60 }}ms">
                            <span class="w-8 text-[13px] font-extrabold text-gold-700">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <div class="min-w-0">
                                <p class="text-[15.5px] font-extrabold text-navy-800">{{ $v->holderName() }}</p>
                                <p class="text-sm text-muted">{{ $v->title }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
            <div class="swipe -mx-4 mt-10 flex snap-x gap-4 overflow-x-auto px-4 pb-2 sm:mx-0 sm:grid sm:grid-cols-3 sm:gap-x-4 sm:gap-y-8 sm:overflow-visible sm:px-0">
                @foreach ($teachers->reject(fn ($t) => $t->is($head?->staffMember))->take(6) as $t)
                    <div class="group w-[44%] shrink-0 snap-start sm:w-auto" data-reveal style="--d:{{ $loop->index * 60 }}ms">
                        <div class="portrait relative aspect-[4/5] overflow-hidden rounded-[22px] bg-gradient-to-br from-[#EEF2F8] to-[#D9E2EF]">
                            @if ($t->photo_path)
                                <img src="{{ media_url($t->photo_path) }}" alt="Foto {{ $t->name }}" class="size-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
                            @else
                                <span class="absolute inset-0 flex items-center justify-center text-[48px] font-extrabold tracking-tight text-navy-800/25" aria-hidden="true">{{ $t->initials() }}</span>
                                <span class="absolute inset-x-0 bottom-0 h-1 bg-gradient-to-r from-navy-800 to-gold-500 opacity-0 transition group-hover:opacity-100"></span>
                            @endif
                        </div>
                        <p class="mt-3 text-[15px] font-extrabold leading-snug text-navy-800">{{ $t->name }}</p>
                        <p class="mt-0.5 text-[13.5px] leading-snug text-muted">{{ $t->headline() }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- ============ Program (bento) ============ --}}
@if (setting('programs'))
    @php
        $programs = collect(setting('programs'));
        $jumat = setting('jumat_bermakna', []);
    @endphp
    <section id="program" class="scroll-mt-28 bg-canvas py-16 lg:py-24" aria-labelledby="program-h">
        <div class="container-site">
            <p class="section-no"><span>{{ $no() }}</span> Program sekolah</p>
            <h2 id="program-h" class="display mt-3 max-w-3xl text-[32px] leading-tight lg:text-[44px]">Karakter dibangun setiap hari, bukan sekali setahun.</h2>

            <div class="mt-10 grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-4">
                @if ($jumat)
                    <div class="tile-navy sm:col-span-2 lg:row-span-2" data-reveal>
                        <div class="bg-dots pointer-events-none absolute inset-0"></div>
                        <p class="relative text-sm font-bold uppercase tracking-[0.16em] text-gold-200">Setiap Jumat</p>
                        <p class="relative mt-2 text-[28px] font-extrabold tracking-tight lg:text-[34px]">Jumat Bermakna</p>
                        <p class="relative mt-2 text-[15px] text-[#D6DEE8]">Tema bergilir setiap pekan dalam satu bulan.</p>
                        <ol class="relative mt-8 space-y-0">
                            @foreach ($jumat as $i => $theme)
                                <li class="flex items-baseline gap-5 border-t border-white/12 py-3.5">
                                    <span class="w-14 shrink-0 text-xs font-bold uppercase tracking-wider text-[#9FB0C6]">Pekan {{ $i + 1 }}</span>
                                    <span class="text-[18px] font-extrabold">{{ $theme }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endif
                @php $rest = $programs->reject(fn ($p) => $p['title'] === 'Jumat Bermakna')->values(); @endphp
                @foreach ($rest as $i => $program)
                    @php $wide = $loop->last && $rest->count() % 2 === 1; @endphp
                    <div @class(['flex flex-col', 'sm:col-span-2 lg:col-span-4 lg:flex-row lg:items-center lg:gap-8' => $wide, 'tile-light' => $i !== 1 && ! $wide, 'tile-gold' => $i === 1, 'tile-soft' => $wide]) data-reveal style="--d:{{ $i * 70 }}ms">
                        <span @class(['numeral', 'numeral-navy' => $i === 1, 'lg:w-24 lg:shrink-0' => $wide]) aria-hidden="true">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <div @class(['lg:flex lg:flex-1 lg:items-baseline lg:gap-8' => $wide])>
                            <h3 @class(['mt-5 text-[18px] font-extrabold tracking-tight', 'lg:mt-0 lg:w-72 lg:shrink-0 lg:text-[22px]' => $wide, 'text-navy-800' => $i !== 1])>{{ $program['title'] }}</h3>
                            <p class="mt-2 text-[14.5px] leading-relaxed {{ $i === 1 ? 'text-navy-800/80' : 'text-muted' }}">{{ $program['description'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif

{{-- ============ Galeri ============ --}}
@if ($albums->isNotEmpty())
    <section class="py-16 lg:py-24" aria-labelledby="galeri-h">
        <div class="container-site">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="section-no"><span>{{ $no() }}</span> Galeri</p>
                    <h2 id="galeri-h" class="display mt-3 text-[32px] leading-tight lg:text-[44px]">Momen yang kami simpan.</h2>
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

{{-- ============ Dari media sosial ============ --}}
@if ($social->isNotEmpty())
    <section class="bg-canvas py-16 lg:py-24" aria-labelledby="sosmed-h">
        <div class="container-site">
            <p class="section-no"><span>{{ $no() }}</span> Dari media sosial</p>
            <h2 id="sosmed-h" class="display mt-3 text-[32px] leading-tight lg:text-[44px]">Kabar harian dari Instagram dan Facebook sekolah.</h2>
            <x-site.social-strip :posts="$social" class="mt-10" />
        </div>
    </section>
@endif

{{-- ============ Kontak (editorial) ============ --}}
<section id="kontak" class="scroll-mt-28 py-16 lg:py-24" aria-labelledby="kontak-h">
    <div class="container-site grid gap-10 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] lg:gap-16">
        <div>
            <p class="section-no"><span>{{ $no() }}</span> Lokasi & kontak</p>
            <h2 id="kontak-h" class="display mt-3 text-[32px] leading-tight lg:text-[44px]">Kunjungi atau hubungi kami.</h2>
            <dl class="mt-10">
                <div class="rule grid gap-1 py-5 sm:grid-cols-[150px_minmax(0,1fr)]" data-reveal>
                    <dt class="text-sm font-semibold text-muted">Alamat</dt>
                    <dd class="text-[17px] font-bold leading-snug text-ink">{{ $address }}</dd>
                </div>
                @if (! empty($c['phone']))
                    <div class="rule grid gap-1 py-5 sm:grid-cols-[150px_minmax(0,1fr)]" data-reveal>
                        <dt class="text-sm font-semibold text-muted">Telepon</dt>
                        <dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $c['phone']) }}" class="text-[17px] font-bold text-navy-800 hover:underline">{{ $c['phone'] }}</a></dd>
                    </div>
                @endif
                @if (! empty($c['email']))
                    <div class="rule grid gap-1 py-5 sm:grid-cols-[150px_minmax(0,1fr)]" data-reveal>
                        <dt class="text-sm font-semibold text-muted">Email</dt>
                        <dd><a href="mailto:{{ $c['email'] }}" class="break-all text-[17px] font-bold text-navy-800 hover:underline">{{ $c['email'] }}</a></dd>
                    </div>
                @endif
                @if (! empty($c['hours']))
                    <div class="rule grid gap-1 border-b border-[#D9E0EA] py-5 sm:grid-cols-[150px_minmax(0,1fr)]" data-reveal>
                        <dt class="text-sm font-semibold text-muted">Jam belajar</dt>
                        <dd class="text-[17px] font-bold text-ink">{{ $c['hours'] }}</dd>
                    </div>
                @endif
            </dl>
        </div>
        <a href="{{ $mapsUrl }}" target="_blank" rel="noopener" class="tile-navy group flex min-h-[340px] flex-col justify-between lg:min-h-full" data-reveal>
            <div class="bg-dots pointer-events-none absolute inset-0"></div>
            {{-- Ornamen peta: garis kontur --}}
            <svg class="pointer-events-none absolute inset-0 size-full text-white/[0.07]" viewBox="0 0 400 400" preserveAspectRatio="xMidYMid slice" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.2">
                @foreach ([60, 100, 140, 180, 220, 260] as $r)<circle class="contour" style="--i:{{ $loop->index }}" pathLength="1" cx="300" cy="120" r="{{ $r }}" />@endforeach
            </svg>
            <svg class="pointer-events-none absolute inset-0 size-full" viewBox="0 0 400 400" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                <circle class="pulse" cx="300" cy="120" r="7" fill="#C9A227" />
                <circle class="pulse" style="animation-delay:1.4s" cx="300" cy="120" r="7" fill="#C9A227" />
                <circle cx="300" cy="120" r="7" fill="#E2C35A" stroke="#0F2A4A" stroke-width="3" />
            </svg>
            <div class="relative flex items-center gap-3">
                <span class="grow-line h-px w-10 bg-gold-400"></span>
                @if (isset($c['latitude']))<span class="text-xs font-semibold tracking-wider text-[#9FB0C6]">{{ $c['latitude'] }}, {{ $c['longitude'] }}</span>@endif
            </div>
            <div class="relative">
                <p class="text-sm font-bold uppercase tracking-[0.16em] text-gold-200">Petunjuk arah</p>
                <p class="mt-2 text-[26px] font-extrabold leading-tight tracking-tight lg:text-[32px]">{{ $id['name'] ?? '' }}</p>
                <span class="btn-gold mt-6 inline-flex h-12 items-center gap-2 rounded-full px-6 text-[15px] font-bold text-navy-800">Buka di Google Maps <x-ui.icon name="external" class="size-4" /></span>
            </div>
        </a>
    </div>
</section>

</x-layouts.site>
