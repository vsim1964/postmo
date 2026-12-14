<?php
// Получаем текущий URI
$request_uri = $_SERVER['REQUEST_URI'];

// Если уже находимся внутри /public, ничего не делаем
if (strpos($request_uri, '/public/') !== 0) {
    // Построим новый путь: добавим /public только один раз
    $new_uri = '/public' . $request_uri;

    // Устраняем дублирующиеся слеши (например, если запрос был просто "/")
    $new_uri = preg_replace('#/+#', '/', $new_uri);

    header("Location: $new_uri", true, 302);
    exit;
}

// Если мы уже в /public — не делаем редирект и ничего не выводим
http_response_code(404);
exit;
