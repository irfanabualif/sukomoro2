<x-layouts.auth title="Masuk">
    <h1 class="text-[28px] font-extrabold tracking-tight text-navy-800">Masuk ke dashboard</h1>
    <p class="mt-2 text-[15px] text-muted">Gunakan email dan password yang diberikan Super Admin sekolah.</p>

    <div class="mt-7">
        @if (session('status'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="space-y-5" novalidate>
            @csrf
            <x-ui.field name="email" label="Email" type="email" autocomplete="username" required autofocus inputmode="email" />
            <x-ui.field name="password" label="Password" type="password" autocomplete="current-password" required />

            <label class="flex min-h-11 cursor-pointer items-center gap-3 text-sm text-ink">
                <input type="checkbox" name="remember" value="1" class="size-5 rounded border-[#C9D2DE] accent-navy-800">
                Ingat saya di perangkat ini
            </label>

            <button type="submit" class="btn-gold flex h-12 w-full items-center justify-center rounded-xl text-[15px] font-bold text-navy-800 transition hover:brightness-105 focus:outline-none focus:ring-4 focus:ring-gold-500/30">
                Masuk
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-muted">Lupa password? Hubungi Super Admin sekolah untuk dibuatkan password baru.</p>
    </div>
</x-layouts.auth>
