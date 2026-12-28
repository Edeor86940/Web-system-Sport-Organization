<?php
$baseDir = is_file(__DIR__ . '/../src/db.php')
    ? __DIR__ . '/..'
    : (is_file(__DIR__ . '/../../src/db.php') ? __DIR__ . '/../..' : __DIR__);

require_once $baseDir . '/src/db.php';
require_once $baseDir . '/src/helpers.php';

$pdo = db();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_419();

    $rawLogin = trim((string)($_POST['login'] ?? ''));
    $login    = function_exists('v_login') ? v_login($rawLogin) : $rawLogin;
    $pass     = (string)($_POST['password'] ?? '');

    $row = false;
    if ($login !== null && $login !== '' && $pass !== '') {
        $stmt = $pdo->prepare('SELECT id, login, password_hash, role FROM users WHERE login = ? LIMIT 1');
        $stmt->execute([$login]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if ($row && password_verify($pass, (string)($row['password_hash'] ?? ''))) {
        session_regenerate_id(true);
        $params = session_get_cookie_params();
        setcookie(session_name(), session_id(), [
            'expires'  => 0,
            'path'     => $params['path'] ?: '/',
            'domain'   => $params['domain'] ?: '',
            'secure'   => (bool)$params['secure'],
            'httponly' => true,
            'samesite' => $params['samesite'] ?: 'Lax',
        ]);

        $role = strtolower(trim((string)($row['role'] ?? 'student')));
        if ($role === '') {
            $role = 'student';
        }

        $_SESSION['uid']   = (int)$row['id'];
        $_SESSION['login'] = (string)$row['login'];
        $_SESSION['role']  = $role;

        if (function_exists('db_for_role')) {
            db_for_role($role);
        }

        flash('success', 'Вітаю, ' . (string)$row['login'] . '!');
        redirect($role === 'admin' ? '/' : '/Session/index.php');
    }

    $error = 'Невірний логін або пароль';
}

page_start('Вхід');
?>
<style>
    .login-page {
        min-height: calc(100vh - 120px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 24px 16px;
        background: #f4f6f9;
        font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
    }

    .login-card {
        width: 100%;
        max-width: 400px;
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 32px 28px;
        box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.08), 0 4px 10px -6px rgba(15, 23, 42, 0.04);
    }

    .login-card h1 {
        margin: 0 0 24px;
        font-size: 1.5rem;
        font-weight: 700;
        color: #111827;
        text-align: center;
    }

    .login-form {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .login-form label {
        display: flex;
        flex-direction: column;
        gap: 6px;
        font-size: 0.9rem;
        font-weight: 500;
        color: #374151;
    }

    .login-form input[type="text"],
    .login-form input[type="password"] {
        width: 100%;
        box-sizing: border-box;
        padding: 10px 12px;
        font-size: 1rem;
        color: #111827;
        background: #ffffff;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        outline: none;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .login-form input[type="text"]:focus,
    .login-form input[type="password"]:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
    }

    .login-form button[type="submit"] {
        margin-top: 6px;
        width: 100%;
        padding: 11px 16px;
        font-size: 1rem;
        font-weight: 600;
        color: #ffffff;
        background: #2563eb;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        transition: background-color 0.15s ease, transform 0.05s ease;
    }

    .login-form button[type="submit"]:hover {
        background: #1d4ed8;
    }

    .login-form button[type="submit"]:active {
        transform: translateY(1px);
    }

    .login-error {
        margin: 16px 0 0;
        padding: 10px 12px;
        font-size: 0.9rem;
        color: #991b1b;
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-radius: 8px;
        text-align: center;
    }

    .login-guest {
        margin: 20px 0 0;
        padding-top: 16px;
        border-top: 1px solid #f3f4f6;
        text-align: center;
        font-size: 0.9rem;
    }

    .login-guest a {
        color: #4b5563;
        text-decoration: none;
        font-weight: 500;
        transition: color 0.15s ease;
    }

    .login-guest a:hover {
        color: #2563eb;
        text-decoration: underline;
    }
</style>

<div class="login-page">
    <div class="login-card">
        <h1>Вхід у систему</h1>

        <form class="login-form" method="post">
            <?= csrf_field() ?>
            <label>Логін <input type="text" name="login" autocomplete="username" required></label>
            <label>Пароль <input type="password" name="password" autocomplete="current-password" required></label>
            <button type="submit">Увійти</button>
        </form>

        <?php if ($error !== null): ?>
            <p class="login-error"><?= h($error) ?></p>
        <?php endif; ?>

        <p class="login-guest"><a href="/Session/index.php">Увійти як гість (лише перегляд)</a></p>
    </div>
</div>
<?php page_end(); ?>
<?php if ($error !== null): ?>
    <p style="color: red;"><?= h($error) ?></p>
<?php endif; ?>
