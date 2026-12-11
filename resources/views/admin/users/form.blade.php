@php $editing = $user->exists; @endphp
<x-layouts.admin :title="$editing ? 'Ubah pengguna' : 'Tambah pengguna'" :subtitle="$editing ? $user->email : 'Akun baru untuk dashboard'">
    <a href="{{ route('admin.users.index') }}" class="mb-4 inline-flex min-h-11 items-center text-sm font-semibold text-navy-700 hover:underline">&larr; Kembali ke daftar pengguna</a>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)]">
        <form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card space-y-6 p-5 sm:p-7" novalidate>
            @csrf
            @if ($editing) @method('PUT') @endif

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-ui.field name="name" label="Nama lengkap" :value="$user->name" autocomplete="off" required />
                <x-ui.field name="email" label="Email" type="email" :value="$user->email" autocomplete="off" required />
            </div>

            <fieldset>
                <legend class="mb-2 text-sm font-semibold text-ink">Peran</legend>
                <div class="grid grid-cols-1 gap-3 lg:grid-cols-3">
                    @foreach (\App\Enums\Role::cases() as $r)
                        <label class="relative flex cursor-pointer flex-col gap-1 rounded-xl border border-[#C9D2DE] bg-white p-4 has-checked:border-navy-700 has-checked:bg-[#F3F6FB] has-checked:ring-4 has-checked:ring-navy-600/10">
                            <input type="radio" name="role" value="{{ $r->value }}" class="absolute right-4 top-4 size-5 accent-navy-800" @checked(old('role', $user->role?->value) === $r->value)>
                            <span class="pr-7 font-bold text-navy-800">{{ $r->label() }}</span>
                            <span class="text-[13px] leading-snug text-muted">{{ $r->description() }}</span>
                        </label>
                    @endforeach
                </div>
                @error('role')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
            </fieldset>

            <div class="rounded-xl bg-canvas p-4">
                <p class="text-sm font-semibold text-ink">{{ $editing ? 'Ganti password (opsional)' : 'Password awal' }}</p>
                <p class="mt-0.5 text-[13px] text-muted">{{ $editing ? 'Kosongkan jika tidak ingin mengubah password.' : 'Minimal 10 karakter, berisi huruf besar, huruf kecil, dan angka. Minta pengguna menggantinya setelah login.' }}</p>
                <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-ui.field name="password" label="Password" type="password" autocomplete="new-password" :required="! $editing" />
                    <x-ui.field name="password_confirmation" label="Ulangi password" type="password" autocomplete="new-password" :required="! $editing" />
                </div>
            </div>

            <label class="flex min-h-11 cursor-pointer items-center gap-3">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="size-5 accent-navy-800" @checked(old('is_active', $user->is_active))>
                <span><span class="font-semibold text-ink">Akun aktif</span> <span class="text-sm text-muted">· Akun nonaktif tidak bisa login, datanya tetap tersimpan.</span></span>
            </label>

            <div class="flex flex-col-reverse gap-3 border-t border-line pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.users.index') }}" class="inline-flex h-12 items-center justify-center rounded-xl px-5 text-[15px] font-bold text-navy-700 hover:bg-canvas">Batal</a>
                <button type="submit" class="btn-navy h-12 rounded-xl px-6 text-[15px] font-bold text-white">{{ $editing ? 'Simpan perubahan' : 'Tambah pengguna' }}</button>
            </div>
        </form>

        @if ($editing)
            <aside class="space-y-6">
                <section class="card p-5 sm:p-6">
                    <h2 class="font-extrabold text-navy-800">Verifikasi dua langkah</h2>
                    @if ($user->hasConfirmedTwoFactor())
                        <p class="mt-1 text-sm text-muted">Aktif sejak {{ $user->two_factor_confirmed_at->translatedFormat('d F Y') }}. Reset jika pengguna kehilangan HP dan kode cadangannya.</p>
                        <form method="POST" action="{{ route('admin.users.reset-2fa', $user) }}" class="mt-4" x-data @submit="if (!confirm({{ \Illuminate\Support\Js::from('Reset verifikasi dua langkah '.$user->name.'?') }})) $event.preventDefault()">
                            @csrf
                            <button type="submit" class="inline-flex h-11 items-center rounded-xl border border-[#C9D2DE] bg-white px-4 text-sm font-bold text-navy-800 hover:bg-canvas">Reset 2FA</button>
                        </form>
                    @else
                        <p class="mt-1 text-sm text-muted">Belum aktif.{{ $user->role->requiresTwoFactor() ? ' Akan diminta saat login berikutnya.' : '' }}</p>
                    @endif
                </section>

                <section class="card p-5 sm:p-6">
                    <h2 class="font-extrabold text-navy-800">Info akun</h2>
                    <dl class="mt-3 space-y-2 text-sm">
                        <div class="flex justify-between gap-4"><dt class="text-muted">Dibuat</dt><dd class="font-semibold">{{ $user->created_at?->translatedFormat('d M Y') }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-muted">Login terakhir</dt><dd class="font-semibold">{{ $user->last_login_at?->translatedFormat('d M Y, H.i') ?? 'Belum pernah' }}</dd></div>
                    </dl>
                </section>

                @unless ($user->is(auth()->user()))
                    <section class="card border-red-200 p-5 sm:p-6">
                        <h2 class="font-extrabold text-red-800">Hapus pengguna</h2>
                        <p class="mt-1 text-sm text-muted">Lebih aman menonaktifkan akun. Hapus hanya jika akun tidak akan dipakai lagi.</p>
                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="mt-4" x-data @submit="if (!confirm({{ \Illuminate\Support\Js::from('Hapus '.$user->name.' secara permanen?') }})) $event.preventDefault()">
                            @csrf @method('DELETE')
                            <button type="submit" class="inline-flex h-11 items-center rounded-xl bg-red-600 px-4 text-sm font-bold text-white hover:bg-red-700">Hapus</button>
                        </form>
                    </section>
                @endunless
            </aside>
        @endif
    </div>
</x-layouts.admin>
