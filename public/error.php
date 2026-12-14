<?php
require_once __DIR__ . '/../config/config.php';

// Получаем код и сообщение об ошибке из GET-параметров
$code = isset($_GET['code']) ? (int)$_GET['code'] : 500;
$message = isset($_GET['message']) ? htmlspecialchars($_GET['message']) : 'Произошла ошибка';

// Устанавливаем заголовок
header("HTTP/1.0 $code");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ошибка <?= $code ?> - <?= SITE_NAME ?></title>
    <link rel="canonical" href="http://localhost/error.php?code=<?= $code ?>" />
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo url('css/bootstrap-icons.css'); ?>">
    <style>
        body { padding-top: 20px; }
        .alert { margin-top: 20px; }
        .navbar { margin-bottom: 20px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container">
            <a class="navbar-brand" href="/"><?= SITE_NAME ?></a>
        </div>
    </nav>

    <main class="main-content">
        <div class="container">
            <div class="row">
                <div class="col-md-8">
                    <div class="alert alert-danger">
                        <h1>Ошибка <?= $code ?></h1>
                        <p><?= $message ?></p>
                        <a href="/" class="btn btn-primary">Вернуться на главную</a>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
