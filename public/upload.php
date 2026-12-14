<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/image_processor.php';

// Проверяем права доступа
checkAccess('admin');

// Проверяем, что это POST-запрос
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Method Not Allowed');
}

// Проверяем наличие файла
if (!isset($_FILES['upload'])) {
    http_response_code(400);
    die('No file uploaded');
}

$file = $_FILES['upload'];

// Проверяем ошибки загрузки
if ($file['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    die('Upload error: ' . $file['error']);
}

// Обрабатываем изображение
$upload_dir = PUBLIC_PATH . '/uploads/';
$result = processUploadedImage($file, $upload_dir, true);

if (!$result) {
    http_response_code(500);
    die('Failed to process image');
}

// Возвращаем URL изображения
header('Content-Type: application/json');
echo json_encode([
    'url' => url('uploads/' . basename($result['path'])),
    'uploaded' => 1
]);
