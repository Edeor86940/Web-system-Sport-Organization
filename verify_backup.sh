#!/usr/bin/env bash
set -euo pipefail

DB_NAME="${DB_NAME:-Sport_organization}"
LATEST_BACKUP="$(ls -1t ./backups/*.sql.gz 2>/dev/null | head -n 1 || true)"

if [[ -z "$LATEST_BACKUP" ]]; then
  echo "Архівів у ./backups не знайдено."
  exit 1
fi

echo "Перевіряємо архів: $LATEST_BACKUP"
gzip -t "$LATEST_BACKUP" && echo "Цілісність gzip: OK"

echo "Кількість рядків по таблицях у БД ${DB_NAME}:"
docker compose exec -T primary sh -c \
  "mysql -ubackup_user -p'Backup#Pass2026' -Nse \"
    SELECT table_name, table_rows
    FROM information_schema.tables
    WHERE table_schema = '${DB_NAME}'
    ORDER BY table_name;
  \""
