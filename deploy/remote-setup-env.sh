#!/usr/bin/env bash
# Dijalankan DI SERVER oleh remote-deploy.sh saat shared/.env belum ada (deploy pertama).
# Membuat database + user MariaDB lewat cPanel UAPI dengan password acak, lalu menulis .env.
# Password hanya tersimpan di .env server (izin 600), tidak pernah dicetak ke log.
# Pemakaian: remote-setup-env.sh <staging|production> <path .env>
set -euo pipefail

ENV_NAME="$1"
ENV_FILE="$2"

case "$ENV_NAME" in
  production) APP_URL="https://smpnsukomoro2.sch.id";         DB="tauhid_skm2";    LEVEL=warning ;;
  staging)    APP_URL="https://staging.smpnsukomoro2.sch.id"; DB="tauhid_skm2stg"; LEVEL=debug ;;
  *) echo "Lingkungan tidak dikenal: $ENV_NAME" >&2; exit 1 ;;
esac

if ! command -v uapi >/dev/null 2>&1; then
  echo "Perintah uapi cPanel tidak tersedia lewat SSH." >&2
  echo "Buat database & user '$DB' manual di cPanel, lalu buat $ENV_FILE (lihat DEPLOY.md)." >&2
  exit 1
fi

# Jalankan UAPI; gagal jika status bukan 1. Argumen tidak pernah ikut dicetak.
uapi_call() {
  local out
  out="$(uapi --output=json "$@" 2>&1)" || true
  if ! grep -q '"status"[[:space:]]*:[[:space:]]*1' <<<"$out"; then
    echo "UAPI $1 $2 gagal:" >&2
    grep -o '"errors"[^]]*]' <<<"$out" >&2 || echo "(tanpa pesan)" >&2
    return 1
  fi
  printf '%s' "$out"
}

PASS="$(head -c 64 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 30)Aa7"

DBS="$(uapi_call Mysql list_databases)"
if grep -q "\"$DB\"" <<<"$DBS"; then
  echo "==> Database $DB sudah ada"
else
  uapi_call Mysql create_database "name=$DB" >/dev/null
  echo "==> Database $DB dibuat"
fi

USERS="$(uapi_call Mysql list_users)"
if grep -q "\"$DB\"" <<<"$USERS"; then
  uapi_call Mysql set_password "user=$DB" "password=$PASS" >/dev/null
  echo "==> Password user $DB diperbarui"
else
  uapi_call Mysql create_user "name=$DB" "password=$PASS" >/dev/null
  echo "==> User $DB dibuat"
fi

uapi_call Mysql set_privileges_on_database "user=$DB" "database=$DB" "privileges=ALL%20PRIVILEGES" >/dev/null
echo "==> Hak akses $DB diberikan"

umask 077
cat > "$ENV_FILE" <<EOF
APP_NAME="SMP Negeri 2 Sukomoro"
APP_ENV=$ENV_NAME
APP_KEY=base64:$(head -c 32 /dev/urandom | base64)
APP_DEBUG=false
APP_URL=$APP_URL
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID
APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12
LOG_CHANNEL=daily
LOG_LEVEL=$LEVEL
DB_CONNECTION=mariadb
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=$DB
DB_USERNAME=$DB
DB_PASSWORD=$PASS
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
MAIL_MAILER=log
EOF
chmod 600 "$ENV_FILE"
echo "==> .env dibuat untuk $ENV_NAME"
