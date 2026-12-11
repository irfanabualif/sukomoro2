<x-layouts.admin title="Album baru" subtitle="Langkah 1 dari 2: beri nama album">
    <a href="{{ route('admin.albums.index') }}" class="mb-4 inline-flex min-h-11 items-center text-sm font-semibold text-navy-700 hover:underline">&larr; Semua album</a>
    <form method="POST" action="{{ route('admin.albums.store') }}" class="card max-w-2xl space-y-5 p-5 sm:p-7" novalidate>
        @csrf
        <x-ui.field name="title" label="Judul album" placeholder="Contoh: Peringatan Hari Guru 2026" maxlength="150" required autofocus />
        <x-ui.field name="event_date" label="Tanggal kegiatan (opsional)" type="date" />
        <x-admin.textarea name="description" label="Keterangan singkat (opsional)" rows="3" max="1000" />
        <div class="flex flex-col-reverse gap-3 border-t border-line pt-5 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.albums.index') }}" class="inline-flex h-12 items-center justify-center rounded-xl px-5 text-[15px] font-bold text-navy-700 hover:bg-canvas">Batal</a>
            <button type="submit" class="btn-navy h-12 rounded-xl px-6 text-[15px] font-bold text-white">Lanjut: tambah foto &rarr;</button>
        </div>
    </form>
</x-layouts.admin>
