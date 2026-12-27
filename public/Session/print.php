<?php
require_once __DIR__ . '/../../src/db.php';

$pdo = db();

$dateFrom = trim((string)($_GET['date_from'] ?? ''));
$dateTo   = trim((string)($_GET['date_to'] ?? ''));
$coachId  = filter_var($_GET['coach_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$coachId  = ($coachId === false || $coachId === null) ? 0 : (int)$coachId;
$q        = trim((string)($_GET['q'] ?? ''));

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

$sql = "
    SELECT
        s.session_id,
        s.date_of_session,
        COALESCE(st.full_name, 'Не вказано') AS student_name,
        COALESCE(c.full_name, 'Не вказано') AS coach_name
    FROM Session s
    LEFT JOIN Coachs c ON c.coach_id = s.coach_id
    LEFT JOIN students st ON st.student_id = s.student_id
    $whereSql
    ORDER BY s.date_of_session ASC, s.session_id ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Звіт тренувань і сесій (друк)</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; color: #111; }
        h1 { margin-bottom: 6px; font-size: 20px; }
        .meta { color: #444; font-size: 13px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #333; padding: 7px 10px; text-align: left; font-size: 13px; }
        .no-print { margin-bottom: 16px; }
        @media print {
            .no-print { display: none; }
            body { margin: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()">Друкувати / Зберегти як PDF</button>
        <a href="reports.php" style="margin-left: 12px;">Назад до звітів</a>
    </div>

    <h1>ЗВІТ ПРО ТРЕНУВАННЯ ТА СЕСІЇ</h1>
    <div class="meta">
        Дата формування: <?= htmlspecialchars(date('Y-m-d H:i')) ?> |
        Період: <?= htmlspecialchars($dateFrom !== '' ? $dateFrom : 'початок') ?> — <?= htmlspecialchars($dateTo !== '' ? $dateTo : 'теперішній час') ?> |
        Кількість записів: <?= count($rows) ?>
    </div>

    <table>
        <tr>
            <th>№</th>
            <th>ID сесії</th>
            <th>Дата і час</th>
            <th>Студент</th>
            <th>Тренер</th>
        </tr>
        <?php if (empty($rows)): ?>
            <tr><td colspan="5">Немає записів для друку.</td></tr>
        <?php else: ?>
            <?php foreach ($rows as $i => $r): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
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