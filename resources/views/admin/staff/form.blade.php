@php
    use App\Models\StaffMember;
    use App\Http\Controllers\Admin\StaffController;
    $editing = $person->exists;
    $isTeacher = old('type', $person->type) === StaffMember::TYPE_TEACHER;
@endphp
<x-layouts.admin :title="$editing ? 'Ubah data' : 'Tambah guru atau karyawan'" :subtitle="$editing ? $person->name : 'Data baru langsung tampil di website jika dicentang tampil'">
    <a href="{{ route('admin.staff.index', ['jenis' => $person->type]) }}" class="mb-4 inline-flex min-h-11 items-center text-sm font-semibold text-navy-700 hover:underline">&larr; Kembali ke daftar</a>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
        <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.staff.update', $person) : route('admin.staff.store') }}"
              class="card space-y-7 p-5 sm:p-7" novalidate x-data="{ type: {{ \Illuminate\Support\Js::from(old('type', $person->type)) }}, nip: {{ \Illuminate\Support\Js::from((string) old('nip', $person->nip)) }} }">
            @csrf
            @if ($editing) @method('PUT') @endif

            <x-admin.section title="Foto">
                <x-admin.image-input name="photo" label="Foto potret" :current="$person->photo_path" remove-name="remove_photo" :avatar="$person->exists ? $person : null"
                    :help="'JPG, PNG, atau WebP, maksimal '.\App\Support\ImageStore::maxLabel().'. Foto otomatis dipotong tegak 4:5 dan diperkecil; data lokasi dari kamera ikut dihapus. Pakai foto berlatar polos dengan wajah di sepertiga atas.'" />
            </x-admin.section>

            <x-admin.section title="Data utama">
                <x-ui.field name="name" label="Nama lengkap dengan gelar" :value="$person->name" placeholder="Contoh: Siti Nurhasanah, M.Pd." required />

                <fieldset>
                    <legend class="mb-2 text-sm font-semibold text-ink">Jenis kelamin</legend>
                    @php $g = old('gender', $person->exists ? ($person->isFemale() ? 'P' : 'L') : null); @endphp
                    <div class="flex flex-wrap gap-2">
                        @foreach (['L' => 'Laki-laki', 'P' => 'Perempuan'] as $value => $label)
                            <label class="flex h-11 cursor-pointer items-center gap-2 rounded-xl border border-[#C9D2DE] bg-white px-4 font-semibold text-navy-800 has-checked:border-navy-700 has-checked:bg-[#F3F6FB]"><input type="radio" name="gender" value="{{ $value }}" @checked($g === $value) class="size-4 accent-navy-800">{{ $label }}</label>
                        @endforeach
                    </div>
                    <p class="mt-1.5 text-[13px] text-muted">Menentukan ilustrasi bawaan (berpeci atau berjilbab) selama foto belum diunggah. Jika dikosongkan, dibaca dari NIP.</p>
                    @error('gender')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
                </fieldset>

                <fieldset>
                    <legend class="mb-2 text-sm font-semibold text-ink">Jenis</legend>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach ([StaffMember::TYPE_TEACHER => ['Guru', 'Mengajar mata pelajaran'], StaffMember::TYPE_STAFF => ['Tenaga kependidikan', 'Tata usaha, perpustakaan, dll.']] as $value => [$label, $desc])
                            <label class="flex cursor-pointer flex-col gap-0.5 rounded-xl border border-[#C9D2DE] bg-white p-4 has-checked:border-navy-700 has-checked:bg-[#F3F6FB] has-checked:ring-4 has-checked:ring-navy-600/10">
                                <span class="flex items-center gap-2 font-bold text-navy-800"><input type="radio" name="type" value="{{ $value }}" x-model="type" class="size-4 accent-navy-800">{{ $label }}</span>
                                <span class="text-[13px] text-muted">{{ $desc }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('type')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
                </fieldset>

                <div x-show="type === 'teacher'" @if (! $isTeacher) x-cloak @endif>
                    <x-ui.field name="subjects" label="Mata pelajaran yang diampu" :value="$person->subjects" placeholder="Contoh: Matematika, Informatika"
                        help="Pisahkan dengan koma jika lebih dari satu. Untuk kepala sekolah boleh ditulis Kepala Sekolah." />
                </div>
                <div x-show="type === 'staff'" @if ($isTeacher) x-cloak @endif>
                    <x-ui.field name="position" label="Jabatan" :value="$person->position" placeholder="Contoh: Operator Dapodik" />
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <x-ui.field name="employment_status" label="Status kepegawaian" :value="$person->employment_status" list="status-list" placeholder="PNS, PPPK, …" />
                        <datalist id="status-list">@foreach (StaffController::STATUSES as $s)<option value="{{ $s }}">@endforeach</datalist>
                    </div>
                    <x-ui.field name="education" label="Pendidikan terakhir" :value="$person->education" placeholder="Contoh: S1 Pendidikan Matematika" />
                </div>
            </x-admin.section>

            <x-admin.section title="NIP" description="Disimpan untuk arsip. Hanya tampil di website jika dicentang di sini dan pengaturan NIP situs juga aktif.">
                <x-ui.field name="nip" label="NIP (opsional)" :value="$person->nip" inputmode="numeric" autocomplete="off" x-model="nip" placeholder="18 digit" />
                <div x-show="nip.replace(/\D/g, '').length > 0">
                    <x-admin.check name="show_nip" label="Tampilkan NIP di website" :checked="$person->show_nip"
                        :help="setting('display.show_nip') ? 'Pengaturan situs: NIP boleh tampil.' : 'Saat ini pengaturan situs menyembunyikan semua NIP, jadi centang ini belum berpengaruh.'" />
                </div>
                <p class="rounded-xl bg-canvas p-3.5 text-[13px] leading-snug text-muted">Demi privasi pegawai, sistem ini tidak menyimpan tempat/tanggal lahir, nomor Karpeg, NPWP, golongan, maupun TMT.</p>
            </x-admin.section>

            <x-admin.section title="Tampilan">
                <x-admin.check name="is_visible" label="Tampilkan di website" :checked="$person->is_visible ?? true"
                    help="Jika tidak dicentang, data tetap tersimpan tetapi tidak muncul di halaman Guru & Karyawan maupun di beranda." />
            </x-admin.section>

            <div class="flex flex-col-reverse gap-3 border-t border-line pt-5 sm:flex-row sm:items-center sm:justify-end">
                <p data-resize-note hidden class="text-sm font-semibold text-navy-700 sm:mr-auto">Menyiapkan foto…</p>
                <a href="{{ route('admin.staff.index', ['jenis' => $person->type]) }}" class="inline-flex h-12 items-center justify-center rounded-xl px-5 text-[15px] font-bold text-navy-700 hover:bg-canvas">Batal</a>
                <button type="submit" class="btn-navy h-12 rounded-xl px-6 text-[15px] font-bold text-white">{{ $editing ? 'Simpan perubahan' : 'Tambah' }}</button>
            </div>
        </form>

        @if ($editing)
            <aside class="space-y-6">
                <section class="card p-5 sm:p-6">
                    <h2 class="font-extrabold text-navy-800">Jabatan di struktur</h2>
                    @if ($person->positions->isEmpty())
                        <p class="mt-1 text-sm text-muted">Belum memegang jabatan di struktur organisasi.</p>
                    @else
                        <ul class="mt-3 divide-y divide-line text-sm">
                            @foreach ($person->positions as $pos)
                                <li class="flex justify-between gap-3 py-2.5"><span class="font-semibold text-ink">{{ $pos->title }}</span><span class="text-muted">{{ \App\Models\OrgPosition::GROUPS[$pos->group] ?? '' }}</span></li>
                            @endforeach
                        </ul>
                    @endif
                    <a href="{{ route('admin.structure.edit') }}" class="mt-4 inline-flex text-sm font-bold text-navy-700 hover:underline">Atur struktur organisasi &rarr;</a>
                </section>

                <section class="card border-red-200 p-5 sm:p-6">
                    <h2 class="font-extrabold text-red-800">Hapus dari daftar</h2>
                    <p class="mt-1 text-sm text-muted">Untuk pegawai yang pindah atau pensiun. Jika hanya sementara, lebih baik hapus centang "Tampilkan di website".@if ($person->positions->isNotEmpty()) Jabatannya di struktur akan menjadi kosong.@endif</p>
                    <form method="POST" action="{{ route('admin.staff.destroy', $person) }}" class="mt-4" x-data @submit="if (!confirm({{ \Illuminate\Support\Js::from('Hapus '.$person->name.' beserta fotonya secara permanen?') }})) $event.preventDefault()">
                        @csrf @method('DELETE')
                        <button type="submit" class="inline-flex h-11 items-center rounded-xl bg-red-600 px-4 text-sm font-bold text-white hover:bg-red-700">Hapus</button>
                    </form>
                </section>
            </aside>
        @endif
    </div>
</x-layouts.admin>
