{{-- ============ Dari media sosial ============ --}}
@if ($social->isNotEmpty())
    <section class="bg-canvas py-16 lg:py-24" aria-labelledby="sosmed-h">
        <div class="container-site">
            <p class="section-no"><span>{{ $no() }}</span> {{ $section['label'] }}</p>
            <h2 id="sosmed-h" class="display mt-3 text-[32px] leading-tight lg:text-[44px]">{{ $section['title'] }}</h2>
            <x-site.social-strip :posts="$social" class="mt-10" />
        </div>
    </section>
@endif
