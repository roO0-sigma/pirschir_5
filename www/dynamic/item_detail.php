<?php
require_once '../session_config.php'; // настройки сессии
require_once '../utils.php'; // вспомогательные функции


$host = $_ENV['DB_HOST'] ?? 'mysql';
$db   = $_ENV['DB_NAME'] ?? 'pawnshop';
$user = $_ENV['DB_USER'] ?? 'root';
$pass = $_ENV['DB_PASS'] ?? 'rootpass123';
$dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];
try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Ошибка подключения к БД");
}

$id = $_GET['id'] ?? null;
if (!$id || !is_numeric($id)) {
    die("Неверный ID");
}

$stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
$stmt->execute([$id]);
$item = $stmt->fetch();
if (!$item) {
    die("Вещь не найдена");
}

// изменения предпочтений
$message = '';
if ($_POST && isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    if (isset($_POST['change_theme'])) {
        $new_theme = $_POST['theme'] ?? 'light';
        if (update_user_preference($pdo, $user_id, 'theme', $new_theme)) {
            $message = 'Тема обновлена!';
        } else {
            $message = 'Ошибка обновления темы.';
        }
    }
    if (isset($_POST['change_lang'])) {
        $new_lang = $_POST['language'] ?? 'ru';
        if (update_user_preference($pdo, $user_id, 'language', $new_lang)) {
            $message = 'Язык обновлён!';
        } else {
            $message = 'Ошибка обновления языка.';
        }
    }
    $preferred_theme = $_COOKIE['preferred_theme'] = $new_theme ?? $_COOKIE['preferred_theme'] ?? 'light';
    $preferred_lang = $_COOKIE['preferred_language'] = $new_lang ?? $_COOKIE['preferred_language'] ?? 'ru';
} else {
    $preferred_theme = $_COOKIE['preferred_theme'] ?? 'light';
    $preferred_lang = $_COOKIE['preferred_language'] ?? 'ru';
}

// темы 
$theme_styles = '';
if ($preferred_theme === 'dark') {
    $theme_styles = 'background: #1a1a1a; color: #ffffff;';
    $card_styles = 'background: #393939ff;';
} elseif ($preferred_theme === 'colorblind') {
    $theme_styles = 'background: #00c8ffff; color: #ff6a6aff;';
    $card_styles = 'background: #93e4ffff;';
} else {
    $theme_styles = 'background: #f9f9f9; color: #000000;';
    $card_styles = 'background: #d7d7d7ff;';
}

// язык
$lang = $preferred_lang;
$translations = [
    'ru' => [
        'back_to_list' => '← Назад к списку',
        'back_to_home' => 'На главную',
        'estimate' => 'Оценочная стоимость',
        'status' => 'Статус',
        'description' => 'Описание',
        'no_description' => 'Описание не указано',
        'change_theme' => 'Сменить тему',
        'change_lang' => 'Сменить язык',
        'save' => 'Сохранить',
        'light' => 'Светлая',
        'dark' => 'Тёмная',
        'colorblind' => 'Для слабовидящих',
        'ru' => 'Русский',
        'en' => 'English',
    ],
    'en' => [
        'back_to_list' => '← Back to List',
        'back_to_home' => 'Back to Home',
        'estimate' => 'Estimated Value',
        'status' => 'Status',
        'description' => 'Description',
        'no_description' => 'No description provided',
        'change_theme' => 'Change Theme',
        'change_lang' => 'Change Language',
        'save' => 'Save',
        'light' => 'Light',
        'dark' => 'Dark',
        'colorblind' => 'Colorblind',
        'ru' => 'Русский',
        'en' => 'English',
    ],
];
$messages = $translations[$lang] ?? $translations['ru'];
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($item['name']) ?> — Ломбард</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; <?= $theme_styles ?> } /* Применяем тему */
        h1 { color: #b8860b; }
        .detail { <?= $card_styles ?>; padding: 20px; border-radius: 8px; max-width: 600px; }
        .status { font-weight: bold; }
        .status.pledged { color: #e67e22; }
        .status.sold { color: #27ae60; }
        .status.redeemed { color: #3498db; }
        a { color: #8e44ad; }
        .preferences-form { <?= $card_styles ?>; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .preferences-form select, .preferences-form button {
            margin: 5px;
        }
        .message { background: #d4edda; color: #155724; padding: 10px; border-radius: 4px; margin: 10px 0; }
    </style>
</head>
<body>
    <?php if ($message): ?>
        <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <div class="detail">
        <h1><?= htmlspecialchars($item['name']) ?></h1>
        <p><strong><?= htmlspecialchars($messages['estimate']) ?>:</strong> <?= number_format($item['value'], 0, ',', ' ') ?> ₽</p>
        <p><strong><?= htmlspecialchars($messages['status']) ?>:</strong> <span class="status <?= $item['status'] ?>"><?= ucfirst($item['status']) ?></span></p>
        <p><strong><?= htmlspecialchars($messages['description']) ?>:</strong> <span><?= htmlspecialchars($item['description'] ?? $messages['no_description']) ?></span></p>
    </div>
    <p><a href="/dynamic/list_items.php"><?= htmlspecialchars($messages['back_to_list']) ?></a> | <a href="/"><?= htmlspecialchars($messages['back_to_home']) ?></a></p>

    <!-- Форма для изменения предпочтений -->
    <div class="preferences-form">
        <form method="POST" style="display: inline;">
            <label for="theme"><?= htmlspecialchars($messages['change_theme']) ?>:</label>
            <select name="theme" id="theme">
                <option value="light" <?= ($preferred_theme === 'light' ? 'selected' : '') ?>><?= htmlspecialchars($messages['light']) ?></option>
                <option value="dark" <?= ($preferred_theme === 'dark' ? 'selected' : '') ?>><?= htmlspecialchars($messages['dark']) ?></option>
                <option value="colorblind" <?= ($preferred_theme === 'colorblind' ? 'selected' : '') ?>><?= htmlspecialchars($messages['colorblind']) ?></option>
            </select>
            <button type="submit" name="change_theme"><?= htmlspecialchars($messages['save']) ?></button>
        </form>
        <form method="POST" style="display: inline;">
            <label for="language"><?= htmlspecialchars($messages['change_lang']) ?>:</label>
            <select name="language" id="language">
                <option value="ru" <?= ($preferred_lang === 'ru' ? 'selected' : '') ?>><?= htmlspecialchars($messages['ru']) ?></option>
                <option value="en" <?= ($preferred_lang === 'en' ? 'selected' : '') ?>><?= htmlspecialchars($messages['en']) ?></option>
            </select>
            <button type="submit" name="change_lang"><?= htmlspecialchars($messages['save']) ?></button>
        </form>
    </div>
</body>
</html>