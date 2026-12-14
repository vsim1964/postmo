<?php
require_once '../../config/config.php';
require_once '../../config/functions.php';
require_once '../../config/auth.php';
require_once '../../config/database.php';

// Проверка прав администратора
if (!isAdmin()) {
    header('Location: ../login.php');
    exit;
}

// Получение параметров фильтрации
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'name_asc';

// Подготовка SQL запроса
$where_conditions = [];
$params = [];

// Фильтр по типу
if ($filter === 'tags') {
    $where_conditions[] = "t.name NOT LIKE '_admin_%'";
} elseif ($filter === 'coauthors') {
    $where_conditions[] = "t.name LIKE '_admin_%'";
}

// Поиск по названию
if (!empty($search)) {
    $where_conditions[] = "t.name LIKE ?";
    $params[] = "%$search%";
}

// Исключаем служебные теги из всех запросов
$where_conditions[] = "t.name NOT LIKE '_admin_%'";

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Сортировка
$order_clause = match($sort) {
    'name_desc' => 'ORDER BY t.name DESC',
    'count_asc' => 'ORDER BY article_count ASC',
    'count_desc' => 'ORDER BY article_count DESC',
    default => 'ORDER BY t.name ASC'
};

// SQL запрос для получения тегов с количеством статей
$sql = "
    SELECT
        t.id,
        t.name,
        t.created_at,
        COUNT(at.article_id) as article_count
    FROM tags t
    LEFT JOIN article_tag at ON t.id = at.tag_id
    $where_clause
    GROUP BY t.id, t.name, t.created_at
    $order_clause
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tags = $stmt->fetchAll(PDO::FETCH_ASSOC);

// SQL запрос для получения соавторов с количеством статей
$coauthors_sql = "
    SELECT
        c.id,
        c.name,
        c.description,
        c.created_at,
        COUNT(ac.article_id) as article_count
    FROM coauthors c
    LEFT JOIN article_coauthor ac ON c.id = ac.coauthor_id
    " . (!empty($search) ? "WHERE c.name LIKE ?" : "") . "
    GROUP BY c.id, c.name, c.description, c.created_at
    " . ($sort === 'name_desc' ? 'ORDER BY c.name DESC' : 'ORDER BY c.name ASC') . "
";

$coauthors_stmt = $pdo->prepare($coauthors_sql);
$coauthors_params = !empty($search) ? ["%$search%"] : [];
$coauthors_stmt->execute($coauthors_params);
$coauthors = $coauthors_stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Управление тегами и соавторами";
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - <?= SITE_NAME ?></title>
    <!-- Bootstrap CSS -->
    <link href="/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="/css/style.css">
    <style>
        .nav-tabs .nav-link {
            color: #495057;
        }
        .nav-tabs .nav-link.active {
            color: #007bff;
            font-weight: 600;
        }
        .table-responsive {
            margin-top: 20px;
        }
        .badge {
            padding: 6px 10px;
            border-radius: 4px;
            font-weight: 500;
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
                <a class="nav-link" href="articles.php">
                    <i class="fas fa-newspaper"></i> Статьи
                </a>
                <a class="nav-link active" href="tags.php">
                    <i class="fas fa-tags"></i> Теги и соавторы
                </a>
            </div>
        </div>
    </nav>

    <h1 class="h3 mb-4">Управление тегами и соавторами</h1>

    <!-- Фильтры и поиск -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label for="filter" class="form-label">Фильтр</label>
                    <select name="filter" id="filter" class="form-select">
                        <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>Все</option>
                        <option value="tags" <?= $filter === 'tags' ? 'selected' : '' ?>>Теги</option>
                        <option value="coauthors" <?= $filter === 'coauthors' ? 'selected' : '' ?>>Соавторы</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="search" class="form-label">Поиск</label>
                    <input type="text" name="search" id="search" class="form-control"
                           value="<?= htmlspecialchars($search) ?>" placeholder="Поиск по названию...">
                </div>
                <div class="col-md-3">
                    <label for="sort" class="form-label">Сортировка</label>
                    <select name="sort" id="sort" class="form-select">
                        <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>По названию (А-Я)</option>
                        <option value="name_desc" <?= $sort === 'name_desc' ? 'selected' : '' ?>>По названию (Я-А)</option>
                        <option value="count_desc" <?= $sort === 'count_desc' ? 'selected' : '' ?>>По количеству (убывание)</option>
                        <option value="count_asc" <?= $sort === 'count_asc' ? 'selected' : '' ?>>По количеству (возрастание)</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">&nbsp;</label>
                    <button type="submit" class="btn btn-primary w-100">Применить</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Теги -->
    <?php if ($filter === 'all' || $filter === 'tags'): ?>
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Теги (<?= count($tags) ?>)</h5>
        </div>
        <div class="card-body">
            <?php if (empty($tags)): ?>
                <p class="text-muted">Теги не найдены</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Название</th>
                                <th>Количество статей</th>
                                <th>Дата создания</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tags as $tag): ?>
                            <tr>
                                <td><?= $tag['id'] ?></td>
                                <td>
                                    <span class="badge bg-primary"><?= htmlspecialchars($tag['name']) ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?= $tag['article_count'] ?></span>
                                </td>
                                <td><?= date('d.m.Y H:i', strtotime($tag['created_at'])) ?></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-danger"
                                            onclick="deleteTag(<?= $tag['id'] ?>, '<?= htmlspecialchars($tag['name']) ?>')">
                                        Удалить
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Соавторы -->
    <?php if ($filter === 'all' || $filter === 'coauthors'): ?>
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Соавторы (<?= count($coauthors) ?>)</h5>
        </div>
        <div class="card-body">
            <?php if (empty($coauthors)): ?>
                <p class="text-muted">Соавторы не найдены</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Имя</th>
                                <th>Описание</th>
                                <th>Количество статей</th>
                                <th>Дата создания</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($coauthors as $coauthor): ?>
                            <tr>
                                <td><?= $coauthor['id'] ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($coauthor['name']) ?></strong>
                                </td>
                                <td>
                                    <?php if (!empty($coauthor['description'])): ?>
                                        <small class="text-muted"><?= htmlspecialchars(substr($coauthor['description'], 0, 100)) ?>...</small>
                                    <?php else: ?>
                                        <span class="text-muted">Нет описания</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?= $coauthor['article_count'] ?></span>
                                </td>
                                <td><?= date('d.m.Y H:i', strtotime($coauthor['created_at'])) ?></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary me-1"
                                            onclick="editCoauthor(<?= $coauthor['id'] ?>)">
                                        Редактировать
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger"
                                            onclick="deleteCoauthor(<?= $coauthor['id'] ?>, '<?= htmlspecialchars($coauthor['name']) ?>')">
                                        Удалить
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script src="/js/bootstrap.bundle.min.js"></script>
<script>
function deleteTag(tagId, tagName) {
    if (confirm(`Вы уверены, что хотите удалить тег "${tagName}"?`)) {
        // Здесь будет AJAX запрос для удаления тега
        console.log('Удаление тега:', tagId);
    }
}

function deleteCoauthor(coauthorId, coauthorName) {
    if (confirm(`Вы уверены, что хотите удалить соавтора "${coauthorName}"?`)) {
        // Здесь будет AJAX запрос для удаления соавтора
        console.log('Удаление соавтора:', coauthorId);
    }
}

function editCoauthor(coauthorId) {
    // Здесь будет открытие модального окна для редактирования
    console.log('Редактирование соавтора:', coauthorId);
}
</script>

</body>
</html>
