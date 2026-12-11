@props(['title' => null, 'description' => null, 'image' => null, 'type' => 'website', 'robots' => null])
@php
    $name = setting('identity.name', config('app.name'));
    $c = setting('contact', []);
    $place = collect([$c['village'] ?? null ? 'Desa '.$c['village'] : null, $c['district'] ?? null ? 'Kec. '.$c['district'] : null, $c['regency'] ?? null])->filter()->implode(', ');
    $nav = \App\Support\SiteMenu::items();
    // Navigasi bawah HP: item menu yang ditandai, paling banyak lima.
    $bottomNav = array_slice(array_values(array_filter($nav, fn ($i) => $i[5])), 0, 5);
    $metaDescription = $description ?? setting('hero.subtitle', $name);
    $telHref = 'tel:'.preg_replace('/[^0-9+]/', '', (string) ($c['phone'] ?? ''));
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <script>document.documentElement.classList.add('js')</script>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · '.$name : $name.' · '.setting('identity.level') }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta property="og:title" content="{{ $title ?? $name }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:type" content="{{ $type }}">
    @if ($robots)<meta name="robots" content="{{ $robots }}">@endif
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="theme-color" content="{{ \App\Support\Theme::primary() }}">
    @if ($themeCss = \App\Support\Theme::css())<style>{!! $themeCss !!}</style>@endif
    <x-ui.favicons />
    @if ($image ?? setting('identity.logo_large_path'))<meta property="og:image" content="{{ $image ?? media_url(setting('identity.logo_large_path')) }}">@endif
    <meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white font-sans text-ink antialiased" x-data="{ menu: false }" @keydown.escape.window="menu = false">
<a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:font-bold">Lompat ke isi</a>

{{-- Header --}}
<header class="sticky top-0 z-40 border-b border-line/80 bg-white/90 backdrop-blur-md">
    <div class="container-site flex h-[68px] items-center justify-between gap-6 lg:h-[84px]">
        <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-3">
            @if (setting('identity.logo_path'))
                <img src="{{ media_url(setting('identity.logo_path')) }}" alt="Logo {{ $name }}" width="40" height="53" class="h-11 w-auto shrink-0 drop-shadow-[0_2px_4px_color-mix(in_srgb,var(--color-navy-800)_25%,transparent)] lg:h-[54px]">
            @else
                <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-navy-800 text-sm font-extrabold text-gold-200">{{ setting('identity.monogram', 'S') }}</span>
            @endif
            <span class="min-w-0">
                <span class="block truncate text-[16px] font-extrabold leading-tight tracking-tight text-navy-800 lg:text-[18px]">{{ $name }}</span>
                <span class="block truncate text-xs text-muted lg:text-[13px]">{{ collect([$c['regency'] ?? null, $c['province'] ?? null])->filter()->implode(' · ') }}</span>
            </span>
        </a>
        <nav class="hidden lg:block" aria-label="Menu utama">
            <ul class="flex items-center gap-1 text-[15px] font-semibold">
                @foreach ($nav as [$label, $href, $active, , $external])
                    <li><a href="{{ $href }}" @if ($external) target="_blank" rel="noopener" @endif @class(['relative inline-flex h-11 items-center rounded-full px-4 transition', 'bg-navy-800 text-white' => $active, 'text-[#33465F] hover:bg-canvas hover:text-navy-800' => ! $active]) @if ($active) aria-current="page" @endif>{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>
        <div class="flex items-center gap-2">
            @if (! empty($c['phone']))
                <a href="{{ $telHref }}" class="btn-gold hidden h-11 items-center gap-2 rounded-full px-5 text-sm font-bold text-navy-800 xl:inline-flex"><x-ui.icon name="call" class="size-4" />Hubungi kami</a>
            @endif
            <button type="button" class="flex size-11 items-center justify-center rounded-full border border-[#D5DCE6] text-navy-800 lg:hidden" @click="menu = true" aria-label="Buka menu">
                <x-ui.icon name="menu" />
            </button>
        </div>
    </div>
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
                <li><a href="{{ $href }}" @click="menu = false" @class(['flex min-h-12 items-center gap-3 rounded-xl px-4 text-[16px] font-semibold', 'bg-white/12 shadow-[inset_3px_0_0_var(--color-gold-500)]' => $active, 'text-[#D6DEE8] hover:bg-white/8' => ! $active])><x-ui.icon :name="$icon" class="size-5 text-gold-200" />{{ $label }}</a></li>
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
<footer class="relative overflow-hidden bg-navy-950 pb-24 pt-16 text-[14.5px] text-[#C3CEDB] lg:pb-10 lg:pt-20">
    <div class="absolute inset-x-0 top-0 h-[3px] bg-gradient-to-r from-transparent via-gold-500 to-transparent"></div>
    <div class="bg-dots pointer-events-none absolute inset-0 opacity-60"></div>
    <div class="container-site relative">
        <div class="grid gap-12 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)_minmax(0,1fr)]">
            <div class="flex items-start gap-5">
                @if (setting('identity.logo_path'))
                    <img src="{{ media_url(setting('identity.logo_path')) }}" alt="" class="h-20 w-auto shrink-0" loading="lazy">
                @endif
                <div>
                    <p class="text-[22px] font-extrabold tracking-tight text-white">{{ $name }}</p>
                    <p class="mt-2 leading-relaxed">{{ collect([isset($c['village']) ? 'Desa '.$c['village'] : null, isset($c['district']) ? 'Kec. '.$c['district'] : null, $c['regency'] ?? null, trim(($c['province'] ?? '').' '.($c['postal_code'] ?? ''))])->filter()->implode(', ') }}</p>
                    @if (setting('identity.npsn'))<p class="mt-3 text-[13px] text-[#8FA2BA]">NPSN {{ setting('identity.npsn') }}@if (setting('identity.accreditation')) · Terakreditasi {{ setting('identity.accreditation') }}@endif</p>@endif
                </div>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-gold-200">Jelajahi</p>
                <ul class="mt-4 space-y-2.5">
                    @foreach ($nav as [$label, $href])
                        <li><a href="{{ $href }}" class="text-[#C3CEDB] hover:text-white">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-gold-200">Kontak</p>
                <ul class="mt-4 space-y-2.5">
                    @if (! empty($c['phone']))<li><a href="{{ $telHref }}" class="text-[#C3CEDB] hover:text-white">{{ $c['phone'] }}</a></li>@endif
                    @if (! empty($c['email']))<li><a href="mailto:{{ $c['email'] }}" class="break-all text-[#C3CEDB] hover:text-white">{{ $c['email'] }}</a></li>@endif
                    @if (! empty($c['hours']))<li>{{ $c['hours'] }}</li>@endif
                </ul>
                @php $socials = collect(['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'facebook' => 'Facebook', 'youtube' => 'YouTube'])->filter(fn ($l, $k) => setting('social.'.$k)); @endphp
                @if ($socials->isNotEmpty())
                    <ul class="mt-6 flex flex-wrap gap-x-5 gap-y-2 border-t border-white/10 pt-5 text-sm font-semibold">
                        @foreach ($socials as $key => $label)
                            <li><a href="{{ setting('social.'.$key) }}" target="_blank" rel="noopener me" class="group inline-flex items-center gap-1 text-white hover:text-gold-200">{{ $label }} <span class="text-gold-400 transition group-hover:-translate-y-0.5 group-hover:translate-x-0.5" aria-hidden="true">&nearr;</span></a></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
        <div class="mt-14 flex flex-col gap-2 border-t border-white/10 pt-6 text-[13px] text-[#8FA2BA] sm:flex-row sm:justify-between">
            <p class="flex flex-wrap gap-x-4 gap-y-1">&copy; {{ now()->year }} {{ $name }}
                <a href="{{ route('legal.privacy') }}" class="underline underline-offset-4 hover:text-white">Kebijakan Privasi</a>
                <a href="{{ route('legal.terms') }}" class="underline underline-offset-4 hover:text-white">Syarat Layanan</a>
            </p>
            @if (setting('stats.source'))<p>Data sekolah: <a href="{{ setting('stats.source_url') }}" target="_blank" rel="noopener" class="underline underline-offset-4 hover:text-white">{{ setting('stats.source') }}</a></p>@endif
        </div>
    </div>
</footer>

{{-- Navigasi bawah (HP) --}}
@if (count($bottomNav) >= 2)
<nav class="fixed inset-x-0 bottom-0 z-40 grid h-[68px] {{ [2 => 'grid-cols-2', 3 => 'grid-cols-3', 4 => 'grid-cols-4', 5 => 'grid-cols-5'][count($bottomNav)] }} border-t border-line bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-4px_16px_color-mix(in_srgb,var(--color-navy-800)_8%,transparent)] backdrop-blur lg:hidden" aria-label="Navigasi cepat">
    @foreach ($bottomNav as [$label, $href, $active, $icon])
        @php $short = (string) \Illuminate\Support\Str::of($label)->before(' &')->before(' Sekolah')->limit(12, '…'); @endphp
        <a href="{{ $href }}" @class(['flex flex-col items-center justify-center gap-1 text-[11px] font-bold', 'text-navy-800 shadow-[inset_0_3px_0_var(--color-gold-500)]' => $active, 'text-muted' => ! $active])>
            <x-ui.icon :name="$icon" class="size-[22px]" />{{ $short }}
        </a>
    @endforeach
</nav>
@endif
</body>
</html>
