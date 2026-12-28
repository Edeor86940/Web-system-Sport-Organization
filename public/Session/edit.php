<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if (function_exists('require_admin_or_403')) {
    require_admin_or_403();
}

$pdo = db();

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    http_response_code(400);
    exit('Некоректний ідентифікатор тренування.');
}
$id = (int)$id;

$stmt = $pdo->prepare('SELECT * FROM Session WHERE session_id = ?');
$stmt->execute([$id]);
$session = $stmt->fetch();

if (!$session) {
    http_response_code(404);
    exit('Тренування не знайдено.');
}

$coachesStmt = $pdo->query('SELECT coach_id, full_name FROM Coachs ORDER BY full_name ASC');
$coaches     = $coachesStmt->fetchAll();
$coachIds    = array_flip(array_map(static fn($c) => (int)$c['coach_id'], $coaches));

$studentsStmt = $pdo->query('SELECT student_id, full_name FROM students ORDER BY full_name ASC');
$students     = $studentsStmt->fetchAll();
$studentIds   = array_flip(array_map(static fn($s) => (int)$s['student_id'], $students));

$rawDate = (string)($session['date_of_session'] ?? '');
$initialDateInput = '';
if ($rawDate !== '') {
    $parsedInit = DateTime::createFromFormat('Y-m-d H:i:s', $rawDate)
        ?: DateTime::createFromFormat('Y-m-d H:i', $rawDate)
        ?: DateTime::createFromFormat('Y-m-d', $rawDate);
    if ($parsedInit) {
        $initialDateInput = $parsedInit->format('Y-m-d\TH:i');
    }
}

$data = [
    'student_id'      => (string)$session['student_id'],
    'coach_id'        => (string)$session['coach_id'],
    'date_of_session' => $initialDateInput,
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('csrf_check')) {
        csrf_check();
    }

    $data['student_id']      = trim((string)($_POST['student_id'] ?? ''));
    $data['coach_id']        = trim((string)($_POST['coach_id'] ?? ''));
    $data['date_of_session'] = trim((string)($_POST['date_of_session'] ?? ''));

    $studentId = filter_var($data['student_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $coachId   = filter_var($data['coach_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($studentId === false || $studentId === null || !isset($studentIds[(int)$studentId])) {
        $errors['student_id'] = 'Оберіть коректного студента.';
    }
    if ($coachId === false || $coachId === null || !isset($coachIds[(int)$coachId])) {
        $errors['coach_id'] = 'Оберіть коректного тренера.';
    }

    $dbDate = null;
    if ($data['date_of_session'] !== '') {
        $dt = DateTime::createFromFormat('Y-m-d\TH:i', $data['date_of_session'])
            ?: DateTime::createFromFormat('Y-m-d H:i:s', $data['date_of_session'])
            ?: DateTime::createFromFormat('Y-m-d', $data['date_of_session']);
        if (!$dt) {
            $errors['date_of_session'] = 'Некоректний формат дати і часу.';
        } else {
            $dbDate = $dt->format('Y-m-d H:i:s');
        }
    }

    if (empty($errors)) {
        try {
            $upd = $pdo->prepare(
                'UPDATE Session
                 SET student_id = :student_id, coach_id = :coach_id, date_of_session = :s_date
                 WHERE session_id = :id'
            );
            $upd->execute([
                ':student_id' => (int)$studentId,
                ':coach_id'   => (int)$coachId,
                ':s_date'     => $dbDate,
                ':id'         => $id,
            ]);

            flash('success', 'Тренування успішно оновлено.');
            redirect('index.php');
        } catch (Throwable $e) {
            $errors['general'] = 'Не вдалося оновити тренування. Перевірте введені дані.';
        }
    }
}
?>
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редагувати тренування</title>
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

        .alert-error {
            margin-bottom: 18px;
            padding: 11px 14px;
            font-size: 0.9rem;
            color: #991b1b;
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 8px;
        }

        .edit-form {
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

        .field select,
        .field input[type="datetime-local"] {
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

        .field select:focus,
        .field input[type="datetime-local"]:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .field-error {
            font-size: 0.84rem;
            color: #dc2626;
            font-weight: 500;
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
            <h1>Редагувати тренування</h1>
            <span class="id-badge">#<?= (int)$id ?></span>
        </div>

        <?php if (isset($errors['general'])): ?>
            <div class="alert-error"><?= htmlspecialchars($errors['general']) ?></div>
        <?php endif; ?>

        <form class="edit-form" method="post" novalidate>
            <?php if (function_exists('csrf_token')): ?>
                <input type="hidden" name="csrf" value="<?= htmlspecialchars((string)csrf_token()) ?>">
            <?php endif; ?>

            <div class="field">
                <label for="student_id">Студент</label>
                <select id="student_id" name="student_id" required>
                    <option value="">— оберіть студента —</option>
                    <?php foreach ($students as $student): ?>
                        <option value="<?= (int)$student['student_id'] ?>"
                            <?= (string)$student['student_id'] === $data['student_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)$student['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['student_id'])): ?>
                    <div class="field-error"><?= htmlspecialchars($errors['student_id']) ?></div>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="coach_id">Тренер</label>
                <select id="coach_id" name="coach_id" required>
                    <option value="">— оберіть тренера —</option>
                    <?php foreach ($coaches as $coach): ?>
                        <option value="<?= (int)$coach['coach_id'] ?>"
                            <?= (string)$coach['coach_id'] === $data['coach_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)$coach['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['coach_id'])): ?>
                    <div class="field-error"><?= htmlspecialchars($errors['coach_id']) ?></div>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="date_of_session">Дата і час</label>
                <input
                    id="date_of_session"
                    type="datetime-local"
                    name="date_of_session"
                    value="<?= htmlspecialchars($data['date_of_session']) ?>"
                >
                <?php if (isset($errors['date_of_session'])): ?>
                    <div class="field-error"><?= htmlspecialchars($errors['date_of_session']) ?></div>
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