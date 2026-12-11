{{-- ============ Program (bento) ============ --}}
@if (setting('programs'))
    @php
        $programs = collect(setting('programs'));
        $jumat = setting('jumat_bermakna', []);
    @endphp
    <section id="program" class="scroll-mt-28 bg-canvas py-16 lg:py-24" aria-labelledby="program-h">
        <div class="container-site">
            <p class="section-no"><span>{{ $no() }}</span> {{ $section['label'] }}</p>
            <h2 id="program-h" class="display mt-3 max-w-3xl text-[32px] leading-tight lg:text-[44px]">{{ $section['title'] }}</h2>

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
