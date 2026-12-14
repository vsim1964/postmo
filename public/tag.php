<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

try {
    $id = Security::validateId($_GET['id']);
    Security::checkRecordExists($pdo, 'tags', $id);

    // Получаем тег
    $stmt = $pdo->prepare("SELECT * FROM tags WHERE id = ?");
    $stmt->execute([$id]);
    $tag = $stmt->fetch();

    if (!$tag) {
        throw new Exception("Тег не найден", 404);
    }

    // Получаем статьи с этим тегом
    $stmt = $pdo->prepare("
        SELECT a.*
        FROM articles a
        JOIN article_tag at ON a.id = at.article_id
        WHERE at.tag_id = ?
        ORDER BY a.title
    ");
    $stmt->execute([$id]);
    $articles = $stmt->fetchAll();
} catch (Exception $e) {
    Security::handleError($e);
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>"<?= htmlspecialchars($tag['name']) ?>" - <?= SITE_NAME ?></title>
    <link rel="canonical" href="<?= canonical_url('tag.php', ['id' => $id]) ?>" />
    <!-- Bootstrap CSS -->
    <!-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="<?php echo url('css/bootstrap-icons.css'); ?>">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo url('css/style.css?v=' . time()); ?>">
    <link rel="stylesheet" href="<?php echo url('css/inline-styles.css?v=' . time()); ?>">
</head>
<body>
    <?php include __DIR__ . '/partials/header.php'; ?>

    <main class="main-content">
        <div class="container">
            <div class="row">
                <div class="col-md-8">
                    <?php if (empty($articles)): ?>
                        <div class="alert alert-info">
                            Нет статей с этим тегом.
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
                </div>
                <div class="col-md-4">
                    <?php include __DIR__ . '/partials/sidebar.php'; ?>
                </div>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/partials/footer.php'; ?>

    <!-- Bootstrap JS -->
    <script src="<?= url('js/bootstrap.bundle.min.js') ?>"></script>
</body>
</html>
