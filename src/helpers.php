<?php

declare(strict_types=1);

if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
}

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (
        (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
        || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443)
        || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https')
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function h(?string $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function flash(string $type, string $text): void
{
    $_SESSION['flash'][] = [
        'type' => $type,
        'text' => $text,
    ];
}

function take_flash(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return is_array($items) ? $items : [];
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function verify_csrf_or_419(): void
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        return;
    }

    $token = $_POST['csrf_token'] ?? ($_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !is_string($sessionToken) ||
        $token === '' ||
        $sessionToken === '' ||
        !hash_equals($sessionToken, $token)
    ) {
        http_response_code(419);
        exit('419 Page Expired');
    }
}

function csrf_check(): void
{
    verify_csrf_or_419();
}

function v_login(string $login): ?string
{
    if (preg_match('/^[A-Za-z0-9_.@-]{3,64}$/', $login) !== 1) {
        return null;
    }

    return $login;
}

function page_start(string $title = ''): void
{
    $safeTitle = h($title);
    echo "<!DOCTYPE html>\n<html lang=\"uk\">\n<head>\n<meta charset=\"UTF-8\">\n<title>{$safeTitle}</title>\n</head>\n<body>\n";

    foreach (take_flash() as $item) {
        $type = h((string)($item['type'] ?? 'info'));
        $text = h((string)($item['text'] ?? ''));
        echo "<div class=\"flash flash-{$type}\">{$text}</div>\n";
    }
}

function page_end(): void
{
    echo "\n</body>\n</html>";
}

function current_role(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION['uid'])) {
        return 'guest';
    }

    $role = strtolower(trim((string)($_SESSION['role'] ?? 'guest')));
    return $role !== '' ? $role : 'guest';
}

function is_admin(): bool
{
    return !empty($_SESSION['uid']) && current_role() === 'admin';
}

function require_admin_or_403(): void
{
    if (!is_admin()) {
        http_response_code(403);
        exit('Доступ заборонено: дія доступна лише адміністратору.');
    }
}