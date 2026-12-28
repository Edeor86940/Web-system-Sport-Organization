<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';


$data = ['full_name' => '', 'adrres' => '', 'specialization' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_419();
    $data['full_name']      = trim($_POST['full_name'] ?? '');
    $data['adrres']         = trim($_POST['adrres'] ?? '');
    $data['specialization'] = trim($_POST['specialization'] ?? '');

    if ($data['full_name'] === '' || mb_strlen($data['full_name']) > 150) {
        $errors['full_name'] = 'Вкажіть коректне ПІБ (до 150 символів).';
    }

    if (empty($errors)) {
        $stmt = db()->prepare('INSERT INTO Coachs (full_name, adrres, specialization) VALUES (:full_name, :adrres, :spec)');
        $stmt->execute([
            ':full_name' => $data['full_name'],
            ':adrres'    => $data['adrres'] !== '' ? $data['adrres'] : null,
            ':spec'      => $data['specialization'] !== '' ? $data['specialization'] : null,
        ]);
        flash('success', 'Тренера успішно додано.');
        redirect('index.php');
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Додати тренера</title>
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
            margin-bottom: 22px;
        }

        .card-header h1 {
            margin: 0;
            font-size: 1.35rem;
            font-weight: 700;
            color: #111827;
        }

        .coach-form {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .field label {
            font-size: 0.9rem;
            font-weight: 600;
            color: #374151;
        }

        .field input[type="text"] {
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

        .field input[type="text"]:focus {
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
            <h1>Додати нового тренера</h1>
        </div>

        <form class="coach-form" method="post" novalidate>
            <?= csrf_field() ?>

            <div class="field">
                <label for="full_name">ПІБ</label>
                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    value="<?= h($data['full_name']) ?>"
                    placeholder="Наприклад, Мельник Андрій"
                    required
                >
                <?php if (isset($errors['full_name'])): ?>
                    <div class="err-text"><?= h($errors['full_name']) ?></div>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="adrres">Адреса</label>
                <input
                    type="text"
                    id="adrres"
                    name="adrres"
                    value="<?= h($data['adrres']) ?>"
                    placeholder="Місто, вулиця..."
                >
            </div>

            <div class="field">
                <label for="specialization">Спеціалізація</label>
                <input
                    type="text"
                    id="specialization"
                    name="specialization"
                    value="<?= h($data['specialization']) ?>"
                    placeholder="Наприклад, Плавання, Фітнес..."
                >
            </div>

            <div class="form-actions">
                <a href="index.php" class="back-link">&larr; Назад</a>
                <button type="submit" class="btn-primary">Зберегти</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>