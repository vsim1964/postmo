<?php
require_once __DIR__ . '/config.php';

try {
    // Создаем подключение к MySQL без выбора базы данных
    $pdo = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Создаем базу данных, если её нет
    $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE " . DB_NAME);

    // Создаем таблицу users
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT PRIMARY KEY AUTO_INCREMENT,
            username VARCHAR(50) UNIQUE NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('admin', 'reader') NOT NULL DEFAULT 'reader',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");

    // Проверяем, есть ли уже пользователи
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $count = $stmt->fetchColumn();

    if ($count == 0) {
        // Создаем тестовых пользователей
        $admin_password = password_hash('password', PASSWORD_DEFAULT);
        $reader_password = password_hash('password', PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
            INSERT INTO users (username, email, password_hash, role)
            VALUES
            ('admin', 'admin@example.com', ?, 'admin'),
            ('reader', 'reader@example.com', ?, 'reader')
        ");

        $stmt->execute([$admin_password, $reader_password]);

        echo "Тестовые пользователи созданы:\n";
        echo "Администратор: admin / password\n";
        echo "Читатель: reader / password\n";
    } else {
        echo "Пользователи уже существуют в базе данных.\n";
    }

    echo "База данных успешно инициализирована\n";
} catch (PDOException $e) {
    die("Ошибка: " . $e->getMessage() . "\n");
}
?>
