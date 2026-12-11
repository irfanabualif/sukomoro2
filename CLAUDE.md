# Catatan proyek untuk Claude

Website + dashboard admin SMP Negeri 2 Sukomoro. Konsep lengkap ada di dokumen konsep (Claude Docs) dan desain beranda di canvas Design; keduanya dibuat di percakapan proyek "Produk Digital".

## Prinsip

- Semua teks, gambar, warna, menu, dan urutan blok halaman berasal dari database dan bisa diedit dari dashboard. Jangan menulis konten sekolah langsung di Blade.
- Mobile-first, tetapi desktop dirancang penuh (kontainer maks 1280 px, grid multi-kolom), bukan kolom HP di tengah.
- Bahasa antarmuka: Indonesia formal. Nama kelas/variabel kode: Inggris; nama test boleh Indonesia.
- Peran: Super Admin, Editor (operator/TU), Kontributor (guru, konten masuk sebagai draf).
- Postingan medsos masuk antrean dan tampil setelah disetujui Editor.

## Batasan hosting (cPanel shared, website.co.id Ultimate)

- PHP 8.3 di `/opt/alt/php83/usr/bin/php`; Composer & Git tersedia; tidak ada Node di server (aset dibangun di GitHub Actions).
- Tidak ada proses yang jalan terus: antrean memakai driver database yang diproses `schedule:run` dari cron tiap menit.
- Database MariaDB: `tauhid_skm2` (production), `tauhid_skm2stg` (staging).
- Deploy: lihat `DEPLOY.md` dan `.github/workflows/deploy.yml`. Jangan pernah commit `.env`, kunci, atau token.

## Desain

Biru dongker `#0F2A4A` + emas `#C9A227`, font Plus Jakarta Sans, gradasi berlapis dan motif titik halus pada bagian gelap, garis emas sebagai aksen label.

## Perintah

- Test: `php artisan test`
- Build aset: `npm run build`
