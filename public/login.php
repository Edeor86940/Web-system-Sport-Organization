<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/helpers.php';

$pdo = db();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_419();

    $login = v_login(trim((string)($_POST['login'] ?? '')));
    $pass  = (string)($_POST['password'] ?? '');

    if ($login !== null && $pass !== '') {
        $stmt = $pdo->prepare('SELECT id, login, password_hash, role FROM users WHERE login = ?');
        $stmt->execute([$login]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $row = false;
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

        $_SESSION['uid']   = (int)$row['id'];
        $_SESSION['login'] = (string)$row['login'];
        $_SESSION['role']  = (string)($row['role'] ?? 'student');

        // Перевіряємо, що з'єднання під роль користувача успішно створюється
        db_for_role($_SESSION['role']);

        flash('success', 'Вітаю, ' . (string)$row['login'] . '!');
        redirect('/');
    }

    $error = 'Невірний логін або пароль';
}

page_start('Вхід');
?>
<h1>Вхід у систему</h1>

<?php if ($error !== null): ?>
    <p style="color: red;"><?= h($error) ?></p>
<?php endif; ?>

<form method="post">
    <?= csrf_field() ?>
    <label>Логін: <input type="text" name="login" required></label>
    <label>Пароль: <input type="password" name="password" required></label>
    <button type="submit">Увійти</button>
</form>

<p><a href="/">На головну</a></p>
<?php page_end(); ?>