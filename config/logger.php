<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

/**
 * Логирует действие пользователя
 *
 * @param string $action - действие пользователя
 * @param string $message - сообщение для логирования
 * @param int|null $user_id - ID пользователя (если есть)
 * @param array $context - дополнительный контекст
 * @return bool - результат логирования
 */
function log_action($action, $message, $user_id = null, $context = []) {
    try {
        $stmt = $GLOBALS['pdo']->prepare("
            INSERT INTO logs (action, message, user_id, context, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");

        $context_json = json_encode($context, JSON_UNESCAPED_UNICODE);
        $stmt->execute([$action, $message, $user_id, $context_json]);

        return true;
    } catch (PDOException $e) {
        // В случае ошибки логирования, записываем в системный лог
        error_log("Ошибка логирования: " . $e->getMessage());
        return false;
    }
}
?>
