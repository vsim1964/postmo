<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/meta_og.php';
require_once __DIR__ . '/../config/middleware/RateLimitMiddleware.php';
require_once __DIR__ . '/../config/security.php';

$rateLimitMiddleware = new RateLimitMiddleware();
if (!$rateLimitMiddleware->handle()) {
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
          WHERE a.hide_from_list = 0";

// Добавляем условие поиска, если есть поисковый запрос
if (!empty($_GET['q'])) {
    $searchQuery = Security::prepareSearchQuery($_GET['q']);
    $query .= " AND (a.title LIKE :search_title OR a.content LIKE :search_content)";
}

$query .= " GROUP BY a.id ORDER BY a.title";

try {
    $stmt = $pdo->prepare($query);

    // Если есть поисковый запрос, добавляем параметры
    if (!empty($_GET['q'])) {
        $stmt->bindParam(':search_title', $searchQuery);
        $stmt->bindParam(':search_content', $searchQuery);
    }

    $stmt->execute();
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
    <title><?= SITE_NAME ?></title>
    <link rel="canonical" href="<?= canonical_url('') ?>" />
    <meta name="description" content="Энциклопедия постмодерна. Самое доступное изложение постмодернизма на русском языке. Авторские материалы.">
    <meta name="keywords" content="постмодерн, постмодернизм, философия, энциклопедия, Деррида, Фуко, Бодрийяр, Делёз, Гваттари, Джеймисон, Кристева, Барт">
    <link rel="icon" href="/favicon.ico" type="image/x-icon" />
    <link rel="alternate" hreflang="ru" href="<?= canonical_url('') ?>" />
    <link rel="sitemap" type="application/xml" title="Sitemap" href="/sitemap.xml">
    <?php echo generateMetaOG(
        'Постмодерн и все-все-все',
        'Доступная энциклопедия постмодернизма. Присоединяйтесь к нашему сообществу авторов и читателей.',
        'https://postmo.ru/public/uploads/mediacover.png',
        'website'
    ); ?>
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "WebSite",
        "name": "Postmo",
        "url": "https://postmo.ru/",
        "description": "Энциклопедия постмодерна. Самое доступное изложение постмодернизма на русском языке. Авторские материалы.",
        "potentialAction": {
            "@type": "SearchAction",
            "target": "https://postmo.ru/search?q={search_term_string}",
            "query-input": "required name=search_term_string"
        }
    }
    </script>
    <!-- Bootstrap CSS -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="<?php echo url('css/bootstrap-icons.css'); ?>">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo url('css/style.css?v=' . time()); ?>">
    <link rel="stylesheet" href="<?php echo url('css/inline-styles.css?v=' . time()); ?>">
    <!-- Open Graph метатеги -->
    <meta property="og:title" content="Постмодернизм. Энциклопедия">
    <meta property="og:description" content="Самое доступное изложение постмодернизма на русском языке. Авторские материалы.">
    <meta property="og:image" content="<?= url('images/og-image.jpg') ?>">
    <meta property="og:url" content="<?= url() ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= SITE_NAME ?>">
    <!-- Twitter Card метатеги -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Постмодернизм. Энциклопедия">
    <meta name="twitter:description" content="Самое доступное изложение постмодернизма на русском языке. Авторские материалы.">
    <meta name="twitter:image" content="https://postmo.ru/public/uploads/mediacover.png">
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
                    <?php if (empty($_GET['q'])): ?>
                    <div class="author-intro mb-5">
                        <p>Мы поставили перед собой, на первый взгляд, простую, но на деле почти безумную задачу — объяснить постмодернизм доступно. Без учёного тумана, без хищных кавычек, без псевдонаучной поэзии. Нам захотелось расшифровать его язык, сделать его если не прозрачным, то хотя бы узнаваемым, почти домашним. И по мере того, как мы создавали эту энциклопедию, замечали странное: герои и понятия, которых мы описывали, будто подмигивали нам и втягивали в свою игру. Мы начали писать о постмодернизме — и оказались внутри него.</p>

                        <p>Такова его природа. В постмодернизме автор — фигура подозрительная. Он не творец, а медиатор. Или даже призрак. Куда важнее — соавтор: тот, кто читает, интерпретирует, переписывает. Так что добро пожаловать в энциклопедию, где автор давно «умер» (как завещал Ролан Барт), но зато во множестве воскресли соавторы. Среди них — мы. А теперь, возможно, и вы..</p>

                        <p>Постмодернизм не требует разрешения на вход. Он уже у вас на полке, в экране, в языке. Эта книга — не последняя инстанция, а приглашение к разговору.</p>

                        <p class="text-center fw-bold mt-4">Автор умер! Да здравствует соавтор!</p>
                    </div>
                    <?php endif; ?>

                    <div class="articles-list">
                        <?php foreach ($articles as $article): ?>
                            <div class="article-item">
                                <a href="<?php echo url('article.php?id=' . $article['id']); ?>" class="article-title text-decoration-none">
                                    <?php echo htmlspecialchars($article['title']); ?>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="col-md-4">
                    <?php include __DIR__ . '/partials/sidebar_home.php'; ?>
                </div>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/partials/footer.php'; ?>

    <!-- Bootstrap JS -->
    <script src="<?= url('js/bootstrap.bundle.min.js') ?>"></script>
</body>
</html>
