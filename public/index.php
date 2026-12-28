<?php
$baseDir = is_file(__DIR__ . '/src/db.php')
    ? __DIR__
    : (is_file(__DIR__ . '/../src/db.php') ? __DIR__ . '/..' : __DIR__);

require_once $baseDir . '/src/db.php';
require_once $baseDir . '/src/helpers.php';

if (empty($_SESSION['uid'])) {
    redirect('/login.php');
}

$currentLogin = $_SESSION['login'] ?? null;
$currentRole  = strtolower(trim((string)(function_exists('current_role') ? current_role() : ($_SESSION['role'] ?? 'guest'))));
$flashes      = function_exists('take_flash') ? take_flash() : [];
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Система управління спортивною організацією</title>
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
            max-width: 920px;
            margin: 0 auto;
        }

        .topbar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 14px 22px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        }

        .user-info {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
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

        .flash {
            margin-top: 16px;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 0.92rem;
            font-weight: 500;
            background: #eff6ff;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }

        .flash-success {
            background: #f0fdf4;
            color: #166534;
            border-color: #bbf7d0;
        }

        .flash-error,
        .flash-danger {
            background: #fef2f2;
            color: #991b1b;
            border-color: #fecaca;
        }

        .flash-warning {
            background: #fffbeb;
            color: #92400e;
            border-color: #fde68a;
        }

        .hero-card {
            margin-top: 20px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 28px 26px;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.06), 0 4px 10px -6px rgba(15, 23, 42, 0.03);
        }

        .hero-card h1 {
            margin: 0 0 8px;
            font-size: 1.55rem;
            font-weight: 700;
            color: #111827;
        }

        .hero-card p {
            margin: 0 0 24px;
            font-size: 0.96rem;
            color: #4b5563;
        }

        .sections-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 16px;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .section-link {
            display: flex;
            flex-direction: column;
            gap: 6px;
            height: 100%;
            padding: 20px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            text-decoration: none;
            color: inherit;
            transition: background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease, transform 0.1s ease;
        }

        .section-link:hover {
            background: #ffffff;
            border-color: #93c5fd;
            box-shadow: 0 8px 20px -6px rgba(37, 99, 235, 0.14);
            transform: translateY(-2px);
        }

        .section-title {
            font-size: 1.08rem;
            font-weight: 700;
            color: #1d4ed8;
        }

        .section-desc {
            font-size: 0.9rem;
            color: #4b5563;
        }
    </style>
</head>
<body>
<div class="container">
    <nav class="topbar">
        <?php if ($currentLogin !== null && $currentLogin !== ''): ?>
            <div class="user-info">
                <span>Користувач: <strong><?= h((string)$currentLogin) ?></strong></span>
                <span class="role-badge"><?= h($currentRole) ?></span>
            </div>
            <form method="post" action="/logout.php" style="display: inline; margin: 0;">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-secondary">Вийти</button>
            </form>
        <?php else: ?>
            <div class="user-info">
                <span>Гість (не авторизовано)</span>
            </div>
            <a href="/login.php" class="btn btn-primary">Увійти</a>
        <?php endif; ?>
    </nav>

    <?php foreach ($flashes as $item): ?>
        <?php $type = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($item['type'] ?? 'info')); ?>
        <div class="flash flash-<?= h($type) ?>">
            <?= h((string)($item['text'] ?? '')) ?>
        </div>
    <?php endforeach; ?>

    <main class="hero-card">
        <h1>Система управління спортивною організацією</h1>
        <p>Виберіть потрібний розділ для керування даними:</p>

        <ul class="sections-grid">
            <li>
                <a href="/students/index.php" class="section-link">
                    <span class="section-title">Студенти &rarr;</span>
                    <span class="section-desc">Управління списком студентів.</span>
                </a>
            </li>
            <li>
                <a href="/Coachs/index.php" class="section-link">
                    <span class="section-title">Тренери &rarr;</span>
                    <span class="section-desc">Управління списком тренерів.</span>
                </a>
            </li>
            <li>
                <a href="/Session/index.php" class="section-link">
                    <span class="section-title">Сесії &rarr;</span>
                    <span class="section-desc">Розклад занять та зв'язки між студентами й тренерами.</span>
                </a>
            </li>
        </ul>
    </main>
</div>
</body>
</html>