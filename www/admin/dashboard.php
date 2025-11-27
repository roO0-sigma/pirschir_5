<?php
require_once '../session_config.php'; // настройки сессии


if (!isset($_SESSION['user_id'])) {
    header('Location: /admin/login.php');
    exit;
}
$host = $_ENV['DB_HOST'] ?? 'mysql';
$db   = $_ENV['DB_NAME'] ?? 'pawnshop';
$user = $_ENV['DB_USER'] ?? 'root';
$pass = $_ENV['DB_PASS'] ?? 'rootpass123';
$pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$stmt = $pdo->query("SELECT * FROM items ORDER BY id");
$items = $stmt->fetchAll();

//  данные из cookie
$preferred_theme = $_COOKIE['preferred_theme'] ?? 'light';
$preferred_lang = $_COOKIE['preferred_language'] ?? 'ru';

$theme_styles = '';
if ($preferred_theme === 'dark') {
    $theme_styles = 'background: #1a1a1a; color: #ffffff;';
} elseif ($preferred_theme === 'colorblind') {
    $theme_styles = 'background: #f9f9f9; color: #000000; /* Пример стиля */';
} else { // light
    $theme_styles = 'background: #f9f9f9; color: #000000;';
}

$lang = $preferred_lang; // из куки
$translations = [
    'ru' => [
        'welcome' => 'Привет, ',
        'logout' => 'Выйти',
        'admin_panel' => 'Админка ломбарда',
        'manage_items' => 'Управление вещами (CRUD)',
        'back_to_home' => '← На главную',
    ],
    'en' => [
        'welcome' => 'Hello, ',
        'logout' => 'Logout',
        'admin_panel' => 'Pawnshop Admin Panel',
        'manage_items' => 'Manage Items (CRUD)',
        'back_to_home' => '← Back to Home',
    ],
];
$messages = $translations[$lang] ?? $translations['ru'];
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
    <meta charset="UTF-8">
    <title>Админка — Ломбард</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; <?= $theme_styles ?> }
        h1 { color: #b8860b; }
        .logout { text-align: right; margin-bottom: 20px; }
        .logout a { color: #e74c3c; text-decoration: none; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #b8860b; color: white; }
        .status-pledged { color: #e67e22; }
        .status-sold { color: #27ae60; }
        .status-redeemed { color: #3498db; }
    </style>
</head>
<body>
    <div class="logout">
        <?= htmlspecialchars($messages['welcome']) ?> <?= htmlspecialchars($_SESSION['username']) ?>!
        <a href="/admin/logout.php"><?= htmlspecialchars($messages['logout']) ?></a>
    </div>
    <h1><?= htmlspecialchars($messages['admin_panel']) ?></h1>
    <p>Управление заложенными вещами.</p>
    <div style="margin: 20px 0;">
        <a href="/admin/items.php" style="background: #b8860b; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; display: inline-block;">
            <?= htmlspecialchars($messages['manage_items']) ?>
        </a>
    </div>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Название</th>
                <th>Оценка (₽)</th>
                <th>Статус</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
            <tr>
                <td><?= $item['id'] ?></td>
                <td><?= htmlspecialchars($item['name']) ?></td>
                <td><?= number_format($item['value'], 0, ',', ' ') ?></td>
                <td class="status-<?= $item['status'] ?>"><?= ucfirst($item['status']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p><a href="/"><?= htmlspecialchars($messages['back_to_home']) ?></a></p>
</body>
</html>