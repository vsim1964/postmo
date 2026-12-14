<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Функция для отображения уведомления о действии со статьей
 *
 * @param string $action - тип действия (create, edit, delete)
 * @param string $title - заголовок статьи
 */
function showArticleNotification($action, $title = '') {
    $messages = [
        'create' => [
            'title' => 'Статья создана',
            'message' => 'Статья "' . htmlspecialchars($title) . '" успешно создана!'
        ],
        'edit' => [
            'title' => 'Статья обновлена',
            'message' => 'Статья "' . htmlspecialchars($title) . '" успешно обновлена!'
        ],
        'delete' => [
            'title' => 'Статья удалена',
            'message' => 'Статья "' . htmlspecialchars($title) . '" успешно удалена!'
        ]
    ];

    if (!isset($messages[$action])) {
        return;
    }

    $message = $messages[$action];
    ?>
    <div class="article-notification modal fade show" id="articleNotification" tabindex="-1" aria-hidden="true" style="display: block;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><?= $message['title'] ?></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Закрыть"></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-check-circle-fill text-danger me-2" style="font-size: 1.5rem;"></i>
                        <p class="mb-0"><?= $message['message'] ?></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>

    <script>
    window.addEventListener('load', function() {
        var notificationModal = document.getElementById('articleNotification');
        if (notificationModal) {
            var modal = new bootstrap.Modal(notificationModal);
            modal.show();

            // Обработчик события закрытия модального окна
            notificationModal.addEventListener('hidden.bs.modal', function () {
                // Удаляем модальное окно из DOM
                notificationModal.remove();
                // Удаляем backdrop
                var backdrop = document.querySelector('.modal-backdrop');
                if (backdrop) {
                    backdrop.remove();
                }
                // Возвращаем возможность прокрутки страницы
                document.body.style.overflow = '';
                document.body.style.paddingRight = '';
            });

            // Автоматическое закрытие через 3 секунды
            setTimeout(function() {
                modal.hide();
            }, 3000);
        }
    });
    </script>
    <?php
}

/**
 * Сохраняет уведомление в сессии для отображения на следующей странице
 */
function setArticleNotification($action, $title) {
    $_SESSION['article_notification'] = [
        'action' => $action,
        'title' => $title
    ];
}

/**
 * Отображает уведомление, если оно есть в сессии
 */
function displayArticleNotification() {
    if (isset($_SESSION['article_notification'])) {
        $notification = $_SESSION['article_notification'];
        showArticleNotification($notification['action'], $notification['title']);
        unset($_SESSION['article_notification']);
    }
}
?>
