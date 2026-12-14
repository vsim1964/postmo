// Функция для проверки и продления сессии
function checkSession() {
	fetch('check_session.php')
		.then(response => response.json())
		.then(data => {
			if (!data.valid) {
				// Если сессия недействительна, перенаправляем на страницу входа
				window.location.href = 'login.php';
			}
		})
		.catch(error => console.error('Ошибка проверки сессии:', error));
}

// Проверяем сессию каждые 5 минут
setInterval(checkSession, 300000);

// Также проверяем при загрузке страницы
document.addEventListener('DOMContentLoaded', checkSession);
