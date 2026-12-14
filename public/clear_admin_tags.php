<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

try {
    // Удаляем связи со служебными тегами
    $stmt = $pdo->prepare("DELETE FROM article_tag WHERE tag_id IN (SELECT id FROM tags WHERE name LIKE '_admin_%')");
    $stmt->execute();
    $deleted_links = $stmt->rowCount();

    // Удаляем сами служебные теги
    $stmt = $pdo->prepare("DELETE FROM tags WHERE name LIKE '_admin_%'");
    $stmt->execute();
    $deleted_tags = $stmt->rowCount();

    echo "Удалено связей: $deleted_links\n";
    echo "Удалено тегов: $deleted_tags\n";

} catch (PDOException $e) {
    echo "Ошибка: " . $e->getMessage();
}
