<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/security.php';

// Проверяем права доступа
checkAccess('admin');

try {
    $id = Security::validateId($_POST['id']);
    Security::checkRecordExists($pdo, 'articles', $id);

    // Начинаем транзакцию
    $pdo->beginTransaction();

    // Удаляем связи с соавторами
    $stmt = $pdo->prepare("DELETE FROM article_coauthor WHERE article_id = ?");
    $stmt->execute([$id]);

    // Удаляем связи с тегами
    $stmt = $pdo->prepare("DELETE FROM article_tag WHERE article_id = ?");
    $stmt->execute([$id]);

    // Удаляем саму статью
    $stmt = $pdo->prepare("DELETE FROM articles WHERE id = ?");
    $stmt->execute([$id]);

    // Подтверждаем транзакцию
    $pdo->commit();

    // Получаем название статьи перед удалением
    $stmt = $pdo->prepare("SELECT title FROM articles WHERE id = ?");
    $stmt->execute([$id]);
    $article_title = $stmt->fetchColumn();

    // Сохраняем уведомление в сессии
    require_once __DIR__ . '/partials/article_notifications.php';
    setArticleNotification('delete', $article_title);

    // Перенаправляем на главную
    header("Location: " . url("index.php"));
    exit;
} catch (Exception $e) {
    // Откатываем транзакцию в случае ошибки
    $pdo->rollBack();
    Security::handleError($e);
}

// Если запрос не POST или нет ID, перенаправляем на главную
header("Location: " . url("index.php"));
exit;
