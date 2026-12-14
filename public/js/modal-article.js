/**
 * Открывает статью в модальном окне
 * @param {string} articleUrl - URL статьи
 * @param {string} linkText - Текст ссылки (для заголовка)
 */
function openArticleInModal(articleUrl, linkText = '') {
	// Создаем модальное окно, если его еще нет
	if (!document.getElementById('articleModal')) {
		createArticleModal();
	}

	// Показываем загрузку
	const modalBody = document.querySelector('#articleModal .modal-body');
	modalBody.innerHTML = '<div class="text-center p-4"><div class="spinner-border" role="status"><span class="visually-hidden">Загрузка...</span></div></div>';

	// Открываем модальное окно
	const modal = new bootstrap.Modal(document.getElementById('articleModal'));
	modal.show();

	// Загружаем статью
	fetch(articleUrl)
		.then(response => response.text())
		.then(html => {
			// Парсим HTML
			const parser = new DOMParser();
			const doc = parser.parseFromString(html, 'text/html');

			// Ищем заголовок статьи
			const title = doc.querySelector('h1') || doc.querySelector('.article-title') || doc.querySelector('title');
			const titleText = linkText || (title ? title.textContent.trim() : 'Статья');

			// Ищем содержимое статьи
			const content = doc.querySelector('.article-content');

			if (content) {
				// Обновляем заголовок модального окна
				document.querySelector('#articleModal .modal-title').textContent = titleText;

				// Вставляем содержимое
				modalBody.innerHTML = content.innerHTML;

				// Сохраняем URL для кнопки "Открыть в новой вкладке"
				window.currentArticleUrl = articleUrl;
			} else {
				modalBody.innerHTML = '<div class="alert alert-warning">Не удалось загрузить содержимое статьи</div>';
			}
		})
		.catch(error => {
			console.error('Ошибка загрузки статьи:', error);
			modalBody.innerHTML = '<div class="alert alert-danger">Ошибка загрузки статьи</div>';
		});
}

/**
 * Создает HTML структуру модального окна
 */
function createArticleModal() {
	const modalHTML = `
        <div class="modal fade" id="articleModal" tabindex="-1" aria-labelledby="articleModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="articleModalLabel">Статья</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
                    </div>
                    <div class="modal-body">
                        <!-- Содержимое статьи будет загружено сюда -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                        <button type="button" class="btn btn-primary" onclick="openInNewTab()">
                            <i class="bi bi-box-arrow-up-right"></i> Открыть в новой вкладке
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;

	document.body.insertAdjacentHTML('beforeend', modalHTML);
}

/**
 * Открывает текущую статью в новой вкладке
 */
function openInNewTab() {
	const currentArticleUrl = window.currentArticleUrl;
	if (currentArticleUrl) {
		window.open(currentArticleUrl, '_blank');
	}
}

/**
 * Создает ссылку для открытия статьи в модальном окне
 * @param {string} articleUrl - URL статьи
 * @param {string} linkText - Текст ссылки
 * @param {string} modalId - ID модального окна
 * @returns {string} HTML ссылки
 */
function createModalLink(articleUrl, linkText, modalId = 'articleModal') {
	return `<a href="javascript:void(0)" onclick="openArticleInModal('${articleUrl}', '${modalId}')" class="modal-link">${linkText}</a>`;
}
