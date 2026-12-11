@props(['person'])
<article class="card flex h-full flex-col items-center p-5 text-center transition hover:-translate-y-0.5 hover:shadow-[0_14px_30px_rgb(15_42_74/0.10)]">
    <x-site.person :person="$person" size="lg" />
    <h3 class="mt-4 text-[15.5px] font-extrabold leading-snug text-navy-800">{{ $person->name }}</h3>
    @if ($person->headline())
        <p class="mt-1 text-sm leading-snug text-muted">{{ $person->headline() }}</p>
    @endif
    <div class="mt-auto flex flex-wrap justify-center gap-1.5 pt-3">
        @foreach ($person->positions->reject(fn ($p) => str_contains((string) $person->headline(), $p->title)) as $pos)
            <span class="rounded-full bg-gold-50 px-2.5 py-1 text-[11.5px] font-bold text-gold-700">{{ $pos->title }}</span>
        @endforeach
        @if ($person->employment_status)
            <span class="rounded-full bg-canvas px-2.5 py-1 text-[11.5px] font-bold text-navy-700">{{ $person->employment_status }}</span>
        @endif
    </div>
    @if ($person->publicNip())
        <p class="mt-2 text-xs text-muted">NIP {{ $person->publicNip() }}</p>
    @endif
</article>
