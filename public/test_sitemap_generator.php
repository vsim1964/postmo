<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Тест генерации sitemap<br>";

try {
    // Проверяем права на запись
    $target_file = __DIR__ . '/sitemap.xml';
    echo "Права на запись sitemap.xml: " . (is_writable(dirname($target_file)) ? "ЕСТЬ" : "НЕТ") . "<br>";

    // Пробуем создать тестовый файл
    if (file_put_contents($target_file, '<?xml version="1.0" encoding="UTF-8"?><test>test</test>') !== false) {
        echo "Тестовый файл создан успешно<br>";
        unlink($target_file);
    } else {
        echo "Ошибка создания тестового файла<br>";
    }

    // Проверяем буферизацию вывода
    ob_start();
    echo "Тест буферизации";
    $content = ob_get_clean();
    echo "Буферизация работает: " . ($content === "Тест буферизации" ? "ДА" : "НЕТ") . "<br>";

    // Проверяем заголовки
    header('Content-Type: text/plain');
    echo "Заголовки установлены<br>";

} catch (Exception $e) {
    echo "Ошибка: " . $e->getMessage() . "<br>";
}

echo "Тест завершен<br>";
?>
