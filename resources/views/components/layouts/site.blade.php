@props(['title' => null, 'description' => null])
@php
    $name = setting('identity.name', config('app.name'));
    $c = setting('contact', []);
    $place = collect([$c['village'] ?? null ? 'Desa '.$c['village'] : null, $c['district'] ?? null ? 'Kec. '.$c['district'] : null, $c['regency'] ?? null])->filter()->implode(', ');
    $nav = [
        ['Beranda', route('home'), request()->routeIs('home'), 'home'],
        ['Profil Sekolah', route('profile'), request()->routeIs('profile'), 'building'],
        ['Guru & Karyawan', route('staff'), request()->routeIs('staff'), 'users'],
        ['Program', route('home').'#program', false, 'sparkle'],
        ['Kontak', route('home').'#kontak', false, 'call'],
    ];
    $metaDescription = $description ?? setting('hero.subtitle', $name);
    $telHref = 'tel:'.preg_replace('/[^0-9+]/', '', (string) ($c['phone'] ?? ''));
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · '.$name : $name.' · '.setting('identity.level') }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta property="og:title" content="{{ $title ?? $name }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="theme-color" content="#0F2A4A">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white font-sans text-ink antialiased" x-data="{ menu: false }" @keydown.escape.window="menu = false">
<a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:font-bold">Lompat ke isi</a>

{{-- Bar info (desktop) --}}
<div class="hidden bg-gradient-to-r from-navy-950 via-navy-800 to-navy-700 text-[13px] text-[#D6DEE8] md:block">
    <div class="mx-auto flex h-10 max-w-[1280px] items-center justify-between gap-6 px-6 lg:px-10">
        <div class="flex items-center gap-6">
            @if (! empty($c['phone']))
                <a href="{{ $telHref }}" class="inline-flex items-center gap-2 text-[#D6DEE8] hover:text-gold-200"><x-ui.icon name="call" class="size-3.5" />{{ $c['phone'] }}</a>
            @endif
            @if (! empty($c['hours']))
                <span class="inline-flex items-center gap-2"><x-ui.icon name="clock" class="size-3.5" />{{ $c['hours'] }}</span>
            @endif
        </div>
        <span class="inline-flex items-center gap-2"><x-ui.icon name="pin" class="size-3.5" />{{ $place }}</span>
    </div>
</div>

{{-- Header --}}
<header class="sticky top-0 z-40 border-b border-line bg-white/95 backdrop-blur">
    <div class="mx-auto flex h-[68px] max-w-[1280px] items-center justify-between gap-4 px-4 sm:px-6 lg:h-[80px] lg:px-10">
        <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-3">
            @if (setting('identity.logo_path'))
                <img src="{{ asset('storage/'.setting('identity.logo_path')) }}" alt="Logo {{ $name }}" class="size-11 shrink-0 object-contain lg:size-[52px]">
            @else
                <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-navy-800 text-sm font-extrabold text-gold-200 ring-2 ring-gold-500/50 lg:size-[52px]">{{ setting('identity.monogram', 'S') }}</span>
            @endif
            <span class="min-w-0">
                <span class="block truncate text-[16px] font-extrabold leading-tight tracking-tight text-navy-800 lg:text-[19px]">{{ $name }}</span>
                <span class="block truncate text-xs text-muted lg:text-[13px]">{{ collect([$c['regency'] ?? null, $c['province'] ?? null])->filter()->implode(' · ') }}</span>
            </span>
        </a>
        <div class="flex items-center gap-2">
            @if (! empty($c['phone']))
                <a href="{{ $telHref }}" class="btn-gold hidden h-11 items-center gap-2 rounded-xl px-5 text-sm font-bold text-navy-800 sm:inline-flex"><x-ui.icon name="call" class="size-4" />Hubungi sekolah</a>
            @endif
            <button type="button" class="flex size-11 items-center justify-center rounded-xl border border-[#D5DCE6] text-navy-800 lg:hidden" @click="menu = true" aria-label="Buka menu">
                <x-ui.icon name="menu" />
            </button>
        </div>
    </div>
    <nav class="hidden border-t border-line lg:block" aria-label="Menu utama">
        <ul class="mx-auto flex h-[52px] max-w-[1280px] items-center gap-9 px-10 text-[15px] font-semibold">
            @foreach ($nav as [$label, $href, $active])
                <li><a href="{{ $href }}" @class(['inline-flex h-[52px] items-center border-b-2', 'border-gold-500 text-navy-800' => $active, 'border-transparent text-[#33465F] hover:text-navy-800' => ! $active]) @if ($active) aria-current="page" @endif>{{ $label }}</a></li>
            @endforeach
        </ul>
    </nav>
</header>

{{-- Menu HP --}}
<div x-show="menu" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu">
    <div class="absolute inset-0 bg-navy-950/60" @click="menu = false" x-transition.opacity></div>
    <div class="bg-navy-rich absolute inset-y-0 right-0 flex w-[84%] max-w-sm flex-col text-white" x-transition:enter="transition duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0">
        <div class="bg-dots pointer-events-none absolute inset-0"></div>
        <div class="relative flex h-[68px] items-center justify-between border-b border-white/10 px-5">
            <span class="font-extrabold">Menu</span>
            <button type="button" class="flex size-11 items-center justify-center rounded-lg hover:bg-white/10" @click="menu = false" aria-label="Tutup menu"><x-ui.icon name="x" /></button>
        </div>
        <ul class="relative space-y-1 p-4">
            @foreach ($nav as [$label, $href, $active, $icon])
                <li><a href="{{ $href }}" @click="menu = false" @class(['flex min-h-12 items-center gap-3 rounded-xl px-4 text-[16px] font-semibold', 'bg-white/12 shadow-[inset_3px_0_0_#C9A227]' => $active, 'text-[#D6DEE8] hover:bg-white/8' => ! $active])><x-ui.icon :name="$icon" class="size-5 text-gold-200" />{{ $label }}</a></li>
            @endforeach
        </ul>
        @if (! empty($c['phone']))
            <div class="relative mt-auto p-4"><a href="{{ $telHref }}" class="btn-gold flex h-12 items-center justify-center gap-2 rounded-xl font-bold text-navy-800"><x-ui.icon name="call" class="size-4" />Telepon {{ $c['phone'] }}</a></div>
        @endif
    </div>
</div>

<main id="isi" class="pb-[68px] lg:pb-0">
    {{ $slot }}
</main>

{{-- Footer --}}
<footer class="relative bg-gradient-to-b from-[#0B1F38] to-navy-950 pb-24 pt-14 text-[14.5px] text-[#C3CEDB] lg:pb-8 lg:pt-16">
    <div class="absolute inset-x-0 top-0 h-[3px] bg-gradient-to-r from-transparent via-gold-500 to-transparent"></div>
    <div class="mx-auto grid max-w-[1280px] grid-cols-1 gap-10 px-4 sm:px-6 md:grid-cols-3 lg:px-10">
        <div>
            <p class="text-lg font-extrabold text-white">{{ $name }}</p>
            <p class="mt-3 leading-relaxed">{{ setting('identity.level') }} {{ strtolower(setting('identity.status', '')) }} di {{ $place }}{{ ! empty($c['province']) ? ', '.$c['province'] : '' }}{{ ! empty($c['postal_code']) ? ' '.$c['postal_code'] : '' }}.</p>
        </div>
        <div>
            <p class="font-bold text-white">Jelajahi</p>
            <ul class="mt-3 space-y-2">
                @foreach ($nav as [$label, $href])
                    <li><a href="{{ $href }}" class="text-[#C3CEDB] hover:text-gold-200">{{ $label }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <p class="font-bold text-white">Kontak</p>
            <ul class="mt-3 space-y-2">
                @if (! empty($c['phone']))<li><a href="{{ $telHref }}" class="text-[#C3CEDB] hover:text-gold-200">Telepon {{ $c['phone'] }}</a></li>@endif
                @if (! empty($c['email']))<li><a href="mailto:{{ $c['email'] }}" class="text-[#C3CEDB] hover:text-gold-200">{{ $c['email'] }}</a></li>@endif
                @if (! empty($c['hours']))<li>{{ $c['hours'] }}</li>@endif
            </ul>
        </div>
    </div>
    <div class="mx-auto mt-10 max-w-[1280px] px-4 sm:px-6 lg:px-10">
        <p class="border-t border-white/10 pt-6 text-[13px] text-[#8FA2BA]">&copy; {{ now()->year }} {{ $name }}</p>
    </div>
</footer>

{{-- Navigasi bawah (HP) --}}
<nav class="fixed inset-x-0 bottom-0 z-40 grid h-[68px] grid-cols-4 border-t border-line bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-4px_16px_rgb(15_42_74/0.08)] backdrop-blur lg:hidden" aria-label="Navigasi cepat">
    @foreach ([['Beranda', $nav[0]], ['Profil', $nav[1]], ['Guru', $nav[2]], ['Kontak', $nav[4]]] as [$short, [, $href, $active, $icon]])
        <a href="{{ $href }}" @class(['flex flex-col items-center justify-center gap-1 text-[11px] font-bold', 'text-navy-800 shadow-[inset_0_3px_0_#C9A227]' => $active, 'text-muted' => ! $active])>
            <x-ui.icon :name="$icon" class="size-[22px]" />{{ $short }}
        </a>
    @endforeach
</nav>
</body>
</html>
