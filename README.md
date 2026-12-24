# Лабораторна робота № 5. Адміністрування БД, резервне копіювання, PITR та реплікація («Спортивна організація»)
Автор: Удовиченко Олександр Русланович, група КІ-251

## Опис
Адміністрування та перевірка багатосервісного середовища MySQL (8.0 / 8.4) у Docker Compose для бази даних `Sport_organization` (`Coachs`, `students`, `Session`): налаштування логів (`general_log`, `slow_query_log`), ролей і користувачів (`app_user` / `app_rw`, `report_user` / `reporting_ro`, `backup_user`, `repl`), автоматичного резервного копіювання з ротацією та верифікацією (`backup.sh`, `verify_backup.sh`, `cron`), відновлення на момент часу (PITR через `mysqlbinlog`) та реплікації `primary` -> `replica`[cite: 1].

## Вимоги та підготовка середовища
* Linux / WSL (Ubuntu) з встановленими **Docker** та **Docker Compose** (`docker compose`).
* Робочий каталог проєкту: `/home/edeor/DB` (усі скрипти та конфігурації з переведенням рядків `LF`).
* За потреби перевірити, що порти з `.env` / `docker-compose.yml` не зайняті іншими сервісами/контейнерами.

## Швидкий запуск Лабораторної № 5

1. **Перейти в каталог проєкту та підготувати `.env`**:
   ```bash
   cd /home/edeor/DB
   cp -n .env.example .env 2>/dev/null || true
   set -a && [ -f .env ] && source .env && set +a
   ```

2. **Запустити сервіси бази даних та реплікації**:
   ```bash
   docker compose up -d db primary replica
   docker compose ps
  

3. **Перевірити базу `Sport_organization`, користувачів і ролі**:
   ```bash
   docker compose exec -T primary sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -e "
   SHOW DATABASES LIKE '\''Sport_organization'\'';
   SHOW TABLES FROM Sport_organization;
   SELECT User, Host FROM mysql.user WHERE User IN ('\''app_user'\'','\''report_user'\'','\''backup_user'\'','\''repl'\'');
   "'
   ```

## Перевірка ключових сценаріїв Лабораторної № 5

### 1. Логи та політики облікових записів
```bash
docker compose exec -T primary sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -e "
SHOW VARIABLES LIKE '\''general_log%'\'';
SHOW VARIABLES LIKE '\''slow_query_log%'\'';
SELECT User, Host, account_locked FROM mysql.user WHERE User IN ('\''app_user'\'','\''report_user'\'','\''backup_user'\'','\''repl'\'');
"'
```

### 2. Резервне копіювання, ротація та верифікація дампів
```bash
./scripts/backup.sh
ls -lh ./backups/
./scripts/verify_backup.sh
crontab -l || true
```

### 3. Відновлення на момент часу (PITR через бінарні логи)
```bash
docker compose exec -T primary sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -e "
SHOW BINARY LOGS;
SHOW MASTER STATUS\G
"'
```

### 4. Реплікація `primary` -> `replica`
```bash
docker compose exec -T replica sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot' < sql/02_replication.sql
docker compose exec -T replica sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -e "SHOW REPLICA STATUS\G"' | grep -E "Source_Host|Source_Port|Replica_IO_Running|Replica_SQL_Running|Seconds_Behind_Source|Last_.*_Error"
```

```bash
docker compose exec -T primary sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot Sport_organization -e "
INSERT INTO Session (session_id, student_id, coach_id) VALUES (999, 1, 1)
ON DUPLICATE KEY UPDATE coach_id = VALUES(coach_id);
"'
docker compose exec -T replica sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot Sport_organization -e "
SELECT * FROM Session WHERE session_id = 999;
"'
```

## Зупинка та очищення після перевірки
```bash
cd /home/edeor/DB
docker compose down
```
