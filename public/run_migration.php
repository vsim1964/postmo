<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

try {
    $pdo->exec("ALTER TABLE articles ADD COLUMN hide_from_list BOOLEAN DEFAULT FALSE");
    echo "Миграция успешно выполнена! Колонка hide_from_list добавлена в таблицу articles.";
} catch (PDOException $e) {
    echo "Ошибка при выполнении миграции: " . $e->getMessage();
}
?>
