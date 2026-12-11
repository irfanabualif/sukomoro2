@php $st = $s->get('stats', []); $f = $s->get('facilities', []); @endphp
<x-admin.section title="Peserta didik" description="Diperbarui setiap semester, misalnya dari Data Pokok Pendidikan.">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
        <x-ui.field name="students_male" label="Laki-laki" type="number" min="0" :value="$st['students_male'] ?? ''" inputmode="numeric" />
        <x-ui.field name="students_female" label="Perempuan" type="number" min="0" :value="$st['students_female'] ?? ''" inputmode="numeric" />
        <x-ui.field name="study_groups" label="Rombongan belajar" type="number" min="0" :value="$st['study_groups'] ?? ''" inputmode="numeric" />
    </div>
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-ui.field name="period" label="Periode data" :value="$st['period'] ?? ''" placeholder="Semester 2026/2027 Gasal" />
        <x-ui.field name="source" label="Sumber data" :value="$st['source'] ?? ''" />
        <x-ui.field name="source_url" label="Tautan sumber" type="url" :value="$st['source_url'] ?? ''" class="sm:col-span-2" />
    </div>
</x-admin.section>

<x-admin.section title="Sarana & prasarana">
    <div class="grid grid-cols-2 gap-5 sm:grid-cols-4">
        <x-ui.field name="classrooms" label="Ruang kelas" type="number" min="0" :value="$f['classrooms'] ?? ''" inputmode="numeric" />
        <x-ui.field name="laboratories" label="Laboratorium" type="number" min="0" :value="$f['laboratories'] ?? ''" inputmode="numeric" />
        <x-ui.field name="libraries" label="Perpustakaan" type="number" min="0" :value="$f['libraries'] ?? ''" inputmode="numeric" />
        <x-ui.field name="land_area_m2" label="Luas lahan (m²)" type="number" min="0" :value="$f['land_area_m2'] ?? ''" inputmode="numeric" />
    </div>
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-ui.field name="electricity" label="Listrik" :value="$f['electricity'] ?? ''" placeholder="PLN 5.500 VA" />
        <x-ui.field name="internet" label="Internet" :value="$f['internet'] ?? ''" />
    </div>
</x-admin.section>
