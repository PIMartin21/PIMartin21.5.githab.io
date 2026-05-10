<?php
session_start();
$error = '';
$host = 'localhost';
$dbname = 'u82653';
$username = 'u82653';
$password = '2615078';

//проверка отперавил ли пользователь форму 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $pass = trim($_POST['password'] ?? '');

    //проверка что оба поля не пустые 
    if (!empty($login) && !empty($pass)) {
        //подключение к БД и поиск логина в таблице и подставление логина вместо ? и забирает id заявки и хеш пароля
        try {
            $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $stmt = $pdo->prepare("SELECT application_id, password_hash FROM user_credentials WHERE login = ?");
            $stmt->execute([$login]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            //проверка пароля и создание сессии, чтобы было понятно системе какую заявку редактируют
            if ($user && password_verify($pass, $user['password_hash'])) {
                $_SESSION['user_id'] = $user['application_id'];
                $_SESSION['login'] = $login;
                header('Location: edit.php');
                exit;
            } else {
                $error = "Неверный логин или пароль";
            }
        } catch (PDOException $e) {
            $error = "Ошибка: " . $e->getMessage();
        }
    } else {
        $error = "Заполните все поля";
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Вход для редактирования</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <div class="form-card">
        <div class="form-header">
            <h1>🔐 Вход в систему</h1>
            <p>Введите логин и пароль, полученные при отправке заявки</p>
        </div>
        <div class="form-body">
            <?php if ($error): ?>
                <div class="global-errors"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="form-group">
                    <label>Логин</label>
                    <input type="text" name="login" required>
                </div>
                <div class="form-group">
                    <label>Пароль</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" class="btn-submit">Войти</button>
            </form>
            <a href="index.php" style="display: inline-block; margin-top: 15px;">← На главную</a>
        </div>
    </div>
</div>
</body>
</html>