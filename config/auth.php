<?php
require_once __DIR__ . '/session.php';

/**
 * Проверяет, авторизован ли пользователь
 */
function isLoggedIn() {
    if (!validateSession()) {
        return false;
    }
    return isset($_SESSION['user_id']);
}

/**
 * Проверяет, является ли пользователь администратором
 */
function isAdmin() {
    if (!validateSession()) {
        return false;
    }
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Проверяет, является ли пользователь читателем
 */
function isReader() {
    if (!validateSession()) {
        return false;
    }
    return isset($_SESSION['role']) && $_SESSION['role'] === 'reader';
}

/**
 * Проверяет доступ к странице
 * @param string $requiredRole - требуемая роль (admin, reader)
 */
function checkAccess($requiredRole = 'reader') {
    if (!validateSession()) {
        header('Location: ' . url('login.php'));
        exit;
    }

    if (!isLoggedIn()) {
        header('Location: ' . url('login.php'));
        exit;
    }

    if ($requiredRole === 'admin' && !isAdmin()) {
        header('Location: ' . url('index.php'));
        exit;
    }

    // Продлеваем сессию при каждой проверке доступа
    extendSession();
}

/**
 * Получает текущего пользователя
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }

    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}
?>
