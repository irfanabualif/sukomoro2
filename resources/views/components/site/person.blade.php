@props(['person', 'size' => 'md'])
@php
    $dim = ['sm' => 'size-11 text-sm', 'md' => 'size-16 text-lg', 'lg' => 'size-24 text-[28px]'][$size];
@endphp
@if ($person->photo_path)
    <img src="{{ asset('storage/'.$person->photo_path) }}" alt="Foto {{ $person->name }}" {{ $attributes->merge(['class' => "$dim shrink-0 rounded-full object-cover"]) }}>
@else
    <span aria-hidden="true" {{ $attributes->merge(['class' => "$dim flex shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-navy-600 to-navy-800 font-extrabold text-gold-200 ring-2 ring-gold-500/40"]) }}>{{ $person->initials() }}</span>
@endif
