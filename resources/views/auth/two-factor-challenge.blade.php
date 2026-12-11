<x-layouts.auth title="Verifikasi dua langkah">
    <div x-data="{ recovery: {{ $errors->has('recovery_code') ? 'true' : 'false' }} }">
        <div class="flex size-12 items-center justify-center rounded-2xl bg-navy-800 text-gold-200"><x-ui.icon name="phone" class="size-6" /></div>
        <h1 class="mt-5 text-[26px] font-extrabold tracking-tight text-navy-800">Verifikasi dua langkah</h1>

        <p class="mt-2 text-[15px] text-muted" x-show="!recovery">Buka aplikasi authenticator di HP Anda (misal Google Authenticator), lalu masukkan 6 digit kode untuk akun ini.</p>
        <p class="mt-2 text-[15px] text-muted" x-show="recovery" x-cloak>Masukkan salah satu kode cadangan yang Anda simpan saat mengaktifkan verifikasi dua langkah.</p>

        <form method="POST" action="{{ route('two-factor.login.store') }}" class="mt-7 space-y-5">
            @csrf
            <div x-show="!recovery">
                <x-ui.field name="code" label="Kode 6 digit" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]*" maxlength="6" x-bind:disabled="recovery" autofocus
                            class="[&_input]:text-center [&_input]:text-2xl [&_input]:font-bold [&_input]:tracking-[0.4em]" />
            </div>
            <div x-show="recovery" x-cloak>
                <x-ui.field name="recovery_code" label="Kode cadangan" autocomplete="off" x-bind:disabled="!recovery" />
            </div>

            <button type="submit" class="btn-gold flex h-12 w-full items-center justify-center rounded-xl text-[15px] font-bold text-navy-800 transition hover:brightness-105 focus:outline-none focus:ring-4 focus:ring-gold-500/30">Verifikasi</button>
        </form>

        <button type="button" class="mt-5 min-h-11 w-full text-center text-sm font-semibold text-navy-700 underline-offset-4 hover:underline" @click="recovery = !recovery">
            <span x-show="!recovery">HP tidak ada? Pakai kode cadangan</span>
            <span x-show="recovery" x-cloak>Kembali ke kode dari aplikasi</span>
        </button>
    </div>
</x-layouts.auth>
