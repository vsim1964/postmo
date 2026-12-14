<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Проверяем подключение к базе данных
try {
    require_once __DIR__ . '/config/database.php';
    echo "База данных подключена успешно<br>";

    // Проверяем запрос к статьям
    $stmt = $pdo->query("SELECT COUNT(*) FROM articles");
    $count = $stmt->fetchColumn();
    echo "Количество статей в базе: " . $count . "<br>";
} catch (Exception $e) {
    echo "Ошибка базы данных: " . $e->getMessage() . "<br>";
}

// Проверяем права на запись
echo "Права на запись в директорию: " . (is_writable(__DIR__) ? "ЕСТЬ" : "НЕТ") . "<br>";

// Проверяем создание файла
$test_file = __DIR__ . '/test_write.txt';
if (file_put_contents($test_file, 'test') !== false) {
    echo "Файл создан успешно<br>";
    unlink($test_file);
} else {
    echo "Ошибка создания файла<br>";
}

// Проверяем URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$base_url = $protocol . $_SERVER['HTTP_HOST'];
echo "Base URL: " . $base_url . "<br>";
?>
