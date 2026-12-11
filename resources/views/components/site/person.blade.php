@props(['person', 'size' => 'md'])
@php
    $dim = ['sm' => 'size-11 text-sm', 'md' => 'size-16 text-lg', 'lg' => 'size-24 text-[28px]'][$size];
@endphp
@if ($person->photo_path)
    <img src="{{ asset('storage/'.$person->photo_path) }}" alt="Foto {{ $person->name }}" {{ $attributes->merge(['class' => "$dim shrink-0 rounded-full object-cover"]) }}>
@else
    <span {{ $attributes->merge(['class' => "$dim block shrink-0 overflow-hidden rounded-full ring-2 ring-gold-500/40"]) }}><x-site.avatar :person="$person" /></span>
@endif
