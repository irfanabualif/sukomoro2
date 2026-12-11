@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null, 'bag' => 'default', 'autocomplete' => null])
@php
    $id = $attributes->get('id', 'f-'.$name);
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $error = $errors->getBag($bag)->first($key);
@endphp
<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-semibold text-ink">{{ $label }}</label>
    @if ($type === 'password')
        <div class="relative" x-data="{ show: false }">
            <input id="{{ $id }}" name="{{ $name }}" :type="show ? 'text' : 'password'" type="password"
                   @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
                   {{ $attributes->except(['class', 'id']) }}
                   @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
                   class="field pr-12 {{ $error ? 'field-error' : '' }}">
            <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-muted hover:text-navy-800"
                    :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'" aria-label="Tampilkan password">
                <x-ui.icon name="eye" class="size-5" x-show="!show" />
                <x-ui.icon name="eye-off" class="size-5" x-show="show" x-cloak />
            </button>
        </div>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($key, $value) }}"
               @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
               {{ $attributes->except(['class', 'id']) }}
               @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
               class="field {{ $error ? 'field-error' : '' }}">
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="mt-1.5 text-sm text-red-700">{{ $error }}</p>
    @elseif ($help)
        <p class="mt-1.5 text-[13px] text-muted">{{ $help }}</p>
    @endif
</div>
