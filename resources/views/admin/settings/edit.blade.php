<x-layouts.admin title="Pengaturan Situs" :subtitle="$sections[$section][1]">
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[240px_minmax(0,1fr)] xl:grid-cols-[260px_minmax(0,1fr)]">
        {{-- Sub-menu: baris geser di HP, daftar tetap di desktop --}}
        <nav aria-label="Bagian pengaturan" class="lg:sticky lg:top-24 lg:self-start">
            <ul class="swipe -mx-4 flex gap-2 overflow-x-auto px-4 sm:mx-0 sm:px-0 lg:flex-col lg:gap-0.5 lg:overflow-visible">
                @foreach ($sections as $slug => [$label, $desc])
                    <li class="shrink-0">
                        <a href="{{ route('admin.settings.edit', $slug) }}" @class([
                            'flex h-10 items-center rounded-full px-4 text-sm font-bold transition lg:h-auto lg:flex-col lg:items-start lg:rounded-xl lg:px-4 lg:py-3',
                            'bg-navy-800 text-white lg:shadow-[inset_3px_0_0_var(--color-gold-500)]' => $section === $slug,
                            'border border-line bg-white text-navy-800 hover:bg-canvas lg:border-transparent lg:bg-transparent lg:hover:bg-white' => $section !== $slug,
                        ]) @if ($section === $slug) aria-current="page" x-data x-init="$el.scrollIntoView({ inline: 'center', block: 'nearest' })" @endif>
                            {{ $label }}
                            <span @class(['hidden text-xs font-medium lg:block', 'text-[#C3CEDB]' => $section === $slug, 'text-muted' => $section !== $slug])>{{ $desc }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <form method="POST" action="{{ route('admin.settings.update', $section) }}" enctype="multipart/form-data" novalidate class="min-w-0">
            @csrf @method('PUT')
            <div class="card space-y-7 p-5 sm:p-7">
                @include('admin.settings.sections.'.$section)
            </div>
            <div class="sticky bottom-[76px] z-20 mt-5 flex items-center justify-between gap-3 rounded-2xl border border-line bg-white/95 p-3 shadow-[0_10px_30px_-12px_color-mix(in_srgb,var(--color-navy-800)_25%,transparent)] backdrop-blur lg:bottom-4">
                <a href="{{ url('/') }}" target="_blank" rel="noopener" class="hidden items-center gap-1.5 pl-2 text-sm font-semibold text-navy-700 hover:underline sm:inline-flex">Lihat website <x-ui.icon name="external" class="size-3.5" /></a>
                <button type="submit" class="btn-navy h-12 w-full rounded-xl px-6 text-[15px] font-bold text-white sm:w-auto">Simpan {{ preg_match('/^\p{Lu}{2}/u', $sections[$section][0]) ? $sections[$section][0] : mb_strtolower($sections[$section][0]) }}</button>
            </div>
        </form>
    </div>
</x-layouts.admin>
