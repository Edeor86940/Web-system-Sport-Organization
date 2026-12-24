<?php
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '3306';
        $name = getenv('DB_NAME') ?: 'Sport_organization';
        $user = getenv('DB_USER') ?: 'app_user';
        $pass = getenv('DB_PASS') ?: 'App#Pass2026';

        $pdo = new PDO(
            "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}

function db_for_role(?string $role = null): PDO
{
    static $connections = [];

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '3306';
    $name = getenv('DB_NAME') ?: 'Sport_organization';

    $normalizedRole = $role ?? ($_SESSION['role'] ?? 'guest');

    switch ($normalizedRole) {
        case 'admin':
            $user = getenv('DB_ADMIN_USER') ?: 'admin_user';
            $pass = getenv('DB_ADMIN_PASS') ?: 'Admin#Pass2026';
            $key  = 'admin';
            break;

        case 'student':
        case 'user':
            $user = getenv('DB_STUDENT_USER') ?: 'student_user';
            $pass = getenv('DB_STUDENT_PASS') ?: 'Student#Pass2026';
            $key  = 'student';
            break;

        case 'guest':
        default:
            $user = getenv('DB_GUEST_USER') ?: 'guest_user';
            $pass = getenv('DB_GUEST_PASS') ?: 'Guest#Pass2026';
            $key  = 'guest';
            break;
    }

    if (!isset($connections[$key])) {
        $connections[$key] = new PDO(
            "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }

    return $connections[$key];
}