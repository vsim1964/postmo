<?php

require_once __DIR__ . '/../RateLimiter.php';

class RateLimitMiddleware {
    private $rateLimiter;
    private $excludedPaths = [
        '/admin',
        '/api/auth'
    ];

    public function __construct() {
        // Настройки по умолчанию: 100 запросов в минуту
        $this->rateLimiter = new RateLimiter(100, 60);
    }

    public function handle() {
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        // Проверяем, не исключен ли путь
        foreach ($this->excludedPaths as $excludedPath) {
            if (strpos($path, $excludedPath) === 0) {
                return true;
            }
        }

        // Используем IP-адрес как идентификатор
        $identifier = $_SERVER['REMOTE_ADDR'];

        if (!$this->rateLimiter->checkLimit($identifier)) {
            $this->handleLimitExceeded();
            return false;
        }

        // Добавляем заголовки с информацией о лимитах
        $remaining = $this->rateLimiter->getRemainingRequests($identifier);
        header('X-RateLimit-Limit: ' . $this->rateLimiter->getLimit());
        header('X-RateLimit-Remaining: ' . $remaining);
        header('X-RateLimit-Reset: ' . (time() + 60));

        return true;
    }

    private function handleLimitExceeded() {
        header('HTTP/1.1 429 Too Many Requests');
        header('Retry-After: 60');
        header('Content-Type: application/json');

        echo json_encode([
            'error' => 'Too Many Requests',
            'message' => 'Вы превысили лимит запросов. Пожалуйста, попробуйте позже.',
            'retry_after' => 60
        ]);

        exit;
    }
}
