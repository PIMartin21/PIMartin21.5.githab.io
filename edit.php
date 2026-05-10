<?php
//начало сессии, проверка есть ли id заявки
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$host = 'localhost';
$dbname = 'u82653';
$username = 'u82653';
$password = '2615078';
$application_id = $_SESSION['user_id'];
$success = '';
$errors = [];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Обработка отправки формы редактирования
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
        $fullname = trim($_POST['fullname'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $birthdate = $_POST['birthdate'] ?? '';
        $gender = $_POST['gender'] ?? '';
        $bio = trim($_POST['bio'] ?? '');
        $contract = isset($_POST['contract']) ? 1 : 0;
        $languages = $_POST['languages'] ?? [];

        // Валидация
        if (!preg_match('/^[a-zA-Zа-яА-ЯёЁ\s\-]{1,150}$/u', $fullname)) {
            $errors[] = "ФИО должно содержать только буквы, пробелы и дефис (до 150 символов)";
        }
        if (!preg_match('/^[\+\d\s\-\(\)]{10,20}$/', $phone)) {
            $errors[] = "Телефон должен содержать 10-20 символов (цифры, +, -, пробелы, скобки)";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Некорректный email адрес";
        }
        if (!$birthdate || !strtotime($birthdate) || $birthdate > date('Y-m-d')) {
            $errors[] = "Некорректная дата рождения";
        }
        $allowed_genders = ['male', 'female', 'other'];
        if (!in_array($gender, $allowed_genders)) {
            $errors[] = "Выберите корректный пол";
        }
        if (empty($languages)) {
            $errors[] = "Выберите хотя бы один язык программирования";
        }
        if (strlen($bio) < 10 || strlen($bio) > 2000) {
            $errors[] = "Биография должна быть от 10 до 2000 символов";
        }
        if (!$contract) {
            $errors[] = "Необходимо подтвердить ознакомление с контрактом";
        }

        // Если ошибок нет — обновляем
        if (empty($errors)) {
            $pdo->beginTransaction();

            // Обновление заявки
            $stmt = $pdo->prepare("
                UPDATE applications SET 
                fullname = ?, phone = ?, email = ?, birthdate = ?, gender = ?, bio = ?, contract = ?
                WHERE id = ?
            ");
            $stmt->execute([$fullname, $phone, $email, $birthdate, $gender, $bio, $contract, $application_id]);

            // Обновление языков (удаляем старые, вставляем новые)
            $stmt_del = $pdo->prepare("DELETE FROM application_languages WHERE application_id = ?");
            $stmt_del->execute([$application_id]);

            $stmt_lang = $pdo->prepare("INSERT INTO application_languages (application_id, language_id) VALUES (?, ?)");
            foreach ($languages as $lang_id) {
                $stmt_lang->execute([$application_id, $lang_id]);
            }

            $pdo->commit();
            $success = "✅ Данные успешно обновлены!";
        }
    }

    // Получение текущих данных заявки
    $stmt = $pdo->prepare("SELECT * FROM applications WHERE id = ?");
    $stmt->execute([$application_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        die("Заявка не найдена");
    }

    // Получение выбранных языков
    $stmt_lang = $pdo->prepare("SELECT language_id FROM application_languages WHERE application_id = ?");
    $stmt_lang->execute([$application_id]);
    $selected_langs = $stmt_lang->fetchAll(PDO::FETCH_COLUMN);

    // Список языков для отображения
    $langs = [
        1 => 'Pascal', 2 => 'C', 3 => 'C++', 4 => 'JavaScript',
        5 => 'PHP', 6 => 'Python', 7 => 'Java', 8 => 'Haskell',
        9 => 'Clojure', 10 => 'Prolog', 11 => 'Scala', 12 => 'Go'
    ];

} catch (PDOException $e) {
    die("Ошибка: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Редактирование заявки</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <div class="form-card">
        <div class="form-header">
            <h1>✏️ Редактирование заявки</h1>
            <p>Вы вошли как: <strong><?= htmlspecialchars($_SESSION['login']) ?></strong></p>
        </div>
        <div class="form-body">
            <?php if ($success): ?>
                <div class="success-message"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if (!empty($errors)): ?>
                <div class="global-errors">
                    <strong>❌ Исправьте ошибки:</strong>
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>ФИО</label>
                    <input type="text" name="fullname" value="<?= htmlspecialchars($row['fullname']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Телефон</label>
                    <input type="tel" name="phone" value="<?= htmlspecialchars($row['phone']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($row['email']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Дата рождения</label>
                    <input type="date" name="birthdate" value="<?= $row['birthdate'] ?>" required>
                </div>
                <div class="form-group">
                    <label>Пол</label>
                    <div class="radio-group">
                        <label><input type="radio" name="gender" value="male" <?= $row['gender'] == 'male' ? 'checked' : '' ?>> Мужской</label>
                        <label><input type="radio" name="gender" value="female" <?= $row['gender'] == 'female' ? 'checked' : '' ?>> Женский</label>
                        <label><input type="radio" name="gender" value="other" <?= $row['gender'] == 'other' ? 'checked' : '' ?>> Другой</label>
                    </div>
                </div>
                <div class="form-group">
                    <label>Языки программирования</label>
                    <select name="languages[]" multiple size="6">
                        <?php foreach ($langs as $id => $name): ?>
                            <option value="<?= $id ?>" <?= in_array($id, $selected_langs) ? 'selected' : '' ?>><?= $name ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="field-hint">Зажмите Ctrl (Cmd) для выбора нескольких</small>
                </div>
                <div class="form-group">
                    <label>Биография</label>
                    <textarea name="bio" rows="5"><?= htmlspecialchars($row['bio']) ?></textarea>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="contract" value="1" <?= $row['contract'] ? 'checked' : '' ?>> Я ознакомлен(а) с контрактом</label>
                </div>
                <div class="form-actions">
                    <button type="submit" name="update" class="btn-submit">💾 Сохранить изменения</button>
                    <a href="index.php" class="btn-reset" style="display: inline-block; text-align: center;">← На главную</a>
                </div>
            </form>
            <a href="logout.php" style="display: inline-block; margin-top: 15px; color: #e53e3e;">🚪 Выйти</a>
        </div>
    </div>
</div>
</body>
</html>