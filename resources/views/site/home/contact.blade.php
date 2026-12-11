{{-- ============ Kontak (editorial) ============ --}}
<section id="kontak" class="scroll-mt-28 py-16 lg:py-24" aria-labelledby="kontak-h">
    <div class="container-site grid gap-10 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] lg:gap-16">
        <div>
            <p class="section-no"><span>{{ $no() }}</span> {{ $section['label'] }}</p>
            <h2 id="kontak-h" class="display mt-3 text-[32px] leading-tight lg:text-[44px]">{{ $section['title'] }}</h2>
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
                <circle class="pulse" cx="300" cy="120" r="7" style="fill:var(--color-gold-500)" />
                <circle class="pulse" style="animation-delay:1.4s" cx="300" cy="120" r="7" style="fill:var(--color-gold-500)" />
                <circle cx="300" cy="120" r="7" style="fill:var(--color-gold-400);stroke:var(--color-navy-800)" stroke-width="3" />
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
