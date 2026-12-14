<?php
require_once __DIR__ . '/config.php';

try {
    // Добавляем тестовых соавторов
    $coauthors = [
        ['name' => 'Иван Петров', 'description' => 'Профессор философии'],
        ['name' => 'Мария Сидорова', 'description' => 'Доктор филологических наук'],
        ['name' => 'Алексей Иванов', 'description' => 'Кандидат исторических наук']
    ];

    foreach ($coauthors as $coauthor) {
        $stmt = $pdo->prepare("INSERT INTO coauthors (name, description) VALUES (?, ?)");
        $stmt->execute([$coauthor['name'], $coauthor['description']]);
    }

    // Добавляем тестовые теги
    $tags = ['Философия', 'Литература', 'История', 'Культура', 'Наука'];

    foreach ($tags as $tag) {
        $stmt = $pdo->prepare("INSERT INTO tags (name) VALUES (?)");
        $stmt->execute([$tag]);
    }

    // Добавляем тестовую статью
    $stmt = $pdo->prepare("
        INSERT INTO articles (title, motto, content)
        VALUES (?, ?, ?)
    ");
    $stmt->execute([
        'Тестовая статья',
        'Уникальный девиз для тестовой статьи',
        '<h2>Введение</h2><p>Это тестовая статья для проверки функциональности сайта.</p>'
    ]);
    $article_id = $pdo->lastInsertId();

    // Связываем статью с соавторами
    $stmt = $pdo->prepare("
        INSERT INTO article_coauthor (article_id, coauthor_id, mention_context)
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$article_id, 1, 'Основной автор статьи']);
    $stmt->execute([$article_id, 2, 'Консультант по литературной части']);

    // Связываем статью с тегами
    $stmt = $pdo->prepare("INSERT INTO article_tag (article_id, tag_id) VALUES (?, ?)");
    $stmt->execute([$article_id, 1]);
    $stmt->execute([$article_id, 2]);

    echo "Тестовые данные успешно добавлены\n";
} catch (PDOException $e) {
    die("Ошибка при добавлении тестовых данных: " . $e->getMessage() . "\n");
}
?>
