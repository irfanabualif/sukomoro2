@props(['id', 'no', 'label', 'title' => null])
{{-- Bagian bergaya editorial: label bernomor di kiri (lengket di desktop), isi di kanan. --}}
<section id="{{ $id }}" class="rule scroll-mt-28 py-12 first:border-t-0 lg:py-16" aria-labelledby="{{ $id }}-h">
    <div class="grid gap-6 lg:grid-cols-[260px_minmax(0,1fr)] lg:gap-14">
        <div class="lg:sticky lg:top-32 lg:self-start">
            <p class="section-no"><span>{{ $no }}</span> {{ $label }}</p>
        </div>
        <div class="min-w-0">
            @if ($title)
                <h2 id="{{ $id }}-h" class="display text-[28px] leading-tight lg:text-[40px]" data-reveal>{{ $title }}</h2>
            @else
                <h2 id="{{ $id }}-h" class="sr-only">{{ $label }}</h2>
            @endif
            {{ $slot }}
        </div>
    </div>
</section>
