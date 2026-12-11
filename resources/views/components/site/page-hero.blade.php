@props(['eyebrow', 'title', 'lead' => null])
<section class="bg-navy-rich relative overflow-hidden text-white">
    <div class="bg-dots pointer-events-none absolute inset-0"></div>
    <div class="pointer-events-none absolute -right-32 -top-32 size-[460px] rounded-full bg-gold-500/10 blur-3xl"></div>
    <div class="container-site relative grid gap-8 py-12 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)] lg:items-end lg:py-20">
        <div>
            <nav aria-label="Lokasi halaman" class="text-sm text-[#C3CEDB]"><a href="{{ route('home') }}" class="hover:text-gold-200">Beranda</a> <span aria-hidden="true" class="mx-1.5 text-[#6F84A0]">/</span> <span class="text-white">{{ $title }}</span></nav>
            <p class="mt-8 flex items-center gap-3 text-[13px] font-bold uppercase tracking-[0.18em] text-gold-200"><span class="grow-line h-px w-10 bg-gold-400"></span>{{ $eyebrow }}</p>
            <h1 class="mt-4 text-[40px] font-extrabold leading-[1.02] tracking-[-0.04em] sm:text-[52px] lg:text-[68px]" data-split>{{ $title }}</h1>
            @if ($lead)<p class="mt-5 max-w-2xl text-[16.5px] leading-relaxed text-[#D6DEE8] lg:text-lg">{{ $lead }}</p>@endif
        </div>
        @isset($aside)
            <div>{{ $aside }}</div>
        @endisset
    </div>
</section>
