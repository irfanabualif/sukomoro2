<x-admin.section title="Visi">
    <x-admin.textarea name="vision" label="Rumusan visi" :value="$s->get('vision')" rows="3" max="500" required />
    <x-admin.list-editor name="vision_indicators" label="Indikator visi" :items="$s->get('vision_indicators', [])" add-label="Tambah indikator" />
</x-admin.section>
<x-admin.section title="Misi">
    <x-admin.list-editor name="missions" label="Daftar misi" :items="$s->get('missions', [])" add-label="Tambah misi" />
</x-admin.section>
<x-admin.section title="Tujuan">
    <x-admin.list-editor name="goals" label="Daftar tujuan" :items="$s->get('goals', [])" add-label="Tambah tujuan" />
</x-admin.section>
