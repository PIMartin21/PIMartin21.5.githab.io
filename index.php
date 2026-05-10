<?php
//Читать Cookies с ошибками	
//Читать GET-параметры (?fullname=Иван)	
//Подставлять значения в поля
//Подсвечивать поля с ошибками
//Выводить ошибки под полями

// Читаем ошибки из Cookies (удаляем после показа)
$errors = [];
if (isset($_COOKIE['form_errors'])) {
    $errors = json_decode($_COOKIE['form_errors'], true) ?: [];
    setcookie('form_errors', '', time() - 3600, '/');
}

// Читаем сохранённые данные из Cookies (на год)
$saved = [];
if (isset($_COOKIE['saved_data'])) {
    $saved = json_decode($_COOKIE['saved_data'], true) ?: [];
}

// Определяем значения полей (приоритет: GET > Cookies > пусто)
$fullname = htmlspecialchars($_GET['fullname'] ?? $saved['fullname'] ?? '');
$phone = htmlspecialchars($_GET['phone'] ?? $saved['phone'] ?? '');
$email = htmlspecialchars($_GET['email'] ?? $saved['email'] ?? '');
$birthdate = htmlspecialchars($_GET['birthdate'] ?? $saved['birthdate'] ?? '');
$gender = $_GET['gender'] ?? $saved['gender'] ?? '';
$bio = htmlspecialchars($_GET['bio'] ?? $saved['bio'] ?? '');
$contract_checked = isset($_GET['contract']) || !empty($saved['contract']);
$languages_selected = $_GET['languages'] ?? $saved['languages'] ?? [];

// Сообщение об успехе
$success_msg = $_GET['success'] ?? '';
$show_credentials = isset($_GET['show_credentials']); // НОВОЕ ДЛЯ ЛАБЫ 5 (определяет нужно ли показать пользователю ссылку на вход)

// Список языков для отображения
$langs = [
    1 => 'Pascal', 2 => 'C', 3 => 'C++', 4 => 'JavaScript',
    5 => 'PHP', 6 => 'Python', 7 => 'Java', 8 => 'Haskell',
    9 => 'Clojure', 10 => 'Prolog', 11 => 'Scala', 12 => 'Go'
];
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Лабораторная 4 | Форма с Cookies</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="form-card">
            <div class="form-header">
                <h1>📝 Лабораторная работа №5</h1>
                <p>Валидация + Cookies + GET-перезагрузка (без JS)</p>
            </div>

            <div class="form-body">
                <?php if ($success_msg): ?>
                    <!-- Сообщение об успехе -->
                    <div class="success-message">
                        <?= nl2br(htmlspecialchars($success_msg)) ?>  <!-- НОВОЕ ДЛЯ ЛАБЫ 5: nl2br чтобы логин и пароль отображались с переносами строк-->
                        <?php if ($show_credentials): ?>
                            <br><br>
                            <!--ссылка на login.php чтобы пользователь сразу смог перейти ко входу-->
                            <div style="background: #e8f0fe; padding: 12px; border-radius: 8px; margin-top: 10px;">
                                <strong>🔐 Сохраните эти данные для редактирования заявки:</strong><br>
                                <a href="login.php" style="display: inline-block; margin-top: 10px; color: #667eea;">→ Перейти к редактированию</a>
                            </div>
                        <?php endif; ?>
                        <br>
                        <a href="index.php" class="back-link">← Заполнить новую форму</a>
                    </div>
                <?php else: ?>
                    
                    <!-- Глобальные ошибки (если есть) -->
                    <?php if (!empty($errors)): ?>
                        <div class="global-errors">
                            <strong>❌ Исправьте следующие ошибки:</strong>
                            <ul>
                                <?php foreach ($errors as $field => $msg): ?>
                                    <li><?= htmlspecialchars($msg) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="save.php">
                        <!-- 1. ФИО -->
                        <div class="form-group">
                            <label for="fullname">
                                <span class="required-star">*</span> ФИО
                            </label>
                            <input type="text" id="fullname" name="fullname" 
                                   value="<?= $fullname ?>"
                                   placeholder="Иванов Иван Иванович"
                                   maxlength="150"
                                   class="<?= isset($errors['fullname']) ? 'error-input' : '' ?>">
                            <?php if (isset($errors['fullname'])): ?>
                                <div class="error-message"><?= htmlspecialchars($errors['fullname']) ?></div>
                            <?php else: ?>
                                <small class="field-hint">Только буквы, пробелы, до 150 символов</small>
                            <?php endif; ?>
                        </div>

                        <!-- 2. Телефон -->
                        <div class="form-group">
                            <label for="phone">
                                <span class="required-star">*</span> Телефон
                            </label>
                            <input type="tel" id="phone" name="phone" 
                                   value="<?= $phone ?>"
                                   placeholder="+7 (999) 123-45-67"
                                   class="<?= isset($errors['phone']) ? 'error-input' : '' ?>">
                            <?php if (isset($errors['phone'])): ?>
                                <div class="error-message"><?= htmlspecialchars($errors['phone']) ?></div>
                            <?php else: ?>
                                <small class="field-hint">Формат: +7XXXXXXXXXX или 8XXXXXXXXXX</small>
                            <?php endif; ?>
                        </div>

                        <!-- 3. Email -->
                        <div class="form-group">
                            <label for="email">
                                <span class="required-star">*</span> E-mail
                            </label>
                            <input type="email" id="email" name="email" 
                                   value="<?= $email ?>"
                                   placeholder="ivanov@example.ru"
                                   class="<?= isset($errors['email']) ? 'error-input' : '' ?>">
                            <?php if (isset($errors['email'])): ?>
                                <div class="error-message"><?= htmlspecialchars($errors['email']) ?></div>
                            <?php else: ?>
                                <small class="field-hint">Введите корректный email адрес</small>
                            <?php endif; ?>
                        </div>

                        <!-- 4. Дата рождения -->
                        <div class="form-group">
                            <label for="birthdate">
                                <span class="required-star">*</span> Дата рождения
                            </label>
                            <input type="date" id="birthdate" name="birthdate" 
                                   value="<?= $birthdate ?>"
                                   class="<?= isset($errors['birthdate']) ? 'error-input' : '' ?>">
                            <?php if (isset($errors['birthdate'])): ?>
                                <div class="error-message"><?= htmlspecialchars($errors['birthdate']) ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- 5. Пол (радиокнопки) -->
                        <div class="form-group">
                            <label>
                                <span class="required-star">*</span> Пол
                            </label>
                            <div class="radio-group">
                                <label class="radio-label">
                                    <input type="radio" name="gender" value="male" <?= $gender === 'male' ? 'checked' : '' ?>> Мужской
                                </label>
                                <label class="radio-label">
                                    <input type="radio" name="gender" value="female" <?= $gender === 'female' ? 'checked' : '' ?>> Женский
                                </label>
                                <label class="radio-label">
                                    <input type="radio" name="gender" value="other" <?= $gender === 'other' ? 'checked' : '' ?>> Другой
                                </label>
                            </div>
                            <?php if (isset($errors['gender'])): ?>
                                <div class="error-message"><?= htmlspecialchars($errors['gender']) ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- 6. Любимый язык программирования -->
                        <div class="form-group">
                            <label for="languages">
                                <span class="required-star">*</span> Любимый язык программирования
                            </label>
                            <select name="languages[]" id="languages" multiple size="6" 
                                    class="<?= isset($errors['languages']) ? 'error-input' : '' ?>">
                                <?php foreach ($langs as $id => $name): ?>
                                    <option value="<?= $id ?>" <?= in_array((string)$id, $languages_selected) ? 'selected' : '' ?>>
                                        <?= $name ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['languages'])): ?>
                                <div class="error-message"><?= htmlspecialchars($errors['languages']) ?></div>
                            <?php else: ?>
                                <small class="field-hint">Зажмите Ctrl (Cmd) для выбора нескольких языков</small>
                            <?php endif; ?>
                        </div>

                        <!-- 7. Биография -->
                        <div class="form-group">
                            <label for="bio">
                                <span class="required-star">*</span> Биография
                            </label>
                            <textarea id="bio" name="bio" rows="5" 
                                      placeholder="Расскажите немного о себе..."
                                      class="<?= isset($errors['bio']) ? 'error-input' : '' ?>"><?= $bio ?></textarea>
                            <?php if (isset($errors['bio'])): ?>
                                <div class="error-message"><?= htmlspecialchars($errors['bio']) ?></div>
                            <?php else: ?>
                                <small class="field-hint">От 10 до 2000 символов</small>
                            <?php endif; ?>
                        </div>

                        <!-- 8. Чекбокс с контрактом -->
                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="contract" value="1" <?= $contract_checked ? 'checked' : '' ?>>
                                <span>Я ознакомлен(а) с условиями контракта</span>
                            </label>
                            <?php if (isset($errors['contract'])): ?>
                                <div class="error-message"><?= htmlspecialchars($errors['contract']) ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- 9. Кнопка сохранения -->
                        <div class="form-actions">
                            <button type="submit" class="btn-submit">💾 Сохранить</button>
                            <button type="reset" class="btn-reset">🗑 Очистить</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>