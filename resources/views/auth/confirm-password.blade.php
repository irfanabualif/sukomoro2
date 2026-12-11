<x-layouts.auth title="Konfirmasi password">
    <div class="flex size-12 items-center justify-center rounded-2xl bg-navy-800 text-gold-200"><x-ui.icon name="key" class="size-6" /></div>
    <h1 class="mt-5 text-[26px] font-extrabold tracking-tight text-navy-800">Konfirmasi password</h1>
    <p class="mt-2 text-[15px] text-muted">Untuk pengaturan keamanan, masukkan lagi password Anda. Anda tidak akan ditanya lagi selama beberapa jam ke depan.</p>

    <form method="POST" action="{{ route('password.confirm.store') }}" class="mt-7 space-y-5">
        @csrf
        <x-ui.field name="password" label="Password" type="password" autocomplete="current-password" required autofocus />
        <button type="submit" class="btn-gold flex h-12 w-full items-center justify-center rounded-xl text-[15px] font-bold text-navy-800 transition hover:brightness-105">Konfirmasi</button>
    </form>
    <a href="{{ route('admin.security') }}" class="mt-5 flex min-h-11 items-center justify-center text-sm font-semibold text-navy-700 hover:underline">Batal</a>
</x-layouts.auth>
