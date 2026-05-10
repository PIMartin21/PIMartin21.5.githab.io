<?php
// ===== АЛГОРИТМ РАБОТЫ =====
// 1. Приходит POST запрос из формы index4.php
// 2. Подключение к базе данных PDO
// 3. Валидация данных (регулярными выражениями)
// 4. Если есть ошибки → сохраняем в Cookies и редирект обратно на форму с GET-параметрами
// 5. Если ошибок нет → сохраняем в БД, сохраняем данные в Cookies на год, редирект с сообщением об успехе

// ===== ПОДКЛЮЧЕНИЕ К БАЗЕ ДАННЫХ =====
$host = 'localhost';           // База данных находится на этом же сервере
$dbname = 'u82653';            // Имя вашей базы данных
$username = 'u82653';          // логин для входа в БД
$password = '2615078';         // пароль MySQL

// Имена Cookies
$error_cookie_name = 'form_errors';
$saved_cookie_name = 'saved_data';

// ===== ПОДКЛЮЧЕНИЕ ЧЕРЕЗ PDO =====
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . $e->getMessage());
}

$errors = [];

// ===== ПОЛУЧЕНИЕ ДАННЫХ ИЗ ФОРМЫ =====
$fullname = trim($_POST['fullname'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$birthdate = $_POST['birthdate'] ?? '';
$gender = $_POST['gender'] ?? '';
$languages = $_POST['languages'] ?? [];
$bio = trim($_POST['bio'] ?? '');
$contract = isset($_POST['contract']) ? 1 : 0;

// ===== ВАЛИДАЦИЯ (проверка данных) =====

// 1. ФИО (только буквы, пробелы, дефис, длина 1-150)
if (!preg_match('/^[a-zA-Zа-яА-ЯёЁ\s\-]{1,150}$/u', $fullname)) {
    $errors['fullname'] = "ФИО должно содержать только буквы, пробелы и дефис (до 150 символов)";
}

// 2. Телефон (цифры, +, -, пробелы, скобки, длина 10-20)
if (!preg_match('/^[\+\d\s\-\(\)]{10,20}$/', $phone)) {
    $errors['phone'] = "Телефон должен содержать 10-20 символов (цифры, +, -, пробелы, скобки)";
}

// 3. Email (встроенная функция filter_var)
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = "Некорректный email адрес (например, name@domain.ru)";
}

// 4. Дата рождения (не пустая, существует, не в будущем)
if (!$birthdate || !strtotime($birthdate) || $birthdate > date('Y-m-d')) {
    $errors['birthdate'] = "Некорректная дата рождения (не может быть в будущем)";
}

// 5. Пол (допустимые значения)
$allowed_genders = ['male', 'female', 'other'];
if (!in_array($gender, $allowed_genders)) {
    $errors['gender'] = "Выберите корректный пол (male, female, other)";
}

// 6. Языки программирования (хотя бы один, все ID существуют в БД)
if (empty($languages)) {
    $errors['languages'] = "Выберите хотя бы один язык программирования";
} else {
    $placeholders = implode(',', array_fill(0, count($languages), '?'));
    $stmt = $pdo->prepare("SELECT id FROM programming_languages WHERE id IN ($placeholders)");
    $stmt->execute($languages);
    $valid_langs = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (count($valid_langs) !== count($languages)) {
        $errors['languages'] = "Один или несколько выбранных языков недопустимы";
    }
}

// 7. Биография (длина от 10 до 2000 символов)
if (strlen($bio) < 10 || strlen($bio) > 2000) {
    $errors['bio'] = "Биография должна быть от 10 до 2000 символов";
}

// 8. Чекбокс контракта (должен быть отмечен)
if (!$contract) {
    $errors['contract'] = "Необходимо подтвердить ознакомление с контрактом";
}

// ===== ЕСЛИ ЕСТЬ ОШИБКИ =====
if (!empty($errors)) {
    // Сохраняем ошибки в Cookies (до конца сессии)
    setcookie($error_cookie_name, json_encode($errors), 0, '/');
    
    // Формируем GET-параметры для возврата введённых значений
    $params = http_build_query([
        'fullname' => $fullname,
        'phone' => $phone,
        'email' => $email,
        'birthdate' => $birthdate,
        'gender' => $gender,
        'bio' => $bio,
        'contract' => $contract ? '1' : '',
        'languages' => $languages
    ]);
    
    // Редирект (перенаправление) обратно на форму с GET-параметрами
    header('Location: index.php?' . $params);
    exit;
}

// ===== СОХРАНЕНИЕ В БД (если ошибок нет) =====
try {
    $pdo->beginTransaction();
    
    // Вставка заявки в таблицу applications
    $stmt = $pdo->prepare("
        INSERT INTO applications 
        (fullname, phone, email, birthdate, gender, bio, contract)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$fullname, $phone, $email, $birthdate, $gender, $bio, $contract]);
    
    $application_id = $pdo->lastInsertId();
    
    // Вставка выбранных языков в таблицу application_languages
    $stmt_lang = $pdo->prepare("
        INSERT INTO application_languages (application_id, language_id) VALUES (?, ?)
    ");
    foreach ($languages as $lang_id) {
        $stmt_lang->execute([$application_id, $lang_id]);
    }
    
    //НОВОЕ ДЛЯ ЛАБЫ 5: ГЕНЕРАЦИЯ ЛОГИНА И ПАРОЛЯ 
    // Генерируем логин: user_ + ID заявки + _ + 4 случайных байта в hex
    $login = 'user_' . $application_id . '_' . bin2hex(random_bytes(4));
    // Генерируем пароль: 12 случайных байтов в hex (24 символа)
    $plain_password = bin2hex(random_bytes(12));
    // Хешируем пароль
    $password_hash = password_hash($plain_password, PASSWORD_DEFAULT);
    
    // Сохраняем учётные данные в таблицу user_credentials
    $stmt_cred = $pdo->prepare("
        INSERT INTO user_credentials (application_id, login, password_hash)
        VALUES (?, ?, ?)
    ");
    $stmt_cred->execute([$application_id, $login, $password_hash]);
    
    $pdo->commit();
    
    // ===== СОХРАНЯЕМ ДАННЫЕ В COOKIES НА 1 ГОД =====
    $save_data = [
        'fullname' => $fullname,
        'phone' => $phone,
        'email' => $email,
        'birthdate' => $birthdate,
        'gender' => $gender,
        'bio' => $bio,
        'languages' => $languages,
        'contract' => $contract
    ];
    setcookie($saved_cookie_name, json_encode($save_data), time() + 365 * 24 * 3600, '/');
    
    // ===== НОВОЕ ДЛЯ ЛАБЫ 5: сообщение с логином и паролем =====
    $success_msg = "✅ Данные успешно сохранены! ID заявки: " . $application_id . "\n\n";
    $success_msg .= "🔑 Логин для редактирования: " . $login . "\n";
    $success_msg .= "🔐 Пароль: " . $plain_password . "\n\n";
    $success_msg .= "⚠️ Сохраните эти данные! Они понадобятся для редактирования заявки.";
    
    // Редирект на форму с сообщением об успехе + флаг show_credentials
    header('Location: index.php?success=' . urlencode($success_msg) . '&show_credentials=1');
    exit;
    
} catch (Exception $e) {
    $pdo->rollBack();
    $errors['db'] = 'Ошибка при сохранении: ' . $e->getMessage();
    setcookie($error_cookie_name, json_encode($errors), 0, '/');
    header('Location: index.php');
    exit;
}
?>