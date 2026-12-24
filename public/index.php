<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/helpers.php';

$currentLogin = $_SESSION['login'] ?? null;
$currentRole  = $_SESSION['role'] ?? 'guest';
$flashes      = take_flash();
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Система управління спортивною організацією</title>
</head>
<body>

    <nav>
        <?php if ($currentLogin !== null): ?>
            <span>
                Користувач: <strong><?= h((string)$currentLogin) ?></strong>
                (роль: <?= h((string)$currentRole) ?>)
            </span>
            <form method="post" action="/logout.php" style="display: inline; margin-left: 8px;">
                <?= csrf_field() ?>
                <button type="submit">Вийти</button>
            </form>
        <?php else: ?>
            <span>Гість (не авторизовано)</span>
            | <a href="/login.php">Увійти</a>
        <?php endif; ?>
    </nav>

    <?php foreach ($flashes as $item): ?>
        <div class="flash flash-<?= h((string)($item['type'] ?? 'info')) ?>">
            <?= h((string)($item['text'] ?? '')) ?>
        </div>
    <?php endforeach; ?>

    <h1>Система управління спортивною організацією</h1>
    <p>Виберіть потрібний розділ для керування даними:</p>

    <ul>
        <li><a href="/students/index.php"><strong>Студенти</strong></a> — управління списком студентів.</li>
        <li><a href="/Coachs/index.php"><strong>Тренери</strong></a> — управління списком тренерів.</li>
        <li><a href="/Session/index.php"><strong>Сесії</strong></a> — розклад занять та зв'язки між студентами й тренерами.</li>
    </ul>

</body>
</html>