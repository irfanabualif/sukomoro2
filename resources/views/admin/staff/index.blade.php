@php
    use App\Models\StaffMember;
    $tabs = [null => ['Semua', $counts->sum()], 'teacher' => ['Guru', $counts['teacher'] ?? 0], 'staff' => ['Tenaga kependidikan', $counts['staff'] ?? 0]];
    $groups = $people->groupBy('type');
@endphp
<x-layouts.admin title="Guru & Karyawan" subtitle="Data pendidik dan tenaga kependidikan yang tampil di website">
    <x-slot:actions>
        <a href="{{ route('admin.structure.edit') }}" class="hidden h-11 items-center rounded-xl border border-[#C9D2DE] bg-white px-4 text-sm font-bold text-navy-800 hover:bg-canvas sm:inline-flex">Struktur organisasi</a>
        <a href="{{ route('admin.staff.create', ['jenis' => $type]) }}" class="btn-gold inline-flex h-11 items-center gap-2 rounded-xl px-4 text-sm font-bold text-navy-800">
            <x-ui.icon name="plus" class="size-4" /><span class="hidden sm:inline">Tambah orang</span><span class="sm:hidden">Tambah</span>
        </a>
    </x-slot:actions>

    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <nav class="swipe -mx-4 flex gap-2 overflow-x-auto px-4 sm:mx-0 sm:px-0" aria-label="Saring jenis">
            @foreach ($tabs as $key => [$label, $total])
                <a href="{{ route('admin.staff.index', array_filter(['jenis' => $key, 'cari' => $search ?: null])) }}" @class([
                    'inline-flex h-10 shrink-0 items-center gap-2 rounded-full px-4 text-sm font-bold transition',
                    'bg-navy-800 text-white' => $type === $key,
                    'border border-line bg-white text-navy-800 hover:bg-canvas' => $type !== $key,
                ]) @if ($type === $key) aria-current="page" @endif>
                    {{ $label }} <span class="{{ $type === $key ? 'text-gold-200' : 'text-muted' }}">{{ $total }}</span>
                </a>
            @endforeach
        </nav>
        <form method="GET" class="flex gap-2 lg:w-80" role="search">
            @if ($type)<input type="hidden" name="jenis" value="{{ $type }}">@endif
            <label class="relative flex-1">
                <span class="sr-only">Cari nama, mapel, atau jabatan</span>
                <x-ui.icon name="search" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-muted" />
                <input type="search" name="cari" value="{{ $search }}" placeholder="Cari nama, mapel, jabatan" class="field pl-12">
            </label>
        </form>
    </div>

    <a href="{{ route('admin.structure.edit') }}" class="card mb-5 flex items-center gap-3 p-4 sm:hidden">
        <x-ui.icon name="list" class="size-5 text-gold-700" />
        <span class="flex-1 text-sm font-bold text-navy-800">Atur struktur organisasi</span>
        <x-ui.icon name="chevron-right" class="size-5 text-muted" />
    </a>

    @if ($people->isEmpty())
        <div class="card px-6 py-14 text-center">
            <p class="font-bold text-navy-800">{{ $search ? 'Tidak ada yang cocok dengan pencarian.' : 'Belum ada data.' }}</p>
            <p class="mt-1 text-sm text-muted">{{ $search ? 'Coba kata kunci lain.' : 'Mulai dengan menambahkan guru atau tenaga kependidikan.' }}</p>
        </div>
    @else
        @unless ($reorderable)
            <p class="mb-3 text-sm text-muted">Urutan hanya bisa diubah saat tidak sedang mencari.</p>
        @endunless
        <div class="space-y-8">
            @foreach ($groups as $groupType => $list)
                <section aria-labelledby="g-{{ $groupType }}">
                    <h2 id="g-{{ $groupType }}" class="mb-3 flex items-baseline gap-2 text-sm font-bold uppercase tracking-[0.12em] text-muted">
                        {{ $groupType === StaffMember::TYPE_TEACHER ? 'Guru' : 'Tenaga kependidikan' }} <span class="text-gold-700">{{ $list->count() }}</span>
                    </h2>
                    <ul class="card divide-y divide-line overflow-hidden">
                        @foreach ($list as $p)
                            <li id="p-{{ $p->id }}" @class(['flex items-center gap-3 p-3 sm:gap-4 sm:px-5', 'bg-canvas/60' => ! $p->is_visible])>
                                <a href="{{ route('admin.staff.edit', $p) }}" class="flex min-w-0 flex-1 items-center gap-3 sm:gap-4">
                                    <span class="relative flex aspect-[4/5] w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-gradient-to-br from-[#EEF2F8] to-[#D9E2EF] sm:w-12">
                                        @if ($p->photo_path)
                                            <img src="{{ media_url($p->photo_path) }}" alt="" class="size-full object-cover" loading="lazy">
                                        @else
                                            <span class="text-[13px] font-extrabold text-navy-800/35">{{ $p->initials() }}</span>
                                        @endif
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span @class(['block truncate font-bold', 'text-ink' => $p->is_visible, 'text-muted' => ! $p->is_visible])>{{ $p->name }}</span>
                                        <span class="block truncate text-sm text-muted">{{ $p->headline() ?: '—' }}</span>
                                        <span class="mt-1 flex flex-wrap gap-1.5 text-[11.5px] font-bold">
                                            @if ($p->employment_status)<span class="rounded-full bg-canvas px-2 py-0.5 text-navy-800">{{ $p->employment_status }}</span>@endif
                                            @if ($p->positions_count)<span class="rounded-full bg-gold-50 px-2 py-0.5 text-gold-700">{{ $p->positions_count }} jabatan</span>@endif
                                            @unless ($p->photo_path)<span class="rounded-full bg-[#FFF4E5] px-2 py-0.5 text-[#9A5B00]">Belum ada foto</span>@endunless
                                            @unless ($p->is_visible)<span class="rounded-full bg-[#E9EDF3] px-2 py-0.5 text-muted">Disembunyikan</span>@endunless
                                        </span>
                                    </span>
                                </a>
                                @if ($reorderable)
                                    <div class="flex shrink-0 items-center">
                                        @foreach (['up' => 'arrow-up', 'down' => 'arrow-down'] as $dir => $icon)
                                            @php $disabled = ($dir === 'up' && $loop->parent->first) || ($dir === 'down' && $loop->parent->last); @endphp
                                            <form method="POST" action="{{ route('admin.staff.move', $p) }}">
                                                @csrf
                                                <input type="hidden" name="direction" value="{{ $dir }}">
                                                <button type="submit" @disabled($disabled) class="flex size-10 items-center justify-center rounded-lg text-muted hover:bg-canvas hover:text-navy-800 disabled:opacity-25" aria-label="{{ $dir === 'up' ? 'Naikkan' : 'Turunkan' }} {{ $p->name }}"><x-ui.icon :name="$icon" class="size-4" /></button>
                                            </form>
                                        @endforeach
                                    </div>
                                @endif
                                <a href="{{ route('admin.staff.edit', $p) }}" class="hidden h-10 shrink-0 items-center rounded-lg px-3 text-sm font-bold text-navy-700 hover:bg-canvas md:inline-flex">Ubah</a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    @endif
</x-layouts.admin>
