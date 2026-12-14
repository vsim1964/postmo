/* ========= КЭШ ========= */
const fileCache = new Map(); // ключ: путь файла, значение: текст файла

async function getFileText(file) {
	if (fileCache.has(file)) return fileCache.get(file);
	const resp = await fetch(file, { credentials: 'same-origin' });
	if (!resp.ok) throw new Error('HTTP ' + resp.status);
	const text = await resp.text();
	fileCache.set(file, text);
	return text;
}

/* Извлечение фрагмента по id из закэшированного текста */
async function extractSectionHTML(file, id) {
	const html = await getFileText(file);
	const dom = new DOMParser().parseFromString(html, 'text/html');
	const node = dom.getElementById(id);
	if (!node) throw new Error('Секция с id="' + id + '" не найдена');
	return node.innerHTML;
}

/* ========= МОДАЛКА ========= */
const overlay = document.getElementById('modalOverlay');
const windowEl = document.getElementById('modalWindow');
const closeBtn = document.getElementById('modalClose');
const content = document.getElementById('modalContent');

let lastActiveEl = null;

function openModal() {
	overlay.classList.add('is-open');
	overlay.setAttribute('aria-hidden', 'false');
	closeBtn.focus();
	document.addEventListener('focus', trapFocus, true);
	document.addEventListener('keydown', onKeydown);
}

function closeModal() {
	overlay.classList.remove('is-open');
	overlay.setAttribute('aria-hidden', 'true');
	document.removeEventListener('focus', trapFocus, true);
	document.removeEventListener('keydown', onKeydown);
	if (lastActiveEl) lastActiveEl.focus();
}

function onKeydown(e) {
	if (e.key === 'Escape') {
		e.preventDefault();
		closeModal();
	}
	if (e.key === 'Tab') {
		keepFocusInside(e);
	}
}

function trapFocus(e) {
	if (!overlay.classList.contains('is-open')) return;
	if (!windowEl.contains(e.target)) {
		e.stopPropagation();
		closeBtn.focus();
	}
}

function keepFocusInside(e) {
	const focusables = windowEl.querySelectorAll(
		'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'
	);
	if (!focusables.length) return;
	const first = focusables[0];
	const last = focusables[focusables.length - 1];
	if (e.shiftKey && document.activeElement === first) {
		e.preventDefault(); last.focus();
	} else if (!e.shiftKey && document.activeElement === last) {
		e.preventDefault(); first.focus();
	}
}

/* Открытие по клику на ссылку с загрузкой содержимого */
async function handleLinkClick(e) {
	e.preventDefault();
	const link = e.currentTarget;
	const file = link.dataset.file;
	const id = link.dataset.id;

	lastActiveEl = link;
	content.textContent = 'Загрузка…';

	try {
		const html = await extractSectionHTML(file, id);
		content.innerHTML = html;
	} catch (err) {
		content.innerHTML = '<p>Не удалось загрузить содержимое. ' +
			'Проверьте путь и id. Сообщение: ' + String(err.message) + '</p>';
	}
	openModal();
}

/* Закрытия */
closeBtn.addEventListener('click', closeModal);
overlay.addEventListener('click', (e) => {
	if (e.target === overlay) closeModal();
});

/* Навешиваем обработчики и предзагрузку */
document.querySelectorAll('.modal-link').forEach(link => {
	link.addEventListener('click', handleLinkClick);

	const file = link.dataset.file;
	const prefetch = link.dataset.prefetch; // "hover" или "visible"

	if (prefetch === 'hover') {
		link.addEventListener('mouseenter', () => { getFileText(file).catch(() => { }); }, { once: true });
		link.addEventListener('focus', () => { getFileText(file).catch(() => { }); }, { once: true });
	} else if (prefetch === 'visible') {
		const obs = new IntersectionObserver((entries, o) => {
			entries.forEach(en => {
				if (en.isIntersecting) {
					getFileText(file).finally(() => o.disconnect());
				}
			});
		}, { rootMargin: '200px' });
		obs.observe(link);
	}
});
