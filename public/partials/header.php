<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

// Проверяем, авторизован ли пользователь
$isLoggedIn = isset($_SESSION['user_id']);
$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

// Инициализация сессии
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_page = basename($_SERVER['PHP_SELF']);
?>

<header class="header">
    <div class="container">
        <div class="header-wrapper">
            <div class="header-top">
                <div class="header-left">
                    <a href="<?= url('') ?>" class="header-logo">
                        <img src="<?= url('uploads/logo.png') ?>" alt="<?= SITE_NAME ?>">
                    </a>
                </div>
            </div>
            <div class="header-bottom">
                <div class="header-right">
                    <a href="<?= url('') ?>" class="header-link">Энциклопедия постмодерна</a>
                    <a href="<?= url('tag.php?id=291') ?>" class="header-link">Историческая социология</a>
                    <a href="<?= url('tag.php?id=294') ?>" class="header-link">Словарь XX века </a>
                    <a href="<?= url('tag.php?id=40') ?>" class="header-link">Блог</a>
                    <a href="<?= url('tag.php?id=39') ?>" class="header-link">Интерпретации</a>

<!--                     <a href="<?= url('quotes.php') ?>" class="header-link">Цитатник</a> -->                    
                    <?php if (!$isLoggedIn): ?>
                        <a href="<?= url('login.php') ?>" class="header-link">Вход</a>
                        <!-- <a href="<?= url('register.php') ?>" class="header-link">Регистрация</a> -->
                    <?php else: ?>
                        <a href="<?= url('logout.php') ?>" class="header-link">Выход</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</header>

<div class="alphabet-filter">
    <div class="container">
        <div class="alphabet">
            <?php
            $alphabet = ['А', 'Б', 'В', 'Г', 'Д', 'Е', 'Ж', 'З', 'И', 'К', 'Л', 'М',
                       'Н', 'О', 'П', 'Р', 'С', 'Т', 'У', 'Ф', 'Х', 'Ц', 'Ч', 'Ш', 'Э', 'Ю', 'Я'];
            foreach ($alphabet as $letter) {
                echo "<a href='" . url('letter.php?letter=' . $letter) . "' class='alphabet-link'>" . $letter . "</a>";
            }
            ?>
        </div>
    </div>
</div>

<!-- Подключаем JavaScript Bootstrap -->
<script src="<?= url('js/bootstrap.bundle.min.js') ?>"></script>

<?php
require_once __DIR__ . '/article_notifications.php';
displayArticleNotification();
?>
