<?php
// Заголовки для отключения кеширования в режиме разработки
if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Cache-Control: post-check=0, pre-check=0', false);
    header('Pragma: no-cache');
    header('Expires: 0');
} else {
    // Настройки кеширования для продакшена
    header('Cache-Control: public, max-age=3600'); // Кешировать на 1 час
    header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 3600) . ' GMT');
}
