{{--
    Ilustrasi foto bawaan tanpa wajah: laki-laki berpeci, perempuan berjilbab.
    Mengisi wadahnya (potong tengah), jadi bisa dipakai di kartu 4:5 maupun lingkaran.
    $tone: light (latar terang) | dark (latar gelap, misalnya kartu kepala sekolah).
--}}
@props(['person' => null, 'female' => null, 'tone' => 'light'])
@php
    $isFemale = $female ?? ($person?->isFemale() ?? false);
    $id = 'av'.substr(md5(uniqid('', true)), 0, 8);
    $skin = '#E6B894';
    $skinShade = '#D29F7B';
    $bgTop = $tone === 'dark' ? 'color-mix(in srgb, var(--color-navy-700), white 6%)' : 'color-mix(in srgb, var(--color-navy-800) 6%, white)';
    $bgBottom = $tone === 'dark' ? 'var(--color-navy-900)' : 'color-mix(in srgb, var(--color-navy-800) 16%, white)';
@endphp
<svg viewBox="0 0 200 250" preserveAspectRatio="xMidYMid slice" role="img" aria-label="{{ $isFemale ? 'Ilustrasi guru perempuan berjilbab' : 'Ilustrasi guru laki-laki berpeci' }}"
     {{ $attributes->merge(['class' => 'block size-full']) }}>
    <defs>
        <linearGradient id="{{ $id }}-bg" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" style="stop-color: {{ $bgTop }}" />
            <stop offset="1" style="stop-color: {{ $bgBottom }}" />
        </linearGradient>
        <linearGradient id="{{ $id }}-suit" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" style="stop-color: var(--color-navy-700)" />
            <stop offset="1" style="stop-color: var(--color-navy-900)" />
        </linearGradient>
        <linearGradient id="{{ $id }}-hijab" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" style="stop-color: color-mix(in srgb, var(--color-gold-500), white 52%)" />
            <stop offset="1" style="stop-color: color-mix(in srgb, var(--color-gold-500), white 28%)" />
        </linearGradient>
    </defs>

    <rect width="200" height="250" fill="url(#{{ $id }}-bg)" />
    {{-- Lingkaran lembut di belakang kepala --}}
    <circle cx="100" cy="112" r="74" style="fill: color-mix(in srgb, var(--color-gold-500) {{ $tone === 'dark' ? '14' : '10' }}%, transparent)" />

    @if ($isFemale)
        {{-- Badan --}}
        <path d="M14 250 C16 214 44 194 78 188 L122 188 C156 194 184 214 186 250 Z" fill="url(#{{ $id }}-suit)" />
        {{-- Jilbab: menutup kepala dan menjuntai di dada --}}
        <path d="M100 62 C64 62 52 94 54 128 C55 150 52 168 44 184 C40 194 46 204 60 210 C80 219 120 219 140 210 C154 204 160 194 156 184 C148 168 145 150 146 128 C148 94 136 62 100 62 Z" fill="url(#{{ $id }}-hijab)" />
        <path d="M60 210 C80 219 120 219 140 210 C134 224 118 232 100 232 C82 232 66 224 60 210 Z" style="fill: color-mix(in srgb, var(--color-gold-500), white 22%)" />
        {{-- Ciput (dalaman) membingkai wajah tanpa rupa --}}
        <ellipse cx="100" cy="124" rx="30" ry="36" style="fill: color-mix(in srgb, var(--color-gold-500), black 8%)" />
        <ellipse cx="100" cy="126" rx="25.5" ry="31" fill="{{ $skin }}" />
        <path d="M76 132 C78 150 88 157 100 157 C112 157 122 150 124 132 C122 146 112 154 100 154 C88 154 78 146 76 132 Z" fill="{{ $skinShade }}" opacity=".45" />
        {{-- Lipatan jilbab di dada --}}
        <path d="M70 170 C80 186 91 194 100 196 C109 194 120 186 130 170" fill="none" style="stroke: color-mix(in srgb, var(--color-gold-500), white 8%)" stroke-width="2.2" stroke-linecap="round" />
        <path d="M62 150 C64 168 60 182 52 194" fill="none" style="stroke: color-mix(in srgb, var(--color-gold-500), white 18%)" stroke-width="2" stroke-linecap="round" opacity=".8" />
        <path d="M138 150 C136 168 140 182 148 194" fill="none" style="stroke: color-mix(in srgb, var(--color-gold-500), white 18%)" stroke-width="2" stroke-linecap="round" opacity=".8" />
    @else
        {{-- Badan: jas, kemeja putih --}}
        <path d="M14 250 C16 212 44 194 80 188 L120 188 C156 194 184 212 186 250 Z" fill="url(#{{ $id }}-suit)" />
        <path d="M84 188 L100 222 L116 188 Z" fill="#F6F8FB" />
        <path d="M80 188 L100 222 L92 250 L70 250 L64 200 Z" style="fill: var(--color-navy-800)" opacity=".55" />
        <path d="M120 188 L100 222 L108 250 L130 250 L136 200 Z" style="fill: var(--color-navy-800)" opacity=".55" />
        <rect x="132" y="210" width="12" height="3" rx="1.5" style="fill: var(--color-gold-500)" />
        {{-- Leher --}}
        <path d="M87 150 L113 150 L114 190 C106 196 94 196 86 190 Z" fill="{{ $skinShade }}" />
        {{-- Telinga dan kepala (tanpa rupa) --}}
        <ellipse cx="67" cy="122" rx="6" ry="9" fill="{{ $skinShade }}" />
        <ellipse cx="133" cy="122" rx="6" ry="9" fill="{{ $skinShade }}" />
        <ellipse cx="100" cy="120" rx="33" ry="39" fill="{{ $skin }}" />
        {{-- Peci hitam --}}
        <path d="M66 104 L68 76 C68 69 132 69 132 76 L134 104 C120 99 80 99 66 104 Z" fill="#1B1E25" />
        <ellipse cx="100" cy="74" rx="32" ry="5.5" fill="#2A2E38" />
        <path d="M67.5 96 C82 92 118 92 132.5 96" fill="none" stroke="#3A3F4B" stroke-width="1.6" />
    @endif
</svg>
