@props(['eyebrow', 'title', 'lead' => null, 'dark' => false])
<div {{ $attributes->merge(['class' => 'max-w-2xl']) }}>
    <p class="eyebrow {{ $dark ? 'text-gold-200!' : '' }}">{{ $eyebrow }}</p>
    <h2 @class(['mt-3 text-[28px] font-extrabold leading-tight tracking-tight lg:text-[36px]', 'text-white' => $dark, 'text-navy-800' => ! $dark])>{{ $title }}</h2>
    @if ($lead)
        <p @class(['mt-3 text-[15.5px] leading-relaxed lg:text-base', 'text-[#D6DEE8]' => $dark, 'text-muted' => ! $dark])>{{ $lead }}</p>
    @endif
</div>
