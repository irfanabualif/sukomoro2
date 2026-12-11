@php $scopes = implode(', ', \App\Services\Social\MetaClient::SCOPES); @endphp
<x-layouts.admin title="Sambungan Media Sosial" subtitle="Hubungkan Halaman Facebook dan Instagram sekolah (hanya membaca postingan)">
    <a href="{{ route('admin.social.index') }}" class="mb-4 inline-flex min-h-11 items-center text-sm font-semibold text-navy-700 hover:underline">&larr; Kembali ke Media Sosial</a>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <div class="space-y-6">
            {{-- Langkah 1 --}}
            <section class="card p-5 sm:p-7">
                <p class="section-no"><span>01</span> Aplikasi Meta</p>
                <h2 class="mt-2 text-[19px] font-extrabold tracking-tight text-navy-800">Buat aplikasi di Meta for Developers</h2>
                <p class="mt-1 text-sm text-muted">Dilakukan sekali oleh admin Halaman Facebook sekolah. Nama menu di Meta bisa sedikit berbeda dari panduan ini.</p>
                <ol class="mt-5 space-y-4 text-[15px] leading-relaxed text-ink">
                    <li class="flex gap-3"><span class="w-6 shrink-0 font-extrabold text-gold-700">1.</span><span>Buka <a href="https://developers.facebook.com/apps" target="_blank" rel="noopener" class="font-semibold text-navy-700 underline">developers.facebook.com/apps</a>, buat aplikasi baru, lalu pilih kegunaan untuk <strong>mengelola Halaman</strong> (Pages).</span></li>
                    <li class="flex gap-3"><span class="w-6 shrink-0 font-extrabold text-gold-700">2.</span><span>Pastikan izin berikut ada pada kegunaan tersebut: <code class="rounded bg-canvas px-1.5 py-0.5 text-[13px]">{{ $scopes }}</code>. Semuanya hanya untuk membaca.</span></li>
                    <li class="flex gap-3"><span class="w-6 shrink-0 font-extrabold text-gold-700">3.</span>
                        <span class="min-w-0 flex-1">Di pengaturan <strong>Facebook Login</strong>, isi <em>Valid OAuth Redirect URIs</em> dengan alamat ini:
                            <span class="mt-2 flex gap-2" x-data="{ copied: false }">
                                <input type="text" readonly value="{{ $redirectUri }}" class="field h-11 min-w-0 flex-1 font-mono text-[13px]" @focus="$el.select()">
                                <button type="button" class="h-11 shrink-0 rounded-xl border border-[#C9D2DE] px-3 text-sm font-bold text-navy-800 hover:bg-canvas" @click="navigator.clipboard.writeText('{{ $redirectUri }}').then(() => { copied = true; setTimeout(() => copied = false, 2000) })" x-text="copied ? 'Tersalin' : 'Salin'">Salin</button>
                            </span>
                        </span>
                    </li>
                    <li class="flex gap-3"><span class="w-6 shrink-0 font-extrabold text-gold-700">4.</span><span>Di <strong>Peran aplikasi</strong>, pastikan akun Facebook yang akan menekan tombol Sambungkan terdaftar sebagai administrator atau pengembang aplikasi.</span></li>
                    <li class="flex gap-3"><span class="w-6 shrink-0 font-extrabold text-gold-700">5.</span><span>Salin <strong>App ID</strong> dan <strong>App Secret</strong> dari <em>Pengaturan aplikasi &gt; Dasar</em> ke formulir di bawah.</span></li>
                </ol>
            </section>

            {{-- Langkah 2 --}}
            <form method="POST" action="{{ route('admin.social.app') }}" class="card space-y-5 p-5 sm:p-7" novalidate>
                @csrf @method('PUT')
                <div>
                    <p class="section-no"><span>02</span> Kunci aplikasi</p>
                    <h2 class="mt-2 text-[19px] font-extrabold tracking-tight text-navy-800">App ID dan App Secret</h2>
                    <p class="mt-1 text-sm text-muted">Disimpan terenkripsi di server dan tidak pernah ditampilkan lagi. Jangan kirim App Secret lewat WhatsApp atau email.</p>
                </div>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-ui.field name="app_id" label="App ID" :value="$connection->app_id" inputmode="numeric" autocomplete="off" />
                    <x-ui.field name="app_secret" label="App Secret" type="password" autocomplete="new-password"
                        :placeholder="$connection->app_secret ? 'Tersimpan · isi hanya untuk mengganti' : ''" />
                </div>
                <div class="flex justify-end border-t border-line pt-5">
                    <button type="submit" class="btn-navy h-12 rounded-xl px-6 text-[15px] font-bold text-white">Simpan kunci aplikasi</button>
                </div>
            </form>

            {{-- Langkah 3 --}}
            <section class="card p-5 sm:p-7">
                <p class="section-no"><span>03</span> Sambungkan</p>
                <h2 class="mt-2 text-[19px] font-extrabold tracking-tight text-navy-800">Hubungkan Halaman dan Instagram sekolah</h2>

                @if ($pages)
                    <p class="mt-1 text-sm text-muted">Akun ini mengelola beberapa Halaman. Pilih Halaman resmi sekolah:</p>
                    <form method="POST" action="{{ route('admin.social.page') }}" class="mt-4 space-y-2">
                        @csrf
                        @foreach ($pages as $page)
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-[#C9D2DE] p-4 has-checked:border-navy-700 has-checked:bg-[#F3F6FB]">
                                <input type="radio" name="page_id" value="{{ $page['id'] }}" class="size-5 accent-navy-800" @checked($loop->first)>
                                <span><span class="block font-bold text-navy-800">{{ $page['name'] }}</span><span class="text-sm text-muted">{{ $page['ig_username'] ? 'Instagram @'.$page['ig_username'] : 'Belum ada Instagram tertaut' }}</span></span>
                            </label>
                        @endforeach
                        <button type="submit" class="btn-navy mt-2 h-12 rounded-xl px-6 text-[15px] font-bold text-white">Pakai Halaman ini</button>
                    </form>
                @elseif ($connection->isConnected())
                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between gap-4 border-t border-line pt-2"><dt class="text-muted">Halaman Facebook</dt><dd class="font-semibold">{{ $connection->page_name }}</dd></div>
                        <div class="flex justify-between gap-4 border-t border-line pt-2"><dt class="text-muted">Instagram</dt><dd class="font-semibold">{{ $connection->ig_username ? '@'.$connection->ig_username : 'Belum tertaut' }}</dd></div>
                        <div class="flex justify-between gap-4 border-t border-line pt-2"><dt class="text-muted">Disambungkan</dt><dd class="font-semibold">{{ $connection->connectedBy?->name ?? '—' }}, {{ $connection->connected_at?->translatedFormat('d M Y') }}</dd></div>
                    </dl>
                    @unless ($connection->ig_username)
                        <p class="mt-4 rounded-xl bg-gold-50 p-3.5 text-sm text-navy-800">Instagram belum tertaut. Ubah Instagram sekolah menjadi akun profesional, tautkan ke Halaman ini, lalu tekan Sambungkan ulang.</p>
                    @endunless
                    <div class="mt-5 flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('admin.social.connect') }}">@csrf<button type="submit" class="h-11 rounded-xl border border-[#C9D2DE] px-4 text-sm font-bold text-navy-800 hover:bg-canvas">Sambungkan ulang</button></form>
                        <form method="POST" action="{{ route('admin.social.disconnect') }}" x-data @submit="if (!confirm('Putuskan sambungan Facebook & Instagram? Pengambilan otomatis akan berhenti.')) $event.preventDefault()">@csrf @method('DELETE')<button type="submit" class="h-11 rounded-xl px-4 text-sm font-bold text-red-700 hover:bg-red-50">Putuskan</button></form>
                    </div>
                @else
                    <p class="mt-1 text-sm text-muted">Anda akan diarahkan ke Facebook. Masuk dengan akun admin Halaman sekolah, centang semua Halaman dan izin yang ditawarkan, lalu kembali ke sini otomatis.</p>
                    <form method="POST" action="{{ route('admin.social.connect') }}" class="mt-5">
                        @csrf
                        <button type="submit" @disabled(! $connection->hasApp()) class="btn-gold h-12 rounded-xl px-6 text-[15px] font-bold text-navy-800 disabled:opacity-50">Sambungkan Facebook &amp; Instagram</button>
                        @unless ($connection->hasApp())<p class="mt-2 text-sm text-muted">Simpan App ID dan App Secret terlebih dahulu.</p>@endunless
                    </form>
                @endif
            </section>
        </div>

        <aside class="space-y-6 xl:sticky xl:top-24 xl:self-start">
            <section class="card p-5 text-sm leading-relaxed sm:p-6">
                <h2 class="font-extrabold text-navy-800">Yang perlu diketahui</h2>
                <ul class="mt-3 space-y-2.5 text-muted">
                    <li>Website hanya <strong class="text-ink">membaca</strong> postingan; tidak bisa memposting, mengubah, atau menghapus apa pun di akun sekolah.</li>
                    <li>Instagram harus berupa <strong class="text-ink">akun profesional</strong> yang tertaut ke Halaman Facebook sekolah.</li>
                    <li>Postingan baru diambil setiap 30 menit, masuk antrean, dan tampil setelah disetujui Editor.</li>
                    <li>Foto disalin ke server website agar halaman tetap cepat.</li>
                    <li>Sambungan bisa diputus kapan saja di sini; token akses ikut dihapus.</li>
                </ul>
            </section>
        </aside>
    </div>
</x-layouts.admin>
