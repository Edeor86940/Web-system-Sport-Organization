cd /home/edeor/DB
cat <<'EOF' > ./scripts/verify_backup.sh
#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."
set -a
[ -f .env ] && source .env
set +a

BACKUP_DIR="${BACKUP_DIR:-./backups}"
DB="${MYSQL_DATABASE:-Sport_organization}"
VERIFY_DB="${DB}_verify"
ARCHIVE="${1:-}"

if [ -z "$ARCHIVE" ]; then
  ARCHIVE="$(ls -1t "${BACKUP_DIR}/${DB}_"*.sql.gz 2>/dev/null | head -n 1 || true)"
fi

if [ -z "$ARCHIVE" ] || [ ! -f "$ARCHIVE" ]; then
  echo "ERROR: backup archive not found" >&2
  exit 1
fi

gzip -t "$ARCHIVE"

run_sql() {
  local sql="$1"
  docker compose exec -T primary sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -N -B -e "$1"' _ "$sql"
}

cleanup() {
  run_sql "DROP DATABASE IF EXISTS \`${VERIFY_DB}\`;" >/dev/null 2>&1 || true
}
trap cleanup EXIT

run_sql "DROP DATABASE IF EXISTS \`${VERIFY_DB}\`; CREATE DATABASE \`${VERIFY_DB}\`;"
gunzip -c "$ARCHIVE" | docker compose exec -T primary sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot "$1"' _ "$VERIFY_DB"

printf "%-20s %10s %10s %10s\n" "TABLE" "ORIGINAL" "RESTORED" "RESULT"

MISMATCH=0
while IFS= read -r tbl; do
  [ -z "$tbl" ] && continue
  ORIG_CNT="$(run_sql "SELECT COUNT(*) FROM \`${DB}\`.\`${tbl}\`;")"
  if VERIFY_CNT="$(run_sql "SELECT COUNT(*) FROM \`${VERIFY_DB}\`.\`${tbl}\`;" 2>/dev/null)"; then
    if [ "$ORIG_CNT" = "$VERIFY_CNT" ]; then
      printf "%-20s %10s %10s %10s\n" "$tbl" "$ORIG_CNT" "$VERIFY_CNT" "OK"
    else
      printf "%-20s %10s %10s %10s\n" "$tbl" "$ORIG_CNT" "$VERIFY_CNT" "MISMATCH"
      MISMATCH=1
    fi
  else
    printf "%-20s %10s %10s %10s\n" "$tbl" "$ORIG_CNT" "MISSING" "MISMATCH"
    MISMATCH=1
  fi
done < <(run_sql "SELECT table_name FROM information_schema.tables WHERE table_schema='${DB}' AND table_type='BASE TABLE' ORDER BY table_name;")

if [ "$MISMATCH" -ne 0 ]; then
  echo "Копія пошкоджена або має розбіжності."
  exit 1
fi

echo "Копія придатна до відновлення."
EOF
chmod +x ./scripts/verify_backup.sh
./scripts/verify_backup.sh ./backups/Sport_organization_2026-12-10_130534.sql.gz
echo "Exit code: $?"