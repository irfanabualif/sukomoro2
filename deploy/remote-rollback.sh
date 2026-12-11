#!/usr/bin/env bash
# Kembalikan website ke rilis sebelumnya. Dijalankan DI SERVER oleh workflow "Rollback".
# Pemakaian: remote-rollback.sh <staging|production>
# Catatan: migrasi database tidak dibatalkan otomatis.
set -euo pipefail
ENV_NAME="$1"
PHP_BIN="${PHP_BIN:-/opt/alt/php83/usr/bin/php}"
case "$ENV_NAME" in staging|production) ;; *) echo "Lingkungan tidak dikenal: $ENV_NAME" >&2; exit 1 ;; esac
command -v "$PHP_BIN" >/dev/null || PHP_BIN="$(command -v php)"

BASE="$HOME/sukomoro2/$ENV_NAME"
CURRENT="$(basename "$(readlink -f "$BASE/current")")"
PREV="$(ls -1 "$BASE/releases" | sort | awk -v cur="$CURRENT" '$0 < cur' | tail -n 1)"
[[ -n "$PREV" ]] || { echo "Tidak ada rilis sebelum $CURRENT" >&2; exit 1; }

ln -sfn "$BASE/releases/$PREV" "$BASE/current.tmp"
mv -Tf "$BASE/current.tmp" "$BASE/current"
cd "$BASE/current" && "$PHP_BIN" artisan optimize
echo "==> $ENV_NAME kembali ke $PREV (sebelumnya $CURRENT)"
