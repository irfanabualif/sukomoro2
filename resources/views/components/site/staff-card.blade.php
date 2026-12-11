@props(['person'])
<article class="group" data-reveal>
    <div class="portrait relative aspect-[4/5] overflow-hidden rounded-[22px] bg-gradient-to-br from-[#EEF2F8] to-[#D9E2EF]">
        @if ($person->photo_path)
            <img src="{{ media_url($person->photo_path) }}" alt="Foto {{ $person->name }}" class="size-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
        @else
            <span class="absolute inset-0 flex items-center justify-center text-[44px] font-extrabold tracking-tight text-navy-800/25" aria-hidden="true">{{ $person->initials() }}</span>
        @endif
        @if ($person->employment_status)
            <span class="absolute left-3 top-3 rounded-full bg-white/90 px-2.5 py-1 text-[11px] font-bold text-navy-800 backdrop-blur">{{ $person->employment_status }}</span>
        @endif
    </div>
    <h3 class="mt-3 text-[15px] font-extrabold leading-snug text-navy-800">{{ $person->name }}</h3>
    @if ($person->headline())
        <p class="mt-0.5 text-[13.5px] leading-snug text-muted">{{ $person->headline() }}</p>
    @endif
    @php $extra = $person->positions->reject(fn ($p) => str_contains((string) $person->headline(), $p->title)); @endphp
    @if ($extra->isNotEmpty())
        <p class="mt-1.5 text-[12.5px] font-semibold text-gold-700">{{ $extra->pluck('title')->implode(' · ') }}</p>
    @endif
    @if ($person->publicNip())
        <p class="mt-1 text-xs text-muted">NIP {{ $person->publicNip() }}</p>
    @endif
</article>
