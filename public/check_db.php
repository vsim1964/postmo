<?php
require_once '../config/config.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Проверка базы данных</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>";

// Проверяем статьи
echo "<h2>Статьи</h2>";
$stmt = $pdo->query("SELECT * FROM articles");
$articles = $stmt->fetchAll();

if (empty($articles)) {
    echo "<p>Статьи не найдены</p>";
} else {
    echo "<table>
        <tr>
            <th>ID</th>
            <th>Название</th>
            <th>Девиз</th>
            <th>Дата создания</th>
        </tr>";
    foreach ($articles as $article) {
        echo "<tr>
            <td>{$article['id']}</td>
            <td>{$article['title']}</td>
            <td>{$article['motto']}</td>
            <td>{$article['created_at']}</td>
        </tr>";
    }
    echo "</table>";
}

// Проверяем соавторов
echo "<h2>Соавторы</h2>";
$stmt = $pdo->query("SELECT * FROM coauthors");
$coauthors = $stmt->fetchAll();

if (empty($coauthors)) {
    echo "<p>Соавторы не найдены</p>";
} else {
    echo "<table>
        <tr>
            <th>ID</th>
            <th>Имя</th>
            <th>Описание</th>
            <th>Дата создания</th>
        </tr>";
    foreach ($coauthors as $coauthor) {
        echo "<tr>
            <td>{$coauthor['id']}</td>
            <td>{$coauthor['name']}</td>
            <td>{$coauthor['description']}</td>
            <td>{$coauthor['created_at']}</td>
        </tr>";
    }
    echo "</table>";
}

// Проверяем теги
echo "<h2>Теги</h2>";
$stmt = $pdo->query("SELECT * FROM tags");
$tags = $stmt->fetchAll();

if (empty($tags)) {
    echo "<p>Теги не найдены</p>";
} else {
    echo "<table>
        <tr>
            <th>ID</th>
            <th>Название</th>
            <th>Дата создания</th>
        </tr>";
    foreach ($tags as $tag) {
        echo "<tr>
            <td>{$tag['id']}</td>
            <td>{$tag['name']}</td>
            <td>{$tag['created_at']}</td>
        </tr>";
    }
    echo "</table>";
}

echo "</body></html>";
?>
