{{-- ============ Bento sekilas ============ --}}
<section class="bg-canvas py-14 lg:py-20" aria-labelledby="sekilas">
    <div class="container-site">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
            <div>
                <p class="section-no"><span>{{ $no() }}</span> {{ $section['label'] }}</p>
                <h2 id="sekilas" class="display mt-3 text-[32px] leading-tight lg:text-[44px]">{{ $section['title'] }}</h2>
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
