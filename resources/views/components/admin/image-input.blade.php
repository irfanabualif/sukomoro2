{{-- Pilih gambar dengan pratinjau langsung. $shape: portrait | logo --}}
@props(['name', 'label', 'current' => null, 'help' => null, 'shape' => 'portrait', 'removeName' => null, 'removeLabel' => 'Hapus foto', 'placeholder' => null, 'resize' => true, 'avatar' => null])
@php $error = $errors->first($name); @endphp
<div x-data="{ preview: null, remove: false, pick(e) { const f = e.target.files[0]; this.remove = false; this.preview = f ? URL.createObjectURL(f) : null; } }">
    <p class="mb-2 text-sm font-semibold text-ink">{{ $label }}</p>
    <div @class(['flex items-start gap-4 sm:gap-5', 'flex-col' => $shape === 'cover'])>
        <div @class([
            'relative flex shrink-0 items-center justify-center overflow-hidden',
            'aspect-[4/5] w-28 rounded-2xl bg-gradient-to-br from-[#EEF2F8] to-[#D9E2EF] sm:w-32' => $shape === 'portrait',
            'size-28 rounded-2xl border border-line bg-[repeating-conic-gradient(#F1F4F8_0_25%,#fff_0_50%)] bg-[length:16px_16px] p-3 sm:size-32' => $shape === 'logo',
            'aspect-video w-full rounded-xl bg-gradient-to-br from-[#EEF2F8] to-[#D9E2EF]' => $shape === 'cover',
        ])>
            <template x-if="preview"><img :src="preview" alt="Pratinjau" class="size-full {{ $shape === 'logo' ? 'object-contain' : 'object-cover' }}"></template>
            <template x-if="!preview && !remove">
                @if ($current)
                    <img src="{{ media_url($current) }}" alt="" class="size-full {{ $shape === 'logo' ? 'object-contain' : 'object-cover' }}">
                @elseif ($avatar)
                    <x-site.avatar :person="$avatar" class="absolute inset-0" />
                @else
                    <span class="text-[32px] font-extrabold text-navy-800/25">{{ $placeholder }}</span>
                @endif
            </template>
            <template x-if="!preview && remove"><span class="px-2 text-center text-xs font-bold text-muted">Foto akan dihapus</span></template>
        </div>
        <div @class(['min-w-0 flex-1', 'w-full' => $shape === 'cover'])>
            <label class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-xl border border-[#C9D2DE] bg-white px-4 text-sm font-bold text-navy-800 hover:bg-canvas focus-within:ring-4 focus-within:ring-navy-600/15">
                <x-ui.icon name="upload" class="size-4" />
                <span x-text="preview ? 'Ganti pilihan' : '{{ $current ? 'Ganti gambar' : 'Pilih gambar' }}'">{{ $current ? 'Ganti gambar' : 'Pilih gambar' }}</span>
                <input type="file" name="{{ $name }}" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pick($event)" @if ($resize) data-resize @endif>
            </label>
            @if ($removeName && $current)
                <label class="mt-2 flex min-h-10 cursor-pointer items-center gap-2 text-sm text-muted">
                    <input type="checkbox" name="{{ $removeName }}" value="1" class="size-4 accent-red-600" x-model="remove" :disabled="!!preview">
                    {{ $removeLabel }}
                </label>
            @endif
            <p class="mt-2 text-[13px] leading-snug text-muted">{{ $help }}</p>
            @if ($error)<p class="mt-1.5 text-sm text-red-700">{{ $error }}</p>@endif
        </div>
    </div>
</div>
