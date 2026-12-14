<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/functions.php';
require_once __DIR__ . '/../../config/auth.php';

// Проверка авторизации администратора
if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
    exit;
}

// Получение данных из POST-запроса
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['article_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Неверные параметры запроса']);
    exit;
}

$article_id = (int)$data['article_id'];

try {
    // Начинаем транзакцию
    $pdo->beginTransaction();

    // Удаляем связи с метками
    $stmt = $pdo->prepare("DELETE FROM article_tag WHERE article_id = ?");
    $stmt->execute([$article_id]);

    // Удаляем связи с соавторами
    $stmt = $pdo->prepare("DELETE FROM article_coauthor WHERE article_id = ?");
    $stmt->execute([$article_id]);

    // Удаляем саму статью
    $stmt = $pdo->prepare("DELETE FROM articles WHERE id = ?");
    $stmt->execute([$article_id]);

    // Подтверждаем транзакцию
    $pdo->commit();

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    // Откатываем транзакцию в случае ошибки
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Ошибка базы данных: ' . $e->getMessage()]);
}
?>
