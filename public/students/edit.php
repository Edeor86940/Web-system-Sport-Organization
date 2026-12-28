<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = db()->prepare('SELECT * FROM students WHERE student_id = ?');
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    http_response_code(404);
    exit('Студента не знайдено.');
}

$data = [
    'full_name'     => (string)($student['full_name'] ?? ''),
    'date_of_birth' => (string)($student['date_of_birth'] ?? ''),
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_419();

    $data['full_name']     = trim((string)($_POST['full_name'] ?? ''));
    $data['date_of_birth'] = trim((string)($_POST['date_of_birth'] ?? ''));

    if ($data['full_name'] === '' || mb_strlen($data['full_name']) > 150) {
        $errors['full_name'] = 'Вкажіть ПІБ (до 150 символів).';
    }

    $birthDateToSave = null;
    if ($data['date_of_birth'] !== '') {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $data['date_of_birth']);
        if (!$dt || $dt->format('Y-m-d') !== $data['date_of_birth']) {
            $errors['date_of_birth'] = 'Некоректний формат дати народження.';
        } else {
            $birthDateToSave = $data['date_of_birth'];
        }
    }

    if (empty($errors)) {
        try {
            $stmt = db()->prepare(
                'UPDATE students SET full_name = :full_name, date_of_birth = :date_of_birth
                 WHERE student_id = :id'
            );
            $stmt->execute([
                ':full_name'     => $data['full_name'],
                ':date_of_birth' => $birthDateToSave,
                ':id'            => $id,
            ]);

            flash('success', 'Зміни успішно збережено.');
            redirect('index.php');
        } catch (PDOException $e) {
            $driverCode = $e->errorInfo[1] ?? null;
            if ((int)$driverCode === 1062 || $e->getCode() === '23000') {
                $errors['full_name'] = 'Запис із такими унікальними даними вже існує.';
            } else {
                error_log('Update student error: ' . $e->getMessage());
                $errors['full_name'] = 'Помилка бази даних під час оновлення.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редагувати студента</title>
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

        .page-wrap {
            max-width: 520px;
            margin: 0 auto;
        }

        .card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 28px 26px;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.08), 0 4px 10px -6px rgba(15, 23, 42, 0.04);
        }

        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 22px;
        }

        .card-header h1 {
            margin: 0;
            font-size: 1.35rem;
            font-weight: 700;
            color: #111827;
        }

        .id-badge {
            display: inline-block;
            padding: 3px 9px;
            font-size: 0.82rem;
            font-weight: 600;
            border-radius: 999px;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            white-space: nowrap;
        }

        .student-form {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .form-group label {
            font-size: 0.9rem;
            font-weight: 600;
            color: #374151;
        }

        .form-group input[type="text"],
        .form-group input[type="date"] {
            width: 100%;
            padding: 10px 12px;
            font-size: 0.95rem;
            color: #111827;
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .form-group input[type="text"]:focus,
        .form-group input[type="date"]:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .err-text {
            color: #dc2626;
            font-size: 0.84rem;
            font-weight: 500;
            margin-top: 2px;
        }

        .form-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 8px;
            padding-top: 16px;
            border-top: 1px solid #f3f4f6;
        }

        .btn-primary {
            padding: 10px 18px;
            font-size: 0.95rem;
            font-weight: 600;
            color: #ffffff;
            background: #2563eb;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.15s ease, transform 0.05s ease;
        }

        .btn-primary:hover {
            background: #1d4ed8;
        }

        .btn-primary:active {
            transform: translateY(1px);
        }

        .back-link {
            font-size: 0.9rem;
            font-weight: 500;
            color: #4b5563;
            text-decoration: none;
            transition: color 0.15s ease;
        }

        .back-link:hover {
            color: #2563eb;
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="page-wrap">
    <div class="card">
        <div class="card-header">
            <h1>Редагувати студента</h1>
            <span class="id-badge">#<?= (int)$id ?></span>
        </div>

        <form class="student-form" method="post" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="full_name">ПІБ студента</label>
                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    value="<?= h($data['full_name']) ?>"
                    required
                >
                <?php if (isset($errors['full_name'])): ?>
                    <div class="err-text"><?= h($errors['full_name']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="date_of_birth">Дата народження</label>
                <input
                    type="date"
                    id="date_of_birth"
                    name="date_of_birth"
                    value="<?= h($data['date_of_birth']) ?>"
                >
                <?php if (isset($errors['date_of_birth'])): ?>
                    <div class="err-text"><?= h($errors['date_of_birth']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <a href="index.php" class="back-link">&larr; Назад до списку</a>
                <button type="submit" class="btn-primary">Зберегти зміни</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>