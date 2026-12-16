#!/usr/bin/env bash
set -Eeuo pipefail
: "${BACKEND_DIR:?Path absolut backend}"
: "${DB_NAME:?Nama database monitoring}"
: "${DB_OPTIONS:?Path file opsi MariaDB privat berisi login backup}"
: "${BACKUP_DIR:?Direktori tujuan privat}"
: "${AGE_RECIPIENT:?Public key age penerima backup}"
: "${WEB_UNIT:?Unit PHP-FPM khusus host monitoring}"
[[ "$DB_NAME" =~ ^[a-zA-Z0-9_]+$ ]] || exit 2
umask 077
mkdir -p "$BACKUP_DIR"
BACKUP_DIR=$(cd "$BACKUP_DIR" && pwd)
cd "$BACKEND_DIR"
tmp=$(mktemp -d)
stamp=$(date -u +%Y%m%dT%H%M%SZ)
part="$BACKUP_DIR/monitoring-$stamp.tar.gz.age.part"
worker=monitoring-worker.service
timer=monitoring-scheduler.timer
# Require normal service state before assuming responsibility for recovery.
for unit in "$worker" "$timer" "$WEB_UNIT"; do systemctl is-active --quiet "$unit" || exit 2; done
[[ ! -e storage/framework/down ]] || { echo "Mode pemeliharaan sudah aktif"; exit 2; }
cleanup(){
  code=$?
  trap - EXIT
  php artisan up || code=1
  systemctl start "$WEB_UNIT" "$worker" "$timer" || code=1
  rm -rf -- "$tmp"
  rm -f -- "$part"
  exit "$code"
}
trap cleanup EXIT
php artisan down
systemctl stop "$timer" monitoring-scheduler.service "$worker" "$WEB_UNIT"
mariadb-dump --defaults-extra-file="$DB_OPTIONS" --single-transaction --hex-blob --no-tablespaces "$DB_NAME" > "$tmp/monitoring.sql"
mkdir -p "$tmp/private"
cp -a storage/app/private/. "$tmp/private/"
printf '%s\n' "$stamp" > "$tmp/timestamp-utc.txt"
cp composer.lock "$tmp/composer.lock"
(cd "$tmp" && find private monitoring.sql timestamp-utc.txt composer.lock -type f -print0 | sort -z | xargs -0 sha256sum > SHA256SUMS)
tar -C "$tmp" -czf - . | age -r "$AGE_RECIPIENT" -o "$part"
mv "$part" "${part%.part}"
echo "Arsip tersedia di $BACKUP_DIR"
