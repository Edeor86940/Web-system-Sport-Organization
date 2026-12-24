#!/usr/bin/env bash
set -euo pipefail

BACKUP_DIR="${BACKUP_DIR:-./backups}"
RETENTION_DAYS="${RETENTION_DAYS:-7}"
DB_NAME="${DB_NAME:-Sport_organization}"
TIMESTAMP="$(date +%F_%H-%M-%S)"
OUT_FILE="${BACKUP_DIR}/${DB_NAME}_${TIMESTAMP}.sql.gz"

mkdir -p "$BACKUP_DIR"

docker compose exec -T primary sh -c \
  "mysqldump -ubackup_user -p'Backup#Pass2026' --single-transaction --routines --triggers --events --set-gtid-purged=OFF ${DB_NAME}" \
  | gzip > "$OUT_FILE"

find "$BACKUP_DIR" -maxdepth 1 -type f -name '*.sql.gz' -mtime "+${RETENTION_DAYS}" -delete
echo "Створено копію: $OUT_FILE"
