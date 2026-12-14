<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

try {
    $search = isset($_GET['q']) ? trim($_GET['q']) : '';
    $searchQuery = Security::prepareSearchQuery($search);

    // Поиск статей
    $stmt = $pdo->prepare("
        SELECT DISTINCT a.*,
            GROUP_CONCAT(DISTINCT c.name SEPARATOR ', ') as coauthors,
            GROUP_CONCAT(DISTINCT t.name SEPARATOR ', ') as tags
        FROM articles a
        LEFT JOIN article_coauthor ac ON a.id = ac.article_id
        LEFT JOIN coauthors c ON ac.coauthor_id = c.id
        LEFT JOIN article_tag at ON a.id = at.article_id
        LEFT JOIN tags t ON at.tag_id = t.id
        WHERE a.title LIKE ? OR a.content LIKE ?
        GROUP BY a.id
        ORDER BY a.title
    ");
    $stmt->execute([$searchQuery, $searchQuery]);
    $articles = $stmt->fetchAll();
} catch (Exception $e) {
    Security::handleError($e);
}

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Поиск - <?= SITE_NAME ?></title>
    <link rel="canonical" href="<?= canonical_url('search.php', ['q' => $search]) ?>" />
    <meta name="description" content="Поиск по статьям энциклопедии постмодерна">
    <meta name="keywords" content="поиск, постмодерн, постмодернизм, философия, энциклопедия, статьи, авторы">
</head>
<body>
    <?php if (empty($articles)): ?>
        <div class="alert alert-info">
            По вашему запросу ничего не найдено.
        </div>
    <?php else: ?>
        <div class="articles-list">
            <?php foreach ($articles as $article): ?>
                <div class="article-item">
                    <a href="<?= url('article.php?id=' . $article['id']) ?>" class="article-title text-decoration-none">
                        <?= htmlspecialchars($article['title']) ?>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</body>
</html>
