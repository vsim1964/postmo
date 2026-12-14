<?php
/**
 * Создает ссылку для открытия статьи в модальном окне (для текста статьи)
 * @param int $articleId - ID статьи
 * @param string $linkText - Текст ссылки
 * @return string HTML ссылки
 */
function modalArticleLink($articleId, $linkText) {
    $url = url('article.php?id=' . $articleId);
    return '<a href="javascript:void(0)" onclick="openArticleInModal(\'' . $url . '\', \'' . addslashes($linkText) . '\')">' .
           htmlspecialchars($linkText) . '</a>';
}

/**
 * Создает обычную ссылку на статью
 * @param int $articleId - ID статьи
 * @param string $linkText - Текст ссылки
 * @param string $class - CSS классы
 * @return string HTML ссылки
 */
function regularArticleLink($articleId, $linkText, $class = '') {
    $url = url('article.php?id=' . $articleId);
    return '<a href="' . $url . '" class="' . $class . '">' . htmlspecialchars($linkText) . '</a>';
}

/**
 * Обрабатывает модальные ссылки в тексте статьи
 * Заменяет теги вида [modal:ID:текст] на модальные ссылки
 * @param string $content - Содержимое статьи
 * @return string Обработанное содержимое
 */
function processModalLinks($content) {
    // Заменяем теги [modal:ID:текст] на модальные ссылки
    $content = preg_replace_callback(
        '/\[modal:(\d+):([^\]]+)\]/',
        function($matches) {
            $articleId = $matches[1];
            $linkText = $matches[2];
            $url = url('article.php?id=' . $articleId);
            return '<a href="javascript:void(0)" onclick="openArticleInModal(\'' . $url . '\', \'' . addslashes($linkText) . '\')" class="modal-link">' .
                   htmlspecialchars($linkText) . '</a>';
        },
        $content
    );

    return $content;
}

/**
 * Пример использования в тексте статьи:
 *
 * В тексте статьи вы можете использовать так:
 *
 * <?= modalArticleLink(123, 'постмодернизм') ?>
 *
 * Или вручную:
 * <a href="javascript:void(0)" onclick="openArticleInModal('<?= url('article.php?id=123') ?>', 'постмодернизм')">постмодернизм</a>
 *
 * ИЛИ используйте простой формат в редакторе:
 * [modal:123:постмодернизм]
 */
?>
