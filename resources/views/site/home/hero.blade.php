{{-- ============ Hero ============ --}}
<section class="bg-navy-rich relative overflow-hidden text-white">
    <div class="bg-dots pointer-events-none absolute inset-0"></div>
    <div class="pointer-events-none absolute -right-40 -top-40 size-[560px] rounded-full bg-gold-500/10 blur-3xl"></div>
    <div class="container-site relative grid items-center gap-10 pb-16 pt-12 lg:grid-cols-[minmax(0,1.75fr)_minmax(0,1fr)] lg:pb-24 lg:pt-20">
        <div>
            @if (! empty($hero['eyebrow']))
                <p class="flex items-center gap-3 text-[13px] font-bold uppercase tracking-[0.18em] text-gold-200" data-reveal>
                    <span class="grow-line h-px w-10 bg-gold-400"></span>{{ $hero['eyebrow'] }}
                </p>
            @endif
            <h1 class="mt-6 text-[40px] font-extrabold leading-[1.02] tracking-[-0.04em] sm:text-[54px] lg:text-[62px] xl:text-[68px]" data-split style="--d:80ms">
                {{ $hero['title'] ?? $id['name'] }}
                @if (! empty($hero['highlight']))<span data-split-unit class="block bg-gradient-to-r from-gold-200 via-gold-400 to-gold-500 bg-clip-text text-transparent">{{ $hero['highlight'] }}</span>@endif
            </h1>
            @if (! empty($hero['subtitle']))
                <p class="mt-6 max-w-xl text-[16.5px] leading-relaxed text-[#D6DEE8] lg:text-lg" data-reveal style="--d:160ms">{{ $hero['subtitle'] }}</p>
            @endif
            <div class="mt-9 flex flex-wrap gap-3" data-reveal style="--d:240ms">
                <a href="{{ route('profile') }}" class="btn-gold inline-flex h-12 items-center gap-2 rounded-full px-6 text-[15px] font-bold text-navy-800">Kenali sekolah kami <x-ui.icon name="arrow-right" class="size-4" /></a>
                <a href="#kontak" class="inline-flex h-12 items-center rounded-full border border-white/40 px-6 text-[15px] font-bold text-white transition hover:bg-white/10">Lokasi & kontak</a>
            </div>
            <dl class="mt-12 grid max-w-xl grid-cols-3 divide-x divide-white/15 border-t border-white/15 pt-6" data-reveal style="--d:320ms">
                @foreach (array_filter(['NPSN' => $id['npsn'] ?? null, 'Akreditasi' => $id['accreditation'] ?? null, 'Berdiri' => $id['founded_year'] ?? null]) as $label => $value)
                    <div class="px-4 first:pl-0">
                        <dt class="text-xs uppercase tracking-[0.14em] text-[#9FB0C6]">{{ $label }}</dt>
                        <dd class="mt-1 text-[18px] font-extrabold sm:text-[22px]">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
        @if (! empty($id['logo_large_path']))
            <div class="relative mx-auto hidden w-full max-w-[380px] lg:block" aria-hidden="true" data-parallax="0.12">
                <div class="absolute inset-[8%] rounded-full bg-[radial-gradient(circle,color-mix(in_srgb,var(--color-gold-500)_35%,transparent),transparent_70%)] blur-2xl"></div>
                <img src="{{ media_url($id['logo_large_path']) }}" alt="" class="float-slow relative mx-auto w-[78%] drop-shadow-[0_30px_40px_rgb(0_0_0/0.45)]">
            </div>
        @endif
    </div>
</section>
