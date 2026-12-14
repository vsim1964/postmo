<?php
// Проверяем, не запущена ли уже сессия
if (session_status() === PHP_SESSION_NONE) {
    // Настройки сессии для администратора
    ini_set('session.gc_maxlifetime', 0); // Бессрочная сессия
    ini_set('session.cookie_lifetime', 0); // До закрытия браузера
    ini_set('session.gc_probability', 0); // Отключаем сборщик мусора
    ini_set('session.gc_divisor', 1);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', 1);

    // Инициализация сессии
    session_start();
}

// Функция для продления сессии
function extendSession() {
    // Всегда обновляем время активности
    $_SESSION['last_activity'] = time();
}

// Функция для проверки валидности сессии
function validateSession() {
    if (!isset($_SESSION['last_activity'])) {
        $_SESSION['last_activity'] = time();
    }

    // Проверяем только, не была ли сессия закрыта вручную
    if (!isset($_SESSION['user_id'])) {
        return false;
    }

    return true;
}

// Обновляем время последней активности
if (session_status() === PHP_SESSION_ACTIVE) {
    $_SESSION['last_activity'] = time();
}
?>
