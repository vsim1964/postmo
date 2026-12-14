<?php

class ErrorHandler {
    private static $logFile = __DIR__ . '/../logs/errors.log';
    private static $securityLogFile = __DIR__ . '/../logs/security.log';

    public static function handleException($e) {
        // Логируем ошибку
        self::logError($e);

        // Проверяем на подозрительную активность
        if (self::isSuspiciousActivity($e)) {
            self::logSecurityEvent($e);
        }

        // Определяем HTTP код
        $code = self::determineHttpCode($e);

        // Отправляем заголовок
        header("HTTP/1.1 $code");

        // Формируем ответ
        $response = self::prepareResponse($e);

        // Отправляем JSON
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }

    public static function handleError($errno, $errstr, $errfile, $errline) {
        // Преобразуем ошибку в исключение
        throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
    }

    private static function logError($e) {
        $logMessage = sprintf(
            "[%s] Error: %s\nFile: %s\nLine: %d\nTrace:\n%s\n\n",
            date('Y-m-d H:i:s'),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString()
        );

        error_log($logMessage, 3, self::$logFile);
    }

    private static function logSecurityEvent($e) {
        $logMessage = sprintf(
            "[%s] Security Alert: %s\nIP: %s\nUser Agent: %s\nTrace:\n%s\n\n",
            date('Y-m-d H:i:s'),
            $e->getMessage(),
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            $e->getTraceAsString()
        );

        error_log($logMessage, 3, self::$securityLogFile);
    }

    private static function isSuspiciousActivity($e) {
        // Проверяем на SQL-инъекции
        if (strpos($e->getMessage(), 'SQLSTATE') !== false) {
            return true;
        }

        // Проверяем на XSS-атаки
        if (strpos($e->getMessage(), 'XSS') !== false) {
            return true;
        }

        // Проверяем на частые ошибки с одного IP
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if (self::checkErrorFrequency($ip)) {
            return true;
        }

        return false;
    }

    private static function checkErrorFrequency($ip) {
        // Здесь можно добавить проверку частоты ошибок с IP
        // Например, используя Redis или файловое хранилище
        return false;
    }

    private static function determineHttpCode($e) {
        $message = $e->getMessage();

        if (strpos($message, "Неверный ID") !== false) {
            return 400;
        } elseif (strpos($message, "не найдена") !== false) {
            return 404;
        } elseif (strpos($message, "доступ запрещен") !== false) {
            return 403;
        } elseif (strpos($message, "не авторизован") !== false) {
            return 401;
        }

        return 500;
    }

    private static function prepareResponse($e) {
        $response = [
            'error' => true,
            'message' => $e->getMessage()
        ];

        // В режиме разработки добавляем больше информации
        if (defined('DEBUG_MODE') && DEBUG_MODE) {
            $response['debug'] = [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTrace(),
                'code' => $e->getCode()
            ];
        }

        return $response;
    }
}

// Устанавливаем обработчики
set_error_handler([ErrorHandler::class, 'handleError']);
set_exception_handler([ErrorHandler::class, 'handleException']);

// Устанавливаем обработчик фатальных ошибок
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        ErrorHandler::handleException(new ErrorException(
            $error['message'],
            0,
            $error['type'],
            $error['file'],
            $error['line']
        ));
    }
});
