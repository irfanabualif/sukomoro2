@props(['title', 'description' => null])
<section {{ $attributes->merge(['class' => 'border-t border-line pt-6 first-of-type:border-t-0 first-of-type:pt-0']) }}>
    <h2 class="text-[17px] font-extrabold tracking-tight text-navy-800">{{ $title }}</h2>
    @if ($description)<p class="mt-0.5 text-sm text-muted">{{ $description }}</p>@endif
    <div class="mt-5 space-y-5">{{ $slot }}</div>
</section>
