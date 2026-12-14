<?php

class Security {
    /**
     * Валидация ID
     * @param mixed $id ID для проверки
     * @return int Валидный ID
     * @throws Exception Если ID невалидный
     */
    public static function validateId($id) {
        if (!is_numeric($id) || $id <= 0) {
            throw new Exception("Неверный ID", 400);
        }
        return (int)$id;
    }

    /**
     * Проверка существования записи
     * @param PDO $pdo Объект PDO
     * @param string $table Имя таблицы
     * @param int $id ID записи
     * @throws Exception Если запись не найдена
     */
    public static function checkRecordExists($pdo, $table, $id) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE id = ?");
        $stmt->execute([$id]);

        if ($stmt->fetchColumn() == 0) {
            throw new Exception("Запись не найдена", 404);
        }
    }

    /**
     * Подготовка поискового запроса
     * @param string $search Поисковый запрос
     * @return string Подготовленный поисковый запрос
     */
    public static function prepareSearchQuery($search) {
        return "%$search%";
    }

    /**
     * Обработка ошибок
     * @param Exception $e Исключение
     */
    public static function handleError($e) {
        $code = $e->getCode() ?: 500;
        $message = $e->getMessage();

        // Перенаправляем на страницу ошибки
        header("Location: /public/error.php?code=$code&message=" . urlencode($message));
        exit;
    }
}
