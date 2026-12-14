<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

header('Content-Type: application/json');

if (!validateSession()) {
    echo json_encode(['valid' => false]);
    exit;
}

// Продлеваем сессию при проверке
extendSession();

echo json_encode(['valid' => true]);
?>
