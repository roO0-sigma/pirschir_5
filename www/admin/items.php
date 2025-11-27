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

$message = '';
$error = '';

if ($_POST) {
    $action = $_POST['action'] ?? '';
    switch ($action) {
        case 'create':
            $name = trim($_POST['name'] ?? '');
            $value = floatval($_POST['value'] ?? 0);
            $status = $_POST['status'] ?? 'pledged';
            if ($name && $value > 0) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO items (name, value, status) VALUES (?, ?, ?)");
                    $stmt->execute([$name, $value, $status]);
                    $message = 'Вещь успешно добавлена!';
                } catch (Exception $e) {
                    $error = 'Ошибка при добавлении вещи';
                }
            } else {
                $error = 'Заполните все поля корректно';
            }
            break;
        case 'update':
            $id = intval($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $value = floatval($_POST['value'] ?? 0);
            $status = $_POST['status'] ?? 'pledged';
            if ($id && $name && $value > 0) {
                try {
                    $stmt = $pdo->prepare("UPDATE items SET name = ?, value = ?, status = ? WHERE id = ?");
                    $stmt->execute([$name, $value, $status, $id]);
                    $message = 'Вещь успешно обновлена!';
                } catch (Exception $e) {
                    $error = 'Ошибка при обновлении вещи';
                }
            } else {
                $error = 'Заполните все поля корректно';
            }
            break;
        case 'delete':
            $id = intval($_POST['id'] ?? 0);
            if ($id) {
                try {
                    $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
                    $stmt->execute([$id]);
                    $message = 'Вещь успешно удалена!';
                } catch (Exception $e) {
                    $error = 'Ошибка при удалении вещи';
                }
            }
            break;
    }
}

$stmt = $pdo->query("SELECT * FROM items ORDER BY id");
$items = $stmt->fetchAll();
$edit_item = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_item = $stmt->fetch();
}

//  данные из cookie
$preferred_theme = $_COOKIE['preferred_theme'] ?? 'light';
$preferred_lang = $_COOKIE['preferred_language'] ?? 'ru';

$theme_styles = '';
if ($preferred_theme === 'dark') {
    $theme_styles = 'background: #1a1a1a; color: #ffffff;';
} elseif ($preferred_theme === 'colorblind') {
    $theme_styles = 'background: #f9f9f9; color: #000000; /* Пример стиля */';
} else {
    $theme_styles = 'background: #f9f9f9; color: #000000;';
}

$lang = $preferred_lang;
$translations = [
    'ru' => [
        'welcome' => 'Привет, ',
        'back_to_dashboard' => '← Дашборд',
        'logout' => 'Выйти',
        'manage_items' => 'Управление вещами',
        'edit_item' => 'Редактировать вещь',
        'add_new_item' => 'Добавить новую вещь',
        'update' => 'Обновить',
        'add' => 'Добавить',
        'cancel' => 'Отмена',
        'list_items' => 'Список вещей',
        'back_to_home' => '← На главную',
        'pledged' => 'Заложена',
        'sold' => 'Продана',
        'redeemed' => 'Выкуплена',
        'delete_confirm' => 'Удалить вещь?',
        'name' => 'Название',
        'value' => 'Стоимость (₽)',
        'status' => 'Статус',
        'actions' => 'Действия',
        'edit' => 'Редактировать',
        'delete' => 'Удалить',
        'items_count' => 'шт.',
    ],
    'en' => [
        'welcome' => 'Hello, ',
        'back_to_dashboard' => '← Back to Dashboard',
        'logout' => 'Logout',
        'manage_items' => 'Manage Items',
        'edit_item' => 'Edit Item',
        'add_new_item' => 'Add New Item',
        'update' => 'Update',
        'add' => 'Add',
        'cancel' => 'Cancel',
        'list_items' => 'List of Items',
        'back_to_home' => '← Back to Home',
        'pledged' => 'Pledged',
        'sold' => 'Sold',
        'redeemed' => 'Redeemed',
        'delete_confirm' => 'Delete item?',
        'name' => 'Name',
        'value' => 'Value (₽)',
        'status' => 'Status',
        'actions' => 'Actions',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'items_count' => 'items',
    ],
];
$messages = $translations[$lang] ?? $translations['ru'];
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
    <meta charset="UTF-8">
    <title>Управление вещами — Ломбард</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; <?= $theme_styles ?> } /* Применяем тему */
        h1 { color: #b8860b; }
        .logout { text-align: right; margin-bottom: 20px; }
        .logout a { color: #e74c3c; text-decoration: none; margin-left: 10px; }
        .message { background: #d4edda; color: #155724; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .form-section {
            background: white; padding: 20px; border-radius: 8px; margin: 20px 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .form-row { display: flex; gap: 10px; margin: 10px 0; }
        .form-row input, .form-row select { flex: 1; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .form-row button { padding: 8px 16px; background: #b8860b; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .form-row button:hover { background: #9a6f0a; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #b8860b; color: white; }
        tr:hover { background: #f5f5f5; }
        .btn { padding: 6px 12px; margin: 2px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-edit { background: #3498db; color: white; }
        .btn-delete { background: #e74c3c; color: white; }
        .btn-cancel { background: #95a5a6; color: white; }
        .status-pledged { color: #e67e22; font-weight: bold; }
        .status-sold { color: #27ae60; font-weight: bold; }
        .status-redeemed { color: #3498db; font-weight: bold; }
        .actions { text-align: center; }
    </style>
</head>
<body>
    <div class="logout">
        <?= htmlspecialchars($messages['welcome']) ?> <?= htmlspecialchars($_SESSION['username']) ?>!
        <a href="/admin/dashboard.php"><?= htmlspecialchars($messages['back_to_dashboard']) ?></a>
        <a href="/admin/logout.php"><?= htmlspecialchars($messages['logout']) ?></a>
    </div>
    <h1><?= htmlspecialchars($messages['manage_items']) ?></h1>
    <?php if ($message): ?>
        <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <div class="form-section">
        <h2><?= $edit_item ? htmlspecialchars($messages['edit_item']) : htmlspecialchars($messages['add_new_item']) ?></h2>
        <form method="POST">
            <input type="hidden" name="action" value="<?= $edit_item ? 'update' : 'create' ?>">
            <?php if ($edit_item): ?>
                <input type="hidden" name="id" value="<?= $edit_item['id'] ?>">
            <?php endif; ?>
            <div class="form-row">
                <input type="text" name="name" placeholder="<?= htmlspecialchars($messages['name']) ?>"
                       value="<?= htmlspecialchars($edit_item['name'] ?? '') ?>" required>
                <input type="number" name="value" placeholder="<?= htmlspecialchars($messages['value']) ?>" step="0.01" min="0"
                       value="<?= $edit_item['value'] ?? '' ?>" required>
                <select name="status">
                    <option value="pledged" <?= ($edit_item['status'] ?? '') == 'pledged' ? 'selected' : '' ?>><?= htmlspecialchars($messages['pledged']) ?></option>
                    <option value="sold" <?= ($edit_item['status'] ?? '') == 'sold' ? 'selected' : '' ?>><?= htmlspecialchars($messages['sold']) ?></option>
                    <option value="redeemed" <?= ($edit_item['status'] ?? '') == 'redeemed' ? 'selected' : '' ?>><?= htmlspecialchars($messages['redeemed']) ?></option>
                </select>
                <button type="submit"><?= $edit_item ? htmlspecialchars($messages['update']) : htmlspecialchars($messages['add']) ?></button>
                <?php if ($edit_item): ?>
                    <a href="/admin/items.php" class="btn btn-cancel"><?= htmlspecialchars($messages['cancel']) ?></a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    <!-- Таблица вещей -->
    <div class="form-section">
        <h2><?= htmlspecialchars($messages['list_items']) ?> (<?= count($items) ?> <?= htmlspecialchars($messages['items_count']) ?>)</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th><?= htmlspecialchars($messages['name']) ?></th>
                    <th><?= htmlspecialchars($messages['value']) ?></th>
                    <th><?= htmlspecialchars($messages['status']) ?></th>
                    <th class="actions"><?= htmlspecialchars($messages['actions']) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= $item['id'] ?></td>
                    <td><?= htmlspecialchars($item['name']) ?></td>
                    <td><?= number_format($item['value'], 0, ',', ' ') ?></td>
                    <td class="status-<?= $item['status'] ?>">
                        <?php
                        $status_names = [
                            'pledged' => $messages['pledged'],
                            'sold' => $messages['sold'],
                            'redeemed' => $messages['redeemed']
                        ];
                        echo $status_names[$item['status']] ?? $item['status'];
                        ?>
                    </td>
                    <td class="actions">
                        <a href="/admin/items.php?edit=<?= $item['id'] ?>" class="btn btn-edit"><?= htmlspecialchars($messages['edit']) ?></a>
                        <form method="POST" style="display: inline;" onsubmit="return confirm('<?= $messages['delete_confirm'] ?>')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $item['id'] ?>">
                            <button type="submit" class="btn btn-delete"><?= htmlspecialchars($messages['delete']) ?></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p><a href="/"><?= htmlspecialchars($messages['back_to_home']) ?></a></p>
</body>
</html>