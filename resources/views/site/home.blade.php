@php
    $id = setting('identity', []);
    $c = setting('contact', []);
    $hero = setting('hero', []);
    $head = $positions->get('leadership')?->first();
    $vices = $positions->get('vice', collect());
    $mapsUrl = 'https://www.google.com/maps/search/?api=1&query='.urlencode($c['maps_query'] ?? ($id['name'] ?? ''));
@endphp
<x-layouts.site>
    {{-- Hero --}}
    <section class="bg-navy-rich relative overflow-hidden text-white">
        <div class="bg-dots pointer-events-none absolute inset-0"></div>
        @if (! empty($hero['image_path']))
            <img src="{{ asset('storage/'.$hero['image_path']) }}" alt="" class="absolute inset-0 size-full object-cover opacity-30 mix-blend-luminosity">
        @endif
        <div class="absolute inset-x-0 bottom-0 h-1 bg-gradient-to-r from-gold-500 via-gold-200 to-gold-500"></div>
        <div class="relative mx-auto grid max-w-[1280px] gap-10 px-4 pb-28 pt-12 sm:px-6 lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)] lg:items-center lg:px-10 lg:pb-36 lg:pt-20">
            <div>
                @if (! empty($hero['eyebrow']))
                    <span class="inline-flex rounded-full border border-gold-500/50 bg-gold-500/15 px-3.5 py-1.5 text-[13px] font-semibold text-gold-200">{{ $hero['eyebrow'] }}</span>
                @endif
                <h1 class="mt-5 text-[34px] font-extrabold leading-[1.1] tracking-tight sm:text-[44px] lg:text-[56px]">
                    {{ $hero['title'] ?? $id['name'] }}
                    @if (! empty($hero['highlight']))<span class="bg-gradient-to-r from-[#F6DE8D] via-gold-400 to-gold-500 bg-clip-text text-transparent">{{ $hero['highlight'] }}</span>@endif
                </h1>
                @if (! empty($hero['subtitle']))
                    <p class="mt-5 max-w-2xl text-[16px] leading-relaxed text-[#D6DEE8] lg:text-lg">{{ $hero['subtitle'] }}</p>
                @endif
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('profile') }}" class="btn-gold inline-flex h-12 items-center gap-2 rounded-xl px-6 text-[15px] font-bold text-navy-800">Kenali sekolah kami <x-ui.icon name="arrow-right" class="size-4" /></a>
                    <a href="#kontak" class="inline-flex h-12 items-center rounded-xl border border-white/50 px-6 text-[15px] font-bold text-white hover:bg-white/10">Lokasi & kontak</a>
                </div>
            </div>

            {{-- Kartu identitas (desktop) --}}
            <dl class="hidden rounded-3xl border border-white/15 bg-white/[0.07] p-7 backdrop-blur-sm lg:block">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-gold-200">Identitas sekolah</p>
                @foreach (array_filter([
                    'Nama sekolah' => $id['name'] ?? null,
                    'Status' => $id['status'] ?? null,
                    'Nomor statistik' => $id['nss'] ?? null,
                    'NPSN' => $id['npsn'] ?? null,
                    'Akreditasi' => $id['accreditation'] ?? null,
                    'Kecamatan' => $c['district'] ?? null,
                    'Kabupaten' => isset($c['regency']) ? \Illuminate\Support\Str::after($c['regency'], 'Kabupaten ') : null,
                ]) as $label => $value)
                    <div class="flex items-baseline justify-between gap-4 border-b border-white/10 py-3 last:border-0">
                        <dt class="text-sm text-[#C3CEDB]">{{ $label }}</dt>
                        <dd class="text-right text-[15px] font-bold">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- Angka sekolah --}}
    <div class="relative mx-auto -mt-16 max-w-[1280px] px-4 sm:px-6 lg:-mt-20 lg:px-10">
        <div class="relative grid grid-cols-2 overflow-hidden rounded-2xl border border-[#E6EBF2] bg-gradient-to-b from-white to-[#F6F8FC] shadow-[0_18px_40px_rgb(15_42_74/0.14)] lg:grid-cols-4">
            <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-navy-800 via-navy-500 to-gold-500"></div>
            @foreach (array_filter([
                [$id['founded_year'] ?? null, 'Tahun berdiri'],
                [$teachers->count() ?: null, 'Guru'],
                [$staffCount ?: null, 'Tenaga kependidikan'],
                [$id['status'] ?? null, 'Status sekolah'],
            ], fn ($s) => $s[0]) as [$value, $label])
                <div class="border-line px-5 py-6 even:border-l lg:border-l lg:px-8 lg:py-7 lg:first:border-l-0 [&:nth-child(n+4)]:border-t lg:[&:nth-child(n+4)]:border-t-0">
                    <p class="text-[28px] font-extrabold leading-none text-navy-800 lg:text-[34px]">{{ $value }}</p>
                    <p class="mt-2 text-sm text-muted">{{ $label }}</p>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Visi & kepala sekolah --}}
    <section class="py-16 lg:py-24">
        <div class="mx-auto grid max-w-[1280px] items-center gap-10 px-4 sm:px-6 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)] lg:gap-16 lg:px-10">
            @if ($head?->staffMember)
                <div class="relative pb-5 pr-5">
                    <div class="bg-navy-rich absolute bottom-0 right-0 h-[85%] w-[85%] overflow-hidden rounded-3xl"><div class="bg-dots absolute inset-0"></div></div>
                    <div class="card relative flex flex-col items-center px-6 py-10 text-center sm:px-10">
                        <x-site.person :person="$head->staffMember" size="lg" class="size-32! text-[38px]!" />
                        <p class="eyebrow mt-6">{{ $head->title }}</p>
                        <p class="mt-2 text-[22px] font-extrabold text-navy-800">{{ $head->staffMember->name }}</p>
                        @if ($head->staffMember->education)
                            <p class="mt-1 text-sm text-muted">{{ $head->staffMember->education }}</p>
                        @endif
                    </div>
                </div>
            @endif
            <div>
                <p class="eyebrow">Visi sekolah</p>
                <blockquote class="mt-5">
                    <x-ui.icon name="quote" class="mb-2 size-10 text-gold-500/50" />
                    <p class="text-[24px] font-extrabold leading-snug tracking-tight text-navy-800 lg:text-[32px]">{{ setting('vision') }}</p>
                </blockquote>
                <p class="mt-6 text-[15.5px] leading-relaxed text-muted">Visi ini dijabarkan dalam {{ count(setting('missions', [])) }} misi dan {{ count(setting('goals', [])) }} tujuan sekolah.</p>
                <a href="{{ route('profile') }}#misi" class="mt-5 inline-flex items-center gap-2 border-b-2 border-gold-500 pb-1 text-[15px] font-bold text-navy-800">Baca misi & tujuan <x-ui.icon name="arrow-right" class="size-4" /></a>
            </div>
        </div>
    </section>

    {{-- Struktur & guru --}}
    <section class="relative overflow-hidden bg-gradient-to-b from-[#F5F7FA] to-[#E9EFF6] py-16 lg:py-24">
        <div class="mx-auto max-w-[1280px] px-4 sm:px-6 lg:px-10">
            <x-site.heading eyebrow="Struktur organisasi" title="Guru & tenaga kependidikan" :lead="$teachers->count().' guru dan '.$staffCount.' tenaga kependidikan melayani murid setiap hari.'" />

            @if ($head?->staffMember && $vices->isNotEmpty())
                <div class="mt-10 flex flex-col items-center">
                    <div class="flex items-center gap-3 rounded-2xl bg-gradient-to-br from-navy-800 to-navy-600 py-3 pl-3 pr-6 text-white shadow-[0_12px_28px_rgb(15_42_74/0.25)]">
                        <x-site.person :person="$head->staffMember" size="sm" />
                        <div><p class="font-bold">{{ $head->staffMember->name }}</p><p class="text-[13px] text-gold-200">{{ $head->title }}</p></div>
                    </div>
                    <div class="hidden h-6 w-0.5 bg-[#9FB0C6] md:block"></div>
                    <div class="hidden h-0.5 w-[76%] bg-[#9FB0C6] md:block"></div>
                    <div class="mt-4 grid w-full grid-cols-2 gap-3 md:mt-0 md:grid-cols-4 md:gap-5">
                        @foreach ($vices as $v)
                            <div class="flex flex-col items-center">
                                <div class="hidden h-5 w-0.5 bg-[#9FB0C6] md:block"></div>
                                <div class="w-full rounded-xl border border-line border-t-[3px] border-t-gold-500 bg-white px-3 py-3.5 text-center shadow-[0_6px_16px_rgb(15_42_74/0.06)]">
                                    <p class="text-[14px] font-bold leading-snug text-navy-800">{{ $v->holderName() }}</p>
                                    <p class="mt-0.5 text-[12.5px] text-muted">{{ $v->title }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="mt-12 grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 xl:grid-cols-6">
                @foreach ($teachers->reject(fn ($t) => $t->is($head?->staffMember))->take(6) as $t)
                    <x-site.staff-card :person="$t" />
                @endforeach
            </div>
            <div class="mt-10 text-center">
                <a href="{{ route('staff') }}" class="inline-flex h-12 items-center gap-2 rounded-xl border border-[#C9D2DE] bg-white px-6 text-[15px] font-bold text-navy-800 hover:bg-canvas">Lihat semua guru & karyawan <x-ui.icon name="arrow-right" class="size-4" /></a>
            </div>
        </div>
    </section>

    {{-- Program --}}
    @if (setting('programs'))
        <section id="program" class="scroll-mt-28 py-16 lg:py-24">
            <div class="mx-auto max-w-[1280px] px-4 sm:px-6 lg:px-10">
                <x-site.heading eyebrow="Program sekolah" title="Pembiasaan & kegiatan rutin" lead="Kegiatan yang membentuk karakter murid di luar jam pelajaran utama." />
                <div class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 lg:gap-5">
                    @foreach (setting('programs') as $program)
                        <article class="card group flex gap-4 p-6">
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-gold-50 to-[#F3DF9E] text-gold-700"><x-ui.icon :name="$program['icon'] ?? 'sparkle'" class="size-6" /></span>
                            <div>
                                <h3 class="text-[16.5px] font-extrabold text-navy-800">{{ $program['title'] }}</h3>
                                <p class="mt-1.5 text-[14.5px] leading-relaxed text-muted">{{ $program['description'] }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Jumat Bermakna --}}
    @if (setting('jumat_bermakna'))
        <section class="mx-auto max-w-[1280px] px-4 sm:px-6 lg:px-10">
            <div class="bg-navy-rich relative overflow-hidden rounded-3xl px-6 py-10 text-white shadow-[0_24px_48px_rgb(15_42_74/0.25)] sm:px-10 lg:px-14 lg:py-12">
                <div class="bg-dots pointer-events-none absolute inset-0"></div>
                <div class="relative grid gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)] lg:items-center">
                    <x-site.heading dark eyebrow="Setiap Jumat" title="Jumat Bermakna" lead="Tema bergilir setiap pekan dalam satu bulan." />
                    <ol class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach (setting('jumat_bermakna') as $i => $theme)
                            <li class="flex items-center gap-3 rounded-2xl border border-white/15 bg-white/[0.07] px-4 py-3.5">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-gold-200 to-gold-500 text-sm font-extrabold text-navy-800">{{ $i + 1 }}</span>
                                <span><span class="block text-xs text-[#C3CEDB]">Jumat ke-{{ $i + 1 }}</span><span class="font-bold">{{ $theme }}</span></span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </section>
    @endif

    {{-- Kontak --}}
    <section id="kontak" class="scroll-mt-28 py-16 lg:py-24">
        <div class="mx-auto grid max-w-[1280px] gap-8 px-4 sm:px-6 lg:grid-cols-2 lg:gap-14 lg:px-10">
            <div>
                <x-site.heading eyebrow="Lokasi & kontak" title="Kunjungi atau hubungi kami" />
                <ul class="mt-8 space-y-5">
                    <li class="flex gap-4">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-canvas text-navy-800"><x-ui.icon name="pin" /></span>
                        <span><span class="block text-sm font-semibold text-muted">Alamat</span><span class="block text-[16px] font-bold text-ink">{{ collect([$c['street'] ?? null, isset($c['village']) ? 'Desa '.$c['village'] : null, isset($c['district']) ? 'Kecamatan '.$c['district'] : null, $c['regency'] ?? null, trim(($c['province'] ?? '').' '.($c['postal_code'] ?? ''))])->filter()->implode(', ') }}</span></span>
                    </li>
                    @if (! empty($c['phone']))
                        <li class="flex gap-4">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-canvas text-navy-800"><x-ui.icon name="call" /></span>
                            <span><span class="block text-sm font-semibold text-muted">Telepon</span><a href="tel:{{ preg_replace('/[^0-9+]/', '', $c['phone']) }}" class="block text-[16px] font-bold text-navy-800 hover:underline">{{ $c['phone'] }}</a></span>
                        </li>
                    @endif
                    @if (! empty($c['hours']))
                        <li class="flex gap-4">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-canvas text-navy-800"><x-ui.icon name="clock" /></span>
                            <span><span class="block text-sm font-semibold text-muted">Jam belajar</span><span class="block text-[16px] font-bold text-ink">{{ $c['hours'] }}</span></span>
                        </li>
                    @endif
                </ul>
            </div>
            <a href="{{ $mapsUrl }}" target="_blank" rel="noopener" class="bg-navy-rich group relative flex min-h-[280px] flex-col justify-end overflow-hidden rounded-3xl p-7 text-white">
                <div class="bg-dots pointer-events-none absolute inset-0"></div>
                <x-ui.icon name="pin" class="absolute right-8 top-8 size-20 text-gold-500/30" />
                <span class="relative text-xs font-bold uppercase tracking-[0.14em] text-gold-200">Petunjuk arah</span>
                <span class="relative mt-2 text-[22px] font-extrabold leading-snug">{{ $id['name'] ?? '' }}</span>
                <span class="relative mt-1 text-[#D6DEE8]">{{ collect([$c['village'] ?? null, $c['district'] ?? null])->filter()->implode(', ') }}</span>
                <span class="btn-gold relative mt-5 inline-flex h-12 w-fit items-center gap-2 rounded-xl px-5 text-[15px] font-bold text-navy-800">Buka di Google Maps <x-ui.icon name="external" class="size-4" /></span>
            </a>
        </div>
    </section>
</x-layouts.site>
