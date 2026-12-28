<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if (function_exists('require_admin_or_403')) {
    require_admin_or_403();
}

$pdo = db();

$dateFromRaw = trim((string)($_GET['date_from'] ?? ''));
$dateToRaw   = trim((string)($_GET['date_to'] ?? ''));
$coachId     = filter_var($_GET['coach_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$coachId     = ($coachId === false || $coachId === null) ? 0 : (int)$coachId;
$q           = trim((string)($_GET['q'] ?? ''));

$dateFrom = '';
$dateTo   = '';
$warnings = [];

if ($dateFromRaw !== '') {
    $dtFrom = DateTime::createFromFormat('Y-m-d', $dateFromRaw);
    if ($dtFrom && $dtFrom->format('Y-m-d') === $dateFromRaw) {
        $dateFrom = $dateFromRaw;
    } else {
        $warnings[] = 'Некоректна дата «Дата з» (очікується РРРР-ММ-ДД).';
    }
}

if ($dateToRaw !== '') {
    $dtTo = DateTime::createFromFormat('Y-m-d', $dateToRaw);
    if ($dtTo && $dtTo->format('Y-m-d') === $dateToRaw) {
        $dateTo = $dateToRaw;
    } else {
        $warnings[] = 'Некоректна дата «Дата по» (очікується РРРР-ММ-ДД).';
    }
}

if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
    $warnings[] = '«Дата з» більша за «Дата по» — перевірте діапазон.';
}

$coaches = $pdo->query('SELECT coach_id, full_name FROM Coachs ORDER BY full_name ASC')->fetchAll();

// Будуємо умови для основного запиту і для підзапиту з власними іменами параметрів
$buildFilter = static function (string $prefix) use ($dateFrom, $dateTo, $coachId, $q): array {
    $w = [];
    $p = [];

    if ($dateFrom !== '') {
        $key = ':' . $prefix . '_from';
        $w[] = 'DATE(s.date_of_session) >= ' . $key;
        $p[$key] = $dateFrom;
    }
    if ($dateTo !== '') {
        $key = ':' . $prefix . '_to';
        $w[] = 'DATE(s.date_of_session) <= ' . $key;
        $p[$key] = $dateTo;
    }
    if ($coachId > 0) {
        $key = ':' . $prefix . '_coach';
        $w[] = 's.coach_id = ' . $key;
        $p[$key] = $coachId;
    }
    if ($q !== '') {
        $key = ':' . $prefix . '_q';
        $w[] = '(st.full_name LIKE ' . $key . ' OR c.full_name LIKE ' . $key . ' OR CAST(s.date_of_session AS CHAR) LIKE ' . $key . ')';
        $p[$key] = '%' . addcslashes($q, '%_\\') . '%';
    }

    return [
        'sql'    => $w ? (' WHERE ' . implode(' AND ', $w)) : '',
        'params' => $p,
    ];
};

$mainFilter = $buildFilter('m');
$subFilter  = $buildFilter('sub');

$byCoachSql = "
    SELECT
        c.coach_id,
        COALESCE(c.full_name, 'Без тренера') AS coach_name,
        COUNT(s.session_id) AS sessions_count,
        COUNT(DISTINCT s.student_id) AS unique_students,
        ROUND(
            COUNT(s.session_id) * 100.0 / NULLIF((
                SELECT COUNT(*)
                FROM Session s
                LEFT JOIN Coachs c ON c.coach_id = s.coach_id
                LEFT JOIN students st ON st.student_id = s.student_id
                {$subFilter['sql']}
            ), 0),
            1
        ) AS share_pct
    FROM Session s
    LEFT JOIN Coachs c ON c.coach_id = s.coach_id
    LEFT JOIN students st ON st.student_id = s.student_id
    {$mainFilter['sql']}
    GROUP BY c.coach_id, c.full_name
    ORDER BY sessions_count DESC, coach_name ASC
";
$stCoach = $pdo->prepare($byCoachSql);
$stCoach->execute($mainFilter['params'] + $subFilter['params']);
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
    {$mainFilter['sql']}
    ORDER BY s.date_of_session DESC, s.session_id DESC
";
$stDetail = $pdo->prepare($detailSql);
$stDetail->execute($mainFilter['params']);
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Звіти й аналітика — Сесії</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 28px 16px;
            background: #f4f6f9;
            color: #111827;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            line-height: 1.5;
        }

        .container {
            max-width: 1080px;
            margin: 0 auto;
        }

        .topbar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 20px 24px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        }

        .topbar h1 {
            margin: 0;
            font-size: 1.45rem;
            font-weight: 700;
            color: #111827;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 14px;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
            border-radius: 8px;
            border: 1px solid transparent;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        .btn-primary {
            background: #2563eb;
            color: #ffffff;
        }

        .btn-primary:hover {
            background: #1d4ed8;
        }

        .btn-secondary {
            background: #ffffff;
            color: #374151;
            border-color: #d1d5db;
        }

        .btn-secondary:hover {
            background: #f9fafb;
            border-color: #9ca3af;
        }

        .warn {
            margin-top: 16px;
            padding: 11px 16px;
            font-size: 0.9rem;
            font-weight: 500;
            color: #92400e;
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 10px;
        }

        .card {
            margin-top: 20px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 22px 24px;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.06), 0 4px 10px -6px rgba(15, 23, 42, 0.03);
        }

        .filters {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 14px 16px;
            align-items: end;
        }

        .filter-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .filter-field label {
            font-size: 0.86rem;
            font-weight: 600;
            color: #374151;
        }

        .filter-field input[type="date"],
        .filter-field input[type="text"],
        .filter-field select {
            width: 100%;
            padding: 9px 12px;
            font-size: 0.92rem;
            color: #111827;
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .filter-field input[type="date"]:focus,
        .filter-field input[type="text"]:focus,
        .filter-field select:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .filter-buttons {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .section-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
        }

        .section-header h2 {
            margin: 0;
            font-size: 1.15rem;
            font-weight: 700;
            color: #111827;
        }

        .count-badge {
            display: inline-block;
            padding: 3px 10px;
            font-size: 0.82rem;
            font-weight: 600;
            border-radius: 999px;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }

        .table-wrap {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.92rem;
        }

        th {
            background: #f9fafb;
            color: #374151;
            font-weight: 600;
            padding: 12px 14px;
            border-bottom: 1px solid #e5e7eb;
            white-space: nowrap;
        }

        td {
            padding: 11px 14px;
            border-bottom: 1px solid #f3f4f6;
            color: #1f2937;
            vertical-align: middle;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        tbody tr:hover {
            background: #f8fafc;
        }

        .empty-cell {
            text-align: center;
            color: #6b7280;
            padding: 24px 14px;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="topbar">
        <h1>Звіти й аналітика: тренування та сесії</h1>
        <div class="actions">
            <a href="index.php" class="btn btn-secondary">&larr; До списку сесій</a>
            <a href="print.php?<?= htmlspecialchars($queryString) ?>" target="_blank" class="btn btn-primary">Друкована форма</a>
        </div>
    </div>

    <?php foreach ($warnings as $warn): ?>
        <div class="warn"><?= htmlspecialchars($warn) ?></div>
    <?php endforeach; ?>

    <div class="card">
        <form method="get" class="filters">
            <div class="filter-field">
                <label for="date_from">Дата з</label>
                <input id="date_from" type="date" name="date_from" value="<?= htmlspecialchars($dateFromRaw) ?>">
            </div>

            <div class="filter-field">
                <label for="date_to">Дата по</label>
                <input id="date_to" type="date" name="date_to" value="<?= htmlspecialchars($dateToRaw) ?>">
            </div>

            <div class="filter-field">
                <label for="coach_id">Тренер</label>
                <select id="coach_id" name="coach_id">
                    <option value="">— усі тренери —</option>
                    <?php foreach ($coaches as $c): ?>
                        <option value="<?= (int)$c['coach_id'] ?>" <?= $coachId === (int)$c['coach_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)$c['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-field">
                <label for="q">Пошук (студент / тренер / дата)</label>
                <input id="q" type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Наприклад, 2026-12 або Іван">
            </div>

            <div class="filter-buttons">
                <button type="submit" class="btn btn-primary">Застосувати</button>
                <a href="reports.php" class="btn btn-secondary">Скинути</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="section-header">
            <h2>Зведений звіт за тренерами</h2>
            <span class="count-badge">GROUP BY + підзапит</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Тренер</th>
                        <th>Кількість сесій</th>
                        <th>Унікальних студентів</th>
                        <th>Частка у вибірці, %</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($byCoach)): ?>
                        <tr><td colspan="4" class="empty-cell">Даних за обраними умовами немає.</td></tr>
                    <?php else: ?>
                        <?php foreach ($byCoach as $item): ?>
                            <tr>
                                <td><?= htmlspecialchars((string)$item['coach_name']) ?></td>
                                <td><?= (int)$item['sessions_count'] ?></td>
                                <td><?= (int)$item['unique_students'] ?></td>
                                <td><?= htmlspecialchars((string)($item['share_pct'] ?? '0')) ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="section-header">
            <h2>Деталізовані записи</h2>
            <span class="count-badge">Всього: <?= count($rows) ?></span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Дата і час сесії</th>
                        <th>Студент</th>
                        <th>Тренер</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="4" class="empty-cell">Записів не знайдено.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td><?= (int)$r['session_id'] ?></td>
                                <td><?= htmlspecialchars((string)($r['date_of_session'] ?? '')) ?></td>
                                <td><?= htmlspecialchars((string)$r['student_name']) ?></td>
                                <td><?= htmlspecialchars((string)$r['coach_name']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>