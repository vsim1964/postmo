<?php
require_once '../config/config.php';
require_once '../config/database.php';

// Устанавливаем заголовок для корректного отображения русского текста
header('Content-Type: text/html; charset=utf-8');

// Проверяем статьи с их соавторами и тегами
echo "<h2>Статьи с соавторами и тегами:</h2>";
$stmt = $pdo->query("
    SELECT
        a.id,
        a.title,
        a.motto,
        GROUP_CONCAT(DISTINCT c.name SEPARATOR ', ') as coauthors,
        GROUP_CONCAT(DISTINCT t.name SEPARATOR ', ') as tags
    FROM articles a
    LEFT JOIN article_coauthor ac ON a.id = ac.article_id
    LEFT JOIN coauthors c ON ac.coauthor_id = c.id
    LEFT JOIN article_tag at ON a.id = at.article_id
    LEFT JOIN tags t ON at.tag_id = t.id
    GROUP BY a.id
");

while ($row = $stmt->fetch()) {
    echo "<div style='border: 1px solid #ccc; padding: 10px; margin: 10px;'>";
    echo "<h3>" . $row['title'] . "</h3>";
    echo "<p><strong>Девиз:</strong> " . $row['motto'] . "</p>";
    echo "<p><strong>Соавторы:</strong> " . ($row['coauthors'] ? $row['coauthors'] : 'Нет соавторов') . "</p>";
    echo "<p><strong>Теги:</strong> " . ($row['tags'] ? $row['tags'] : 'Нет тегов') . "</p>";
    echo "</div>";
}

// Проверяем соавторов с их статьями
echo "<h2>Соавторы и их статьи:</h2>";
$stmt = $pdo->query("
    SELECT
        c.id,
        c.name,
        c.description,
        GROUP_CONCAT(DISTINCT a.title SEPARATOR ', ') as articles
    FROM coauthors c
    LEFT JOIN article_coauthor ac ON c.id = ac.coauthor_id
    LEFT JOIN articles a ON ac.article_id = a.id
    GROUP BY c.id
");

while ($row = $stmt->fetch()) {
    echo "<div style='border: 1px solid #ccc; padding: 10px; margin: 10px;'>";
    echo "<h3>" . $row['name'] . "</h3>";
    echo "<p><strong>Описание:</strong> " . $row['description'] . "</p>";
    echo "<p><strong>Статьи:</strong> " . ($row['articles'] ? $row['articles'] : 'Нет статей') . "</p>";
    echo "</div>";
}

// Проверяем теги с их статьями
echo "<h2>Теги и их статьи:</h2>";
$stmt = $pdo->query("
    SELECT
        t.id,
        t.name,
        GROUP_CONCAT(DISTINCT a.title SEPARATOR ', ') as articles
    FROM tags t
    LEFT JOIN article_tag at ON t.id = at.tag_id
    LEFT JOIN articles a ON at.article_id = a.id
    GROUP BY t.id
");

while ($row = $stmt->fetch()) {
    echo "<div style='border: 1px solid #ccc; padding: 10px; margin: 10px;'>";
    echo "<h3>" . $row['name'] . "</h3>";
    echo "<p><strong>Статьи:</strong> " . ($row['articles'] ? $row['articles'] : 'Нет статей') . "</p>";
    echo "</div>";
}
?>
