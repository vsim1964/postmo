<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

try {
    $pdo->exec("ALTER TABLE articles MODIFY COLUMN content MEDIUMTEXT");
    echo "Миграция успешно выполнена! Тип поля content изменен на MEDIUMTEXT.";
} catch (PDOException $e) {
    echo "Ошибка при выполнении миграции: " . $e->getMessage();
}
?>
