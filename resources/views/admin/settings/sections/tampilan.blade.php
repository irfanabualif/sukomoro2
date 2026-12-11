<x-admin.section title="Privasi pegawai" description="Pengaturan ini berlaku untuk seluruh website.">
    <x-admin.check name="show_nip" label="Izinkan NIP tampil di website" :checked="$s->get('display.show_nip', false)"
        help="Jika aktif, NIP hanya tampil untuk pegawai yang juga dicentang Tampilkan NIP di datanya masing-masing. Jika nonaktif, semua NIP disembunyikan." />
</x-admin.section>
