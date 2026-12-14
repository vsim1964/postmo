<?php
header('Content-Type: text/plain; charset=utf-8');

echo "Проверка требований для работы rate limiting:\n\n";

// Проверка версии PHP
echo "1. Версия PHP:\n";
$requiredVersion = '7.0.0';
$currentVersion = PHP_VERSION;
echo "- Требуется: " . $requiredVersion . "\n";
echo "- Установлена: " . $currentVersion . "\n";
if (version_compare($currentVersion, $requiredVersion, '>=')) {
    echo "- ✓ Версия PHP подходит\n";
} else {
    echo "- ✗ Версия PHP слишком старая\n";
}

// Проверка необходимых расширений
echo "\n2. Проверка расширений PHP:\n";
$requiredExtensions = [
    'json',
    'fileinfo',
    'mbstring'
];

$loadedExtensions = get_loaded_extensions();
$missingExtensions = [];

foreach ($requiredExtensions as $ext) {
    if (in_array($ext, $loadedExtensions)) {
        echo "- ✓ " . $ext . " установлено\n";
    } else {
        echo "- ✗ " . $ext . " отсутствует\n";
        $missingExtensions[] = $ext;
    }
}

// Проверка настроек PHP
echo "\n3. Проверка настроек PHP:\n";
$requiredSettings = [
    'allow_url_fopen' => 'On',
    'max_execution_time' => '30',
    'memory_limit' => '128M'
];

foreach ($requiredSettings as $setting => $requiredValue) {
    $currentValue = ini_get($setting);
    echo "- " . $setting . ":\n";
    echo "  Требуется: " . $requiredValue . "\n";
    echo "  Установлено: " . $currentValue . "\n";

    if ($setting == 'max_execution_time' || $setting == 'memory_limit') {
        $current = (int)$currentValue;
        $required = (int)$requiredValue;
        if ($current >= $required) {
            echo "  ✓ Настройка подходит\n";
        } else {
            echo "  ✗ Настройка требует изменения\n";
        }
    } else {
        if ($currentValue == $requiredValue) {
            echo "  ✓ Настройка подходит\n";
        } else {
            echo "  ✗ Настройка требует изменения\n";
        }
    }
}

// Вывод рекомендаций
echo "\n4. Рекомендации:\n";
if (version_compare($currentVersion, $requiredVersion, '<')) {
    echo "- Необходимо обновить PHP до версии " . $requiredVersion . " или выше\n";
}

if (!empty($missingExtensions)) {
    echo "- Необходимо установить следующие расширения PHP:\n";
    foreach ($missingExtensions as $ext) {
        echo "  - " . $ext . "\n";
    }
}

// Проверка Redis (опционально)
echo "\n5. Проверка Redis (опционально):\n";
if (extension_loaded('redis')) {
    echo "- ✓ Расширение Redis установлено\n";
    try {
        $redis = new Redis();
        if ($redis->connect('127.0.0.1', 6379)) {
            echo "- ✓ Подключение к Redis успешно\n";
        } else {
            echo "- ✗ Не удалось подключиться к Redis\n";
        }
    } catch (Exception $e) {
        echo "- ✗ Ошибка при подключении к Redis: " . $e->getMessage() . "\n";
    }
} else {
    echo "- ✗ Расширение Redis не установлено (не обязательно)\n";
    echo "  Система будет использовать файловое хранилище\n";
}
