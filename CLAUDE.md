# Catatan proyek untuk Claude

Website + dashboard admin SMP Negeri 2 Sukomoro. Konsep lengkap ada di dokumen konsep (Claude Docs) dan desain beranda di canvas Design; keduanya dibuat di percakapan proyek "Produk Digital".

## Prinsip

- Semua teks, gambar, warna, menu, dan urutan blok halaman berasal dari database dan bisa diedit dari dashboard. Jangan menulis konten sekolah langsung di Blade.
- Mobile-first, tetapi desktop dirancang penuh (kontainer maks 1280 px, grid multi-kolom), bukan kolom HP di tengah.
- Bahasa antarmuka: Indonesia formal. Nama kelas/variabel kode: Inggris; nama test boleh Indonesia.
- Peran: Super Admin, Editor (operator/TU), Kontributor (guru, konten masuk sebagai draf).
- Postingan medsos masuk antrean dan tampil setelah disetujui Editor.

## Data sekolah

- Data awal (identitas, visi-misi-tujuan, guru & karyawan, struktur organisasi, program) diisi sekali oleh migrasi `seed_initial_school_profile` dari `database/seeders/SchoolProfileSeeder.php`; sumbernya Bahan_Profil_Sekolah.pdf (Agustus 2026). Migrasi itu tidak menimpa data yang sudah ada.
- Pengaturan situs disimpan di tabel `settings` (key -> JSON); baca dengan `setting('identity.name')`.
- Data pribadi pegawai yang TIDAK boleh disimpan/ditampilkan: tempat/tanggal lahir, nomor Karpeg, NPWP, golongan, TMT. NIP disimpan tetapi hanya tampil jika `display.show_nip` dan `show_nip` per orang sama-sama aktif.

## Modul dashboard

- Guru & Karyawan (`Admin\StaffController`), Struktur Organisasi (`Admin\OrgStructureController`), Pengaturan Situs (`Admin\SettingsController`, satu method `save<Bagian>` per tab). Semuanya butuh gate `manage-content` (Super Admin & Editor).
- Kegiatan & Berita (`Admin\PostController`, `NewsController`, `PostPolicy`): status draf → menunggu tinjauan → perlu perbaikan/terbit. Kontributor hanya mengelola tulisannya sendiri yang belum terbit; menerbitkan butuh `manage-content`. Isi ditulis Markdown dan dirender `Post::bodyHtml()` dengan HTML mentah dibuang. `published_at` di masa depan = terjadwal. Kategori di `setting('post_categories')`.
- Galeri (`Admin\AlbumController`, `GalleryController`, `AlbumPolicy`): alur tinjauan sama dengan Kegiatan lewat trait `HasReviewWorkflow` dan `ReviewablePolicy`. Foto album diunggah satu per satu ke `admin/galeri/{album}/foto` (JSON); video = ID YouTube (`AlbumItem::youtubeId`), diputar lewat youtube-nocookie.
- Media Sosial (`Admin\SocialController`, `Services\Social\MetaClient`, `SocialSync`, perintah `sosmed:sinkron` tiap 30 menit): website hanya MEMBACA postingan Halaman Facebook + Instagram profesional sekolah (izin hanya-baca, tidak pernah memposting). App ID/Secret dan token Halaman di `social_connections` (cast `encrypted`). Postingan masuk `social_posts` berstatus pending; tampil setelah Editor menyetujui. Foto disalin ke disk public, hanya dari domain CDN Meta. Menyambungkan akun = Super Admin; meninjau = Editor.
- Halaman buatan (`Admin\PageController`, `PageController`, `App\Support\PageBlocks`): isi berupa blok JSON (teks, gambar, gambar+teks, jadwal/langkah, tanya jawab, berkas unduhan, ajakan, video, album) yang dibersihkan ulang di server oleh `PageBlocks::clean()`. Rute catch-all `/{slug}` didaftarkan PALING AKHIR di `bootstrap/app.php`; slug yang dipakai rute lain ada di `Page::RESERVED`. Halaman SPMB dibuat sebagai draf oleh migrasi `seed_spmb_page`.
- Beranda tersusun dari partial `site/home/*.blade.php`; urutan, judul, dan tampil/sembunyi diatur `App\Support\HomeSections` (`setting('home.sections')`, hero selalu pertama).
- Menu situs: `App\Support\SiteMenu` (`setting('menu')`, item route/page/url, maks 8; maks 5 ditandai tampil di navigasi bawah HP).
- Warna tema: `App\Support\Theme` menurunkan variabel `--color-navy-*`/`--color-gold-*` dari dua warna (`setting('theme')`). Jangan menulis hex warna langsung di CSS/Blade; pakai `var(--color-…)`.
- SEO: `SeoController` membuat `sitemap.xml` dan `robots.txt` (di luar produksi semua diblokir).
- Kebijakan Privasi & Syarat Layanan: `App\Support\LegalPages`, bisa diedit di Pengaturan; tautannya wajib terlihat di footer.
- Cron dipasang otomatis oleh `deploy/remote-deploy.sh`; penanda `scheduler.heartbeat` di cache dipakai dashboard untuk memeriksa cron berjalan.
- Foto diperkecil di browser sebelum diunggah (`resources/js/images.js`, atribut `data-resize` pada input file) agar tidak terbentur batas unggahan hosting.
- Semua unggahan gambar lewat `App\Support\ImageStore`: dibaca ulang dengan GD (metadata EXIF/GPS terbuang), dipotong/diperkecil, disimpan WebP/PNG di disk `public`. Unggahan logo juga membuat ikon tab & aplikasi (`identity.icon_paths`).
- Batas unggahan diatur deploy di `public/.user.ini` (12M); teks bantuan memakai `ImageStore::maxLabel()` yang membaca batas PHP sebenarnya.

## Batasan hosting (cPanel shared, website.co.id Ultimate)

- PHP 8.3 di `/opt/alt/php83/usr/bin/php`; Composer & Git tersedia; tidak ada Node di server (aset dibangun di GitHub Actions).
- Tidak ada proses yang jalan terus: antrean memakai driver database yang diproses `schedule:run` dari cron tiap menit.
- Database MariaDB: `tauhid_skm2` (production), `tauhid_skm2stg` (staging).
- Deploy: lihat `DEPLOY.md` dan `.github/workflows/deploy.yml`. Jangan pernah commit `.env`, kunci, atau token.

## Desain

Biru dongker `#0F2A4A` + emas `#C9A227`, font Plus Jakarta Sans, gradasi berlapis dan motif titik halus pada bagian gelap, garis emas sebagai aksen label.

Gaya (dipilih Desember 2026): **campuran editorial + bento**. Beranda memakai blok bento (`.tile-light`, `.tile-soft`, `.tile-gold`, `.tile-navy`) untuk angka, sambutan, dan program; halaman lain bergaya editorial (`<x-site.chapter>`: label bernomor di kiri, garis tipis `.rule`, judul besar `.display`, hampir tanpa kartu). Animasi: `data-reveal` (muncul saat di-scroll) dan `data-count` (angka berhitung naik), keduanya mati jika pengguna memilih kurangi gerak.

Logo resmi: `public/images/logo-smpn2-sukomoro.webp` (besar) dan `-160.png` (header); favicon di `public/`. Gambar dari pengaturan dirender dengan `media_url()`.

## Perintah

- Test: `php artisan test`
- Build aset: `npm run build`
