<x-layouts.admin title="Keamanan akun" subtitle="Password dan verifikasi dua langkah">
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        {{-- Verifikasi dua langkah --}}
        <section class="card p-5 sm:p-7" aria-labelledby="h-2fa">
            <div class="flex items-start gap-4">
                <div class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-navy-800 text-gold-200"><x-ui.icon name="phone" class="size-6" /></div>
                <div class="min-w-0">
                    <h2 id="h-2fa" class="text-lg font-extrabold text-navy-800">Verifikasi dua langkah</h2>
                    <p class="mt-1 text-sm leading-relaxed text-muted">Setelah password, Anda memasukkan kode 6 digit dari aplikasi di HP. Akun tetap aman meski password diketahui orang lain.
                        @if ($user->role->requiresTwoFactor()) <strong class="font-semibold text-ink">Wajib untuk {{ $user->role->label() }}.</strong> @endif
                    </p>
                </div>
            </div>

            <div class="mt-6">
            @if ($user->hasConfirmedTwoFactor())
                <p class="flex items-center gap-2 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800"><x-ui.icon name="check" /> Aktif sejak {{ $user->two_factor_confirmed_at->translatedFormat('d F Y') }}</p>

                @if ($showRecoveryCodes)
                    <div class="mt-5 rounded-2xl border border-gold-200 bg-gold-50 p-5">
                        <p class="font-bold text-[#5C4700]">Simpan kode cadangan ini sekarang</p>
                        <p class="mt-1 text-sm text-[#5C4700]">Dipakai jika HP hilang. Setiap kode hanya berlaku sekali. Tulis di kertas atau simpan di tempat aman, jangan di grup WhatsApp.</p>
                        <ul class="mt-4 grid grid-cols-2 gap-2 font-mono text-[13px] sm:grid-cols-2">
                            @foreach ($user->recoveryCodes() as $code)
                                <li class="rounded-lg border border-gold-200 bg-white px-3 py-2 text-center text-ink">{{ $code }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mt-5 flex flex-wrap gap-3">
                    @unless ($passwordConfirmed)
                        <a href="{{ route('admin.security.confirm') }}" class="inline-flex h-11 items-center rounded-xl border border-[#C9D2DE] bg-white px-4 text-sm font-bold text-navy-800 hover:bg-canvas">Kelola (konfirmasi password)</a>
                    @else
                    <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                        @csrf
                        <button type="submit" class="inline-flex h-11 items-center rounded-xl border border-[#C9D2DE] bg-white px-4 text-sm font-bold text-navy-800 hover:bg-canvas">Buat kode cadangan baru</button>
                    </form>
                    @unless ($user->role->requiresTwoFactor())
                        <form method="POST" action="{{ route('two-factor.disable') }}" x-data @submit="if (!confirm('Matikan verifikasi dua langkah? Akun Anda jadi kurang aman.')) $event.preventDefault()">
                            @csrf @method('DELETE')
                            <button type="submit" class="inline-flex h-11 items-center rounded-xl px-4 text-sm font-bold text-red-700 hover:bg-red-50">Matikan</button>
                        </form>
                    @endunless
                    @endunless
                </div>
            @elseif ($twoFactorPending && ! $passwordConfirmed)
                <p class="text-sm text-muted">Pengaktifan belum selesai. Konfirmasi password untuk melanjutkan.</p>
                <a href="{{ route('admin.security.confirm') }}" class="btn-gold mt-4 inline-flex h-12 items-center rounded-xl px-6 text-[15px] font-bold text-navy-800">Lanjutkan</a>
            @elseif ($twoFactorPending)
                <ol class="space-y-5 text-sm text-ink">
                    <li>
                        <p class="font-bold">1. Pasang aplikasi authenticator</p>
                        <p class="mt-1 text-muted">Google Authenticator atau Microsoft Authenticator (gratis di Play Store / App Store).</p>
                    </li>
                    <li>
                        <p class="font-bold">2. Pindai kode QR ini dari aplikasi</p>
                        <div class="mt-3 flex flex-col items-start gap-4 sm:flex-row sm:items-center">
                            <div class="rounded-2xl border border-line bg-white p-3 [&_svg]:size-44">{!! $qrSvg !!}</div>
                            <div class="text-muted">
                                <p>Tidak bisa memindai? Ketik kunci ini di aplikasi:</p>
                                <p class="mt-1 break-all rounded-lg bg-canvas px-3 py-2 font-mono text-[13px] text-ink">{{ trim(chunk_split($setupKey, 4, ' ')) }}</p>
                            </div>
                        </div>
                    </li>
                    <li>
                        <p class="font-bold">3. Masukkan kode 6 digit yang muncul</p>
                        <form method="POST" action="{{ route('two-factor.confirm') }}" class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-start">
                            @csrf
                            <x-ui.field name="code" label="Kode dari aplikasi" bag="confirmTwoFactorAuthentication" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus class="sm:w-56 [&_input]:text-center [&_input]:text-xl [&_input]:font-bold [&_input]:tracking-[0.35em]" />
                            <button type="submit" class="btn-navy mt-0 h-12 rounded-xl px-6 text-[15px] font-bold text-white sm:mt-7">Aktifkan</button>
                        </form>
                    </li>
                </ol>
            @elseif (! $passwordConfirmed)
                <a href="{{ route('admin.security.confirm') }}" class="btn-gold inline-flex h-12 items-center rounded-xl px-6 text-[15px] font-bold text-navy-800">Mulai aktifkan</a>
            @else
                <form method="POST" action="{{ route('two-factor.enable') }}">
                    @csrf
                    <button type="submit" class="btn-gold inline-flex h-12 items-center rounded-xl px-6 text-[15px] font-bold text-navy-800">Mulai aktifkan</button>
                </form>
            @endif
            </div>
        </section>

        {{-- Ganti password --}}
        <section class="card p-5 sm:p-7" aria-labelledby="h-pass">
            <div class="flex items-start gap-4">
                <div class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-canvas text-navy-800"><x-ui.icon name="key" class="size-6" /></div>
                <div>
                    <h2 id="h-pass" class="text-lg font-extrabold text-navy-800">Ganti password</h2>
                    <p class="mt-1 text-sm text-muted">Minimal 10 karakter, berisi huruf besar, huruf kecil, dan angka.</p>
                </div>
            </div>

            @if (session('status') === 'password-updated')
                <p class="mt-5 flex items-center gap-2 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status"><x-ui.icon name="check" /> Password berhasil diganti.</p>
            @endif

            <form method="POST" action="{{ route('user-password.update') }}" class="mt-6 space-y-5">
                @csrf @method('PUT')
                <x-ui.field name="current_password" label="Password saat ini" type="password" bag="updatePassword" autocomplete="current-password" required />
                <x-ui.field name="password" label="Password baru" type="password" bag="updatePassword" autocomplete="new-password" required />
                <x-ui.field name="password_confirmation" label="Ulangi password baru" type="password" bag="updatePassword" autocomplete="new-password" required />
                <button type="submit" class="btn-navy h-12 rounded-xl px-6 text-[15px] font-bold text-white">Simpan password</button>
            </form>
        </section>
    </div>
</x-layouts.admin>
