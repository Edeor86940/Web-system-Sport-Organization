<?php
$baseDir = is_file(__DIR__ . '/../src/db.php')
    ? __DIR__ . '/..'
    : (is_file(__DIR__ . '/../../src/db.php') ? __DIR__ . '/../..' : __DIR__);

require_once $baseDir . '/src/db.php';
require_once $baseDir . '/src/helpers.php';

$pdo          = db();
$currentRole  = function_exists('current_role') ? (string)current_role() : (string)($_SESSION['role'] ?? 'guest');
$currentLogin = (string)($_SESSION['login'] ?? '');
$isAdmin      = !empty($_SESSION['uid'])
    && strtolower($currentRole) === 'admin'
    && (function_exists('is_admin') ? (bool)is_admin() : true);

$perPage = 10;
$page    = max(1, (int)($_GET['page'] ?? 1));
$q       = trim((string)($_GET['q'] ?? ''));
$likeQ   = '%' . addcslashes($q, '%_\\') . '%';

$stmt = $pdo->prepare('SELECT COUNT(*) FROM `Session` WHERE date_of_session LIKE :q');
$stmt->bindValue(':q', $likeQ, PDO::PARAM_STR);
$stmt->execute();
$total = (int)$stmt->fetchColumn();

$pages = max(1, (int)ceil($total / $perPage));
$page  = min($page, $pages);

$stmt = $pdo->prepare(
    'SELECT s.session_id, s.date_of_session, c.full_name AS coach_name, st.full_name AS student_name
     FROM `Session` s
     LEFT JOIN `Coachs` c ON c.coach_id = s.coach_id
     LEFT JOIN `students` st ON st.student_id = s.student_id
     WHERE s.date_of_session LIKE :q
     ORDER BY s.date_of_session DESC, s.session_id DESC
     LIMIT :limit OFFSET :offset'
);
$stmt->bindValue(':q', $likeQ, PDO::PARAM_STR);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
$stmt->execute();
$sessions = $stmt->fetchAll();

$messages = function_exists('take_flash') ? take_flash() : [];
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Список тренувань</title>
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
            max-width: 1040px;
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
            font-size: 1.5rem;
            font-weight: 700;
            color: #111827;
        }

        .user-panel {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            font-size: 0.92rem;
            color: #374151;
        }

        .role-badge {
            display: inline-block;
            padding: 2px 8px;
            font-size: 0.8rem;
            font-weight: 600;
            border-radius: 999px;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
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

        .btn-outline-danger {
            background: transparent;
            color: #dc2626;
            border-color: #fecaca;
            padding: 6px 12px;
            font-size: 0.85rem;
        }

        .btn-outline-danger:hover {
            background: #fef2f2;
            border-color: #f87171;
        }

        .flash {
            margin-top: 16px;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 0.92rem;
            font-weight: 500;
        }

        .flash-success {
            background: #f0fdf4;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .flash-error {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .card {
            margin-top: 20px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 20px 24px;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.06), 0 4px 10px -6px rgba(15, 23, 42, 0.03);
        }

        .toolbar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            margin-bottom: 20px;
        }

        .mode-note {
            margin: 0;
            font-size: 0.9rem;
            color: #6b7280;
        }

        .search-form {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .search-input {
            padding: 8px 12px;
            font-size: 0.92rem;
            color: #111827;
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            min-width: 220px;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .search-input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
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
            padding: 12px 14px;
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
            padding: 28px 14px;
        }

        .actions-cell {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .footer-bar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid #f3f4f6;
        }

        .pagination {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.9rem;
            color: #374151;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="topbar">
        <h1>Тренування та сесії</h1>
        <div class="user-panel">
            <span>
                Користувач: <strong><?= htmlspecialchars($currentLogin !== '' ? $currentLogin : 'гість') ?></strong>
                <span class="role-badge"><?= htmlspecialchars($currentRole) ?></span>
            </span>
            <?php if (!empty($_SESSION['uid'])): ?>
                <form action="/logout.php" method="POST" style="display: inline; margin: 0;">
                    <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                    <button type="submit" class="btn btn-secondary">Вийти</button>
                </form>
            <?php else: ?>
                <a href="/login.php" class="btn btn-primary">Увійти</a>
            <?php endif; ?>
        </div>
    </div>

    <?php foreach ($messages as $msg): ?>
        <?php $isSuccess = ($msg['type'] ?? '') === 'success'; ?>
        <div class="flash <?= $isSuccess ? 'flash-success' : 'flash-error' ?>">
            <?= htmlspecialchars((string)($msg['text'] ?? '')) ?>
        </div>
    <?php endforeach; ?>

    <div class="card">
        <div class="toolbar">
            <div>
                <?php if ($isAdmin): ?>
                    <a href="create.php" class="btn btn-primary">+ Створити нове тренування</a>
                <?php else: ?>
                    <p class="mode-note">Режим перегляду (створення, редагування, видалення та звіти доступні лише адміністратору)</p>
                <?php endif; ?>
            </div>

            <form method="GET" action="" class="search-form">
                <input
                    type="text"
                    name="q"
                    class="search-input"
                    value="<?= htmlspecialchars($q) ?>"
                    placeholder="Пошук за датою (YYYY-MM-DD)..."
                >
                <button type="submit" class="btn btn-primary">Шукати</button>
                <?php if ($q !== ''): ?>
                    <a href="index.php" class="btn btn-secondary">Скинути</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Студент</th>
                        <th>Тренер</th>
                        <th>Дата сесії</th>
                        <?php if ($isAdmin): ?>
                            <th>Дії</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sessions)): ?>
                        <tr>
                            <td colspan="<?= $isAdmin ? 5 : 4 ?>" class="empty-cell">Тренувань не знайдено</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($sessions as $session): ?>
                        <tr>
                            <td><?= (int)$session['session_id'] ?></td>
                            <td><?= htmlspecialchars((string)($session['student_name'] ?? 'Не вказано')) ?></td>
                            <td><?= htmlspecialchars((string)($session['coach_name'] ?? 'Не вказано')) ?></td>
                            <td><?= htmlspecialchars((string)($session['date_of_session'] ?? '')) ?></td>
                            <?php if ($isAdmin): ?>
                                <td>
                                    <div class="actions-cell">
                                        <a href="edit.php?id=<?= (int)$session['session_id'] ?>" class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.85rem;">Редагувати</a>
                                        <form action="delete.php" method="POST" onsubmit="return confirm('Видалити це тренування?');" style="display:inline; margin: 0;">
                                            <?php if (function_exists('csrf_token')): ?>
                                                <input type="hidden" name="csrf" value="<?= htmlspecialchars((string)csrf_token()) ?>">
                                            <?php endif; ?>
                                            <input type="hidden" name="id" value="<?= (int)$session['session_id'] ?>">
                                            <button type="submit" class="btn btn-outline-danger">Видалити</button>
                                        </form>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="footer-bar">
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>&q=<?= urlencode($q) ?>" class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.85rem;">&laquo; Попередня</a>
                <?php endif; ?>
                <span>Сторінка <strong><?= $page ?></strong> з <strong><?= $pages ?></strong></span>
                <?php if ($page < $pages): ?>
                    <a href="?page=<?= $page + 1 ?>&q=<?= urlencode($q) ?>" class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.85rem;">Наступна &raquo;</a>
                <?php endif; ?>
            </div>

            <?php if ($isAdmin): ?>
                <form action="reports.php" method="get" style="display:inline; margin: 0;">
                    <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">
                    <button type="submit" class="btn btn-secondary">Отримати звіт</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>