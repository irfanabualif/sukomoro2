@props(['title', 'subtitle' => null])
@php
    $user = auth()->user();
    $pendingPosts = $user->can('manage-content') ? \App\Models\Post::where('status', 'pending')->count() : 0;
    $pendingAlbums = $user->can('manage-content') ? \App\Models\Album::where('status', 'pending')->count() : 0;
    $pendingSocial = $user->can('manage-content') ? \App\Models\SocialPost::where('status', 'pending')->count() : 0;
    // Sub-menu: [label, route, pola rute yang dianggap aktif, tampil]
    $postChildren = [
        ['Semua tulisan', 'admin.posts.index', ['admin.posts.index', 'admin.posts.edit'], true],
        ['Tulis kabar', 'admin.posts.create', ['admin.posts.create'], true],
        ['Media sosial', 'admin.social.index', ['admin.social.*'], $user->can('manage-content')],
    ];
    $nav = [
        ['label' => 'Utama', 'items' => [
            ['Ringkasan', 'admin.dashboard', 'home', true],
            ['Statistik', 'admin.stats', 'chart', $user->can('manage-content')],
        ]],
        ['label' => 'Konten', 'items' => [
            ['Halaman', 'admin.pages.index', 'file', $user->can('manage-content')],
            ['Kegiatan & Berita', 'admin.posts.index', 'news', true, $pendingPosts + $pendingSocial, $postChildren],
            ['Guru & Karyawan', 'admin.staff.index', 'users', $user->can('manage-content')],
            ['Struktur Organisasi', 'admin.structure.edit', 'list', $user->can('manage-content')],
            ['Galeri', 'admin.albums.index', 'image', true, $pendingAlbums],
        ]],
        ['label' => 'Sistem', 'items' => [
            ['Pengaturan Situs', 'admin.settings.index', 'settings', $user->can('manage-content')],
            ['Pengguna', 'admin.users.index', 'users', $user->can('manage-users')],
            ['Log Aktivitas', 'admin.activity', 'list', $user->can('view-activity-log')],
            ['Keamanan Akun', 'admin.security', 'shield', true],
        ]],
    ];
    $isActive = fn ($route) => $route && request()->routeIs(preg_replace('/\.(index|edit)$/', '', $route).'.*', $route);
@endphp
<!doctype html>
<html lang="id" class="h-full">
<head>
    <x-ui.head :title="$title" />
</head>
<body class="min-h-full bg-canvas font-sans text-ink antialiased" x-data="{ drawer: false }" @keydown.escape.window="drawer = false">

{{-- Navigasi samping: tetap di desktop, laci di HP --}}
<div x-show="drawer" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-navy-950/60 lg:hidden" @click="drawer = false"></div>
<aside :class="drawer ? 'translate-x-0' : '-translate-x-full'"
       class="bg-navy-rich fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col text-white transition-transform duration-200 lg:translate-x-0">
    <div class="bg-dots pointer-events-none absolute inset-0"></div>
    <div class="relative flex h-[72px] items-center gap-3 border-b border-white/10 px-5">
        @if (setting('identity.logo_path'))<img src="{{ media_url(setting('identity.logo_path')) }}" alt="" class="h-11 w-auto shrink-0 drop-shadow">@else<div class="flex size-10 shrink-0 items-center justify-center rounded-full border border-gold-400/60 bg-white/10 text-xs font-extrabold text-gold-200">S2</div>@endif
        <div class="min-w-0">
            <p class="text-[14px] font-extrabold leading-tight">{{ setting('identity.name', config('app.name')) }}</p>
            <a href="{{ url('/') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-xs text-[#C3CEDB] hover:text-gold-200">Lihat website <x-ui.icon name="external" class="size-3" /></a>
        </div>
        <button type="button" class="ml-auto flex size-11 items-center justify-center rounded-lg text-[#C3CEDB] hover:bg-white/10 lg:hidden" @click="drawer = false" aria-label="Tutup menu">
            <x-ui.icon name="x" />
        </button>
    </div>

    <nav class="relative flex-1 overflow-y-auto px-3 py-5" aria-label="Menu dashboard">
        @foreach ($nav as $group)
            @php $items = array_filter($group['items'], fn ($i) => $i[3]); @endphp
            @continue(empty($items))
            <p class="px-3 pb-2 pt-4 text-[11px] font-bold uppercase tracking-[0.14em] text-[#8FA2BA] first:pt-0">{{ $group['label'] }}</p>
            <ul class="space-y-0.5">
                @foreach ($items as $item)
                    @php
                        [$label, $route, $icon] = $item;
                        $badge = $item[4] ?? 0;
                        $children = array_filter($item[5] ?? [], fn ($c) => $c[3]);
                        $parentActive = $isActive($route) || collect($children)->contains(fn ($c) => request()->routeIs(...$c[2]));
                    @endphp
                    <li>
                        @if ($route)
                            <a href="{{ route($route) }}" @class([
                                'group flex min-h-11 items-center gap-3 rounded-xl px-3 text-[14.5px] font-semibold transition',
                                'bg-white/12 text-white shadow-[inset_3px_0_0_var(--color-gold-500)]' => $parentActive && ! $children,
                                'text-white' => $parentActive && $children,
                                'text-[#C9D4E2] hover:bg-white/8 hover:text-white' => ! $parentActive,
                            ]) @if ($parentActive && ! $children) aria-current="page" @endif>
                                <x-ui.icon :name="$icon" class="size-5 {{ $parentActive ? 'text-gold-200' : 'text-[#8FA2BA] group-hover:text-gold-200' }}" />
                                {{ $label }}
                                @if ($badge)<span class="ml-auto flex h-6 min-w-6 items-center justify-center rounded-full bg-gold-500 px-1.5 text-xs font-extrabold text-navy-800" title="{{ $badge }} menunggu tinjauan">{{ $badge }}</span>@endif
                            </a>
                            @if ($children)
                                <ul class="mb-1 ml-[22px] mt-0.5 space-y-0.5 border-l border-white/12 pl-3">
                                    @foreach ($children as [$childLabel, $childRoute, $patterns])
                                        @php $childActive = request()->routeIs(...$patterns); @endphp
                                        <li><a href="{{ route($childRoute) }}" @class([
                                            'flex min-h-9 items-center rounded-lg px-3 text-[13.5px] font-semibold transition',
                                            'bg-white/12 text-white shadow-[inset_3px_0_0_var(--color-gold-500)]' => $childActive,
                                            'text-[#AEBBCC] hover:bg-white/8 hover:text-white' => ! $childActive,
                                        ]) @if ($childActive) aria-current="page" @endif>{{ $childLabel }}
                                            @if ($childRoute === 'admin.social.index' && $pendingSocial)<span class="ml-auto text-xs font-extrabold text-gold-200">{{ $pendingSocial }}</span>@endif
                                        </a></li>
                                    @endforeach
                                </ul>
                            @endif
                        @else
                            <span class="flex min-h-11 cursor-default items-center gap-3 rounded-xl px-3 text-[14.5px] font-semibold text-[#7F91A8]" title="Sedang dibangun">
                                <x-ui.icon :name="$icon" class="size-5 text-[#5F7390]" />
                                {{ $label }}
                                <span class="ml-auto rounded-full border border-white/15 px-2 py-0.5 text-[10.5px] font-bold uppercase tracking-wide text-[#8FA2BA]">Segera</span>
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endforeach
    </nav>

    <div class="relative border-t border-white/10 p-3">
        <div class="flex items-center gap-3 rounded-xl px-2 py-2">
            <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-gold-200 to-gold-500 text-sm font-extrabold text-navy-800">{{ $user->initials() }}</div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-bold">{{ $user->name }}</p>
                <p class="truncate text-xs text-[#C3CEDB]">{{ $user->role->label() }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex size-11 items-center justify-center rounded-lg text-[#C3CEDB] hover:bg-white/10 hover:text-white" aria-label="Keluar" title="Keluar">
                    <x-ui.icon name="logout" />
                </button>
            </form>
        </div>
    </div>
</aside>

<div class="lg:pl-72">
    {{-- Bar atas --}}
    <header class="sticky top-0 z-30 border-b border-line bg-white/90 backdrop-blur">
        <div class="mx-auto flex h-[64px] max-w-[1200px] items-center gap-3 px-4 sm:px-6 lg:h-[72px] lg:px-10">
            <button type="button" class="-ml-1 flex size-11 items-center justify-center rounded-xl text-navy-800 hover:bg-canvas lg:hidden" @click="drawer = true" aria-label="Buka menu">
                <x-ui.icon name="menu" />
            </button>
            <div class="min-w-0 flex-1">
                <h1 class="truncate text-[19px] font-extrabold tracking-tight text-navy-800 lg:text-[22px]">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="hidden truncate text-sm text-muted sm:block">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>
    </header>

    <main class="mx-auto max-w-[1200px] px-4 pb-28 pt-6 sm:px-6 lg:px-10 lg:pb-12 lg:pt-8">
        <x-ui.flash />
        {{ $slot }}
    </main>
</div>

{{-- Navigasi bawah di HP --}}
<nav class="fixed inset-x-0 bottom-0 z-30 grid h-[68px] grid-cols-4 border-t border-line bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden" aria-label="Navigasi cepat">
    @php
        $bottom = [
            ['Ringkasan', 'admin.dashboard', 'home'],
            ['Kegiatan', 'admin.posts.index', 'news'],
            $user->can('manage-content') ? ['Guru', 'admin.staff.index', 'users'] : ['Galeri', 'admin.albums.index', 'image'],
        ];
    @endphp
    @foreach ($bottom as [$label, $route, $icon])
        @if ($route)
            <a href="{{ route($route) }}" @class([
                'flex flex-col items-center justify-center gap-1 text-[11px] font-bold',
                'text-navy-800 shadow-[inset_0_3px_0_var(--color-gold-500)]' => $isActive($route),
                'text-muted' => ! $isActive($route),
            ])><x-ui.icon :name="$icon" class="size-[22px]" />{{ $label }}</a>
        @else
            <span class="flex flex-col items-center justify-center gap-1 text-[11px] font-bold text-[#A3AFBF]"><x-ui.icon :name="$icon" class="size-[22px]" />{{ $label }}</span>
        @endif
    @endforeach
    <button type="button" class="flex flex-col items-center justify-center gap-1 text-[11px] font-bold text-muted" @click="drawer = true"><x-ui.icon name="menu" class="size-[22px]" />Menu</button>
</nav>
</body>
</html>
