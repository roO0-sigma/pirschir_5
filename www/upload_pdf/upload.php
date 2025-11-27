<?php
// www/upload.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$message = '';
$error = '';

if ($_POST) {
    if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['pdf_file']['tmp_name'];
        $fileName = $_FILES['pdf_file']['name'];
        $fileSize = $_FILES['pdf_file']['size'];
        $fileType = $_FILES['pdf_file']['type'];

        // Проверка: только PDF
        $allowedTypes = ['application/pdf'];
        if (in_array($fileType, $allowedTypes)) {
            // Проверка размера (до 10 МБ)
            $maxFileSize = 10 * 1024 * 1024 * 1024;
            if ($fileSize <= $maxFileSize) {
                // Генерация уникального имени
                $newFileName = uniqid() . '_' . basename($fileName);
                $uploadDir = '/var/www/pawnshop/uploads/';
                
                // Убедитесь, что папка uploads существует
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $destPath = $uploadDir . $newFileName;

                if (move_uploaded_file($fileTmpPath, $destPath)) {
                    $message = '✅ Файл успешно загружен: ' . htmlspecialchars($newFileName);
                } else {
                    $error = '❌ Не удалось переместить файл на сервер.';
                }
            } else {
                $error = '❌ Файл слишком большой. Максимум — 10 МБ.';
            }
        } else {
            $error = '❌ Разрешена загрузка только PDF-файлов.';
        }
    } else {
        $error = '❌ Ошибка при загрузке файла.';
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Загрузка PDF</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 30px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #2c3e50; text-align: center; }
        .message { background: #d4edda; color: #155724; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin: 10px 0; }
        input[type="file"] { margin: 10px 0; }
        button { background: #3498db; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #2980b9; }
        a { color: #3498db; text-decoration: none; display: inline-block; margin-top: 15px; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Загрузить PDF-файл</h1>

        <?php if ($message): ?>
            <div class="message"><?= $message ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <input type="file" name="pdf_file" accept=".pdf" required>
            <br>
            <button type="submit">Загрузить</button>
        </form>

        <a href="/">← На главную</a>
    </div>
</body>
</html>