# Website SMP Negeri 2 Sukomoro

Website resmi sekolah dengan dashboard admin: profil, guru & karyawan, kegiatan (sinkron Instagram/TikTok/Facebook), galeri, agenda, unduhan, dan PPDB. Semua isi dan tampilan diatur dari dashboard.

- Production: https://smpnsukomoro2.sch.id (cabang `main`)
- Staging: https://staging.smpnsukomoro2.sch.id (cabang `staging`)

## Teknologi

Laravel 12 · PHP 8.3 · MariaDB · Blade + Tailwind CSS + Alpine.js · deploy via GitHub Actions + SSH ke cPanel.

## Menjalankan di komputer lokal

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
touch database/database.sqlite && php artisan migrate
php artisan serve
```

## Deploy

Lihat [DEPLOY.md](DEPLOY.md).
