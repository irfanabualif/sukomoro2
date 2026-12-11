@php
    $id = setting('identity', []);
    $c = setting('contact', []);
    $sections = array_filter([
        'identitas' => 'Identitas',
        'sejarah' => ! empty($id['founded_year']) ? 'Sejarah singkat' : null,
        'visi' => setting('vision') ? 'Visi' : null,
        'misi' => setting('missions') ? 'Misi' : null,
        'tujuan' => setting('goals') ? 'Tujuan' : null,
    ]);
    $skDate = ! empty($id['sk_date']) ? \Illuminate\Support\Carbon::parse($id['sk_date'])->translatedFormat('j F Y') : null;
    $rows = array_filter([
        'Nama sekolah' => $id['name'] ?? null,
        'Jenjang' => $id['level'] ?? null,
        'Status' => $id['status'] ?? null,
        'NPSN' => $id['npsn'] ?? null,
        'Nomor statistik sekolah' => $id['nss'] ?? null,
        'Akreditasi' => $id['accreditation'] ?? null,
        'SK pendirian' => ! empty($id['sk_number']) ? 'Nomor '.$id['sk_number'].($skDate ? ', '.$skDate : '') : null,
        'Tahun berdiri' => $id['founded_year'] ?? null,
        'Waktu belajar' => $id['study_time'] ?? null,
        'Status bangunan' => $id['building'] ?? null,
        'Alamat' => collect([$c['street'] ?? null, isset($c['village']) ? 'Desa '.$c['village'] : null, isset($c['district']) ? 'Kecamatan '.$c['district'] : null, $c['regency'] ?? null, $c['province'] ?? null])->filter()->implode(', '),
        'Kode pos' => $c['postal_code'] ?? null,
        'Telepon' => $c['phone'] ?? null,
    ]);
@endphp
<x-layouts.site title="Profil Sekolah" :description="setting('vision')">
    <x-site.page-hero eyebrow="Tentang kami" title="Profil Sekolah" :lead="$id['name'].' adalah '.strtolower($id['level'] ?? 'sekolah').' '.strtolower($id['status'] ?? '').' di '.($c['district'] ?? '').', '.($c['regency'] ?? '').'.'" />

    <div class="mx-auto grid max-w-[1280px] grid-cols-[minmax(0,1fr)] gap-10 px-4 py-12 sm:px-6 lg:grid-cols-[220px_minmax(0,1fr)] lg:gap-14 lg:px-10 lg:py-16">
        {{-- Navigasi bagian --}}
        <nav aria-label="Bagian halaman" class="min-w-0 lg:sticky lg:top-40 lg:self-start">
            <ul class="-mx-4 flex gap-2 overflow-x-auto px-4 lg:mx-0 lg:flex-col lg:gap-1 lg:px-0">
                @foreach ($sections as $anchor => $label)
                    <li class="shrink-0"><a href="#{{ $anchor }}" class="flex h-10 items-center rounded-full border border-[#C9D2DE] bg-white px-4 text-sm font-semibold text-navy-800 hover:bg-canvas lg:h-11 lg:rounded-xl lg:border-0 lg:bg-transparent lg:px-3 lg:text-[15px]">{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="space-y-14 lg:space-y-16">
            <section id="identitas" class="scroll-mt-40">
                <x-site.heading eyebrow="Identitas" title="Data sekolah" />
                <dl class="card mt-6 divide-y divide-line overflow-hidden">
                    @foreach ($rows as $label => $value)
                        <div class="grid grid-cols-1 gap-1 px-5 py-3.5 sm:grid-cols-[220px_minmax(0,1fr)] sm:gap-6">
                            <dt class="text-sm font-semibold text-muted">{{ $label }}</dt>
                            <dd class="text-[15px] font-bold text-ink">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            @isset($sections['sejarah'])
                <section id="sejarah" class="scroll-mt-40">
                    <x-site.heading eyebrow="Sejarah singkat" :title="'Melayani sejak '.$id['founded_year']" />
                    <div class="mt-6 grid gap-6 md:grid-cols-[minmax(0,1fr)_240px] md:items-start">
                        @php
                            $history = $id['name'].' berdiri pada tahun '.$id['founded_year']
                                .(! empty($id['sk_number']) ? ' berdasarkan Surat Keputusan Nomor '.$id['sk_number'].($skDate ? ' tanggal '.$skDate : '') : '').'. '
                                .'Sejak awal berdiri, sekolah ini berstatus '.strtolower($id['status'] ?? 'negeri')
                                .(! empty($id['building']) ? ' dan menempati bangunan '.strtolower($id['building']) : '')
                                .(! empty($c['village']) ? ' di Desa '.$c['village'].', Kecamatan '.($c['district'] ?? '') : '').'.';
                        @endphp
                        <p class="text-[16px] leading-relaxed text-[#33465F]">{{ $history }}</p>
                        <div class="bg-navy-rich relative overflow-hidden rounded-2xl p-6 text-white">
                            <div class="bg-dots absolute inset-0"></div>
                            <p class="relative text-[44px] font-extrabold leading-none text-gold-200">{{ now()->year - (int) $id['founded_year'] }}</p>
                            <p class="relative mt-2 text-sm text-[#D6DEE8]">tahun melayani pendidikan sejak {{ $id['founded_year'] }}</p>
                        </div>
                    </div>
                </section>
            @endisset

            @isset($sections['visi'])
                <section id="visi" class="scroll-mt-40">
                    <div class="bg-navy-rich relative overflow-hidden rounded-3xl px-6 py-10 text-white sm:px-10 lg:py-12">
                        <div class="bg-dots pointer-events-none absolute inset-0"></div>
                        <p class="eyebrow relative text-gold-200!">Visi</p>
                        <p class="relative mt-4 text-[24px] font-extrabold leading-snug tracking-tight lg:text-[32px]">{{ setting('vision') }}</p>
                    </div>
                    @if (setting('vision_indicators'))
                        <h3 class="mt-8 text-lg font-extrabold text-navy-800">Indikator visi</h3>
                        <ol class="mt-4 grid gap-3 md:grid-cols-2">
                            @foreach (setting('vision_indicators') as $i => $item)
                                <li class="card flex gap-4 p-4"><span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-canvas text-sm font-extrabold text-navy-800">{{ $i + 1 }}</span><span class="text-[15px] leading-relaxed text-[#33465F]">{{ $item }}</span></li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            @endisset

            @foreach (['misi' => ['Misi', 'missions', 'Langkah untuk mewujudkan visi'], 'tujuan' => ['Tujuan', 'goals', 'Hasil yang ingin dicapai']] as $anchor => [$label, $key, $title])
                @isset($sections[$anchor])
                    <section id="{{ $anchor }}" class="scroll-mt-40">
                        <x-site.heading :eyebrow="$label" :title="$title" />
                        <ol class="mt-6 space-y-3">
                            @foreach (setting($key) as $i => $item)
                                <li class="card flex gap-4 p-5">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-gold-200 to-gold-500 font-extrabold text-navy-800">{{ $i + 1 }}</span>
                                    <span class="pt-1.5 text-[15.5px] leading-relaxed text-[#33465F]">{{ $item }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endisset
            @endforeach
        </div>
    </div>
</x-layouts.site>
