@php $c = $s->get('contact', []); $so = $s->get('social', []); @endphp
<x-admin.section title="Alamat">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-ui.field name="street" label="Jalan (opsional)" :value="$c['street'] ?? ''" class="sm:col-span-2" />
        <x-ui.field name="village" label="Desa/kelurahan" :value="$c['village'] ?? ''" help="Tulis namanya saja, tanpa kata Desa." />
        <x-ui.field name="district" label="Kecamatan" :value="$c['district'] ?? ''" help="Tulis namanya saja, tanpa kata Kecamatan." />
        <x-ui.field name="regency" label="Kabupaten/kota" :value="$c['regency'] ?? ''" />
        <x-ui.field name="province" label="Provinsi" :value="$c['province'] ?? ''" />
        <x-ui.field name="postal_code" label="Kode pos" :value="$c['postal_code'] ?? ''" inputmode="numeric" maxlength="5" />
    </div>
</x-admin.section>

<x-admin.section title="Telepon & email">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-ui.field name="phone" label="Telepon" type="tel" :value="$c['phone'] ?? ''" />
        <x-ui.field name="whatsapp" label="WhatsApp (opsional)" type="tel" :value="$c['whatsapp'] ?? ''" placeholder="0812…" />
        <x-ui.field name="email" label="Email" type="email" :value="$c['email'] ?? ''" />
        <x-ui.field name="hours" label="Jam layanan" :value="$c['hours'] ?? ''" placeholder="Senin–Jumat, 07.00–15.00" />
    </div>
</x-admin.section>

<x-admin.section title="Peta" description="Titik lokasi untuk tombol Buka di Google Maps. Cara mendapatkannya: buka Google Maps, tekan lama di lokasi sekolah, lalu salin dua angka yang muncul.">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-ui.field name="latitude" label="Lintang (latitude)" :value="$c['latitude'] ?? ''" inputmode="decimal" placeholder="-7.6539" />
        <x-ui.field name="longitude" label="Bujur (longitude)" :value="$c['longitude'] ?? ''" inputmode="decimal" placeholder="111.3716" />
        <x-ui.field name="maps_query" label="Kata kunci pencarian (cadangan)" :value="$c['maps_query'] ?? ''" class="sm:col-span-2" help="Dipakai jika titik lokasi dikosongkan." />
    </div>
</x-admin.section>

<x-admin.section title="Media sosial resmi" description="Tempel alamat lengkap profil. Yang dikosongkan tidak akan tampil.">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-ui.field name="instagram" label="Instagram" type="url" :value="$so['instagram'] ?? ''" placeholder="https://instagram.com/…" />
        <x-ui.field name="tiktok" label="TikTok" type="url" :value="$so['tiktok'] ?? ''" placeholder="https://tiktok.com/@…" />
        <x-ui.field name="facebook" label="Facebook" type="url" :value="$so['facebook'] ?? ''" placeholder="https://facebook.com/…" />
        <x-ui.field name="youtube" label="YouTube" type="url" :value="$so['youtube'] ?? ''" placeholder="https://youtube.com/@…" />
    </div>
</x-admin.section>
