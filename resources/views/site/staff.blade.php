@php
    $head = $positions->get('leadership')?->first();
    $committee = $positions->get('committee')?->first();
    $vices = $positions->get('vice', collect());
    $groups = array_filter([
        'homeroom' => 'Wali kelas',
        'counselor' => 'Guru pembimbing',
        'administration' => 'Tata usaha',
    ], fn ($k) => $positions->has($k), ARRAY_FILTER_USE_KEY);
    $name = setting('identity.name');
@endphp
<x-layouts.site title="Guru & Karyawan" :description="'Struktur organisasi, '.$teachers->count().' guru, dan '.$administrative->count().' tenaga kependidikan '.$name.'.'">
    <x-site.page-hero eyebrow="Struktur organisasi" title="Guru & Karyawan" :lead="'Pendidik dan tenaga kependidikan yang melayani murid '.$name.' setiap hari.'">
        <x-slot:aside>
            <dl class="grid grid-cols-2 divide-x divide-white/15 border-t border-white/15 pt-6 lg:border-0 lg:pt-0">
                <div class="pr-4"><dt class="text-xs uppercase tracking-[0.14em] text-[#9FB0C6]">Guru</dt><dd class="mt-1 text-[36px] font-extrabold leading-none" data-count="{{ $teachers->count() }}">{{ $teachers->count() }}</dd></div>
                <div class="pl-6"><dt class="text-xs uppercase tracking-[0.14em] text-[#9FB0C6]">Tenaga kependidikan</dt><dd class="mt-1 text-[36px] font-extrabold leading-none" data-count="{{ $administrative->count() }}">{{ $administrative->count() }}</dd></div>
            </dl>
        </x-slot:aside>
    </x-site.page-hero>

    <div class="container-site pb-16 lg:pb-24">
        {{-- 01 Pimpinan --}}
        <x-site.chapter id="pimpinan" no="01" label="Pimpinan" title="Struktur organisasi sekolah.">
            <div class="mt-8 grid gap-4 md:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
                @if ($head)
                    <div class="tile-navy flex items-center gap-5" data-reveal>
                        <div class="bg-dots pointer-events-none absolute inset-0"></div>
                        @if ($head->staffMember)<x-site.person :person="$head->staffMember" size="lg" class="relative" />@endif
                        <div class="relative">
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-gold-200">{{ $head->title }}</p>
                            <p class="mt-1 text-[22px] font-extrabold leading-tight lg:text-[26px]">{{ $head->holderName() }}</p>
                            @if ($head->staffMember?->education)<p class="mt-1 text-sm text-[#C3CEDB]">{{ $head->staffMember->education }}</p>@endif
                        </div>
                    </div>
                @endif
                @if ($committee)
                    <div class="tile flex flex-col justify-center border-2 border-dashed border-[#C9D2DE]" data-reveal style="--d:80ms">
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-muted">{{ $committee->title }}</p>
                        <p class="mt-1 text-[20px] font-extrabold text-navy-800">{{ $committee->holderName() }}</p>
                        <p class="mt-1 text-sm text-muted">Mitra sekolah dari unsur orang tua dan masyarakat</p>
                    </div>
                @endif
            </div>

            @if ($vices->isNotEmpty())
                <h3 class="mt-12 text-sm font-bold uppercase tracking-[0.14em] text-muted">Kepala urusan</h3>
                <ul class="mt-3 grid sm:grid-cols-2">
                    @foreach ($vices as $v)
                        <li class="flex items-center gap-4 border-t border-[#E3E8EF] py-4 pr-4" data-reveal style="--d:{{ ($loop->index % 2) * 60 }}ms">
                            <span class="w-8 text-[13px] font-extrabold text-gold-700">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <div><p class="text-[16px] font-extrabold text-navy-800">{{ $v->holderName() }}</p><p class="text-sm text-muted">{{ $v->title }}</p></div>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($groups)
                <div class="mt-12 grid gap-10 md:grid-cols-3">
                    @foreach ($groups as $key => $label)
                        <div data-reveal style="--d:{{ $loop->index * 80 }}ms">
                            <h3 class="text-sm font-bold uppercase tracking-[0.14em] text-muted">{{ $label }}</h3>
                            <dl class="mt-3">
                                @foreach ($positions->get($key) as $p)
                                    <div class="border-t border-[#E3E8EF] py-3">
                                        <dt class="text-[13px] text-muted">{{ $p->title }}</dt>
                                        <dd class="text-[15px] font-bold text-ink">{{ $p->holderName() }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-site.chapter>

        {{-- 02 Guru, 03 Tendik --}}
        @foreach ([['guru', '02', 'Guru', 'Pendidik dan mata pelajaran yang diampu.', $teachers], ['tendik', '03', 'Tenaga kependidikan', 'Tata usaha, perpustakaan, dan pelaksana.', $administrative]] as [$anchor, $no, $label, $title, $people])
            @continue($people->isEmpty())
            <x-site.chapter :id="$anchor" :no="$no" :label="$label.' · '.$people->count()" :title="$title">
                <div class="mt-8 grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3 xl:grid-cols-4">
                    @foreach ($people as $person)
                        <x-site.staff-card :person="$person" style="--d:{{ ($loop->index % 4) * 60 }}ms" />
                    @endforeach
                </div>
            </x-site.chapter>
        @endforeach
    </div>
</x-layouts.site>
