<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Получаем букву из URL
$letter = isset($_GET['letter']) ? $_GET['letter'] : null;

if (!$letter) {
    header("Location: " . url("index.php"));
    exit;
}

// Подготавливаем запрос для получения статей
$query = "SELECT a.*,
          GROUP_CONCAT(DISTINCT c.name SEPARATOR ', ') as coauthors,
          GROUP_CONCAT(DISTINCT t.name SEPARATOR ', ') as tags
          FROM articles a
          LEFT JOIN article_coauthor ac ON a.id = ac.article_id
          LEFT JOIN coauthors c ON ac.coauthor_id = c.id
          LEFT JOIN article_tag at ON a.id = at.article_id
          LEFT JOIN tags t ON at.tag_id = t.id
          WHERE a.title LIKE :letter AND a.hide_from_list = 0
          GROUP BY a.id ORDER BY a.title";

$stmt = $pdo->prepare($query);
$stmt->execute([':letter' => $letter . '%']);
$articles = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Статьи на букву "<?= htmlspecialchars($letter) ?>" - <?= SITE_NAME ?></title>
    <link rel="canonical" href="<?= canonical_url('letter.php', ['letter' => $letter]) ?>" />
    <!-- Bootstrap CSS -->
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
                            Нет статей на эту букву.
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
