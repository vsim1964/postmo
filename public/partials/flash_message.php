<?php if (isset($_SESSION['flash_message'])): ?>
<div class="modal-message" id="messageModal">
    <div class="alert alert-<?= $_SESSION['flash_message']['type'] ?> alert-dismissible fade show" role="alert">
        <?= $_SESSION['flash_message']['text'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const messageModal = document.getElementById('messageModal');
    if (messageModal) {
        // Закрытие по клику на крестик
        const closeButton = messageModal.querySelector('.btn-close');
        closeButton.addEventListener('click', function() {
            messageModal.style.animation = 'fadeOut 0.3s ease-in-out';
            setTimeout(() => messageModal.remove(), 300);
        });

        // Закрытие по клику вне сообщения
        messageModal.addEventListener('click', function(e) {
            if (e.target === messageModal) {
                messageModal.style.animation = 'fadeOut 0.3s ease-in-out';
                setTimeout(() => messageModal.remove(), 300);
            }
        });

        // Закрытие по клавише ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && messageModal) {
                messageModal.style.animation = 'fadeOut 0.3s ease-in-out';
                setTimeout(() => messageModal.remove(), 300);
            }
        });

        // Автоматическое закрытие через 5 секунд
        setTimeout(function() {
            if (messageModal) {
                messageModal.style.animation = 'fadeOut 0.3s ease-in-out';
                setTimeout(() => messageModal.remove(), 300);
            }
        }, 5000);
    }
});
</script>
<?php unset($_SESSION['flash_message']); ?>
<?php endif; ?>
