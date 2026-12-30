<?php
$baseDir = is_dir('/var/www/src')
    ? '/var/www'
    : (is_file(__DIR__ . '/src/db.php') ? __DIR__ : __DIR__ . '/..');

require_once $baseDir . '/src/db.php';
require_once $baseDir . '/src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_419();

    $_SESSION = [];

    if (session_status() === PHP_SESSION_ACTIVE) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'] ?: '/',
            'domain'   => $params['domain'] ?: '',
            'secure'   => (bool)$params['secure'],
            'httponly' => true,
            'samesite' => $params['samesite'] ?: 'Lax',
        ]);
        session_destroy();
    }

    // Генеруємо нову сесію для чистого flash-повідомлення та нового CSRF-токена
    session_start();
    flash('info', 'Ви вийшли із системи.');
    redirect('/login.php');
}

page_start('Вихід із системи');
?>
<h1>Вихід із системи</h1>
<p>Підтвердіть вихід з облікового запису <strong><?= h((string)($_SESSION['login'] ?? 'гість')) ?></strong>.</p>

<form method="post">
    <?= csrf_field() ?>
    <button type="submit">Вийти</button>
    <a href="/">Скасувати</a>
</form>
<?php page_end(); ?>