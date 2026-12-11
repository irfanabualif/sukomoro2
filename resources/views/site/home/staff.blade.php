{{-- ============ Guru & struktur (editorial) ============ --}}
<section class="py-16 lg:py-24" aria-labelledby="guru">
    <div class="container-site grid grid-cols-[minmax(0,1fr)] gap-12 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.6fr)] lg:gap-16">
        <div class="lg:sticky lg:top-32 lg:self-start">
            <p class="section-no"><span>{{ $no() }}</span> {{ $section['label'] }}</p>
            <h2 id="guru" class="display mt-3 text-[32px] leading-tight lg:text-[44px]">{{ $section['title'] }}</h2>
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
