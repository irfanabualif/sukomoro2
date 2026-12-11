@props(['name', 'label', 'value' => null, 'rows' => 4, 'help' => null, 'max' => null])
@php
    $id = $attributes->get('id', 'f-'.str_replace(['[', ']', '.'], '-', $name));
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $error = $errors->first($key);
@endphp
<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-semibold text-ink">{{ $label }}</label>
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" @if ($max) maxlength="{{ $max }}" @endif
        {{ $attributes->except(['class', 'id']) }}
        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        class="field min-h-24 resize-y py-3 leading-relaxed {{ $error ? 'field-error' : '' }}">{{ old($key, $value) }}</textarea>
    @if ($error)
        <p id="{{ $id }}-error" class="mt-1.5 text-sm text-red-700">{{ $error }}</p>
    @elseif ($help)
        <p class="mt-1.5 text-[13px] text-muted">{{ $help }}</p>
    @endif
</div>
