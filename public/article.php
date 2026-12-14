<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/meta_og.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/partials/modal-helper.php';
require_once __DIR__ . '/partials/modal-helper.php';

try {
    $id = Security::validateId($_GET['id']);
    Security::checkRecordExists($pdo, 'articles', $id);

    // Получаем статью с соавторами и тегами
    $query = "SELECT a.*,
              GROUP_CONCAT(DISTINCT c.name) as coauthors,
              GROUP_CONCAT(DISTINCT t.name) as tags
              FROM articles a
              LEFT JOIN article_coauthor ac ON a.id = ac.article_id
              LEFT JOIN coauthors c ON ac.coauthor_id = c.id
              LEFT JOIN article_tag at ON a.id = at.article_id
              LEFT JOIN tags t ON at.tag_id = t.id
              WHERE a.id = ?
              GROUP BY a.id";

    $stmt = $pdo->prepare($query);
    $stmt->execute([$id]);
    $article = $stmt->fetch();

    if (!$article) {
        throw new Exception("Статья не найдена", 404);
    }
} catch (Exception $e) {
    Security::handleError($e);
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($article['title']) ?> - <?= SITE_NAME ?></title>
    <link rel="canonical" href="<?= canonical_url('article.php', ['id' => $id]) ?>" />
    <?php
    // Проверяем наличие тега _admin_noindex
    $has_noindex_tag = false;
    if (!empty($article['tags'])) {
        $tags = explode(',', $article['tags']);
        foreach ($tags as $tag) {
            if (trim($tag) === '_admin_noindex') {
                $has_noindex_tag = true;
                break;
            }
        }
    }
    if ($has_noindex_tag): ?>
    <meta name="robots" content="noindex, nofollow">
    <?php endif; ?>
    <meta name="description" content="<?= htmlspecialchars($article['motto'] ?? 'Энциклопедия постмодерна. Самое доступное изложение постмодернизма на русском языке. Авторские материалы.') ?>">
    <?php
    // Формируем список ключевых слов
    $keywords = ['постмодерн', 'постмодернизм', 'философия', 'энциклопедия'];

    // Добавляем теги статьи
    if (!empty($article['tags'])) {
        $tags = explode(',', $article['tags']);
        $keywords = array_merge($keywords, array_map('trim', $tags));
    }

    // Добавляем имена соавторов
    if (!empty($article['coauthors'])) {
        $coauthors = explode(',', $article['coauthors']);
        $keywords = array_merge($keywords, array_map('trim', $coauthors));
    }

    // Удаляем дубликаты и преобразуем в строку
    $keywords = array_unique($keywords);
    $keywords_str = implode(', ', $keywords);
    ?>
    <meta name="keywords" content="<?= htmlspecialchars($keywords_str) ?>">
    <link rel="icon" href="/favicon.ico" type="image/x-icon" />
    <link rel="alternate" hreflang="ru" href="<?= canonical_url('article.php', ['id' => $id]) ?>" />
    <link rel="sitemap" type="application/xml" title="Sitemap" href="/sitemap.xml">
    <!-- Open Graph метатеги -->
    <?php echo generateMetaOG(
        $article['title'],
        $article['motto'],
        !empty($article['main_image']) ? url('uploads/' . ltrim($article['main_image'], '/uploads/')) : '',
        'article'
    ); ?>
    <meta property="og:url" content="<?= url('article.php?id=' . $id) ?>">
    <meta property="og:type" content="article">
    <meta property="og:site_name" content="<?= SITE_NAME ?>">
    <!-- Twitter Card метатеги -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($article['title']) ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($article['motto'] ?? '') ?>">
    <meta name="twitter:image" content="<?= !empty($article['main_image']) ? url('uploads/' . ltrim($article['main_image'], '/uploads/')) : '' ?>">
    <!-- Bootstrap CSS -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="<?php echo url('css/bootstrap-icons.css'); ?>">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo url('css/style.css?v=' . time()); ?>">
    <link rel="stylesheet" href="<?php echo url('css/inline-styles.css?v=' . time()); ?>">
    <link rel="stylesheet" href="<?php echo url('css/modal-links.css'); ?>">

    <!-- Yandex.Metrika counter -->
<script type="text/javascript" >
   (function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
   m[i].l=1*new Date();
   for (var j = 0; j < document.scripts.length; j++) {if (document.scripts[j].src === r) { return; }}
   k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)})
   (window, document, "script", "https://mc.yandex.ru/metrika/tag.js", "ym");

   ym(101255001, "init", {
        clickmap:true,
        trackLinks:true,
        accurateTrackBounce:true
   });
</script>
<noscript><div><img src="https://mc.yandex.ru/watch/101255001" style="position:absolute; left:-9999px;" alt="" /></div></noscript>
<!-- /Yandex.Metrika counter -->
</head>
<body>
    <?php include __DIR__ . '/partials/header.php'; ?>

    <main class="main-content">
        <div class="container">
            <div class="row">
                <div class="col-md-8">
                    <article class="article">
                        <?php if (isAdmin()): ?>
                            <?php if (!isset($_GET['edit'])): // Режим чтения ?>
                                <div class="article-actions mb-3">
                                    <a href="<?= url('article_edit.php?id=' . $id) ?>" class="btn btn-primary btn-sm">
                                        <i class="bi bi-pencil"></i> Редактировать
                                    </a>
                                    <form action="<?= url('article_delete.php') ?>" method="POST" class="d-inline">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Вы уверены, что хотите удалить эту статью?')">
                                            <i class="bi bi-trash"></i> Удалить
                                        </button>
                                    </form>
                                </div>
                            <?php else: // Режим редактирования ?>
                                <div class="article-actions mb-3">
                                    <button type="submit" class="btn btn-success btn-sm">
                                        <i class="bi bi-check-circle"></i> Сохранить
                                    </button>
                                    <a href="<?= url('article.php?id=' . $id) ?>" class="btn btn-secondary btn-sm">
                                        <i class="bi bi-x-circle"></i> Отмена
                                    </a>
                                    <form action="<?= url('article_delete.php') ?>" method="POST" class="d-inline">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Вы уверены, что хотите удалить эту статью?')">
                                            <i class="bi bi-trash"></i> Удалить
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        <h1 class="article-title"><?= htmlspecialchars($article['title']) ?></h1>

                        <?php if (!empty($article['motto'])): ?>
                            <div class="article-motto"><?= htmlspecialchars($article['motto']) ?></div>
                        <?php endif; ?>

                        <?php if (!empty($article['coauthors'])): ?>
                            <div class="article-coauthors mb-3">
                                <strong>Соавторы:</strong>
                                <?php
                                $coauthors = explode(',', $article['coauthors']);
                                foreach ($coauthors as $coauthor) {
                                    $stmt = $pdo->prepare("SELECT id FROM coauthors WHERE name = ?");
                                    $stmt->execute([trim($coauthor)]);
                                    $coauthor_id = $stmt->fetchColumn();
                                    if ($coauthor_id) {
                                        echo '<a href="' . url('coauthor.php?id=' . $coauthor_id) . '" class="tag-link">' . htmlspecialchars(trim($coauthor)) . '</a>';
                                    } else {
                                        echo htmlspecialchars(trim($coauthor));
                                    }
                                }
                                ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($article['tags'])): ?>
                            <div class="article-tags mb-3">
                                <strong>Теги:</strong>
                                <?php
                                if (!empty($article['tags'])) {
                                    $tags = explode(',', $article['tags']);
                                    $regular_tags = [];
                                    $admin_tags = [];

                                    foreach ($tags as $tag) {
                                        $tag = trim($tag);
                                        $is_admin_tag = strpos($tag, '_admin_') === 0;

                                        if ($is_admin_tag) {
                                            $admin_tags[] = $tag;
                                        } else {
                                            $regular_tags[] = $tag;
                                        }
                                    }

                                    // Выводим обычные теги
                                    foreach ($regular_tags as $tag) {
                                        $stmt = $pdo->prepare("SELECT id FROM tags WHERE name = ?");
                                        $stmt->execute([$tag]);
                                        $tag_id = $stmt->fetchColumn();
                                        if ($tag_id) {
                                            echo '<a href="' . url('tag.php?id=' . $tag_id) . '" class="tag-link">' . htmlspecialchars($tag) . '</a>';
                                        }
                                    }
                                }
                                ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($article['tags']) && isAdmin()): ?>
                            <?php
                            // Выводим служебные теги только для администраторов
                            if (!empty($article['tags'])) {
                                $tags = explode(',', $article['tags']);
                                $admin_tags = [];

                                foreach ($tags as $tag) {
                                    $tag = trim($tag);
                                    if (strpos($tag, '_admin_') === 0) {
                                        $admin_tags[] = $tag;
                                    }
                                }

                                if (!empty($admin_tags)):
                            ?>
                                <div class="article-admin-tags mb-3">
                                    <strong>Служебные теги:</strong>
                                    <?php
                                    foreach ($admin_tags as $tag) {
                                        $display_tag = substr($tag, 7); // Убираем префикс _admin_
                                        $stmt = $pdo->prepare("SELECT id FROM tags WHERE name = ?");
                                        $stmt->execute([$tag]);
                                        $tag_id = $stmt->fetchColumn();
                                        if ($tag_id) {
                                            echo '<a href="' . url('tag.php?id=' . $tag_id) . '" class="tag-link admin-tag" style="color: #6c757d;">' . htmlspecialchars($display_tag) . '</a>';
                                        }
                                    }
                                    ?>
                                </div>
                            <?php
                                endif;
                            }
                            ?>
                        <?php endif; ?>

                        <?php if (!empty($article['main_image'])): ?>
                            <div class="article-image">
                                <img src="<?= url('uploads/' . ltrim($article['main_image'], '/uploads/')) ?>" alt="<?= htmlspecialchars($article['title']) ?>" class="img-fluid">
                            </div>
                        <?php endif; ?>

                        <div class="article-content">
                            <?= processModalLinks($article['content']) ?>
                        </div>
                    </article>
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
    <!-- Modal Article JS -->
    <script src="<?= url('js/modal-article.js') ?>"></script>
        <!-- Modal справки  JS -->
 
    <!--LiveInternet counter--><a href="https://www.liveinternet.ru/click"
target="_blank"><img id="licnt0D6A" width="88" height="15" style="border:0"
title="LiveInternet: показано число посетителей за сегодня"
src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAEALAAAAAABAAEAAAIBTAA7"
alt=""/></a><script>(function(d,s){d.getElementById("licnt0D6A").src=
"https://counter.yadro.ru/hit?t23.6;r"+escape(d.referrer)+
((typeof(s)=="undefined")?"":";s"+s.width+"*"+s.height+"*"+
(s.colorDepth?s.colorDepth:s.pixelDepth))+";u"+escape(d.URL)+
";h"+escape(d.title.substring(0,150))+";"+Math.random()})
(document,screen)</script><!--/LiveInternet-->

    <!-- Модальное окно для статей -->
    <div class="modal fade" id="articleModal" tabindex="-1" aria-labelledby="articleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="articleModalLabel">Загрузка...</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="modal-loading">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Загрузка...</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                    <a href="#" class="btn btn-primary" id="openInNewTab" target="_blank">Открыть в новой вкладке</a>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
