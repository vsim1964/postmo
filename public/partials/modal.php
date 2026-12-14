<?php
/**
 * Универсальное модальное окно
 *
 * @param string $id - уникальный идентификатор модального окна
 * @param string $title - заголовок модального окна
 * @param string $content - содержимое модального окна
 * @param array $options - дополнительные опции (footer, size, closeButton)
 */
function renderModal($id, $title, $content, $options = []) {
    $defaultOptions = [
        'footer' => true,
        'size' => 'md', // sm, md, lg, xl
        'closeButton' => true,
        'zIndex' => 1050
    ];
    $options = array_merge($defaultOptions, $options);
    ?>
    <div class="modal fade" id="<?= $id ?>" tabindex="-1" aria-labelledby="<?= $id ?>Label" aria-hidden="true" style="--modal-z-index: <?= $options['zIndex'] ?>">
        <div class="modal-dialog modal-<?= $options['size'] ?>">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="<?= $id ?>Label"><?= $title ?></h5>
                    <?php if ($options['closeButton']): ?>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
                    <?php endif; ?>
                </div>
                <div class="modal-body">
                    <?= $content ?>
                </div>
                <?php if ($options['footer']): ?>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
}
?>
