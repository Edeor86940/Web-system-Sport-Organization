<?php
$baseDir = is_dir('/var/www/src')
    ? '/var/www'
    : (is_file(__DIR__ . '/../../src/db.php') ? __DIR__ . '/../..' : __DIR__ . '/..');

require_once $baseDir . '/src/db.php';
require_once $baseDir . '/src/helpers.php';

if (function_exists('require_admin_or_403')) {
    require_admin_or_403();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

if (function_exists('csrf_check')) {
    csrf_check();
}

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    flash('error', 'Некоректний ідентифікатор тренування.');
    redirect('index.php');
}

$pdo = db();

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('DELETE FROM Session WHERE session_id = ?');
    $stmt->execute([(int)$id]);
    $deleted = $stmt->rowCount();
    $pdo->commit();

    if ($deleted > 0) {
        flash('success', 'Тренування успішно видалено.');
    } else {
        flash('error', 'Тренування не знайдено або вже видалено.');
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('error', 'Не вдалося видалити тренування.');
}

redirect('index.php');