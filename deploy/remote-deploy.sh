#!/usr/bin/env bash
# Dijalankan DI SERVER oleh GitHub Actions (lihat .github/workflows/deploy.yml).
# Pemakaian: remote-deploy.sh <staging|production> <release-id> <docroot>
#
# Struktur di server:
#   ~/sukomoro2/<env>/releases/<release-id>/   kode tiap rilis
#   ~/sukomoro2/<env>/shared/.env              konfigurasi (dibuat sekali, tidak pernah ditimpa)
#   ~/sukomoro2/<env>/shared/storage/          upload, log, cache (dipakai bersama semua rilis)
#   ~/sukomoro2/<env>/current -> releases/<id> rilis yang sedang live
#   <docroot> -> ~/sukomoro2/<env>/current/public
set -euo pipefail

ENV_NAME="$1"
RELEASE="$2"
DOCROOT="$3"
PHP_BIN="${PHP_BIN:-/opt/alt/php83/usr/bin/php}"
KEEP_RELEASES="${KEEP_RELEASES:-5}"

case "$ENV_NAME" in staging|production) ;; *) echo "Lingkungan tidak dikenal: $ENV_NAME" >&2; exit 1 ;; esac
[[ "$RELEASE" =~ ^[0-9]{14}-[0-9a-f]{7}$ ]] || { echo "ID rilis tidak valid: $RELEASE" >&2; exit 1; }
[[ "$DOCROOT" == "$HOME"/* ]] || { echo "Document root harus di dalam $HOME: $DOCROOT" >&2; exit 1; }
command -v "$PHP_BIN" >/dev/null || PHP_BIN="$(command -v php)"

BASE="$HOME/sukomoro2/$ENV_NAME"
REL_DIR="$BASE/releases/$RELEASE"
SHARED="$BASE/shared"

echo "==> Rilis $RELEASE ke $ENV_NAME"
mkdir -p "$SHARED"/storage/{app/public,framework/{cache/data,sessions,views},logs}

# .env dibuat sekali saja (deploy pertama); setelah itu tidak pernah ditimpa.
if [[ ! -f "$SHARED/.env" ]]; then
  bash "$REL_DIR/deploy/remote-setup-env.sh" "$ENV_NAME" "$SHARED/.env"
fi

# Tautkan bagian bersama ke rilis.
rm -rf "$REL_DIR/storage"
ln -sfn "$SHARED/storage" "$REL_DIR/storage"
ln -sfn "$SHARED/.env" "$REL_DIR/.env"
echo "$RELEASE" > "$REL_DIR/RELEASE"

# File bawaan cPanel di document root (pengatur versi PHP di .htaccess, .user.ini, php.ini)
# disimpan di shared/cpanel-docroot dan disisipkan ke public/ setiap rilis, supaya
# versi & setelan PHP subdomain tidak hilang saat folder diganti tautan.
CP="$SHARED/cpanel-docroot"
mkdir -p "$CP"
capture_cpanel_files() {
  local dir="$1"
  if [[ -f "$dir/.htaccess" ]]; then
    sed -n '/# php -- BEGIN cPanel-generated handler/,/# php -- END cPanel-generated handler/p' "$dir/.htaccess" > "$CP/handler.tmp"
    if [[ -s "$CP/handler.tmp" ]]; then mv "$CP/handler.tmp" "$CP/handler.conf"; else rm -f "$CP/handler.tmp"; fi
  fi
  for f in .user.ini php.ini; do
    [[ -f "$dir/$f" ]] && cp -p "$dir/$f" "$CP/$f"
  done
  return 0
}
if [[ -d "$DOCROOT" && ! -L "$DOCROOT" ]]; then
  capture_cpanel_files "$DOCROOT"
elif [[ -d "$BASE/current/public" ]]; then
  capture_cpanel_files "$BASE/current/public"   # ambil perubahan dari MultiPHP cPanel bila ada
fi
if [[ -s "$CP/handler.conf" ]]; then
  { cat "$CP/handler.conf"; echo; cat "$REL_DIR/public/.htaccess"; } > "$REL_DIR/public/.htaccess.new"
  mv "$REL_DIR/public/.htaccess.new" "$REL_DIR/public/.htaccess"
  echo "==> Pengatur PHP cPanel disisipkan: $(grep -m1 -i 'AddHandler\|SetHandler' "$CP/handler.conf" | xargs)"
fi
for f in .user.ini php.ini; do
  [[ -f "$CP/$f" ]] && cp -p "$CP/$f" "$REL_DIR/public/$f"
done
# Batas unggahan untuk foto dari HP (3–8 MB). Nilai lain dari cPanel dibiarkan apa adanya.
UINI="$REL_DIR/public/.user.ini"
touch "$UINI"
sed -i -E -e '/^[[:space:]]*(upload_max_filesize|post_max_size|max_file_uploads)[[:space:]]*=/d' -e '/^; diatur oleh deploy sukomoro2$/d' -e '/^[[:space:]]*$/d' "$UINI"
printf '\n; diatur oleh deploy sukomoro2\nupload_max_filesize = 12M\npost_max_size = 16M\nmax_file_uploads = 20\n' >> "$UINI"

cd "$REL_DIR"
"$PHP_BIN" artisan storage:link --force --relative >/dev/null 2>&1 || "$PHP_BIN" artisan storage:link --force
"$PHP_BIN" artisan migrate --force
# Staging untuk pratinjau: isi konten contoh sekali saja (hapus dengan: php artisan demo:isi --hapus).
if [ "$ENV_NAME" = "staging" ]; then
  "$PHP_BIN" artisan demo:isi --jika-belum
fi
"$PHP_BIN" artisan optimize

# Siapkan document root SEBELUM rilis dialihkan, supaya kegagalan di sini tidak mengubah apa pun.
CPANEL_DEFAULTS='^(cgi-bin|\.well-known|\.htaccess|\.user\.ini|php\.ini)$'
if [[ -d "$DOCROOT" && ! -L "$DOCROOT" ]]; then
  OTHERS="$(ls -A "$DOCROOT" | grep -v -E "$CPANEL_DEFAULTS" || true)"
  if [[ -n "$OTHERS" ]]; then
    echo "PERINGATAN: $DOCROOT berisi file selain bawaan cPanel, jadi tidak diubah:" >&2
    echo "$OTHERS" | head -n 25 >&2
    echo "Pindahkan file tersebut (misal website lama), lalu deploy ulang." >&2
    exit 2
  fi
  BACKUP="$DOCROOT.bawaan-cpanel-$(date +%Y%m%d%H%M%S)"
  mv "$DOCROOT" "$BACKUP"
  echo "==> Isi bawaan cPanel dicadangkan ke $BACKUP"
fi

# Alihkan ke rilis baru sekaligus (atomik).
ln -sfn "$REL_DIR" "$BASE/current.tmp"
mv -Tf "$BASE/current.tmp" "$BASE/current"
echo "==> current -> $RELEASE"

ln -sfn "$BASE/current/public" "$DOCROOT"
echo "==> $DOCROOT -> $BASE/current/public"

# Jadwal Laravel (sinkron media sosial, antrean) lewat cron tiap menit; dipasang sekali, tidak dobel.
CRON_LINE="* * * * * cd $BASE/current && $PHP_BIN artisan schedule:run >> /dev/null 2>&1"
if command -v crontab >/dev/null 2>&1; then
  CURRENT_CRON="$(crontab -l 2>/dev/null || true)"
  if grep -Fq "$BASE/current && " <<<"$CURRENT_CRON"; then
    echo "==> Cron $ENV_NAME sudah terpasang"
  elif { [[ -n "$CURRENT_CRON" ]] && printf '%s\n' "$CURRENT_CRON"; printf '%s\n' "$CRON_LINE"; } | crontab - 2>/dev/null; then
    echo "==> Cron $ENV_NAME dipasang (schedule:run tiap menit)"
  else
    echo "PERINGATAN: cron tidak bisa dipasang otomatis. Tambahkan manual di cPanel > Cron Jobs:" >&2
    echo "  $CRON_LINE" >&2
  fi
else
  echo "PERINGATAN: perintah crontab tidak tersedia. Tambahkan manual di cPanel > Cron Jobs:" >&2
  echo "  $CRON_LINE" >&2
fi

# Hapus rilis lama, sisakan beberapa terakhir untuk rollback.
cd "$BASE/releases"
ls -1 | sort | head -n -"$KEEP_RELEASES" | xargs -r rm -rf
echo "==> Selesai"
