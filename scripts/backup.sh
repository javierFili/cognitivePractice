#!/usr/bin/env bash
# COGNITIVE X backup: MySQL dump + private storage, compressed, with retention.
#
#   scripts/backup.sh [destination_dir]        (default: storage/backups)
#   BACKUP_KEEP_DAYS=14 scripts/backup.sh
#
# Credentials are read from .env and passed to mysqldump through a temporary option file (mode 600),
# never on the command line (where `ps` could show them). Restore:
#   gunzip -c cognitive-x-db-YYYYmmdd-HHMMSS.sql.gz | mysql --defaults-extra-file=<file> <database>
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DEST="${1:-$APP_DIR/storage/backups}"
KEEP_DAYS="${BACKUP_KEEP_DAYS:-14}"
STAMP="$(date +%Y%m%d-%H%M%S)"

env_value() {
    # Reads KEY=value from .env (ignores comments, strips optional quotes).
    local line
    line="$(grep -E "^$1=" "$APP_DIR/.env" | tail -n 1 || true)"
    line="${line#*=}"
    line="${line%\"}"; line="${line#\"}"
    line="${line%\'}"; line="${line#\'}"
    printf '%s' "$line"
}

[ -f "$APP_DIR/.env" ] || { echo "No se encontró $APP_DIR/.env" >&2; exit 1; }
command -v mysqldump >/dev/null || { echo "mysqldump no está instalado" >&2; exit 1; }

DB_HOST="$(env_value DB_HOST)"; DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="$(env_value DB_PORT)"; DB_PORT="${DB_PORT:-3306}"
DB_DATABASE="$(env_value DB_DATABASE)"
DB_USERNAME="$(env_value DB_USERNAME)"
DB_PASSWORD="$(env_value DB_PASSWORD)"

umask 077
mkdir -p "$DEST"
OPTS="$(mktemp)"
trap 'rm -f "$OPTS"' EXIT
printf '[client]\nhost=%s\nport=%s\nuser=%s\npassword="%s"\n' "$DB_HOST" "$DB_PORT" "$DB_USERNAME" "$DB_PASSWORD" > "$OPTS"

DB_FILE="$DEST/cognitive-x-db-$STAMP.sql.gz"
mysqldump --defaults-extra-file="$OPTS" --single-transaction --quick --routines --triggers \
    --set-gtid-purged=OFF --no-tablespaces "$DB_DATABASE" 2>/dev/null | gzip -9 > "$DB_FILE" \
    || mysqldump --defaults-extra-file="$OPTS" --single-transaction --quick --routines --triggers --no-tablespaces "$DB_DATABASE" | gzip -9 > "$DB_FILE"

# A dump that ends without the completion marker is incomplete.
gunzip -c "$DB_FILE" | tail -n 1 | grep -q "Dump completed" || { echo "El volcado parece incompleto: $DB_FILE" >&2; exit 1; }

FILES_FILE="$DEST/cognitive-x-storage-$STAMP.tar.gz"
tar -czf "$FILES_FILE" -C "$APP_DIR/storage" --exclude='backups' --exclude='framework' --exclude='logs' app

( cd "$DEST" && sha256sum "$(basename "$DB_FILE")" "$(basename "$FILES_FILE")" > "cognitive-x-$STAMP.sha256" )

find "$DEST" -maxdepth 1 -type f -name 'cognitive-x-*' -mtime +"$KEEP_DAYS" -delete

echo "Copia creada:"
echo "  $DB_FILE ($(du -h "$DB_FILE" | cut -f1))"
echo "  $FILES_FILE ($(du -h "$FILES_FILE" | cut -f1))"
echo "  Retención: $KEEP_DAYS días en $DEST"
