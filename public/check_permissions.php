<?php
header('Content-Type: text/plain; charset=utf-8');

echo "Проверка прав доступа к директории storage:\n\n";

$storageDir = __DIR__ . '/../storage';
$rateLimitDir = $storageDir . '/rate_limit';

// Проверяем существование директорий
echo "1. Проверка директорий:\n";
if (!file_exists($storageDir)) {
    echo "- Директория storage не существует\n";
    if (@mkdir($storageDir, 0755)) {
        echo "- Директория storage успешно создана\n";
    } else {
        echo "- Ошибка при создании директории storage\n";
    }
} else {
    echo "- Директория storage существует\n";
}

if (!file_exists($rateLimitDir)) {
    echo "- Директория rate_limit не существует\n";
    if (@mkdir($rateLimitDir, 0755)) {
        echo "- Директория rate_limit успешно создана\n";
    } else {
        echo "- Ошибка при создании директории rate_limit\n";
    }
} else {
    echo "- Директория rate_limit существует\n";
}

// Проверяем права доступа
echo "\n2. Проверка прав доступа:\n";
$testFile = $rateLimitDir . '/test.txt';
if (@file_put_contents($testFile, 'test')) {
    echo "- Успешная запись в файл\n";
    if (@unlink($testFile)) {
        echo "- Успешное удаление файла\n";
    } else {
        echo "- Ошибка при удалении файла\n";
    }
} else {
    echo "- Ошибка при записи в файл\n";
}

// Проверяем текущие права
echo "\n3. Текущие права доступа:\n";
echo "- storage: " . substr(sprintf('%o', fileperms($storageDir)), -4) . "\n";
echo "- rate_limit: " . substr(sprintf('%o', fileperms($rateLimitDir)), -4) . "\n";

// Рекомендации по исправлению
echo "\n4. Рекомендации:\n";
if (!is_writable($rateLimitDir)) {
    echo "- Необходимо установить права 755 на директорию storage:\n";
    echo "  chmod 755 " . $storageDir . "\n";
    echo "- Необходимо установить права 755 на директорию rate_limit:\n";
    echo "  chmod 755 " . $rateLimitDir . "\n";
} else {
    echo "- Права доступа в порядке\n";
}
