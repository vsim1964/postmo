<?php

function optimizeImage($sourcePath, $targetPath, $quality = 80) {
    // Получаем информацию об изображении
    $imageInfo = getimagesize($sourcePath);
    if (!$imageInfo) {
        return false;
    }

    // Создаем изображение в зависимости от типа
    switch ($imageInfo[2]) {
        case IMAGETYPE_JPEG:
            $source = imagecreatefromjpeg($sourcePath);
            break;
        case IMAGETYPE_PNG:
            $source = imagecreatefrompng($sourcePath);
            break;
        case IMAGETYPE_GIF:
            $source = imagecreatefromgif($sourcePath);
            break;
        default:
            return false;
    }

    // Конвертируем в WebP
    $success = imagewebp($source, $targetPath, $quality);

    // Освобождаем память
    imagedestroy($source);

    return $success;
}

function processUploadedImage($file, $targetDir, $preserveName = true) {
    // Проверяем тип файла
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes)) {
        return false;
    }

    // Создаем директорию, если её нет
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    // Генерируем имя файла
    $originalName = pathinfo($file['name'], PATHINFO_FILENAME);
    $extension = 'webp';

    // Добавляем уникальный идентификатор к имени файла
    $uniqueId = uniqid('_');
    $filename = $preserveName ?
        $originalName . $uniqueId . '.' . $extension :
        uniqid() . '.' . $extension;

    $targetPath = $targetDir . $filename;

    // Оптимизируем и сохраняем изображение
    if (optimizeImage($file['tmp_name'], $targetPath)) {
        return [
            'path' => $targetPath,
            'filename' => $filename,
            'url' => '/uploads/' . $filename
        ];
    }

    return false;
}
