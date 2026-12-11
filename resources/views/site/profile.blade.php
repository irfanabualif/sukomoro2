@php
    $id = setting('identity', []);
    $c = setting('contact', []);
    $welcome = setting('welcome', []);
    $stats = setting('stats', []);
    $fac = setting('facilities', []);
    $head = \App\Models\OrgPosition::with('staffMember')->where('group', 'leadership')->orderBy('sort_order')->first();
    $skDate = ! empty($id['sk_date']) ? \Illuminate\Support\Carbon::parse($id['sk_date'])->translatedFormat('j F Y') : null;
    $address = collect([$c['street'] ?? null, isset($c['village']) ? 'Desa '.$c['village'] : null, isset($c['district']) ? 'Kecamatan '.$c['district'] : null, $c['regency'] ?? null, $c['province'] ?? null])->filter()->implode(', ');
    $rows = array_filter([
        'Nama sekolah' => $id['name'] ?? null,
        'NPSN' => $id['npsn'] ?? null,
        'Jenjang' => $id['level'] ?? null,
        'Status' => $id['status'] ?? null,
        'Akreditasi' => $id['accreditation'] ?? null,
        'Nomor statistik sekolah' => $id['nss'] ?? null,
        'SK pendirian' => ! empty($id['sk_number']) ? 'Nomor '.$id['sk_number'].($skDate ? ', '.$skDate : '') : null,
        'Penyelenggaraan' => $id['study_time'] ?? null,
        'Alamat' => $address ?: null,
        'Kode pos' => $c['postal_code'] ?? null,
        'Telepon' => $c['phone'] ?? null,
        'Email' => $c['email'] ?? null,
    ]);
    $students = (int) ($stats['students_male'] ?? 0) + (int) ($stats['students_female'] ?? 0);
    $facts = array_filter([
        [$students ?: null, 'peserta didik'],
        [$stats['study_groups'] ?? null, 'rombongan belajar'],
        [$fac['classrooms'] ?? null, 'ruang kelas'],
        [$fac['laboratories'] ?? null, 'laboratorium'],
        [$fac['libraries'] ?? null, 'perpustakaan'],
        [! empty($fac['land_area_m2']) ? number_format($fac['land_area_m2'], 0, ',', '.') : null, 'm² luas tanah'],
    ], fn ($f) => $f[0]);
    $chapters = array_filter([
        'sambutan' => ! empty($welcome['paragraphs']) ? 'Sambutan' : null,
        'identitas' => 'Identitas',
        'sejarah' => ! empty($id['founded_year']) ? 'Sejarah' : null,
        'visi' => setting('vision') ? 'Visi' : null,
        'misi' => setting('missions') ? 'Misi' : null,
        'tujuan' => setting('goals') ? 'Tujuan' : null,
        'sarana' => $facts ? 'Sarana' : null,
    ]);
    $no = fn ($key) => str_pad(array_search($key, array_keys($chapters)) + 1, 2, '0', STR_PAD_LEFT);
@endphp
<x-layouts.site title="Profil Sekolah" :description="setting('vision')">
    <x-site.page-hero eyebrow="Tentang kami" title="Profil Sekolah" :lead="($id['name'] ?? '').' adalah '.strtolower($id['level'] ?? 'sekolah').' '.strtolower($id['status'] ?? '').' di Kecamatan '.($c['district'] ?? '').', '.($c['regency'] ?? '').', berdiri sejak '.($id['founded_year'] ?? '').'.'">
        <x-slot:aside>
            <dl class="grid grid-cols-3 divide-x divide-white/15 border-t border-white/15 pt-6 lg:border-0 lg:pt-0">
                @foreach (array_filter(['NPSN' => $id['npsn'] ?? null, 'Akreditasi' => $id['accreditation'] ?? null, 'Berdiri' => $id['founded_year'] ?? null]) as $label => $value)
                    <div class="px-4 first:pl-0"><dt class="text-xs uppercase tracking-[0.14em] text-[#9FB0C6]">{{ $label }}</dt><dd class="mt-1 text-[20px] font-extrabold lg:text-[24px]">{{ $value }}</dd></div>
                @endforeach
            </dl>
        </x-slot:aside>
    </x-site.page-hero>

    {{-- Navigasi bab --}}
    <nav aria-label="Bagian halaman" class="sticky top-[68px] z-30 border-b border-line bg-white/90 backdrop-blur-md lg:top-[84px]">
        <ul class="swipe container-site flex gap-1 overflow-x-auto py-2.5">
            @foreach ($chapters as $anchor => $label)
                <li class="shrink-0"><a href="#{{ $anchor }}" class="inline-flex h-10 items-center gap-2 rounded-full px-4 text-sm font-semibold text-[#33465F] hover:bg-canvas hover:text-navy-800"><span class="text-xs font-extrabold text-gold-700">{{ $no($anchor) }}</span>{{ $label }}</a></li>
            @endforeach
        </ul>
    </nav>

    <div class="container-site pb-16 lg:pb-24">
        @isset($chapters['sambutan'])
            <x-site.chapter id="sambutan" :no="$no('sambutan')" label="Sambutan kepala sekolah" :title="$welcome['heading'] ?? null">
                <div class="mt-8 grid gap-10 xl:grid-cols-[minmax(0,1fr)_260px]">
                    <div class="space-y-5 text-[17px] leading-[1.8] text-[#2C3E56]">
                        @if (! empty($welcome['greeting']))<p class="font-semibold text-navy-800" data-reveal>{{ $welcome['greeting'] }}</p>@endif
                        @foreach ($welcome['paragraphs'] as $paragraph)
                            <p data-reveal @if ($loop->first) class="first-letter:float-left first-letter:mr-3 first-letter:mt-1 first-letter:text-[64px] first-letter:font-extrabold first-letter:leading-[0.8] first-letter:text-navy-800" @endif>{{ $paragraph }}</p>
                        @endforeach
                        @if (! empty($welcome['closing']))<p class="font-semibold text-navy-800" data-reveal>{{ $welcome['closing'] }}</p>@endif
                    </div>
                    @if ($head?->staffMember)
                        <figure class="xl:pt-2" data-reveal>
                            <div class="relative aspect-[4/5] overflow-hidden rounded-[28px] bg-gradient-to-br from-navy-600 to-navy-800">
                                @if ($head->staffMember->photo_path)
                                    <img src="{{ media_url($head->staffMember->photo_path) }}" alt="Foto {{ $head->staffMember->name }}" class="size-full object-cover">
                                @else
                                    <div class="bg-dots absolute inset-0"></div>
                                    <span class="absolute inset-0 flex items-center justify-center text-[64px] font-extrabold text-gold-200/90" aria-hidden="true">{{ $head->staffMember->initials() }}</span>
                                @endif
                            </div>
                            <figcaption class="mt-4">
                                <p class="text-[17px] font-extrabold text-navy-800">{{ $head->staffMember->name }}</p>
                                <p class="text-sm text-muted">{{ $head->title }} {{ $id['name'] ?? '' }}</p>
                            </figcaption>
                        </figure>
                    @endif
                </div>
            </x-site.chapter>
        @endisset

        <x-site.chapter id="identitas" :no="$no('identitas')" label="Identitas" title="Data sekolah">
            <dl class="mt-8">
                @foreach ($rows as $label => $value)
                    <div class="grid gap-1 border-b border-[#E3E8EF] py-4 first:border-t sm:grid-cols-[220px_minmax(0,1fr)] sm:gap-6">
                        <dt class="text-sm font-semibold text-muted">{{ $label }}</dt>
                        <dd class="break-words text-[16px] font-bold text-ink">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
            @if (! empty($stats['source']))
                <p class="mt-4 text-sm text-muted">Sebagian data mengacu pada <a href="{{ $stats['source_url'] }}" target="_blank" rel="noopener" class="underline underline-offset-4 hover:text-navy-800">{{ $stats['source'] }}</a>, {{ $stats['period'] ?? '' }}.</p>
            @endif
        </x-site.chapter>

        @isset($chapters['sejarah'])
            @php
                $history = ($id['name'] ?? '').' berdiri pada tahun '.$id['founded_year']
                    .(! empty($id['sk_number']) ? ' berdasarkan Surat Keputusan Nomor '.$id['sk_number'].($skDate ? ' tanggal '.$skDate : '') : '').'. '
                    .'Sejak awal berdiri, sekolah ini berstatus '.strtolower($id['status'] ?? 'negeri')
                    .(! empty($id['building']) ? ' dan menempati bangunan '.strtolower($id['building']) : '')
                    .(! empty($c['village']) ? ' di Desa '.$c['village'].', Kecamatan '.($c['district'] ?? '') : '').'.';
            @endphp
            <x-site.chapter id="sejarah" :no="$no('sejarah')" label="Sejarah singkat" :title="'Melayani sejak '.$id['founded_year'].'.'">
                <div class="mt-8 grid gap-8 md:grid-cols-[minmax(0,1fr)_220px] md:items-end">
                    <p class="text-[17px] leading-[1.8] text-[#2C3E56]" data-reveal>{{ $history }}</p>
                    <p class="md:text-right" data-reveal>
                        <span class="block text-[88px] font-extrabold leading-none tracking-[-0.05em] text-navy-800" data-count="{{ now()->year - (int) $id['founded_year'] }}">{{ now()->year - (int) $id['founded_year'] }}</span>
                        <span class="text-sm font-semibold text-muted">tahun melayani pendidikan</span>
                    </p>
                </div>
            </x-site.chapter>
        @endisset

        @isset($chapters['visi'])
            <x-site.chapter id="visi" :no="$no('visi')" label="Visi">
                <blockquote class="relative" data-reveal>
                    <span class="absolute -left-2 -top-8 select-none text-[120px] font-extrabold leading-none text-gold-500/25" aria-hidden="true">&ldquo;</span>
                    <p class="relative text-[26px] font-extrabold leading-[1.25] tracking-[-0.03em] text-navy-800 lg:text-[40px]">{{ setting('vision') }}</p>
                </blockquote>
                @if (setting('vision_indicators'))
                    <h3 class="mt-12 text-sm font-bold uppercase tracking-[0.14em] text-muted">Indikator visi</h3>
                    <ol class="mt-4 grid gap-x-10 md:grid-cols-2">
                        @foreach (setting('vision_indicators') as $i => $item)
                            <li class="flex gap-4 border-t border-[#E3E8EF] py-4" data-reveal style="--d:{{ ($i % 2) * 60 }}ms">
                                <span class="w-7 shrink-0 text-sm font-extrabold text-gold-700">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="text-[15.5px] leading-relaxed text-[#2C3E56]">{{ $item }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-site.chapter>
        @endisset

        @foreach (['misi' => ['Misi', 'missions', 'Langkah untuk mewujudkan visi.'], 'tujuan' => ['Tujuan', 'goals', 'Hasil yang ingin dicapai.']] as $anchor => [$label, $key, $title])
            @isset($chapters[$anchor])
                <x-site.chapter :id="$anchor" :no="$no($anchor)" :label="$label" :title="$title">
                    <ol class="mt-8">
                        @foreach (setting($key) as $i => $item)
                            <li class="grid grid-cols-[56px_minmax(0,1fr)] gap-4 border-t border-[#E3E8EF] py-5 sm:grid-cols-[80px_minmax(0,1fr)]" data-reveal>
                                <span class="text-[34px] font-extrabold leading-none tracking-tight text-navy-800/15 sm:text-[44px]">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="pt-1 text-[16.5px] leading-relaxed text-[#2C3E56] sm:text-[17px]">{{ $item }}</span>
                            </li>
                        @endforeach
                    </ol>
                </x-site.chapter>
            @endisset
        @endforeach

        @isset($chapters['sarana'])
            <x-site.chapter id="sarana" :no="$no('sarana')" label="Sarana & data" title="Sekolah dalam angka.">
                <dl class="mt-8 grid grid-cols-2 gap-x-6 sm:grid-cols-3">
                    @foreach ($facts as [$value, $label])
                        <div class="border-t border-[#E3E8EF] py-6" data-reveal style="--d:{{ ($loop->index % 3) * 60 }}ms">
                            <dd class="text-[40px] font-extrabold leading-none tracking-tight text-navy-800 lg:text-[52px]">{{ $value }}</dd>
                            <dt class="mt-2 text-sm font-semibold text-muted">{{ $label }}</dt>
                        </div>
                    @endforeach
                </dl>
                @if (! empty($fac['electricity']) || ! empty($fac['internet']))
                    <p class="mt-4 text-sm text-muted">Listrik {{ $fac['electricity'] ?? '-' }} · Internet {{ strtolower($fac['internet'] ?? '-') }}@if (! empty($stats['period'])) · {{ $stats['period'] }}@endif</p>
                @endif
            </x-site.chapter>
        @endisset
    </div>
</x-layouts.site>
