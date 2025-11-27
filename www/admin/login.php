<?php
require_once '../session_config.php'; // настройки сессии


if (isset($_SESSION['user_id'])) {
    header('Location: /admin/dashboard.php');
    exit;
}

$error = '';
if ($_POST) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    if ($username && $password) {
        $host = $_ENV['DB_HOST'] ?? 'mysql';
        $db   = $_ENV['DB_NAME'] ?? 'pawnshop';
        $user = $_ENV['DB_USER'] ?? 'root';
        $pass = $_ENV['DB_PASS'] ?? 'rootpass123';
        try {
            $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $stmt = $pdo->prepare("SELECT id, username, password FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user_data = $stmt->fetch();

            if ($user_data && password_verify($password, $user_data['password'])) { // password_verify вместо ===
                $_SESSION['user_id'] = $user_data['id'];
                $_SESSION['username'] = $user_data['username'];

                //cookie 
                $stmt_pref = $pdo->prepare("SELECT preference_key, preference_value FROM user_preferences WHERE user_id = ?");
                $stmt_pref->execute([$user_data['id']]);
                $prefs = $stmt_pref->fetchAll(PDO::FETCH_KEY_PAIR);

                $theme = $prefs['theme'] ?? 'light';
                $lang = $prefs['language'] ?? 'ru';  

                setcookie('preferred_theme', $theme, time() + (86400 * 30), "/", "", false, true);
                setcookie('preferred_language', $lang, time() + (86400 * 30), "/", "", false, true);

                header('Location: /admin/dashboard.php');
                exit;
            } else {
                $error = 'Неверный логин или пароль';
            }
        } catch (Exception $e) {
            $error = 'Ошибка БД: ' . $e->getMessage();
        }
    } else {
        $error = 'Заполните все поля';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Вход</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f0f0f0; padding: 50px; }
        .login-box {
            background: white; padding: 20px; border-radius: 8px; max-width: 300px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h2 { color: #b8860b; margin-top: 0; }
        input { width: 100%; padding: 8px; margin: 8px 0; box-sizing: border-box; }
        button { background: #b8860b; color: white; padding: 10px; border: none; cursor: pointer; width: 100%; }
        .error { color: red; margin: 10px 0; }
        a { color: #8e44ad; text-decoration: none; }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>Авторизация</h2>
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="text" name="username" placeholder="Логин" required>
            <input type="password" name="password" placeholder="Пароль" required>
            <button type="submit">Войти</button>
        </form>
        <p><a href="/">← На главную</a></p>
    </div>
</body>
</html>