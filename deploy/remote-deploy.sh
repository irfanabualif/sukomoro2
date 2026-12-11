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

cd "$REL_DIR"
"$PHP_BIN" artisan storage:link --force --relative >/dev/null 2>&1 || "$PHP_BIN" artisan storage:link --force
"$PHP_BIN" artisan migrate --force
"$PHP_BIN" artisan optimize

# Alihkan ke rilis baru sekaligus (atomik).
ln -sfn "$REL_DIR" "$BASE/current.tmp"
mv -Tf "$BASE/current.tmp" "$BASE/current"
echo "==> current -> $RELEASE"

# Arahkan document root domain ke current/public.
if [[ -L "$DOCROOT" || ! -e "$DOCROOT" ]]; then
  ln -sfn "$BASE/current/public" "$DOCROOT"
elif [[ -d "$DOCROOT" && -z "$(ls -A "$DOCROOT" 2>/dev/null | grep -v -E '^(cgi-bin|\.well-known)$' || true)" ]]; then
  # Folder bawaan cPanel yang masih kosong: simpan cadangannya, lalu ganti dengan tautan.
  mv "$DOCROOT" "$DOCROOT.bawaan-cpanel-$(date +%Y%m%d%H%M%S)"
  ln -sfn "$BASE/current/public" "$DOCROOT"
else
  echo "PERINGATAN: $DOCROOT berisi file lain, jadi tidak diubah. Isinya:" >&2
  ls -lA "$DOCROOT" | head -n 25 >&2
  echo "Pindahkan isinya dulu (misal website lama), lalu deploy ulang." >&2
  exit 2
fi
echo "==> $DOCROOT -> $BASE/current/public"

# Hapus rilis lama, sisakan beberapa terakhir untuk rollback.
cd "$BASE/releases"
ls -1 | sort | head -n -"$KEEP_RELEASES" | xargs -r rm -rf
echo "==> Selesai"
