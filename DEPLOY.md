# Panduan deploy

Website: SMP Negeri 2 Sukomoro
Hosting: website.co.id paket Ultimate (cPanel, PHP 8.3), akun `tauhid`

## Cara kerja

| Cabang Git | Tujuan | Alamat |
| --- | --- | --- |
| `staging` | Uji coba | https://staging.smpnsukomoro2.sch.id |
| `main` | Website resmi | https://smpnsukomoro2.sch.id |

Setiap push ke salah satu cabang di atas menjalankan workflow **Deploy** (tab *Actions* di GitHub):

1. Uji otomatis (`php artisan test`) dan cek celah keamanan dependensi. Kalau gagal, deploy dibatalkan dan website tidak berubah.
2. Kode dirakit di GitHub (Composer + build CSS/JS), lalu dikirim lewat SSH ke `~/sukomoro2/<lingkungan>/releases/<id>`.
3. Di server: migrasi database, cache konfigurasi, lalu `current` dialihkan ke rilis baru sekaligus (tanpa downtime).
4. Document root domain menunjuk ke `~/sukomoro2/<lingkungan>/current/public`.

Lima rilis terakhir disimpan. Untuk kembali ke rilis sebelumnya: tab *Actions* → **Rollback** → *Run workflow* → pilih lingkungan.

## Struktur di server

```
/home/tauhid/sukomoro2/
  staging/
    releases/20261211140000-abc1234/   kode tiap rilis
    shared/.env                        konfigurasi (dibuat sekali, tidak pernah ditimpa deploy)
    shared/storage/                    upload foto, log, cache
    current -> releases/...            rilis yang sedang live
  production/
    (struktur sama)
/home/tauhid/public_html/staging.smpnsukomoro2.sch.id -> sukomoro2/staging/current/public
/home/tauhid/public_html/smpnsukomoro2.sch.id         -> sukomoro2/production/current/public  (cek ulang sebelum production)
```

## GitHub Secrets

Settings → Secrets and variables → Actions.

| Secret | Isi | Wajib |
| --- | --- | --- |
| `SSH_HOST` | IP server | Ya |
| `SSH_USER` | Username cPanel | Ya |
| `SSH_PRIVATE_KEY` | Private key `github-deploy` dari cPanel | Ya |
| `SSH_PORT` | Port SSH (default 22) | Jika bukan 22 |
| `SSH_PASSPHRASE` | Password kunci SSH | Jika kunci diberi password |

Jika document root di cPanel berbeda dari bawaan di atas, isi *Variables* (tab sebelah Secrets): `STG_DOCROOT` dan `PROD_DOCROOT` dengan path lengkapnya.

## Setup sekali di cPanel

1. **Database dibuat otomatis.** Saat deploy pertama tiap lingkungan, `deploy/remote-setup-env.sh` memakai cPanel UAPI lewat SSH untuk membuat database dan user (`tauhid_skm2stg` / `tauhid_skm2`) dengan password acak 33 karakter, memberi ALL PRIVILEGES, lalu menulis `shared/.env` (izin 600). Password tidak pernah dicetak ke log GitHub. Jika UAPI tidak tersedia, deploy berhenti dengan pesan; buat database manual di MySQL® Databases dan tulis `shared/.env` sesuai contoh di skrip tersebut.
2. **Subdomain staging** (Domains): document root `staging.smpnsukomoro2.sch.id` adalah `/home/tauhid/public_html/staging.smpnsukomoro2.sch.id`. Folder itu harus kosong (boleh berisi `cgi-bin`); deploy menyimpan cadangannya lalu menggantinya dengan tautan ke kode.
3. **Versi PHP web** (MultiPHP Manager / Select PHP Version): set domain dan subdomain ke PHP 8.3, dengan ekstensi `pdo_mysql`, `mbstring`, `intl`, `gd`, `fileinfo`, `zip`, `bcmath`.
4. **SSL** (SSL/TLS Status): jalankan AutoSSL untuk domain dan subdomain.
5. **Cron** (Cron Jobs), setiap menit:
   ```
   * * * * * cd /home/tauhid/sukomoro2/production/current && /opt/alt/php83/usr/bin/php artisan schedule:run >> /dev/null 2>&1
   * * * * * cd /home/tauhid/sukomoro2/staging/current && /opt/alt/php83/usr/bin/php artisan schedule:run >> /dev/null 2>&1
   ```

## Mengubah .env di server

Deploy tidak pernah menimpa `.env` yang sudah ada. Untuk mengubahnya, edit `~/sukomoro2/<lingkungan>/shared/.env` lewat File Manager cPanel, lalu jalankan workflow Deploy lagi (atau `php artisan optimize` di folder `current`).

## Akun admin

Super Admin pertama dibuat lewat Terminal cPanel (tidak ada halaman pendaftaran di web):

```
cd ~/sukomoro2/staging/current && /opt/alt/php83/usr/bin/php artisan sekolah:buat-admin
```

Ikuti pertanyaannya (nama, email, password). Setelah itu login di `/admin/login` dan aktifkan verifikasi dua langkah (wajib untuk Super Admin dan Editor). Pengguna lain ditambahkan dari menu **Pengguna** di dashboard.

Jika seseorang kehilangan HP dan kode cadangannya:

```
cd ~/sukomoro2/production/current && /opt/alt/php83/usr/bin/php artisan sekolah:reset-2fa email@pengguna
```
