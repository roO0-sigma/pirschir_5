<?php
require_once '../session_config.php';
require_once '../utils.php';

// Подключение Faker если установлен
if (file_exists('../vendor/autoload.php')) {
    require_once '../vendor/autoload.php';
}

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
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}

// Языковые настройки
$preferred_lang = $_COOKIE['preferred_language'] ?? 'ru';
$lang = $preferred_lang;
$translations = [
    'ru' => [
        'statistics_title' => 'Статистика',
        'back_to_home' => '← На главную',
        'generate_fixtures' => 'Сгенерировать фикстуры',
        'create_charts' => 'Создать диаграммы',
        'fixtures_count' => 'Количество фикстур',
        'chart_type' => 'Тип диаграммы',
        'bar_chart' => 'Столбчатая диаграмма',
        'pie_chart' => 'Круговая диаграмма',
        'line_chart' => 'Линейная диаграмма',
        'status_distribution' => 'Распределение по статусам',
        'value_distribution' => 'Распределение стоимости',
        'monthly_trend' => 'Ежемесячная динамика',
        'no_fixtures' => 'Фикстуры не сгенерированы',
        'chart_generated' => 'Диаграммы сгенерированы',
        'watermarked_chart' => 'Диаграмма с водяным знаком',
    ],
    'en' => [
        'statistics_title' => 'Statistics',
        'back_to_home' => '← Back to Home',
        'generate_fixtures' => 'Generate Fixtures',
        'create_charts' => 'Create Charts',
        'fixtures_count' => 'Fixtures Count',
        'chart_type' => 'Chart Type',
        'bar_chart' => 'Bar Chart',
        'pie_chart' => 'Pie Chart',
        'line_chart' => 'Line Chart',
        'status_distribution' => 'Status Distribution',
        'value_distribution' => 'Value Distribution',
        'monthly_trend' => 'Monthly Trend',
        'no_fixtures' => 'No fixtures generated',
        'chart_generated' => 'Charts Generated',
        'watermarked_chart' => 'Watermarked Chart',
    ],
];
$messages = $translations[$lang] ?? $translations['ru'];

// Обработка генерации фикстур
if (isset($_POST['generate_fixtures'])) {
    $count = intval($_POST['fixture_count'] ?? 50);
    if ($count < 1) $count = 50;
    if ($count > 1000) $count = 1000; // ограничение
    
    if (class_exists('Faker\Factory')) {
        $faker = \Faker\Factory::create('ru_RU');
        
        // Очистка таблицы перед заполнением
        $pdo->exec("DELETE FROM items WHERE name LIKE 'Fixture%'");
        
        for ($i = 0; $i < $count; $i++) {
            $name = $faker->word . ' ' . $faker->word;
            $value = $faker->randomElement([1000, 5000, 10000, 15000, 20000, 25000, 30000, 50000]);
            $status = $faker->randomElement(['pledged', 'sold', 'redeemed']);
            $description = $faker->sentence();
            $category = $faker->randomElement(['Electronics', 'Jewelry', 'Clothing', 'Collectibles', 'Books', 'Sports', 'Home', 'Art']);
            $created_at = $faker->dateTimeBetween('-1 year', 'now')->format('Y-m-d H:i:s');
            
            $stmt = $pdo->prepare("INSERT INTO items (name, value, status, description, created_at) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $value, $status, $description, $created_at]);
        }
        
        $fixture_message = "Сгенерировано $count фикстур";
    } else {
        $fixture_message = "Faker не установлен. Запустите: composer require fakerphp/faker";
    }
}

// Функция для создания диаграмм
function createBarChart($data, $labels, $title, $filename) {
    // Проверяем наличие GD
    if (!extension_loaded('gd')) {
        return false;
    }
    
    $width = 800;
    $height = 600;
    $image = imagecreate($width, $height);
    
    // Цвета
    $bg_color = imagecolorallocate($image, 255, 255, 255);
    $text_color = imagecolorallocate($image, 0, 0, 0);
    $bar_colors = [
        imagecolorallocate($image, 135, 206, 235), // Sky Blue
        imagecolorallocate($image, 255, 99, 71),   // Tomato
        imagecolorallocate($image, 50, 205, 50),   // LimeGreen
        imagecolorallocate($image, 255, 215, 0),   // Gold
        imagecolorallocate($image, 138, 43, 226),  // BlueViolet
    ];
    
    // Рисуем заголовок
    $font_size = 5;
    $title_width = imagefontwidth($font_size) * strlen($title);
    $title_x = ($width - $title_width) / 2;
    imagestring($image, $font_size, $title_x, 10, $title, $text_color);
    
    // Параметры графика
    $margin_top = 60;
    $margin_bottom = 100;
    $margin_left = 80;
    $margin_right = 50;
    $plot_width = $width - $margin_left - $margin_right;
    $plot_height = $height - $margin_top - $margin_bottom;
    
    // Найти максимальное значение для масштабирования
    $max_value = max($data);
    if ($max_value == 0) $max_value = 1;
    
    // Ось X и Y
    imageline($image, $margin_left, $height - $margin_bottom, $width - $margin_right, $height - $margin_bottom, $text_color);
    imageline($image, $margin_left, $height - $margin_bottom, $margin_left, $margin_top, $text_color);
    
    // Ширина столбца и отступы
    $bar_width = $plot_width / count($data) * 0.8;
    $bar_spacing = ($plot_width - ($bar_width * count($data))) / (count($data) + 1);
    
    // Рисуем столбцы
    for ($i = 0; $i < count($data); $i++) {
        $x1 = $margin_left + $bar_spacing + ($bar_width + $bar_spacing) * $i;
        $y1 = $height - $margin_bottom;
        $x2 = $x1 + $bar_width;
        $y2 = $height - $margin_bottom - ($data[$i] / $max_value) * $plot_height;
        
        $color_index = $i % count($bar_colors);
        imagefilledrectangle($image, $x1, $y2, $x2, $y1, $bar_colors[$color_index]);
        imagerectangle($image, $x1, $y2, $x2, $y1, $text_color);
        
        // Подписи оси X
        $label_width = imagefontwidth(3) * strlen($labels[$i]);
        $label_x = $x1 + ($bar_width - $label_width) / 2;
        $label_y = $height - $margin_bottom + 10;
        imagestring($image, 3, $label_x, $label_y, $labels[$i], $text_color);
        
        // Значения над столбцами
        $value_str = strval($data[$i]);
        $value_width = imagefontwidth(3) * strlen($value_str);
        $value_x = $x1 + ($bar_width - $value_width) / 2;
        $value_y = $y2 - 15;
        imagestring($image, 3, $value_x, $value_y, $value_str, $text_color);
    }
    
    // Сохраняем изображение
    imagepng($image, $filename);
    imagedestroy($image);
    return true;
}

function createPieChart($data, $labels, $title, $filename) {
    if (!extension_loaded('gd')) {
        return false;
    }
    
    $width = 800;
    $height = 600;
    $image = imagecreate($width, $height);
    
    // Цвета
    $bg_color = imagecolorallocate($image, 255, 255, 255);
    $text_color = imagecolorallocate($image, 0, 0, 0);
    $colors = [
        imagecolorallocate($image, 135, 206, 235),
        imagecolorallocate($image, 255, 99, 71),
        imagecolorallocate($image, 50, 205, 50),
        imagecolorallocate($image, 255, 215, 0),
        imagecolorallocate($image, 138, 43, 226),
        imagecolorallocate($image, 255, 165, 0),
        imagecolorallocate($image, 128, 0, 128),
        imagecolorallocate($image, 0, 191, 255),
    ];
    
    // Заголовок
    $font_size = 5;
    $title_width = imagefontwidth($font_size) * strlen($title);
    $title_x = ($width - $title_width) / 2;
    imagestring($image, $font_size, $title_x, 10, $title, $text_color);
    
    // Параметры круговой диаграммы
    $center_x = $width / 2;
    $center_y = $height / 2;
    $radius = min($width, $height) * 0.3;
    
    // Вычисляем общую сумму
    $total = array_sum($data);
    if ($total == 0) $total = 1;
    
    // Рисуем секторы
    $start_angle = 0;
    for ($i = 0; $i < count($data); $i++) {
        $end_angle = $start_angle + ($data[$i] / $total) * 360;
        
        $color_index = $i % count($colors);
        $slice_color = $colors[$color_index];
        
        // Рисуем сектор
        imagefilledarc($image, $center_x, $center_y, $radius * 2, $radius * 2, $start_angle, $end_angle, $slice_color, IMG_ARC_PIE);
        imagearc($image, $center_x, $center_y, $radius * 2, $radius * 2, $start_angle, $end_angle, $text_color);
        
        // Линия для легенды
        $legend_x = $width * 0.7;
        $legend_y = 80 + $i * 25;
        
        // Квадрат цвета
        imagefilledrectangle($image, $legend_x, $legend_y, $legend_x + 15, $legend_y + 15, $slice_color);
        imagerectangle($image, $legend_x, $legend_y, $legend_x + 15, $legend_y + 15, $text_color);
        
        // Текст легенды
        $label_text = $labels[$i] . ': ' . $data[$i];
        imagestring($image, 3, $legend_x + 20, $legend_y + 3, $label_text, $text_color);
        
        $start_angle = $end_angle;
    }
    
    imagepng($image, $filename);
    imagedestroy($image);
    return true;
}

function addWatermark($source_image, $watermark_text, $output_file) {
    if (!extension_loaded('gd')) {
        return false;
    }
    
    // Загружаем исходное изображение
    $image = imagecreatefrompng($source_image);
    
    // Создаем полупрозрачный цвет для водяного знака
    $alpha_color = imagecolorallocatealpha($image, 128, 128, 128, 70); // 50% прозрачности
    
    // Получаем размеры изображения
    $width = imagesx($image);
    $height = imagesy($image);
    
    // Позиция водяного знака (по центру)
    $text_width = imagefontwidth(5) * strlen($watermark_text);
    $text_height = imagefontheight(5);
    $x = ($width - $text_width) / 2;
    $y = $height / 2;
    
    // Добавляем водяной знак
    imagestring($image, 5, $x, $y, $watermark_text, $alpha_color);
    
    // Сохраняем результат
    imagepng($image, $output_file);
    imagedestroy($image);
    
    return true;
}

// Обработка создания диаграмм
$charts_generated = false;
if (isset($_POST['create_charts'])) {
    $charts_generated = true;
    
    // Получаем данные для диаграмм
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM items GROUP BY status");
    $status_data = [];
    $status_labels = [];
    while ($row = $stmt->fetch()) {
        $status_data[] = $row['count'];
        $status_labels[] = $row['status'];
    }
    
    // Распределение стоимости (диапазоны)
    $stmt = $pdo->query("
        SELECT 
            CASE 
                WHEN value < 10000 THEN 'до 10,000'
                WHEN value < 30000 THEN '10,000 - 30,000'
                ELSE '30,000+'
            END as range,
            COUNT(*) as count
        FROM items 
        GROUP BY 
            CASE 
                WHEN value < 10000 THEN 'до 10,000'
                WHEN value < 30000 THEN '10,000 - 30,000'
                ELSE '30,000+'
            END
    ");
    $value_data = [];
    $value_labels = [];
    while ($row = $stmt->fetch()) {
        $value_data[] = $row['count'];
        $value_labels[] = $row['range'];
    }
    
    // Ежемесячная динамика
    $stmt = $pdo->query("
        SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            COUNT(*) as count
        FROM items 
        WHERE created_at IS NOT NULL
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month
        LIMIT 12
    ");
    $trend_data = [];
    $trend_labels = [];
    while ($row = $stmt->fetch()) {
        $trend_data[] = $row['count'];
        $trend_labels[] = $row['month'];
    }
    
    // Создаем директорию для диаграмм
    $chart_dir = __DIR__ . '/charts';
    if (!is_dir($chart_dir)) {
        mkdir($chart_dir, 0755, true);
    }
    
    // Создаем диаграммы
    if (!empty($status_data)) {
        createBarChart($status_data, $status_labels, 'Распределение по статусам', "$chart_dir/status_bar.png");
        createPieChart($status_data, $status_labels, 'Распределение по статусам', "$chart_dir/status_pie.png");
    }
    
    if (!empty($value_data)) {
        createBarChart($value_data, $value_labels, 'Распределение стоимости', "$chart_dir/value_bar.png");
    }
    
    if (!empty($trend_data)) {
        createBarChart($trend_data, $trend_labels, 'Ежемесячная динамика', "$chart_dir/trend_bar.png");
    }
    
    // Создаем диаграмму с водяным знаком
    if (!empty($status_data)) {
        $temp_chart = "$chart_dir/temp_status.png";
        createBarChart($status_data, $status_labels, 'Распределение по статусам', $temp_chart);
        addWatermark($temp_chart, 'Водяной знак', "$chart_dir/watermarked_status.png");
        unlink($temp_chart); // Удаляем временный файл
    }
}
?>

<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($messages['statistics_title']) ?> — Ломбард</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            padding: 20px; 
            background: #f9f9f9; 
            color: #000000; 
        }
        h1 { color: #b8860b; }
        .controls { 
            background: #d7d7d7ff; 
            padding: 15px; 
            border-radius: 5px; 
            margin-bottom: 20px;
        }
        .controls form { display: inline-block; margin-right: 20px; }
        .controls input[type="number"], .controls select, .controls button {
            margin: 5px;
            padding: 5px;
        }
        a { color: #8e44ad; text-decoration: none; }
        a:hover { text-decoration: underline; }
        .chart-container {
            margin: 20px 0;
            padding: 15px;
            border: 1px solid #ccc;
            border-radius: 5px;
            background: white;
        }
        .chart-image {
            max-width: 100%;
            height: auto;
            display: block;
            margin: 10px 0;
        }
        .message { 
            background: #d4edda; 
            color: #155724; 
            padding: 10px; 
            border-radius: 4px; 
            margin: 10px 0; 
        }
    </style>
</head>
<body>
    <h1><?= htmlspecialchars($messages['statistics_title']) ?></h1>
    <p><a href="/"><?= htmlspecialchars($messages['back_to_home']) ?></a></p>
    
    <?php if (isset($fixture_message)): ?>
        <div class="message"><?= htmlspecialchars($fixture_message) ?></div>
    <?php endif; ?>
    
    <?php if ($charts_generated): ?>
        <div class="message"><?= htmlspecialchars($messages['chart_generated']) ?></div>
    <?php endif; ?>
    
    <div class="controls">
        <form method="POST">
            <label for="fixture_count"><?= htmlspecialchars($messages['fixtures_count']) ?>:</label>
            <input type="number" id="fixture_count" name="fixture_count" value="50" min="1" max="1000">
            <button type="submit" name="generate_fixtures"><?= htmlspecialchars($messages['generate_fixtures']) ?></button>
        </form>
        
        <form method="POST">
            <button type="submit" name="create_charts"><?= htmlspecialchars($messages['create_charts']) ?></button>
        </form>
    </div>
    
    <h2>Диаграммы</h2>
    
    <?php
    $chart_dir = __DIR__ . '/charts';
    $has_charts = is_dir($chart_dir) && count(glob("$chart_dir/*.png")) > 0;
    ?>
    
    <?php if (!$has_charts): ?>
        <p><?= htmlspecialchars($messages['no_fixtures']) ?></p>
    <?php else: ?>
        <div class="chart-container">
            <h3><?= htmlspecialchars($messages['status_distribution']) ?></h3>
            <?php if (file_exists("$chart_dir/status_bar.png")): ?>
                <img src="charts/status_bar.png?<?= time() ?>" alt="Столбчатая диаграмма распределения по статусам" class="chart-image">
            <?php endif; ?>
            <?php if (file_exists("$chart_dir/status_pie.png")): ?>
                <img src="charts/status_pie.png?<?= time() ?>" alt="Круговая диаграмма распределения по статусам" class="chart-image">
            <?php endif; ?>
        </div>
        
        <div class="chart-container">
            <h3><?= htmlspecialchars($messages['value_distribution']) ?></h3>
            <?php if (file_exists("$chart_dir/value_bar.png")): ?>
                <img src="charts/value_bar.png?<?= time() ?>" alt="Столбчатая диаграмма распределения стоимости" class="chart-image">
            <?php endif; ?>
        </div>
        
        <div class="chart-container">
            <h3><?= htmlspecialchars($messages['monthly_trend']) ?></h3>
            <?php if (file_exists("$chart_dir/trend_bar.png")): ?>
                <img src="charts/trend_bar.png?<?= time() ?>" alt="Ежемесячная динамика" class="chart-image">
            <?php endif; ?>
        </div>
        
        <div class="chart-container">
            <h3><?= htmlspecialchars($messages['watermarked_chart']) ?></h3>
            <?php if (file_exists("$chart_dir/watermarked_status.png")): ?>
                <img src="charts/watermarked_status.png?<?= time() ?>" alt="Диаграмма с водяным знаком" class="chart-image">
            <?php endif; ?>
        </div>
    <?php endif; ?>
</body>
</html>