<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

try {
    $stmt = $pdo->prepare("UPDATE users SET role = 'admin' WHERE username = ?");
    $stmt->execute(['superadmin']);
    echo "Роль пользователя superadmin успешно обновлена на admin";
} catch (PDOException $e) {
    echo "Ошибка при обновлении роли: " . $e->getMessage();
}
