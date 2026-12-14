<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Получаем все цитаты (motto) из статей
$query = "SELECT a.id, a.title, a.motto, a.created_at
          FROM articles a
          WHERE a.motto IS NOT NULL
          AND a.motto != ''
          ORDER BY a.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute();
$quotes = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Цитатник - <?= SITE_NAME ?></title>
    <link rel="canonical" href="<?= canonical_url('quotes.php') ?>" />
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

    <div class="container mt-5">
        <div class="row">
            <div class="col-md-8">
                <?php if (empty($quotes)): ?>
                    <div class="alert alert-info">
                        Пока нет цитат. Они появятся после создания статей.
                    </div>
                <?php else: ?>
                    <?php foreach ($quotes as $quote): ?>
                        <div class="quote-container">
                            <div class="quote-text"><?= htmlspecialchars($quote['motto']) ?></div>
                            <div class="quote-source">
                                <a href="<?= url('article.php?id=' . $quote['id']) ?>"><?= htmlspecialchars($quote['title']) ?></a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="col-md-4">
                <?php include __DIR__ . '/partials/sidebar.php'; ?>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/partials/footer.php'; ?>
</body>
</html>
