<?php
// Проверка доступности GD и других расширений
echo "Доступные расширения:\n";

if (extension_loaded('gd')) {
    echo "✓ GD: доступна\n";
    $gd_info = gd_info();
    echo "  - PNG: " . ($gd_info['PNG Support'] ? 'да' : 'нет') . "\n";
    echo "  - JPEG: " . ($gd_info['JPEG Support'] ? 'да' : 'нет') . "\n";
    echo "  - FreeType: " . ($gd_info['FreeType Support'] ? 'да' : 'нет') . "\n";
} else {
    echo "✗ GD: недоступна\n";
}

if (extension_loaded('pdo')) {
    echo "✓ PDO: доступна\n";
} else {
    echo "✗ PDO: недоступна\n";
}

if (extension_loaded('pdo_mysql')) {
    echo "✓ PDO MySQL: доступна\n";
} else {
    echo "✗ PDO MySQL: недоступна\n";
}

if (class_exists('Faker\Factory')) {
    echo "✓ Faker: доступна\n";
} else {
    echo "✗ Faker: недоступна (необходимо установить через composer)\n";
}

if (extension_loaded('soap')) {
    echo "✓ SOAP: доступна\n";
} else {
    echo "✗ SOAP: недоступна\n";
}

if (extension_loaded('intl')) {
    echo "✓ INTL: доступна\n";
} else {
    echo "✗ INTL: недоступна\n";
}

if (extension_loaded('redis')) {
    echo "✓ Redis: доступна\n";
} else {
    echo "✗ Redis: недоступна\n";
}