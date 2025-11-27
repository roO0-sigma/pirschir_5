<?php
require_once '../session_config.php'; // настройки сессии


if (!isset($_SESSION['user_id'])) {
    header('Location: /admin/login.php');
    exit;
}

$uploadsDir = __DIR__ . '/../uploads/';
$files = array_filter(scandir($uploadsDir), function($file) {
    return pathinfo($file, PATHINFO_EXTENSION) === 'pdf';
});

if ($_GET && isset($_GET['file'])) {
    $requestedFile = basename($_GET['file']);
    $filePath = $uploadsDir . $requestedFile;

    if (file_exists($filePath) && is_file($filePath) && pathinfo($filePath, PATHINFO_EXTENSION) === 'pdf') {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
    } else {
        $error = 'Файл не найден или недопустим.';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Скачать PDF — Ломбард</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f9f9f9; }
        h1 { color: #b8860b; }
        .logout { text-align: right; margin-bottom: 20px; }
        .logout a { color: #e74c3c; text-decoration: none; }
        ul { background: white; padding: 15px; border-radius: 8px; list-style-type: none; }
        li { margin: 5px 0; }
        a { color: #8e44ad; text-decoration: none; }
        .error { color: red; margin: 10px 0; }
    </style>
</head>
<body>
    <div class="logout">
        Привет, <?= htmlspecialchars($_SESSION['username']) ?>!
        <a href="/admin/dashboard.php">← Дашборд</a>
        <a href="/admin/logout.php">Выйти</a>
    </div>
    <h1>Скачать PDF-файл</h1>
    <?php if (isset($error)): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if (count($files) > 0): ?>
        <ul>
            <?php foreach ($files as $file): ?>
                <li><a href="download.php?file=<?= urlencode($file) ?>"><?= htmlspecialchars($file) ?></a></li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>Нет доступных PDF-файлов для скачивания.</p>
    <?php endif; ?>
    <p><a href="/">← На главную</a></p>
</body>
</html>