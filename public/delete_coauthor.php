<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/security.php';

// Проверяем права доступа
checkAccess('admin');

try {
    if (!isset($_POST['id']) || empty($_POST['id'])) {
        throw new Exception('ID соавтора не указан');
    }

    $id = Security::validateId($_POST['id']);
    Security::checkRecordExists($pdo, 'coauthors', $id);

    // Начинаем транзакцию
    $pdo->beginTransaction();

    // Получаем информацию о соавторе перед удалением
    $stmt = $pdo->prepare("SELECT name FROM coauthors WHERE id = ?");
    $stmt->execute([$id]);
    $coauthor_name = $stmt->fetchColumn();

    // Удаляем связи со статьями
    $stmt = $pdo->prepare("DELETE FROM article_coauthor WHERE coauthor_id = ?");
    $stmt->execute([$id]);
    $deleted_links = $stmt->rowCount();

    // Удаляем самого соавтора
    $stmt = $pdo->prepare("DELETE FROM coauthors WHERE id = ?");
    $stmt->execute([$id]);
    $deleted_coauthor = $stmt->rowCount();

    // Подтверждаем транзакцию
    $pdo->commit();

    // Сохраняем уведомление об успешном удалении
    $_SESSION['notification'] = [
        'type' => 'success',
        'message' => "Соавтор '$coauthor_name' успешно удален. Удалено связей: $deleted_links"
    ];

    // Перенаправляем на главную
    header("Location: " . url("index.php"));
    exit;
} catch (Exception $e) {
    // Откатываем транзакцию в случае ошибки
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Сохраняем уведомление об ошибке
    $_SESSION['notification'] = [
        'type' => 'danger',
        'message' => 'Ошибка при удалении соавтора: ' . $e->getMessage()
    ];

    // Перенаправляем на главную
    header("Location: " . url("index.php"));
    exit;
}

// Если запрос не POST или нет ID, перенаправляем на главную
header("Location: " . url("index.php"));
exit;
