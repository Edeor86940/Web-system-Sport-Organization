#!/usr/bin/env bash
# Автоматична перевірка безпеки та базових функцій для Sport_organization.
# Запуск: bash tests/security_check_sport.sh http://localhost:8082

set -u

BASE="${1:-http://localhost:8082}"
BASE="${BASE%/}"

ADMIN_USER="${ADMIN_USER:-admin}"
ADMIN_PASS="${ADMIN_PASS:-admin123}"
STUDENT_USER="${STUDENT_USER:-student}"
STUDENT_PASS="${STUDENT_PASS:-student123}"

TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

C() { curl -sS --max-time 15 "$@"; }
CH() { curl -sS -D - -o /dev/null --max-time 15 "$@"; }

VULN=0
FUNC_FAIL=0

res() {
  if [ "$2" = "vuln" ]; then
    VULN=$((VULN + 1))
    printf '[УРАЗЛИВО ] %s\n' "$1"
  else
    printf '[ЗАХИЩЕНО ] %s\n' "$1"
  fi
}

func() {
  if [ "$2" = "ok" ]; then
    printf '[ФУНКЦІЯ OK] %s\n' "$1"
  else
    FUNC_FAIL=$((FUNC_FAIL + 1))
    printf '[ФУНКЦІЯ ЗЛАМАНА] %s\n' "$1"
  fi
}

# Підтримує обидва варіанти імені поля CSRF у формах: csrf_token або csrf
get_csrf() {
  local jar="$1"
  local path="$2"
  C -b "$jar" -c "$jar" "$BASE/$path" \
    | sed -n 's/.*name="csrf\(_token\)\{0,1\}" value="\([^"]*\)".*/\2/p' \
    | head -1
}

login_as() {
  local jar="$1"
  local user="$2"
  local pass="$3"
  local t
  t="$(get_csrf "$jar" "login.php")"
  C -b "$jar" -c "$jar" -L \
    --data-urlencode "login=$user" \
    --data-urlencode "password=$pass" \
    --data-urlencode "csrf_token=$t" \
    --data-urlencode "csrf=$t" \
    "$BASE/login.php" >/dev/null
}

echo "=== Перевірка безпеки: $BASE ==="

# T1. SQL-ін'єкція при вході
J="$TMP/t1"
t="$(get_csrf "$J" "login.php")"
RESP_T1="$(C -b "$J" -c "$J" -L \
  --data-urlencode "login=admin' OR '1'='1" \
  --data-urlencode "password=wrongpass" \
  --data-urlencode "csrf_token=$t" \
  --data-urlencode "csrf=$t" \
  "$BASE/login.php")"
if echo "$RESP_T1" | grep -qE "роль:\s*<strong>admin</strong>|Вітаю,\s*admin"; then
  res "T1 SQL-ін'єкція: обхід автентифікації при вході" vuln
else
  res "T1 SQL-ін'єкція: обхід автентифікації при вході" safe
fi

# T2. SQL-ін'єкція / UNION у пошуку за датою
RESP_T2="$(C -G "$BASE/Session/index.php" \
  --data-urlencode "q=' UNION SELECT 1, 'injected_user', 'injected_coach', '9999-99-99' -- ")"
if echo "$RESP_T2" | grep -qE "<td[^>]*>injected_user</td>"; then
  res "T2 SQL/UNION-ін'єкція у пошуку за датою" vuln
else
  res "T2 SQL/UNION-ін'єкція у пошуку за датою" safe
fi

# T3. Відображений XSS через параметр пошуку q
XSS_PAYLOAD="<script>alert('xss_search')</script>"
RESP_T3="$(C -G "$BASE/Session/index.php" --data-urlencode "q=$XSS_PAYLOAD")"
if echo "$RESP_T3" | grep -qF "$XSS_PAYLOAD"; then
  res "T3 Відображений XSS у пошуку сесій" vuln
else
  res "T3 Відображений XSS у пошуку сесій" safe
fi

# T4. CSRF при виході з системи (POST /logout.php без токена -> очікуємо 419)
A="$TMP/student_jar"
login_as "$A" "$STUDENT_USER" "$STUDENT_PASS"
CODE_T4="$(curl -s -o /dev/null -w '%{http_code}' -b "$A" -c "$A" -X POST "$BASE/logout.php")"
if [ "$CODE_T4" = "419" ]; then
  res "T4 CSRF на /logout.php блокується (HTTP 419)" safe
else
  res "T4 CSRF на /logout.php (отримано HTTP $CODE_T4 замість 419)" vuln
fi

# T5. CSRF при видаленні сесії (POST /Session/delete.php без токена -> очікуємо 419 або 403)
ADM="$TMP/admin_jar"
login_as "$ADM" "$ADMIN_USER" "$ADMIN_PASS"
CODE_T5="$(curl -s -o /dev/null -w '%{http_code}' -b "$ADM" -c "$ADM" --data-urlencode "id=999999" "$BASE/Session/delete.php")"
if [ "$CODE_T5" = "419" ] || [ "$CODE_T5" = "403" ]; then
  res "T5 CSRF на /Session/delete.php блокується (HTTP $CODE_T5)" safe
else
  res "T5 CSRF на /Session/delete.php без токена не заблоковано (HTTP $CODE_T5)" vuln
fi

# T6. Авторизація та доступ до звітів (/Session/reports.php) для student
CODE_T6="$(curl -s -o /dev/null -w '%{http_code}' -b "$A" "$BASE/Session/reports.php")"
if [ "$CODE_T6" = "403" ] || [ "$CODE_T6" = "302" ]; then
  res "T6 Доступ student до /Session/reports.php обмежено (HTTP $CODE_T6)" safe
else
  res "T6 Доступ student до /Session/reports.php відкритий (HTTP $CODE_T6)" vuln
fi

# T7. Доступ до /Session/create.php для student
CODE_T7="$(curl -s -o /dev/null -w '%{http_code}' -b "$A" "$BASE/Session/create.php")"
if [ "$CODE_T7" = "403" ] || [ "$CODE_T7" = "302" ]; then
  res "T7 Доступ student до /Session/create.php обмежено (HTTP $CODE_T7)" safe
else
  res "T7 Доступ student до /Session/create.php відкритий (HTTP $CODE_T7)" vuln
fi

# T8. Розкриття помилок SQL у відповіді
RESP_T8="$(C -G "$BASE/Session/index.php" --data-urlencode "q='")"
if echo "$RESP_T8" | grep -qiE "SQLSTATE|PDOException|You have an error in your SQL syntax"; then
  res "T8 Розкриття деталей SQL/PDO-помилок користувачу" vuln
else
  res "T8 Деталі SQL/PDO-помилок не розкриваються" safe
fi

# T9. Захисні HTTP-заголовки
HDR_ROOT="$(CH "$BASE/login.php" | tr -d '\r')"
MISS_HDR=""
for h_name in X-Frame-Options X-Content-Type-Options; do
  if ! echo "$HDR_ROOT" | grep -qi "^${h_name}:"; then
    MISS_HDR="$MISS_HDR $h_name"
  fi
done
if [ -n "$MISS_HDR" ]; then
  res "T9 Відсутні заголовки:$MISS_HDR" vuln
else
  res "T9 Заголовки X-Frame-Options та X-Content-Type-Options присутні" safe
fi

# T10. Прапорці cookie сесії (HttpOnly та SameSite)
HDR_COOKIE="$(CH "$BASE/login.php" | tr -d '\r' | grep -i '^Set-Cookie:')"
if echo "$HDR_COOKIE" | grep -qi "HttpOnly" && echo "$HDR_COOKIE" | grep -qi "SameSite"; then
  res "T10 Cookie сесії має HttpOnly та SameSite" safe
else
  res "T10 Cookie сесії без HttpOnly або SameSite" vuln
fi

# T11. Регенерація ID сесії (PHPSESSID) після успішного входу
J11="$TMP/t11"
C -b "$J11" -c "$J11" "$BASE/login.php" >/dev/null
SID_BEFORE="$(awk '/PHPSESSID/{print $7}' "$J11" | tail -1)"
login_as "$J11" "$STUDENT_USER" "$STUDENT_PASS"
SID_AFTER="$(awk '/PHPSESSID/{print $7}' "$J11" | tail -1)"
if [ -n "$SID_BEFORE" ] && [ "$SID_BEFORE" = "$SID_AFTER" ]; then
  res "T11 PHPSESSID не змінюється після входу (можлива фіксація сесії)" vuln
else
  res "T11 PHPSESSID змінюється після входу" safe
fi

echo "=== Перевірка базових функцій ==="

# F1. Сторінка входу доступна
if C "$BASE/login.php" | grep -q "Вхід у систему"; then
  func "Сторінка /login.php відкривається" ok
else
  func "Сторінка /login.php відкривається" bad
fi

# F2. Вхід admin та редирект на головну /index.php
ADM_F2="$TMP/adm_f2"
t="$(get_csrf "$ADM_F2" "login.php")"
OUT_F2="$(C -b "$ADM_F2" -c "$ADM_F2" -L \
  --data-urlencode "login=$ADMIN_USER" \
  --data-urlencode "password=$ADMIN_PASS" \
  --data-urlencode "csrf_token=$t" \
  --data-urlencode "csrf=$t" \
  "$BASE/login.php")"
if echo "$OUT_F2" | grep -q "Система управління спортивною організацією"; then
  func "Вхід admin перенаправляє на головну сторінку" ok
else
  func "Вхід admin перенаправляє на головну сторінку" bad
fi

# F3. Перегляд списку сесій та пошук за датою
if C -b "$ADM_F2" -G "$BASE/Session/index.php" --data-urlencode "q=2026" | grep -q "Тренування та сесії"; then
  func "Список /Session/index.php та пошук працюють" ok
else
  func "Список /Session/index.php та пошук працюють" bad
fi

# F4. Коректний вихід через POST /logout.php з CSRF-токеном
t_out="$(get_csrf "$ADM_F2" "Session/index.php")"
OUT_F4="$(C -b "$ADM_F2" -c "$ADM_F2" -L \
  --data-urlencode "csrf_token=$t_out" \
  --data-urlencode "csrf=$t_out" \
  "$BASE/logout.php")"
if echo "$OUT_F4" | grep -q "Вхід у систему"; then
  func "Вихід через POST /logout.php з CSRF-токеном працює" ok
else
  func "Вихід через POST /logout.php з CSRF-токеном працює" bad
fi

echo "=== Підсумок: виявлено потенційних проблем/уразливостей — $VULN; зламаних функцій — $FUNC_FAIL ==="
exit "$VULN"