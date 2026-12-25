<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';

$pdo = db();

$dateFrom = trim((string)($_GET['date_from'] ?? ''));
$dateTo   = trim((string)($_GET['date_to'] ?? ''));
$coachId  = filter_var($_GET['coach_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$coachId  = ($coachId === false || $coachId === null) ? 0 : (int)$coachId;
$q        = trim((string)($_GET['q'] ?? ''));

$coaches = $pdo->query('SELECT coach_id, full_name FROM Coachs ORDER BY full_name ASC')->fetchAll();

$where  = [];
$params = [];

if ($dateFrom !== '') {
    $where[] = 'DATE(s.date_of_session) >= :date_from';
    $params[':date_from'] = $dateFrom;
}
if ($dateTo !== '') {
    $where[] = 'DATE(s.date_of_session) <= :date_to';
    $params[':date_to'] = $dateTo;
}
if ($coachId > 0) {
    $where[] = 's.coach_id = :coach_id';
    $params[':coach_id'] = $coachId;
}
if ($q !== '') {
    $where[] = '(st.full_name LIKE :q OR c.full_name LIKE :q OR CAST(s.date_of_session AS CHAR) LIKE :q)';
    $params[':q'] = '%' . addcslashes($q, '%_\\') . '%';
}

$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

$byCoachSql = "
    SELECT
        c.coach_id,
        COALESCE(c.full_name, 'Без тренера') AS coach_name,
        COUNT(s.session_id) AS sessions_count,
        COUNT(DISTINCT s.student_id) AS unique_students,
        ROUND(
            COUNT(s.session_id) * 100.0 / NULLIF((
                SELECT COUNT(*)
                FROM Session s2
                LEFT JOIN Coachs c2 ON c2.coach_id = s2.coach_id
                LEFT JOIN students st2 ON st2.student_id = s2.student_id
                $whereSql
            ), 0),
            1
        ) AS share_pct
    FROM Session s
    LEFT JOIN Coachs c ON c.coach_id = s.coach_id
    LEFT JOIN students st ON st.student_id = s.student_id
    $whereSql
    GROUP BY c.coach_id, c.full_name
    ORDER BY sessions_count DESC, coach_name ASC
";
$stCoach = $pdo->prepare($byCoachSql);
$stCoach->execute($params);
$byCoach = $stCoach->fetchAll();

$detailSql = "
    SELECT
        s.session_id,
        s.date_of_session,
        COALESCE(st.full_name, 'Не вказано') AS student_name,
        COALESCE(c.full_name, 'Не вказано') AS coach_name
    FROM Session s
    LEFT JOIN Coachs c ON c.coach_id = s.coach_id
    LEFT JOIN students st ON st.student_id = s.student_id
    $whereSql
    ORDER BY s.date_of_session DESC, s.session_id DESC
";
$stDetail = $pdo->prepare($detailSql);
$stDetail->execute($params);
$rows = $stDetail->fetchAll();

$queryString = http_build_query([
    'date_from' => $dateFrom,
    'date_to'   => $dateTo,
    'coach_id'  => $coachId > 0 ? $coachId : '',
    'q'         => $q,
]);
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Звіти й аналітика — Сесії</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; margin-top: 10px; margin-bottom: 24px; }
        th, td { border: 1px solid #888; padding: 8px 12px; text-align: left; }
        .filters label { margin-right: 12px; display: inline-block; margin-bottom: 8px; }
        .actions a { margin-right: 14px; }
    </style>
</head>
<body>
    <h1>Звіти й аналітика: тренування та сесії</h1>
    <div class="actions">
        <a href="index.php">&larr; До списку сесій</a>
        <a href="print.php?<?= htmlspecialchars($queryString) ?>" target="_blank">Друкована форма (звіт)</a>
    </div>
    <hr>

    <form method="get" class="filters">
        <label>Дата з:
            <input type="date" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>">
        </label>
        <label>Дата по:
            <input type="date" name="date_to" value="<?= htmlspecialchars($dateTo) ?>">
        </label>
        <label>Тренер:
            <select name="coach_id">
                <option value="">— усі тренери —</option>
                <?php foreach ($coaches as $c): ?>
                    <option value="<?= (int)$c['coach_id'] ?>" <?= $coachId === (int)$c['coach_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Пошук (студент / тренер / дата):
            <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Наприклад, 2026-12 або Іван">
        </label>
        <button type="submit">Застосувати</button>
        <a href="reports.php">Скинути</a>
    </form>

    <h2>Зведений звіт за тренерами (GROUP BY + підзапит)</h2>
    <table>
        <tr>
            <th>Тренер</th>
            <th>Кількість сесій</th>
            <th>Унікальних студентів</th>
            <th>Частка у вибірці, %</th>
        </tr>
        <?php if (empty($byCoach)): ?>
            <tr><td colspan="4">Даних за обраними умовами немає.</td></tr>
        <?php else: ?>
            <?php foreach ($byCoach as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['coach_name']) ?></td>
                    <td><?= (int)$item['sessions_count'] ?></td>
                    <td><?= (int)$item['unique_students'] ?></td>
                    <td><?= htmlspecialchars((string)($item['share_pct'] ?? '0')) ?>%</td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>

    <h2>Деталізовані записи (всього: <?= count($rows) ?>)</h2>
    <table>
        <tr>
            <th>ID</th>
            <th>Дата і час сесії</th>
            <th>Студент</th>
            <th>Тренер</th>
        </tr>
        <?php if (empty($rows)): ?>
            <tr><td colspan="4">Записів не знайдено.</td></tr>
        <?php else: ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= (int)$r['session_id'] ?></td>
                    <td><?= htmlspecialchars((string)($r['date_of_session'] ?? '')) ?></td>
                    <td><?= htmlspecialchars($r['student_name']) ?></td>
                    <td><?= htmlspecialchars($r['coach_name']) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>
</body>
</html>