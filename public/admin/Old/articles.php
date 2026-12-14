<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/functions.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';

// Проверка авторизации администратора
if (!isAdmin()) {
    header('Location: ' . url('login.php'));
    exit;
}

// Получение параметров фильтрации
$filter_tags = $_GET['filter_tags'] ?? '';
$filter_coauthors = $_GET['filter_coauthors'] ?? '';
$search = $_GET['search'] ?? '';

// Отладочная информация
error_log("Filter tags: " . $filter_tags);
error_log("Filter coauthors: " . $filter_coauthors);
error_log("Search: " . $search);

// Обработка данных от Tagify (JSON формат)
if (!empty($filter_tags)) {
    // Пытаемся декодировать JSON
    $tags_data = json_decode($filter_tags, true);
    if (is_array($tags_data)) {
        // Если это JSON массив, извлекаем значения
        $filter_tags = implode(',', array_column($tags_data, 'value'));
    }
}

if (!empty($filter_coauthors)) {
    // Пытаемся декодировать JSON
    $coauthors_data = json_decode($filter_coauthors, true);
    if (is_array($coauthors_data)) {
        // Если это JSON массив, извлекаем значения
        $filter_coauthors = implode(',', array_column($coauthors_data, 'value'));
    }
}

error_log("Processed filter tags: " . $filter_tags);
error_log("Processed filter coauthors: " . $filter_coauthors);

// Переменные для отображения в полях (без JSON)
$display_filter_tags = $filter_tags;
$display_filter_coauthors = $filter_coauthors;

// Подготовка SQL запроса с фильтрацией
$where_conditions = [];
$params = [];

// Поиск по названию или девизу
if (!empty($search)) {
    $where_conditions[] = "(a.title LIKE ? OR a.motto LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Фильтр по тегам
if (!empty($filter_tags)) {
    $tag_conditions = [];
    $tag_names = explode(',', $filter_tags);
    foreach ($tag_names as $tag_name) {
        $tag_name = trim($tag_name);
        if (!empty($tag_name)) {
            $tag_conditions[] = "t.name = ?";
            $params[] = $tag_name;
        }
    }
    if (!empty($tag_conditions)) {
        $where_conditions[] = "(" . implode(' OR ', $tag_conditions) . ")";
    }
}

// Фильтр по соавторам
if (!empty($filter_coauthors)) {
    $coauthor_conditions = [];
    $coauthor_names = explode(',', $filter_coauthors);
    foreach ($coauthor_names as $coauthor_name) {
        $coauthor_name = trim($coauthor_name);
        if (!empty($coauthor_name)) {
            $coauthor_conditions[] = "c.name = ?";
            $params[] = $coauthor_name;
        }
    }
    if (!empty($coauthor_conditions)) {
        $where_conditions[] = "(" . implode(' OR ', $coauthor_conditions) . ")";
    }
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Получаем список статей с фильтрацией
$query = "SELECT a.*,
          GROUP_CONCAT(DISTINCT t.name SEPARATOR ', ') as tags,
          GROUP_CONCAT(DISTINCT c.name SEPARATOR ', ') as coauthors
          FROM articles a
          LEFT JOIN article_tag at ON a.id = at.article_id
          LEFT JOIN tags t ON at.tag_id = t.id
          LEFT JOIN article_coauthor ac ON a.id = ac.article_id
          LEFT JOIN coauthors c ON ac.coauthor_id = c.id
          $where_clause
          GROUP BY a.id
          ORDER BY a.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Получаем списки для автодополнения
$stmt = $pdo->query("SELECT DISTINCT name FROM tags WHERE name NOT LIKE '_admin_%' ORDER BY name");
$tag_names = $stmt->fetchAll(PDO::FETCH_COLUMN);

$stmt = $pdo->query("SELECT DISTINCT name FROM tags WHERE name LIKE '_admin_%' ORDER BY name");
$admin_tag_names = $stmt->fetchAll(PDO::FETCH_COLUMN);

$stmt = $pdo->query("SELECT DISTINCT name FROM coauthors ORDER BY name");
$coauthor_names = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Подготавливаем список служебных тегов без префикса для отображения
$admin_tags_display = array_map(function($tag) {
    return str_replace('_admin_', '', $tag);
}, $admin_tag_names);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление статьями - <?= SITE_NAME ?></title>
    <!-- Bootstrap CSS -->
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <!-- Tagify CSS -->
    <link href="../tagify/tagify.css" rel="stylesheet">
    <style>
        .modal {
            z-index: 1050;
        }
        .modal-backdrop {
            z-index: 1040;
        }
        .table-responsive {
            margin-top: 20px;
        }
        .editable {
            cursor: pointer;
        }
        .editable:hover {
            background-color: #f8f9fa;
        }
        .editable[data-field="tags"],
        .editable[data-field="coauthors"],
        .editable[data-field="admin_tags"] {
            cursor: pointer;
            position: relative;
        }
        .editable[data-field="tags"]:hover,
        .editable[data-field="coauthors"]:hover,
        .editable[data-field="admin_tags"]:hover {
            background-color: #e3f2fd;
            border-radius: 4px;
        }
        .editable[data-field="tags"]::after,
        .editable[data-field="coauthors"]::after,
        .editable[data-field="admin_tags"]::after {
            content: "✏️";
            position: absolute;
            top: 2px;
            right: 2px;
            font-size: 12px;
            opacity: 0;
            transition: opacity 0.2s;
        }
        .editable[data-field="tags"]:hover::after,
        .editable[data-field="coauthors"]:hover::after,
        .editable[data-field="admin_tags"]:hover::after {
            opacity: 1;
        }
        .form-check {
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .btn-sm {
            margin-right: 5px;
        }

        /* Новые стили для таблицы */
        .container-fluid {
            padding: 20px;
        }
        .table {
            width: 100%;
            margin-bottom: 1rem;
            background-color: #fff;
            border-collapse: separate;
            border-spacing: 0;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            overflow: hidden;
        }
        .table thead th {
            background-color: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            padding: 12px;
            font-weight: 600;
            color: #495057;
            text-align: left;
        }
        .table tbody td {
            padding: 12px;
            vertical-align: middle;
            border-bottom: 1px solid #dee2e6;
        }
        .table tbody tr:hover {
            background-color: #f8f9fa;
        }
        .table tbody tr:last-child td {
            border-bottom: none;
        }
        .badge {
            padding: 6px 10px;
            border-radius: 4px;
            font-weight: 500;
            margin: 2px;
        }
        .badge.bg-primary {
            background-color: #e3f2fd !important;
            color: #1976d2 !important;
        }
        .form-check-input {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        h1 {
            color: #333;
            margin-bottom: 20px;
            font-weight: 600;
        }

        /* Стили для Tagify в модальном окне */
        .tagify {
            width: 100%;
            --tag-bg: #e9ecef;
            --tag-hover: #dee2e6;
            --tag-text-color: #495057;
            --tag-remove-btn-color: #6c757d;
        }
        .tagify__dropdown {
            border: 1px solid #dee2e6;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        .modal-body .tagify {
            margin-bottom: 10px;
        }

        /* Стили для ячейки ID (ссылка) */
        .table tbody td:first-child a {
            color: #007bff;
            text-decoration: none;
        }
        .table tbody td:first-child a:hover {
            color: #0056b3;
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="container-fluid mt-4">
    <!-- Навигация -->
    <nav class="navbar navbar-expand-lg navbar-light bg-light mb-4">
        <div class="container-fluid">
            <span class="navbar-brand">Админ-панель</span>
            <div class="navbar-nav">
                <a class="nav-link active" href="articles.php">
                    <i class="fas fa-newspaper"></i> Статьи
                </a>
                <a class="nav-link" href="tags.php">
                    <i class="fas fa-tags"></i> Теги и соавторы
                </a>
            </div>
        </div>
    </nav>

    <h1>Управление статьями</h1>

    <!-- Фильтры и поиск -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label for="search" class="form-label">Поиск</label>
                    <input type="text" name="search" id="search" class="form-control"
                           value="<?= htmlspecialchars($search) ?>" placeholder="По названию или девизу...">
                </div>
                <div class="col-md-3">
                    <label for="filter_tags" class="form-label">Фильтр по тегам</label>
                    <input type="text" name="filter_tags" id="filter_tags" class="form-control"
                           value="<?= htmlspecialchars($display_filter_tags) ?>" placeholder="Теги через запятую...">
                </div>
                <div class="col-md-3">
                    <label for="filter_coauthors" class="form-label">Фильтр по соавторам</label>
                    <input type="text" name="filter_coauthors" id="filter_coauthors" class="form-control"
                           value="<?= htmlspecialchars($display_filter_coauthors) ?>" placeholder="Соавторы через запятую...">
                </div>
                <div class="col-md-3">
                    <label class="form-label">&nbsp;</label>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Применить</button>
                        <a href="articles.php" class="btn btn-secondary">Сбросить</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Информация о результатах -->
    <div class="alert alert-info">
        Найдено статей: <strong><?= count($articles) ?></strong>
        <?php if (!empty($search) || !empty($filter_tags) || !empty($filter_coauthors)): ?>
            <br>
            <small class="text-muted">
                <?php if (!empty($search)): ?>
                    Поиск: "<?= htmlspecialchars($search) ?>"
                <?php endif; ?>
                <?php if (!empty($filter_tags)): ?>
                    <?= !empty($search) ? ' | ' : '' ?>Теги: "<?= htmlspecialchars($filter_tags) ?>"
                <?php endif; ?>
                <?php if (!empty($filter_coauthors)): ?>
                    <?= (!empty($search) || !empty($filter_tags)) ? ' | ' : '' ?>Соавторы: "<?= htmlspecialchars($filter_coauthors) ?>"
                <?php endif; ?>
            </small>
        <?php endif; ?>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-hover" id="articlesTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Название</th>
                    <th>Девиз</th>
                    <th>Соавторы</th>
                    <th>Теги</th>
                    <th>Служебные теги</th>
                    <th>Скрыть</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($articles as $article): ?>
                    <tr data-article-id="<?= $article['id'] ?>">
                        <td>
                            <a href="../article.php?id=<?= $article['id'] ?>" target="_blank" class="text-decoration-none">
                                <?= $article['id'] ?>
                            </a>
                        </td>
                        <td class="editable" data-field="title">
                            <?= htmlspecialchars($article['title']) ?>
                        </td>
                        <td class="editable" data-field="motto"><?= htmlspecialchars($article['motto']) ?></td>
                        <td class="editable" data-field="coauthors">
                            <?php
                            if (!empty($article['coauthors'])) {
                                $coauthors = explode(',', $article['coauthors']);
                                foreach ($coauthors as $coauthor):
                                    if (!empty($coauthor)):
                            ?>
                                <span class="badge bg-primary me-1"><?php echo htmlspecialchars($coauthor); ?></span>
                            <?php
                                    endif;
                                endforeach;
                            }
                            ?>
                        </td>
                        <td class="editable" data-field="tags">
                            <?php
                            if (!empty($article['tags'])) {
                                $tags = explode(',', $article['tags']);
                                foreach ($tags as $tag):
                                    $tag = trim($tag);
                                    if (!empty($tag) && !str_starts_with($tag, '_admin_')):
                            ?>
                                <span class="badge bg-secondary me-1"><?php echo htmlspecialchars($tag); ?></span>
                            <?php
                                    endif;
                                endforeach;
                            }
                            ?>
                        </td>
                        <td class="editable" data-field="admin_tags">
                            <?php
                            if (!empty($article['tags'])) {
                                $admin_tags = explode(',', $article['tags']);
                                foreach ($admin_tags as $tag):
                                    $tag = trim($tag);
                                    if (!empty($tag) && str_starts_with($tag, '_admin_')):
                                        $tag_name = substr($tag, 7); // Убираем префикс _admin_
                            ?>
                                <span class="badge bg-danger me-1"><?php echo htmlspecialchars($tag_name); ?></span>
                            <?php
                                    endif;
                                endforeach;
                            }
                            ?>
                        </td>
                        <td>
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input hide-checkbox"
                                    <?= $article['hide_from_list'] ? 'checked' : '' ?>>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Модальное окно для редактирования -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Редактирование</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editForm">
                    <input type="hidden" id="editArticleId">
                    <input type="hidden" id="editField">
                    <div class="mb-3">
                        <label class="form-label" id="editLabel"></label>
                        <textarea class="form-control" id="editValue" rows="3" style="display: none;"></textarea>
                        <input type="text" class="form-control" id="editTagifyInput" style="display: none;">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                <button type="button" class="btn btn-primary" id="saveEdit">Сохранить</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded'); // Отладочное сообщение

    let tagifyInstance = null;
    const tagNames = <?php echo json_encode($tag_names); ?>;
    const adminTagNames = <?php echo json_encode($admin_tags_display); ?>;
    const coauthorNames = <?php echo json_encode($coauthor_names); ?>;

    // Обработка клика по редактируемым ячейкам
    document.querySelectorAll('.editable').forEach(cell => {
        cell.addEventListener('click', function() {
            console.log('Cell clicked:', this);

            const articleId = this.closest('tr').dataset.articleId;
            const field = this.dataset.field;

            // Извлекаем значение в зависимости от типа поля
            let value = '';
            if (field === 'tags' || field === 'coauthors' || field === 'admin_tags') {
                // Для тегов и соавторов извлекаем текст из всех бейджей
                const badges = this.querySelectorAll('.badge');
                const values = Array.from(badges).map(badge => badge.textContent.trim());
                if (field === 'admin_tags') {
                    // Для служебных тегов значения уже без префикса _admin_ (они отображаются без префикса)
                    value = values.join(', ');
                } else {
                    value = values.join(', ');
                }
            } else {
                // Для остальных полей берем textContent
                value = this.textContent.trim();
            }

            document.getElementById('editArticleId').value = articleId;
            document.getElementById('editField').value = field;

            // Определяем заголовок в зависимости от поля
            let label = '';
            switch(field) {
                case 'tags':
                    label = 'Теги';
                    break;
                case 'coauthors':
                    label = 'Соавторы';
                    break;
                case 'admin_tags':
                    label = 'Служебные теги';
                    break;
                case 'title':
                    label = 'Название';
                    break;
                case 'motto':
                    label = 'Девиз';
                    break;
            }
            document.getElementById('editLabel').textContent = label;

            // Показываем соответствующий элемент ввода
            const textarea = document.getElementById('editValue');
            const tagifyInput = document.getElementById('editTagifyInput');

            if (field === 'tags' || field === 'coauthors' || field === 'admin_tags') {
                // Для тегов и соавторов используем Tagify
                textarea.style.display = 'none';
                tagifyInput.style.display = 'block';

                // Уничтожаем предыдущий экземпляр Tagify
                if (tagifyInstance) {
                    tagifyInstance.destroy();
                }

                // Устанавливаем значение
                tagifyInput.value = value;

                // Инициализируем Tagify
                let whitelist, placeholder;
                if (field === 'tags') {
                    whitelist = tagNames;
                    placeholder = "Введите теги через запятую";
                } else if (field === 'coauthors') {
                    whitelist = coauthorNames;
                    placeholder = "Введите имена соавторов через запятую";
                } else if (field === 'admin_tags') {
                    whitelist = adminTagNames;
                    placeholder = "Введите служебные теги через запятую";
                }

                tagifyInstance = new Tagify(tagifyInput, {
                    whitelist: whitelist,
                    dropdown: {
                        maxItems: 20,
                        classname: "tags-look",
                        enabled: 0,
                        closeOnSelect: false
                    },
                    enforceWhitelist: false,
                    editTags: true,
                    duplicates: false,
                    placeholder: placeholder,
                    delimiters: ",",
                    pattern: /^.{1,}$/,
                    keepInvalidTags: false,
                    trim: true
                });
            } else {
                // Для остальных полей используем textarea
                textarea.style.display = 'block';
                tagifyInput.style.display = 'none';
                textarea.value = value;
            }

            const modal = new bootstrap.Modal(document.getElementById('editModal'));
            console.log('Modal created:', modal);
            modal.show();
        });
    });

    // Сохранение изменений
    document.getElementById('saveEdit').addEventListener('click', function() {
        const articleId = document.getElementById('editArticleId').value;
        const field = document.getElementById('editField').value;

        let value = '';
        if (field === 'tags' || field === 'coauthors' || field === 'admin_tags') {
            // Получаем значение из Tagify
            if (tagifyInstance) {
                const tagifyData = tagifyInstance.value;
                value = tagifyData.map(item => item.value).join(', ');
            }
        } else {
            // Получаем значение из textarea
            value = document.getElementById('editValue').value;
        }

        // Создаем FormData для отправки данных
        const formData = new FormData();
        formData.append('article_id', articleId);
        formData.append('field', field);
        formData.append('value', value);

        // Показываем индикатор загрузки
        const saveButton = document.getElementById('saveEdit');
        const originalText = saveButton.textContent;
        saveButton.disabled = true;
        saveButton.textContent = 'Сохранение...';

        fetch('../admin/update_article.php?v=' + Date.now(), {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                // Находим ячейку для обновления
                const cell = document.querySelector(`tr[data-article-id="${articleId}"] .editable[data-field="${field}"]`);
                if (cell) {
                    // Обновляем содержимое ячейки в зависимости от типа поля
                    if (field === 'tags') {
                        // Очищаем ячейку и добавляем новые бейджи для тегов
                        cell.innerHTML = '';
                        if (data.tags) {
                            const tags = data.tags.split(', ');
                            tags.forEach(tag => {
                                if (tag.trim() && !tag.trim().startsWith('_admin_')) {
                                    const badge = document.createElement('span');
                                    badge.className = 'badge bg-secondary me-1';
                                    badge.textContent = tag.trim();
                                    cell.appendChild(badge);
                                }
                            });
                        }
                    } else if (field === 'coauthors') {
                        // Очищаем ячейку и добавляем новые бейджи для соавторов
                        cell.innerHTML = '';
                        if (value) {
                            const coauthors = value.split(', ');
                            coauthors.forEach(coauthor => {
                                if (coauthor.trim()) {
                                    const badge = document.createElement('span');
                                    badge.className = 'badge bg-primary me-1';
                                    badge.textContent = coauthor.trim();
                                    cell.appendChild(badge);
                                }
                            });
                        }
                    } else if (field === 'admin_tags') {
                        // Очищаем ячейку и добавляем новые бейджи для служебных тегов
                        cell.innerHTML = '';
                        if (value) {
                            const adminTags = value.split(', ');
                            adminTags.forEach(tag => {
                                if (tag.trim()) {
                                    const badge = document.createElement('span');
                                    badge.className = 'badge bg-danger me-1';
                                    badge.textContent = tag.trim();
                                    cell.appendChild(badge);
                                }
                            });
                        }
                    } else {
                        // Для остальных полей просто обновляем textContent
                        cell.textContent = value;
                    }
                }

                // Закрываем модальное окно
                const modal = bootstrap.Modal.getInstance(document.getElementById('editModal'));
                modal.hide();

                // Перезагружаем страницу через 1 секунду
                setTimeout(() => {
                    location.reload();
                }, 1000);
            } else {
                alert('Ошибка при сохранении: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Ошибка при сохранении: ' + error.message);
        })
        .finally(() => {
            // Восстанавливаем кнопку
            saveButton.disabled = false;
            saveButton.textContent = originalText;
        });
    });

    // Обработка закрытия модального окна
    document.getElementById('editModal').addEventListener('hidden.bs.modal', function () {
        // Уничтожаем экземпляр Tagify при закрытии модального окна
        if (tagifyInstance) {
            tagifyInstance.destroy();
            tagifyInstance = null;
        }
    });

    // Обработка чекбокса "Скрыть"
    document.querySelectorAll('.hide-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const articleId = this.closest('tr').dataset.articleId;
            const hide = this.checked ? 1 : 0;

            fetch('/admin/update_article.php?v=' + Date.now(), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    article_id: articleId,
                    field: 'hide_from_list',
                    value: hide
                })
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    alert('Ошибка при сохранении: ' + data.message);
                    this.checked = !this.checked;
                }
            });
        });
    });

    // Инициализация Tagify для полей фильтрации
    const filterTagsInput = document.getElementById('filter_tags');
    const filterCoauthorsInput = document.getElementById('filter_coauthors');

    if (filterTagsInput) {
        new Tagify(filterTagsInput, {
            whitelist: <?php echo json_encode($tag_names); ?>,
            dropdown: {
                maxItems: 20,
                classname: "tags-look",
                enabled: 0,
                closeOnSelect: false
            },
            enforceWhitelist: false,
            editTags: true,
            duplicates: false,
            placeholder: "Введите теги через запятую...",
            delimiters: ",",
            pattern: /^.{1,}$/,
            keepInvalidTags: false,
            trim: true
        });
    }

    if (filterCoauthorsInput) {
        new Tagify(filterCoauthorsInput, {
            whitelist: <?php echo json_encode($coauthor_names); ?>,
            dropdown: {
                maxItems: 20,
                classname: "tags-look",
                enabled: 0,
                closeOnSelect: false
            },
            enforceWhitelist: false,
            editTags: true,
            duplicates: false,
            placeholder: "Введите соавторов через запятую...",
            delimiters: ",",
            pattern: /^.{1,}$/,
            keepInvalidTags: false,
            trim: true
        });
    }
});
</script>

    <!-- Bootstrap JS -->
    <script src="/js/bootstrap.bundle.min.js"></script>
    <!-- Tagify JS -->
    <script src="/tagify/tagify.js"></script>
    <script src="/tagify/tagify.polyfills.min.js"></script>
</body>
</html>
