@php
    $head = $positions->get('leadership')?->first();
    $committee = $positions->get('committee')?->first();
    $groups = [
        'homeroom' => ['Wali kelas', 'users'],
        'counselor' => ['Guru pembimbing', 'award'],
        'administration' => ['Tata usaha', 'building'],
    ];
@endphp
<x-layouts.site title="Guru & Karyawan" :description="'Struktur organisasi, '.$teachers->count().' guru, dan '.$administrative->count().' tenaga kependidikan '.setting('identity.name').'.'">
    <x-site.page-hero eyebrow="Struktur organisasi" title="Guru & Karyawan" :lead="$teachers->count().' guru dan '.$administrative->count().' tenaga kependidikan yang melayani murid '.setting('identity.name').'.'" />

    {{-- Bagan --}}
    <section class="bg-gradient-to-b from-[#F5F7FA] to-[#E9EFF6] py-14 lg:py-20">
        <div class="mx-auto max-w-[1280px] px-4 sm:px-6 lg:px-10">
            <div class="flex flex-col items-center gap-4 md:flex-row md:items-stretch md:justify-center md:gap-6">
                @if ($head)
                    <div class="flex items-center gap-4 rounded-2xl bg-gradient-to-br from-navy-800 to-navy-600 py-4 pl-4 pr-7 text-white shadow-[0_12px_28px_rgb(15_42_74/0.25)]">
                        @if ($head->staffMember)<x-site.person :person="$head->staffMember" />@endif
                        <div><p class="text-[13px] font-bold uppercase tracking-wide text-gold-200">{{ $head->title }}</p><p class="text-[17px] font-extrabold">{{ $head->holderName() }}</p></div>
                    </div>
                @endif
                @if ($committee)
                    <div class="flex items-center rounded-2xl border-2 border-dashed border-[#9FB0C6] bg-white/70 px-6 py-4">
                        <div><p class="text-[13px] font-bold uppercase tracking-wide text-muted">{{ $committee->title }}</p><p class="text-[16px] font-extrabold text-navy-800">{{ $committee->holderName() }}</p></div>
                    </div>
                @endif
            </div>

            @if ($positions->has('vice'))
                <div class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-5">
                    @foreach ($positions->get('vice') as $v)
                        <div class="rounded-xl border border-line border-t-[3px] border-t-gold-500 bg-white px-4 py-4 text-center shadow-[0_6px_16px_rgb(15_42_74/0.06)]">
                            <p class="text-[12.5px] font-bold uppercase tracking-wide text-gold-700">{{ $v->title }}</p>
                            <p class="mt-1 text-[15px] font-bold leading-snug text-navy-800">{{ $v->holderName() }}</p>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="mt-6 grid gap-4 md:grid-cols-3">
                @foreach ($groups as $key => [$label, $icon])
                    @continue(! $positions->has($key))
                    <div class="card p-5">
                        <p class="flex items-center gap-2 text-[15px] font-extrabold text-navy-800"><x-ui.icon :name="$icon" class="size-5 text-gold-700" />{{ $label }}</p>
                        <ul class="mt-3 divide-y divide-line">
                            @foreach ($positions->get($key) as $p)
                                <li class="flex items-baseline justify-between gap-4 py-2.5 text-sm">
                                    <span class="text-muted">{{ $p->title }}</span>
                                    <span class="text-right font-bold text-ink">{{ $p->holderName() }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Daftar --}}
    @foreach ([['guru', 'Guru', 'Pendidik dan mata pelajaran yang diampu', $teachers], ['tendik', 'Tenaga kependidikan', 'Tata usaha, perpustakaan, dan pelaksana', $administrative]] as [$anchor, $eyebrow, $title, $people])
        @continue($people->isEmpty())
        <section id="{{ $anchor }}" class="py-14 lg:py-20 {{ $loop->last ? 'bg-canvas' : '' }}">
            <div class="mx-auto max-w-[1280px] px-4 sm:px-6 lg:px-10">
                <x-site.heading :eyebrow="$eyebrow.' · '.$people->count().' orang'" :title="$title" />
                <div @class(['mt-8 grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4', 'xl:grid-cols-6' => $anchor === 'guru', 'xl:grid-cols-5' => $anchor !== 'guru'])>
                    @foreach ($people as $person)
                        <x-site.staff-card :person="$person" />
                    @endforeach
                </div>
            </div>
        </section>
    @endforeach
</x-layouts.site>
