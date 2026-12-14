<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

// Проверяем права доступа
checkAccess('admin');

// Проверяем метод запроса
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . url("index.php"));
    exit;
}

// Получаем имя соавтора
$coauthor_name = trim($_POST['coauthor_name'] ?? '');

if (empty($coauthor_name)) {
    $_SESSION['error'] = "Имя соавтора не может быть пустым";
    header("Location: " . url("index.php"));
    exit;
}

try {
    // Проверяем, существует ли уже соавтор с таким именем
    $stmt = $pdo->prepare("SELECT id FROM coauthors WHERE name = ?");
    $stmt->execute([$coauthor_name]);
    if ($stmt->fetch()) {
        $_SESSION['error'] = "Соавтор с таким именем уже существует";
        header("Location: " . url("index.php"));
        exit;
    }

    // Создаем нового соавтора
    $stmt = $pdo->prepare("INSERT INTO coauthors (name) VALUES (?)");
    $stmt->execute([$coauthor_name]);

    $_SESSION['success'] = "Соавтор успешно создан";
} catch (PDOException $e) {
    $_SESSION['error'] = "Ошибка при создании соавтора: " . $e->getMessage();
}

header("Location: " . url("index.php"));
exit;
