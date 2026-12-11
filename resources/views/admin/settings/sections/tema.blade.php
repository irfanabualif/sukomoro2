@php use App\Support\Theme; @endphp
<x-admin.section title="Warna tema" description="Dua warna menentukan tampilan seluruh website dan dashboard. Gradasi dan warna turunan dihitung otomatis.">
    <div x-data="{ p: {{ \Illuminate\Support\Js::from(old('primary', Theme::primary())) }}, a: {{ \Illuminate\Support\Js::from(old('accent', Theme::accent())) }} }" class="space-y-5">
        <div class="grid gap-5 sm:grid-cols-2">
            @foreach ([['primary', 'p', 'Warna utama', 'Latar gelap, judul, dan tombol utama. Harus cukup gelap.'], ['accent', 'a', 'Warna aksen', 'Garis aksen, angka, dan tombol sorotan.']] as [$name, $model, $label, $help])
                <div>
                    <label for="f-{{ $name }}" class="mb-1.5 block text-sm font-semibold text-ink">{{ $label }}</label>
                    <div class="flex gap-2">
                        <input type="color" x-model="{{ $model }}" class="h-11 w-14 shrink-0 cursor-pointer rounded-xl border border-[#C9D2DE] bg-white p-1" aria-label="Pilih {{ strtolower($label) }}">
                        <input id="f-{{ $name }}" name="{{ $name }}" x-model="{{ $model }}" maxlength="7" class="field h-11 font-mono uppercase @error($name) field-error @enderror">
                    </div>
                    @error($name)<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@else<p class="mt-1.5 text-[13px] text-muted">{{ $help }}</p>@enderror
                </div>
            @endforeach
        </div>

        {{-- Pratinjau langsung --}}
        <div class="overflow-hidden rounded-2xl p-6 text-white" :style="`background: linear-gradient(160deg, ${p}, color-mix(in srgb, ${p}, white 8%))`" aria-hidden="true">
            <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.18em]" :style="`color: color-mix(in srgb, ${a}, white 45%)`"><span class="h-px w-6" :style="`background:${a}`"></span>Pratinjau</p>
            <p class="mt-3 text-[26px] font-extrabold leading-tight tracking-tight">{{ setting('identity.name') }}</p>
            <span class="mt-4 inline-flex h-10 items-center rounded-full px-5 text-sm font-bold" :style="`background:${a}; color:${p}`">Tombol sorotan</span>
        </div>

        <button type="button" class="text-sm font-semibold text-navy-700 underline" @click="p = '{{ Theme::PRIMARY }}'; a = '{{ Theme::ACCENT }}'">Kembalikan ke warna bawaan</button>
    </div>
</x-admin.section>
