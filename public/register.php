<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/logger.php';

// Инициализация сессии
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Если пользователь уже авторизован, перенаправляем на главную
if (isLoggedIn()) {
    header('Location: /');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    // Валидация
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Все поля обязательны для заполнения';
    } elseif ($password !== $password_confirm) {
        $error = 'Пароли не совпадают';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен содержать минимум 6 символов';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Неверный формат email';
    } else {
        try {
            // Проверяем, не занят ли username
            $stmt = $GLOBALS['pdo']->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $error = 'Пользователь с таким именем уже существует';
            } else {
                // Проверяем, не занят ли email
                $stmt = $GLOBALS['pdo']->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $error = 'Пользователь с таким email уже существует';
                } else {
                    // Создаем нового пользователя
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $GLOBALS['pdo']->prepare("
                        INSERT INTO users (username, email, password_hash, role)
                        VALUES (?, ?, ?, 'reader')
                    ");
                    $stmt->execute([$username, $email, $password_hash]);

                    // Логируем регистрацию
                    log_action('register', 'Новый пользователь зарегистрирован', $GLOBALS['pdo']->lastInsertId(), [
                        'username' => $username,
                        'email' => $email
                    ]);

                    // Перенаправляем на страницу входа с сообщением об успехе
                    $_SESSION['success_message'] = 'Регистрация успешна! Теперь вы можете войти в систему.';
                    header('Location: /postmo/public/login.php');
                    exit;
                }
            }
        } catch (PDOException $e) {
            $error = 'Ошибка при регистрации: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация - Постмодерн</title>
    <link rel="canonical" href="<?php echo url(trim($_SERVER['REQUEST_URI'], '/')); ?>" />
    <!-- Bootstrap CSS -->
    <!-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="<?php echo url('css/bootstrap-icons.css'); ?>">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo url('css/style.css?v=' . time()); ?>">
    <link rel="stylesheet" href="<?php echo url('css/inline-styles.css?v=' . time()); ?>">
</head>
<body>
    <?php include __DIR__ . '/partials/header.php'; ?>

    <main class="container py-5">
        <div class="auth-form">
            <h1>Регистрация</h1>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Имя пользователя</label>
                    <input type="text" id="username" name="username" required
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                           class="form-control">
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                           class="form-control">
                </div>

                <div class="form-group">
                    <label for="password">Пароль</label>
                    <input type="password" id="password" name="password" required
                           class="form-control">
                </div>

                <div class="form-group">
                    <label for="password_confirm">Подтверждение пароля</label>
                    <input type="password" id="password_confirm" name="password_confirm" required
                           class="form-control">
                </div>

                <button type="submit" class="btn btn-danger">Зарегистрироваться</button>
            </form>

            <p class="auth-links">
                Уже есть аккаунт? <a href="<?php echo url('login.php'); ?>">Войти</a>
            </p>
        </div>
    </main>

    <?php include __DIR__ . '/partials/footer.php'; ?>

    <!-- Bootstrap Bundle with Popper -->
    <script src="<?= url('js/bootstrap.bundle.min.js') ?>"></script>
</body>
</html>
