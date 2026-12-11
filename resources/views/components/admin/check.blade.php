@props(['name', 'label', 'checked' => false, 'help' => null])
<label {{ $attributes->merge(['class' => 'flex min-h-11 cursor-pointer items-start gap-3 rounded-xl border border-line bg-white p-4 has-checked:border-navy-700/40 has-checked:bg-[#F3F6FB]']) }}>
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="1" class="mt-0.5 size-5 shrink-0 accent-navy-800" @checked(old($name, $checked))>
    <span>
        <span class="block font-semibold text-ink">{{ $label }}</span>
        @if ($help)<span class="mt-0.5 block text-[13px] leading-snug text-muted">{{ $help }}</span>@endif
    </span>
</label>
