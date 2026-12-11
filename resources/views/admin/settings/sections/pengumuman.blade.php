@php
    use App\Support\SiteChrome;
    $a = SiteChrome::announcementSettings();
    $dt = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d\TH:i') : null;
@endphp
<x-admin.section title="Bar pengumuman" description="Pita tipis di paling atas website untuk hal yang benar-benar perlu disorot: pendaftaran SPMB, libur mendadak, atau informasi darurat.">
    <div x-data="{ on: {{ old('enabled', $a['enabled']) ? 'true' : 'false' }}, message: @js(old('message', $a['message'] ?? '')), label: @js(old('link_label', $a['link_label'] ?? '')), style: @js(old('style', $a['style'])) }" class="space-y-5">
        <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border border-line bg-white p-4 font-semibold text-ink has-checked:border-navy-700/40 has-checked:bg-[#F3F6FB]">
            <input type="hidden" name="enabled" value="0"><input type="checkbox" name="enabled" value="1" x-model="on" class="size-5 accent-navy-800"> Tampilkan bar pengumuman
        </label>

        {{-- Pratinjau --}}
        <div class="overflow-hidden rounded-xl border border-line" :class="!on && 'opacity-40'" aria-hidden="true">
            <div class="flex min-h-11 items-center gap-3 px-4 py-2 text-[14px]" :class="'announcement-' + style">
                <span class="announcement-mark shrink-0"></span>
                <p class="min-w-0 flex-1"><span class="font-semibold" x-text="message || 'Isi pengumuman tampil di sini'"></span> <span x-show="label" class="font-extrabold underline decoration-2 underline-offset-4" x-text="label + ' →'"></span></p>
            </div>
            <div class="flex h-10 items-center border-t border-line bg-white px-4 text-xs font-bold text-muted">Header website</div>
        </div>

        <div>
            <label for="f-message" class="mb-1.5 block text-sm font-semibold text-ink">Isi pengumuman</label>
            <input id="f-message" type="text" name="message" x-model="message" maxlength="200" placeholder="Pendaftaran SPMB 2027 dibuka 2–6 Juni 2027." class="field @error('message') field-error @enderror">
            @error('message')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@else<p class="mt-1.5 text-[13px] text-muted">Singkat saja, satu kalimat. Maksimal 200 karakter.</p>@enderror
        </div>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="f-link_label" class="mb-1.5 block text-sm font-semibold text-ink">Tulisan tautan (opsional)</label>
                <input id="f-link_label" type="text" name="link_label" x-model="label" maxlength="40" placeholder="Selengkapnya" class="field @error('link_label') field-error @enderror">
                @error('link_label')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            <x-ui.field name="link_url" label="Tautan (opsional)" :value="$a['link_url']" placeholder="/spmb atau https://…" />
        </div>
        <div>
            <p class="mb-1.5 text-sm font-semibold text-ink">Warna</p>
            <div class="flex flex-wrap gap-2">
                @foreach (SiteChrome::STYLES as $value => $label)
                    <label class="flex h-11 cursor-pointer items-center gap-2 rounded-xl border border-line bg-white px-3 text-sm font-semibold has-checked:border-navy-700 has-checked:ring-2 has-checked:ring-navy-700/15">
                        <input type="radio" name="style" value="{{ $value }}" x-model="style" class="sr-only">
                        <span class="announcement-{{ $value }} size-5 rounded-full border border-black/10"></span>{{ $label }}
                    </label>
                @endforeach
            </div>
        </div>
    </div>
</x-admin.section>

<x-admin.section title="Jadwal dan tampilan" description="Kosongkan jadwal agar pengumuman tampil terus selama bar dinyalakan.">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-ui.field name="starts_at" label="Mulai tampil" type="datetime-local" :value="$dt($a['starts_at'])" />
        <x-ui.field name="ends_at" label="Berhenti tampil" type="datetime-local" :value="$dt($a['ends_at'])" help="Otomatis hilang setelah waktu ini." />
    </div>
    <div>
        <p class="mb-1.5 text-sm font-semibold text-ink">Tampil di</p>
        <div class="flex flex-wrap gap-2">
            @foreach (['all' => 'Semua halaman', 'home' => 'Beranda saja'] as $value => $label)
                <label class="flex h-11 cursor-pointer items-center gap-2 rounded-xl border border-line bg-white px-4 text-sm font-semibold has-checked:border-navy-700/40 has-checked:bg-[#F3F6FB]"><input type="radio" name="scope" value="{{ $value }}" @checked(old('scope', $a['scope']) === $value) class="size-4 accent-navy-800">{{ $label }}</label>
            @endforeach
        </div>
    </div>
    <x-admin.check name="dismissible" label="Pengunjung boleh menutup pengumuman" :checked="$a['dismissible']" help="Setelah ditutup, tidak muncul lagi di perangkat itu sampai isi pengumuman diubah. Matikan untuk informasi darurat." />
</x-admin.section>
