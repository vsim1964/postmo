<?php
/**
 * Генерация URL для сайта
 * @param string $path Относительный путь
 * @return string Полный URL
 */
function url($path = '') {
    // Определяем протокол
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";

    // Получаем базовый URL автоматически
    $base_url = $protocol . $_SERVER['HTTP_HOST'];
    $script_name = dirname($_SERVER['SCRIPT_NAME']);

    // Убираем лишние слеши
    $path = ltrim($path, '/');
    $script_name = rtrim($script_name, '/');

    return $base_url . $script_name . '/' . $path;
}

/**
 * Получение абсолютного пути к файлу
 * @param string $path Относительный путь
 * @return string Абсолютный путь
 */
function path($path = '') {
    return dirname(__DIR__) . '/' . ltrim($path, '/');
}

/**
 * Генерация канонического URL
 * @param string $path Относительный путь
 * @param array $params Параметры запроса
 * @return string Полный канонический URL
 */
function canonical_url($path = '', $params = []) {
    // Определяем протокол
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";

    // Определяем домен в зависимости от окружения
    $domain = (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false)
        ? 'postmo.ru'  // На хостинге
        : $_SERVER['HTTP_HOST'];  // На локальном сервере

    // Убираем лишние слеши
    $path = ltrim($path, '/');

    // Формируем базовый URL
    $canonical_url = $protocol . $domain . '/' . $path;

    // Добавляем параметры, если они есть
    if (!empty($params)) {
        $canonical_url .= '?' . http_build_query($params);
    }

    return $canonical_url;
}
?>
