<x-layouts.admin title="Halaman" subtitle="Halaman tambahan seperti SPMB, Ekstrakurikuler, atau Unduhan">
    <x-slot:actions>
        <a href="{{ route('admin.pages.create') }}" class="btn-gold inline-flex h-11 items-center gap-2 rounded-xl px-4 text-sm font-bold text-navy-800"><x-ui.icon name="plus" class="size-4" /><span class="hidden sm:inline">Halaman baru</span><span class="sm:hidden">Baru</span></a>
    </x-slot:actions>

    @if ($pages->isEmpty())
        <div class="card px-6 py-14 text-center">
            <p class="font-bold text-navy-800">Belum ada halaman tambahan.</p>
            <p class="mx-auto mt-1 max-w-md text-sm text-muted">Susun halaman dari blok teks, gambar, jadwal, tanya jawab, dan berkas unduhan, lalu pasang di menu.</p>
        </div>
    @else
        <ul class="card divide-y divide-line overflow-hidden">
            @foreach ($pages as $page)
                <li>
                    <a href="{{ route('admin.pages.edit', $page) }}" class="flex items-center gap-4 p-4 hover:bg-canvas/60 sm:px-5">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-canvas text-gold-700"><x-ui.icon name="file" class="size-5" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-bold text-ink">{{ $page->title }}</span>
                            <span class="block truncate text-sm text-muted">/{{ $page->slug }} · {{ count($page->blocks ?? []) }} blok · diubah {{ $page->updated_at->diffForHumans() }}{{ $page->editor ? ' oleh '.$page->editor->name : '' }}</span>
                        </span>
                        <span @class(['shrink-0 rounded-full px-2.5 py-0.5 text-xs font-bold', 'bg-emerald-50 text-emerald-700' => $page->isPublished(), 'bg-[#E9EDF3] text-muted' => ! $page->isPublished()])>{{ $page->isPublished() ? 'Tampil' : 'Draf' }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.admin>
