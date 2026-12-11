<x-layouts.admin title="Log aktivitas" subtitle="Login, perubahan pengguna, dan kejadian keamanan">
    @php $tabs = ['' => 'Semua', 'keamanan' => 'Keamanan', 'login' => 'Login', 'pengguna' => 'Pengguna']; @endphp
    <div class="-mx-4 mb-5 flex gap-2 overflow-x-auto px-4 sm:mx-0 sm:px-0" role="tablist">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('admin.activity', array_filter(['jenis' => $key])) }}" role="tab" aria-selected="{{ ($filter ?? '') === $key ? 'true' : 'false' }}"
               @class(['inline-flex h-10 shrink-0 items-center rounded-full px-4 text-sm font-semibold',
                       'btn-navy text-white' => ($filter ?? '') === $key,
                       'border border-[#C9D2DE] bg-white text-navy-800' => ($filter ?? '') !== $key])>{{ $label }}</a>
        @endforeach
    </div>

    <section class="card overflow-hidden">
        <ul class="divide-y divide-line">
            @forelse ($logs as $log)
                <li class="grid grid-cols-1 gap-1 px-5 py-4 md:grid-cols-[180px_minmax(0,1fr)_200px] md:items-center md:gap-4">
                    <p class="text-xs font-semibold text-muted md:text-sm">{{ $log->created_at->translatedFormat('d M Y, H.i') }}</p>
                    <div class="min-w-0">
                        <p class="text-sm"><span @class(['mr-2 inline-flex rounded-full px-2 py-0.5 text-[11.5px] font-bold', 'bg-red-50 text-red-700' => $log->isWarning(), 'bg-canvas text-navy-800' => ! $log->isWarning()])>{{ $log->actionLabel() }}</span><span class="font-bold">{{ $log->user?->name ?? 'Tamu' }}</span></p>
                        <p class="mt-1 text-sm text-muted">{{ $log->description }}</p>
                    </div>
                    <p class="truncate text-xs text-muted md:text-right">IP {{ $log->ip_address ?? '-' }}</p>
                </li>
            @empty
                <li class="px-5 py-12 text-center text-sm text-muted">Belum ada catatan.</li>
            @endforelse
        </ul>
    </section>
    <div class="mt-5">{{ $logs->links() }}</div>
</x-layouts.admin>
