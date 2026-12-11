@php
    use App\Models\OrgPosition;
    $initial = old('positions') ? collect(old('positions'))->map(fn ($r, $k) => [
        'key' => (string) $k, 'id' => $r['id'] ?? null, 'group' => $r['group'] ?? 'vice', 'title' => $r['title'] ?? '',
        'staff_member_id' => $r['staff_member_id'] ?? '', 'person_name' => $r['person_name'] ?? '',
    ])->values() : $rows;
    $hints = [
        'leadership' => 'Biasanya satu baris: Kepala Sekolah.',
        'committee' => 'Ketua Komite biasanya bukan pegawai; pilih "Orang lain" lalu tulis namanya.',
        'vice' => 'Kaur Kurikulum, Kesiswaan, Humas, Sarana Prasarana, dan sebagainya.',
        'administration' => 'Koordinator TU, operator, pustakawan, dan pelaksana.',
        'homeroom' => 'Satu baris per kelas, misalnya Wali Kelas VII.',
        'counselor' => 'Guru BK, TIK, atau pembimbing lain.',
    ];
@endphp
<x-layouts.admin title="Struktur Organisasi" subtitle="Bagan pimpinan dan jabatan di halaman Guru & Karyawan">
    <a href="{{ route('admin.staff.index') }}" class="mb-4 inline-flex min-h-11 items-center text-sm font-semibold text-navy-700 hover:underline">&larr; Kembali ke Guru & Karyawan</a>

    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">Ada isian yang perlu diperbaiki. Baris yang bermasalah ditandai merah.</div>
    @endif

    <form method="POST" action="{{ route('admin.structure.update') }}" novalidate
          x-data="{
            rows: {{ \Illuminate\Support\Js::from($initial) }},
            errors: {{ \Illuminate\Support\Js::from($errors->getMessages()) }},
            n: 0,
            of(g) { return this.rows.filter(r => r.group === g) },
            add(g) { this.rows.push({ key: 'n' + (++this.n) + Date.now(), id: null, group: g, title: '', staff_member_id: '', person_name: '' }); this.$nextTick(() => document.getElementById('t-' + this.rows[this.rows.length - 1].key)?.focus()) },
            remove(row) { this.rows.splice(this.rows.indexOf(row), 1) },
            move(row, d) {
                const list = this.of(row.group), i = list.indexOf(row), other = list[i + d];
                if (!other) return;
                const a = this.rows.indexOf(row), b = this.rows.indexOf(other);
                [this.rows[a], this.rows[b]] = [this.rows[b], this.rows[a]];
            },
            err(row, f) { return (this.errors['positions.' + row.key + '.' + f] || [])[0] }
          }">
        @csrf @method('PUT')
        {{-- Diisi oleh Alpine; tanpa JS form tidak boleh mengosongkan struktur --}}
        <input type="hidden" name="editor_ready" :value="'1'">

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
            @foreach (OrgPosition::GROUPS as $group => $groupLabel)
                <section class="card p-5 sm:p-6">
                    <div class="flex items-baseline justify-between gap-3">
                        <h2 class="text-[17px] font-extrabold tracking-tight text-navy-800">{{ $groupLabel }}</h2>
                        <span class="text-sm font-bold text-gold-700" x-text="of('{{ $group }}').length"></span>
                    </div>
                    <p class="mt-0.5 text-[13px] text-muted">{{ $hints[$group] }}</p>

                    <ol class="mt-4 space-y-3">
                        <template x-for="(row, i) in of('{{ $group }}')" :key="row.key">
                            <li class="rounded-xl border border-line bg-canvas/50 p-3">
                                <input type="hidden" :name="'positions[' + row.key + '][id]'" :value="row.id ?? ''">
                                <input type="hidden" :name="'positions[' + row.key + '][group]'" :value="row.group">
                                <div class="flex items-start gap-2">
                                    <div class="grid min-w-0 flex-1 grid-cols-1 gap-2">
                                        <div>
                                            <label class="sr-only" :for="'t-' + row.key">Nama jabatan</label>
                                            <input :id="'t-' + row.key" type="text" :name="'positions[' + row.key + '][title]'" x-model="row.title" maxlength="120" placeholder="Nama jabatan"
                                                   class="field h-11" :class="err(row, 'title') && 'field-error'">
                                            <p class="mt-1 text-xs text-red-700" x-show="err(row, 'title')" x-text="err(row, 'title')"></p>
                                        </div>
                                        <div>
                                            <label class="sr-only" :for="'s-' + row.key">Pemegang jabatan</label>
                                            <select :id="'s-' + row.key" :name="'positions[' + row.key + '][staff_member_id]'" x-model="row.staff_member_id" class="field h-11" :class="err(row, 'staff_member_id') && 'field-error'">
                                                <option value="">— Kosong —</option>
                                                <optgroup label="Guru">
                                                    @foreach ($people->where('type', 'teacher') as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                                                </optgroup>
                                                <optgroup label="Tenaga kependidikan">
                                                    @foreach ($people->where('type', 'staff') as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                                                </optgroup>
                                                <option value="other">Orang lain (tulis nama)…</option>
                                            </select>
                                        </div>
                                        <div x-show="row.staff_member_id === 'other'">
                                            <label class="sr-only" :for="'o-' + row.key">Nama orang</label>
                                            <input :id="'o-' + row.key" type="text" :name="'positions[' + row.key + '][person_name]'" x-model="row.person_name" maxlength="150" placeholder="Nama lengkap"
                                                   class="field h-11" :class="err(row, 'person_name') && 'field-error'">
                                            <p class="mt-1 text-xs text-red-700" x-show="err(row, 'person_name')" x-text="err(row, 'person_name')"></p>
                                        </div>
                                    </div>
                                    <div class="flex shrink-0 flex-col">
                                        <button type="button" @click="move(row, -1)" :disabled="i === 0" class="flex size-9 items-center justify-center rounded-lg text-muted hover:bg-white hover:text-navy-800 disabled:opacity-25" aria-label="Naikkan"><x-ui.icon name="arrow-up" class="size-4" /></button>
                                        <button type="button" @click="move(row, 1)" :disabled="i === of('{{ $group }}').length - 1" class="flex size-9 items-center justify-center rounded-lg text-muted hover:bg-white hover:text-navy-800 disabled:opacity-25" aria-label="Turunkan"><x-ui.icon name="arrow-down" class="size-4" /></button>
                                        <button type="button" @click="remove(row)" class="flex size-9 items-center justify-center rounded-lg text-muted hover:bg-red-50 hover:text-red-700" aria-label="Hapus jabatan"><x-ui.icon name="trash" class="size-4" /></button>
                                    </div>
                                </div>
                            </li>
                        </template>
                    </ol>
                    <button type="button" @click="add('{{ $group }}')" class="mt-3 inline-flex h-11 items-center gap-2 rounded-xl border border-dashed border-[#B8C4D3] px-4 text-sm font-bold text-navy-700 hover:border-navy-700 hover:bg-canvas">
                        <x-ui.icon name="plus" class="size-4" />Tambah jabatan
                    </button>
                </section>
            @endforeach
        </div>

        <div class="sticky bottom-[76px] z-20 mt-6 flex items-center justify-between gap-3 rounded-2xl border border-line bg-white/95 p-3 shadow-[0_10px_30px_-12px_color-mix(in_srgb,var(--color-navy-800)_25%,transparent)] backdrop-blur lg:bottom-4">
            <p class="hidden pl-2 text-sm text-muted sm:block">Perubahan baru tersimpan setelah tombol ini ditekan.</p>
            <button type="submit" class="btn-navy h-12 w-full rounded-xl px-6 text-[15px] font-bold text-white sm:w-auto">Simpan struktur</button>
        </div>
    </form>
</x-layouts.admin>
