<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/logger.php';

// Инициализация сессии
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Логируем выход
if (isset($_SESSION['user_id'])) {
    log_action('logout', 'Выход из системы', $_SESSION['user_id']);
}

// Очищаем сессию
$_SESSION = array();
session_destroy();

// Перенаправляем на главную страницу
header('Location: ' . url('index.php'));
exit;
