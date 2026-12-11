@props(['eyebrow', 'title', 'lead' => null])
<section class="bg-navy-rich relative overflow-hidden text-white">
    <div class="bg-dots pointer-events-none absolute inset-0"></div>
    <div class="absolute inset-x-0 bottom-0 h-1 bg-gradient-to-r from-gold-500 via-gold-200 to-gold-500"></div>
    <div class="relative mx-auto max-w-[1280px] px-4 py-12 sm:px-6 lg:px-10 lg:py-16">
        <nav aria-label="Lokasi halaman" class="text-sm text-[#C3CEDB]"><a href="{{ route('home') }}" class="hover:text-gold-200">Beranda</a> <span aria-hidden="true">/</span> <span class="text-white">{{ $title }}</span></nav>
        <p class="eyebrow mt-6 text-gold-200!">{{ $eyebrow }}</p>
        <h1 class="mt-3 text-[32px] font-extrabold leading-tight tracking-tight lg:text-[46px]">{{ $title }}</h1>
        @if ($lead)<p class="mt-3 max-w-2xl text-[16px] leading-relaxed text-[#D6DEE8] lg:text-lg">{{ $lead }}</p>@endif
    </div>
</section>
