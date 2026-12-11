{{-- Pindah antara tulisan sekolah dan postingan media sosial --}}
@if ($hasSocial)
    <nav class="flex gap-6 border-b border-line text-[15px] font-bold sm:gap-8" aria-label="Bagian kabar">
        @foreach (['news.index' => 'Tulisan sekolah', 'news.social' => 'Media sosial'] as $route => $label)
            <a href="{{ route($route) }}" @class([
                '-mb-px inline-flex h-14 items-center border-b-[3px] transition',
                'border-gold-500 text-navy-800' => request()->routeIs($route),
                'border-transparent text-muted hover:text-navy-800' => ! request()->routeIs($route),
            ]) @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
@endif
