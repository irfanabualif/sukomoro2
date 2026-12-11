<x-layouts.admin title="Pengguna" subtitle="Siapa saja yang bisa masuk ke dashboard">
    <x-slot:actions>
        <a href="{{ route('admin.users.create') }}" class="btn-gold inline-flex h-11 items-center gap-2 rounded-xl px-4 text-sm font-bold text-navy-800">
            <x-ui.icon name="plus" class="size-4" /><span class="hidden sm:inline">Tambah pengguna</span><span class="sm:hidden">Tambah</span>
        </a>
    </x-slot:actions>

    <form method="GET" class="mb-5 flex flex-col gap-3 sm:flex-row" role="search">
        <label class="relative flex-1">
            <span class="sr-only">Cari nama atau email</span>
            <x-ui.icon name="search" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-muted" />
            <input type="search" name="cari" value="{{ $search }}" placeholder="Cari nama atau email" class="field pl-12">
        </label>
        <label class="sm:w-52">
            <span class="sr-only">Peran</span>
            <select name="peran" class="field" onchange="this.form.submit()">
                <option value="">Semua peran</option>
                @foreach (\App\Enums\Role::options() as $value => $label)
                    <option value="{{ $value }}" @selected($role === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="btn-navy h-12 rounded-xl px-5 text-sm font-bold text-white sm:hidden">Cari</button>
    </form>

    @if ($users->isEmpty())
        <div class="card px-6 py-14 text-center">
            <p class="font-bold text-navy-800">Tidak ada pengguna yang cocok.</p>
            <p class="mt-1 text-sm text-muted">Ubah kata kunci atau filter peran.</p>
        </div>
    @else
        {{-- Desktop: tabel --}}
        <div class="card hidden overflow-hidden md:block">
            <table class="w-full text-left text-sm">
                <thead class="bg-canvas text-xs font-bold uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-5 py-3.5">Nama</th>
                        <th class="px-5 py-3.5">Peran</th>
                        <th class="px-5 py-3.5">2FA</th>
                        <th class="px-5 py-3.5">Login terakhir</th>
                        <th class="px-5 py-3.5"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($users as $u)
                        <tr @class(['opacity-60' => ! $u->is_active])>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-navy-800 text-[13px] font-extrabold text-gold-200">{{ $u->initials() }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate font-bold text-ink">{{ $u->name }} @if ($u->is(auth()->user()))<span class="font-semibold text-muted">(Anda)</span>@endif</p>
                                        <p class="truncate text-muted">{{ $u->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full bg-canvas px-2.5 py-1 text-xs font-bold text-navy-800">{{ $u->role->label() }}</span>
                                @unless ($u->is_active)<span class="ml-1 inline-flex rounded-full bg-red-50 px-2.5 py-1 text-xs font-bold text-red-700">Nonaktif</span>@endunless
                            </td>
                            <td class="px-5 py-4">
                                @if ($u->hasConfirmedTwoFactor())
                                    <span class="inline-flex items-center gap-1 font-semibold text-emerald-700"><x-ui.icon name="check" class="size-4" /> Aktif</span>
                                @else
                                    <span class="font-semibold {{ $u->role->requiresTwoFactor() ? 'text-gold-700' : 'text-muted' }}">Belum</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-muted">{{ $u->last_login_at?->diffForHumans() ?? 'Belum pernah' }}</td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('admin.users.edit', $u) }}" class="inline-flex h-10 items-center rounded-lg px-3 font-bold text-navy-700 hover:bg-canvas">Ubah</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- HP: kartu --}}
        <ul class="space-y-3 md:hidden">
            @foreach ($users as $u)
                <li>
                    <a href="{{ route('admin.users.edit', $u) }}" @class(['card flex items-center gap-3 p-4', 'opacity-60' => ! $u->is_active])>
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-navy-800 text-sm font-extrabold text-gold-200">{{ $u->initials() }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-bold text-ink">{{ $u->name }}</p>
                            <p class="truncate text-sm text-muted">{{ $u->email }}</p>
                            <p class="mt-1.5 flex flex-wrap gap-1.5 text-xs font-bold">
                                <span class="rounded-full bg-canvas px-2 py-0.5 text-navy-800">{{ $u->role->label() }}</span>
                                @if ($u->hasConfirmedTwoFactor())<span class="rounded-full bg-emerald-50 px-2 py-0.5 text-emerald-700">2FA aktif</span>@endif
                                @unless ($u->is_active)<span class="rounded-full bg-red-50 px-2 py-0.5 text-red-700">Nonaktif</span>@endunless
                            </p>
                        </div>
                        <x-ui.icon name="chevron-right" class="size-5 text-muted" />
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="mt-5">{{ $users->links() }}</div>
    @endif
</x-layouts.admin>
