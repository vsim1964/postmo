<?php
// Режим разработки (true - разработка, false - продакшен)
define('DEVELOPMENT_MODE', true);

// Подключаем файл с настройками кеширования
require_once __DIR__ . '/cache.php';

// Основные настройки сайта
define('SITE_NAME', 'Энциклопедия постмодерна');
// define('SITE_URL', 'http://localhost/postmo');
// Убираем /public из пути, если он есть
$script_name = str_replace('/public', '', dirname($_SERVER['SCRIPT_NAME']));

// Настройки путей
define('ROOT_PATH', dirname(__DIR__));
define('ADMIN_PATH', ROOT_PATH . '/admin');
define('ASSETS_PATH', ROOT_PATH . '/assets');
define('UPLOADS_PATH', ASSETS_PATH . '/uploads');

// Настройки загрузки файлов
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif']);

// Настройки сессии
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

// Базовый URL сайта
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
define('BASE_URL', $protocol . $_SERVER['HTTP_HOST'] . '/postmo');

// Базовый путь к файлам
define('BASE_PATH', dirname(__DIR__));

// Путь к папке public
define('PUBLIC_PATH', BASE_PATH . '/public');

// Обработка ошибок
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Подключаем файл с функциями
require_once __DIR__ . '/functions.php';
?>
