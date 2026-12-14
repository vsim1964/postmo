<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';

// Начинаем буферизацию вывода
ob_start();

// Определяем протокол (http/https)
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$base_url = $protocol . $_SERVER['HTTP_HOST'];

// Проверяем права на запись
if (!is_writable(__DIR__)) {
    die('Ошибка: Нет прав на запись в директорию');
}

// Функция для логирования ошибок
function logError($message) {
    error_log(date('[Y-m-d H:i:s] ') . $message . "\n", 3, __DIR__ . '/logs/sitemap.log');
}

try {
    // Генерируем XML
    echo '<?xml version="1.0" encoding="UTF-8"?>';
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

    // Главная страница
    echo '<url>';
    echo '<loc>' . $base_url . '/</loc>';
    echo '<lastmod>' . date('Y-m-d') . '</lastmod>';
    echo '<changefreq>daily</changefreq>';
    echo '<priority>1.0</priority>';
    echo '</url>';

    // Статьи
    $stmt = $pdo->query("SELECT id, title, updated_at FROM articles ORDER BY updated_at DESC");
    while ($article = $stmt->fetch()) {
        echo '<url>';
        echo '<loc>' . $base_url . '/article.php?id=' . (int)$article['id'] . '</loc>';
        echo '<lastmod>' . date('Y-m-d', strtotime($article['updated_at'])) . '</lastmod>';
        echo '<changefreq>monthly</changefreq>';
        echo '<priority>0.9</priority>';
        echo '</url>';
    }

    echo '</urlset>';

    // Получаем содержимое буфера
    $sitemap_content = ob_get_clean();

    // Сохраняем в файл
    if (file_put_contents(__DIR__ . '/sitemap.xml', $sitemap_content) === false) {
        throw new Exception('Ошибка при сохранении файла sitemap.xml');
    }

    // Устанавливаем правильные права доступа
    chmod(__DIR__ . '/sitemap.xml', 0644);

    // Отправляем заголовок XML
    header('Content-Type: application/xml; charset=utf-8');
    echo $sitemap_content;

} catch (Exception $e) {
    logError($e->getMessage());
    header('HTTP/1.1 500 Internal Server Error');
    die('Ошибка при генерации карты сайта. Пожалуйста, попробуйте позже.');
}
?>
