@props(['title' => null])
<!doctype html>
<html lang="id" class="h-full">
<head>
    <x-ui.head :title="$title" />
</head>
<body class="min-h-full bg-canvas font-sans text-ink antialiased">
<div class="flex min-h-screen flex-col lg:flex-row">
    {{-- Panel merek: atas di HP, kiri di desktop --}}
    <aside class="bg-navy-rich relative overflow-hidden px-6 py-8 text-white lg:flex lg:w-[44%] lg:flex-col lg:justify-between lg:px-14 lg:py-12">
        <div class="bg-dots pointer-events-none absolute inset-0"></div>
        <div class="relative flex items-center gap-3">
            @if (setting('identity.logo_path'))<img src="{{ media_url(setting('identity.logo_path')) }}" alt="" class="h-11 w-auto shrink-0 drop-shadow">@else<div class="flex size-11 items-center justify-center rounded-full border border-gold-400/60 bg-white/10 text-sm font-extrabold text-gold-200">S2</div>@endif
            <div>
                <p class="text-[15px] font-extrabold leading-tight">{{ setting('identity.name', config('app.name')) }}</p>
                <p class="text-xs text-[#C3CEDB]">Dashboard pengelola website</p>
            </div>
        </div>
        <div class="relative mt-8 hidden lg:block">
            <p class="eyebrow text-gold-200!">Ruang kerja admin</p>
            <h2 class="mt-4 max-w-md text-4xl font-extrabold leading-tight tracking-tight">Kelola website sekolah dari mana saja, <span class="bg-gradient-to-r from-[#F6DE8D] to-gold-500 bg-clip-text text-transparent">aman dan rapi</span>.</h2>
            <p class="mt-4 max-w-md text-[15px] leading-relaxed text-[#D6DEE8]">Akses dilindungi password dan verifikasi dua langkah. Setiap login dan perubahan penting tercatat di log aktivitas.</p>
        </div>
        <p class="relative mt-6 hidden text-xs text-[#9FB0C6] lg:block">&copy; {{ now()->year }} {{ setting('identity.name', config('app.name')) }}</p>
    </aside>

    <main class="flex flex-1 items-start justify-center px-5 py-8 sm:items-center sm:px-8 lg:py-12">
        <div class="w-full max-w-[420px]">
            {{ $slot }}
        </div>
    </main>
</div>
</body>
</html>
