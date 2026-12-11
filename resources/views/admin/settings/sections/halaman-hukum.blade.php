<x-admin.section title="Kebijakan Privasi" description="Wajib ada agar sambungan Instagram & Facebook bisa diaktifkan. Format sama dengan editor Kegiatan: ## untuk subjudul, baris kosong antar paragraf. {sekolah}, {email}, dan {alamat_situs} diisi otomatis.">
    <x-admin.textarea name="privacy" label="Isi Kebijakan Privasi" :value="\App\Support\LegalPages::markdown('privacy')" rows="18" max="20000" />
    <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener" class="link-arrow text-sm">Lihat halaman <x-ui.icon name="external" class="size-3.5" /></a>
</x-admin.section>
<x-admin.section title="Syarat Layanan">
    <x-admin.textarea name="terms" label="Isi Syarat Layanan" :value="\App\Support\LegalPages::markdown('terms')" rows="16" max="20000" />
    <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener" class="link-arrow text-sm">Lihat halaman <x-ui.icon name="external" class="size-3.5" /></a>
</x-admin.section>
