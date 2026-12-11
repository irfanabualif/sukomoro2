<x-admin.section title="Kategori kabar" description="Pilihan kategori saat menulis Kegiatan & Berita, dan filter di halaman Kegiatan website.">
    <x-admin.list-editor name="post_categories" label="Daftar kategori" :items="\App\Models\Post::categories()" :rows="1" :max="12" add-label="Tambah kategori" placeholder="Contoh: Prestasi" />
    <p class="rounded-xl bg-canvas p-3.5 text-[13px] leading-snug text-muted">Mengganti nama kategori tidak mengubah tulisan lama; tulisan itu tetap memakai nama kategori yang lama sampai diubah satu per satu.</p>
</x-admin.section>
