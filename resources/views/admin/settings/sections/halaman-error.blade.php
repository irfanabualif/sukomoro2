@php
    use App\Support\ErrorPages;
    $saved = (array) $s->get('errors', []);
    $titles = [404 => ['Halaman tidak ditemukan (404)', 'Muncul saat alamat salah ketik atau halaman sudah dihapus.'], 500 => ['Gangguan server (500)', 'Muncul saat terjadi kesalahan teknis. Halaman ini tetap tampil walau database bermasalah.'], 503 => ['Sedang perawatan (503)', 'Muncul saat website sedang diperbarui.']];
@endphp
@foreach (ErrorPages::EDITABLE as $code)
    @php $page = array_merge(ErrorPages::DEFAULTS[$code], array_filter((array) ($saved[$code] ?? []))); @endphp
    <x-admin.section :title="$titles[$code][0]" :description="$titles[$code][1]">
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-[minmax(0,1fr)_200px]">
            <x-ui.field name="pages[{{ $code }}][title]" id="f-e{{ $code }}-title" label="Judul" :value="$page['title']" maxlength="80" />
            <x-ui.field name="pages[{{ $code }}][button]" id="f-e{{ $code }}-button" label="Tulisan tombol" :value="$page['button']" maxlength="30" />
        </div>
        <x-admin.textarea name="pages[{{ $code }}][message]" id="f-e{{ $code }}-message" label="Pesan" :value="$page['message']" rows="3" max="400" />
        <a href="{{ $code === 404 ? url('/halaman-contoh-tidak-ada') : route('admin.settings.error-preview', $code) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-sm font-semibold text-navy-700 hover:underline">Lihat contoh halaman <x-ui.icon name="external" class="size-3.5" /></a>
    </x-admin.section>
@endforeach
