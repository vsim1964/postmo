<?php
/**
 * Шаблон мета-тегов Open Graph для внутренних страниц
 *
 * @param string $title Заголовок страницы
 * @param string $description Описание страницы
 * @param string $image URL изображения
 * @param string $type Тип контента (article, website и т.д.)
 * @param string $url URL страницы (если не указан, используется текущий URL)
 */

function generateMetaOG($title, $description, $image = '', $type = 'article', $url = '') {
    if (empty($url)) {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
        $url = $protocol . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
    }

    $meta = [
        '<meta property="og:title" content="' . htmlspecialchars($title) . '">',
        '<meta property="og:description" content="' . htmlspecialchars($description) . '">',
        '<meta property="og:type" content="' . htmlspecialchars($type) . '">',
        '<meta property="og:url" content="' . htmlspecialchars($url) . '">'
    ];

    if (!empty($image)) {
        $meta[] = '<meta property="og:image" content="' . htmlspecialchars($image) . '">';
    }

    return implode("\n", $meta);
}
?>
