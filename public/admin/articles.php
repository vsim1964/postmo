<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/functions.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';

if (!isAdmin()) {
    header('Location: ' . url('login.php'));
    exit;
}

$filter_tags = $_GET['filter_tags'] ?? '';
$filter_coauthors = $_GET['filter_coauthors'] ?? '';
$search = $_GET['search'] ?? '';

error_log("Filter tags: " . $filter_tags);
error_log("Filter coauthors: " . $filter_coauthors);
error_log("Search: " . $search);

/* Нормализация возможного JSON от Tagify к строке со значениями */
$normalize_tagify = static function ($raw) {
    if (empty($raw)) return '';
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $vals = array_column($decoded, 'value');
        $vals = array_filter(array_map('trim', $vals), fn($v) => $v !== '');
        return implode(',', $vals);
    }
    return $raw;
};

$filter_tags = $normalize_tagify($filter_tags);
$filter_coauthors = $normalize_tagify($filter_coauthors);

error_log("Processed filter tags: " . $filter_tags);
error_log("Processed filter coauthors: " . $filter_coauthors);

/* Отображение в полях без пробелов после запятых для стабильного парсинга Tagify */
$display_filter_tags = str_replace(', ', ',', $filter_tags);
$display_filter_coauthors = str_replace(', ', ',', $filter_coauthors);

/* Фильтры SQL */
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(a.title LIKE ? OR a.motto LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($filter_tags)) {
    $tag_conditions = [];
    foreach (explode(',', $filter_tags) as $tag_name) {
        $tag_name = trim($tag_name);
        if ($tag_name !== '') {
            $tag_conditions[] = "t.name = ?";
            $params[] = $tag_name;
        }
    }
    if ($tag_conditions) {
        $where_conditions[] = '(' . implode(' OR ', $tag_conditions) . ')';
    }
}

if (!empty($filter_coauthors)) {
    $coauthor_conditions = [];
    foreach (explode(',', $filter_coauthors) as $coauthor_name) {
        $coauthor_name = trim($coauthor_name);
        if ($coauthor_name !== '') {
            $coauthor_conditions[] = "c.name = ?";
            $params[] = $coauthor_name;
        }
    }
    if ($coauthor_conditions) {
        $where_conditions[] = '(' . implode(' OR ', $coauthor_conditions) . ')';
    }
}

$where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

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

/* Автодополнение */
$tag_names = $pdo->query("SELECT DISTINCT name FROM tags WHERE name NOT LIKE '_admin_%' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
$admin_tag_names = $pdo->query("SELECT DISTINCT name FROM tags WHERE name LIKE '_admin_%' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
$coauthor_names = $pdo->query("SELECT DISTINCT name FROM coauthors ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);

/* Служебные теги без префикса */
$admin_tags_display = array_map(fn($t) => str_replace('_admin_', '', $t), $admin_tag_names);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Управление статьями - <?= SITE_NAME ?></title>

    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <link href="../tagify/tagify.css" rel="stylesheet">

    <style>
        html.preload * { transition: none !important; }
        .modal { z-index: 1050; }
        .modal-backdrop { z-index: 1040; }
        .table-responsive { margin-top: 20px; }
        .editable { cursor: pointer; }
        .editable:hover { background-color: #f8f9fa; }
        .editable[data-field="tags"],
        .editable[data-field="coauthors"],
        .editable[data-field="admin_tags"] { position: relative; }
        .editable[data-field="tags"]:hover,
        .editable[data-field="coauthors"]:hover,
        .editable[data-field="admin_tags"]:hover { background-color: #e3f2fd; border-radius: 4px; }
        .editable[data-field="tags"]::after,
        .editable[data-field="coauthors"]::after,
        .editable[data-field="admin_tags"]::after {
            content: "✏️"; position: absolute; top: 2px; right: 2px; font-size: 12px; opacity: 0; transition: opacity 0.2s;
        }
        .editable[data-field="tags"]:hover::after,
        .editable[data-field="coauthors"]:hover::after,
        .editable[data-field="admin_tags"]:hover::after { opacity: 1; }
        .form-check { display: flex; justify-content: center; align-items: center; }
        .btn-sm { margin-right: 5px; }

        .container-fluid { padding: 20px; }
        .table { width: 100%; margin-bottom: 1rem; background-color: #fff; border-collapse: separate; border-spacing: 0; border: 1px solid #dee2e6; border-radius: 8px; overflow: hidden; }
        .table thead th { background-color: #f8f9fa; border-bottom: 2px solid #dee2e6; padding: 12px; font-weight: 600; color: #495057; text-align: left; }
        .table tbody td { padding: 12px; vertical-align: middle; border-bottom: 1px solid #dee2e6; line-height: 1.4; }
        .table tbody tr { height: 56px; }
        .table tbody tr:hover { background-color: #f8f9fa; }
        .table tbody tr:last-child td { border-bottom: none; }
        .badge { padding: 6px 10px; border-radius: 4px; font-weight: 500; margin: 2px; display: inline-block; min-height: 24px; }
        .badge.bg-primary { background-color: #e3f2fd !important; color: #1976d2 !important; }
        .badge.bg-secondary, .badge.bg-primary, .badge.bg-danger { white-space: nowrap; max-width: 240px; overflow: hidden; text-overflow: ellipsis; }
        .form-check-input { width: 20px; height: 20px; cursor: pointer; }
        h1 { color: #333; margin-bottom: 20px; font-weight: 600; }
        .tagify { width: 100%; --tag-bg: #e9ecef; --tag-hover: #dee2e6; --tag-text-color: #495057; --tag-remove-btn-color: #6c757d; }
        .tagify__dropdown { border: 1px solid #dee2e6; box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15); }
        .modal-body .tagify { margin-bottom: 10px; }
        .table tbody td:first-child a { color: #007bff; text-decoration: none; }
        .table tbody td:first-child a:hover { color: #0056b3; text-decoration: underline; }
    </style>

    <!-- Данные PHP → JS для автодополнений -->
    <script>
      window.__ARTICLES_DATA = {
        tagNames: <?= json_encode($tag_names, JSON_UNESCAPED_UNICODE) ?>,
        adminTagNames: <?= json_encode($admin_tags_display, JSON_UNESCAPED_UNICODE) ?>,
        coauthorNames: <?= json_encode($coauthor_names, JSON_UNESCAPED_UNICODE) ?>
      };
    </script>

    <!-- Библиотеки и ваш код с defer -->
    <script src="/js/bootstrap.bundle.min.js" defer></script>
    <script src="/tagify/tagify.polyfills.min.js" defer></script>
    <script src="/tagify/tagify.js" defer></script>
    <script src="../js/articles.js" defer></script>

    <!-- Маленький скрипт снятия блокировки переходов после полной загрузки -->
    <script>
      document.documentElement.classList.add('preload');
      window.addEventListener('load', function() {
        requestAnimationFrame(function(){ document.documentElement.classList.remove('preload'); });
      });
    </script>
</head>
<body>
<div class="container-fluid mt-4">
    <nav class="navbar navbar-expand-lg navbar-light bg-light mb-4">
        <div class="container-fluid">
            <span class="navbar-brand">Админ-панель</span>
            <div class="navbar-nav">
                <a class="nav-link active" href="articles.php"><i class="fas fa-newspaper"></i> Статьи</a>
                <a class="nav-link" href="tags.php"><i class="fas fa-tags"></i> Теги и соавторы</a>
            </div>
        </div>
    </nav>

    <h1>Управление статьями</h1>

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
                           value="<?= htmlspecialchars($display_filter_tags) ?>" placeholder="теги через запятую">
                </div>
                <div class="col-md-3">
                    <label for="filter_coauthors" class="form-label">Фильтр по соавторам</label>
                    <input type="text" name="filter_coauthors" id="filter_coauthors" class="form-control"
                           value="<?= htmlspecialchars($display_filter_coauthors) ?>" placeholder="соавторы через запятую">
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

    <div class="alert alert-info">
        Найдено статей: <strong><?= count($articles) ?></strong>
        <?php if (!empty($search) || !empty($filter_tags) || !empty($filter_coauthors)): ?>
            <br>
            <small class="text-muted">
                <?php if (!empty($search)): ?>Поиск: "<?= htmlspecialchars($search) ?>"<?php endif; ?>
                <?php if (!empty($filter_tags)): ?><?= !empty($search) ? ' | ' : '' ?>Теги: "<?= htmlspecialchars($filter_tags) ?>"<?php endif; ?>
                <?php if (!empty($filter_coauthors)): ?><?= (!empty($search) || !empty($filter_tags)) ? ' | ' : '' ?>Соавторы: "<?= htmlspecialchars($filter_coauthors) ?>"<?php endif; ?>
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
                    <td><a href="../article.php?id=<?= $article['id'] ?>" target="_blank" class="text-decoration-none"><?= $article['id'] ?></a></td>
                    <td class="editable" data-field="title"><?= htmlspecialchars($article['title']) ?></td>
                    <td class="editable" data-field="motto"><?= htmlspecialchars($article['motto']) ?></td>
                    <td class="editable" data-field="coauthors">
                        <?php
                        if (!empty($article['coauthors'])) {
                            foreach (explode(',', $article['coauthors']) as $coauthor) {
                                $coauthor = trim($coauthor);
                                if ($coauthor !== '') {
                                    echo '<span class="badge bg-primary me-1">' . htmlspecialchars($coauthor) . '</span>';
                                }
                            }
                        }
                        ?>
                    </td>
                    <td class="editable" data-field="tags">
                        <?php
                        if (!empty($article['tags'])) {
                            foreach (explode(',', $article['tags']) as $tag) {
                                $tag = trim($tag);
                                if ($tag !== '' && strpos($tag, '_admin_') !== 0) {
                                    echo '<span class="badge bg-secondary me-1">' . htmlspecialchars($tag) . '</span>';
                                }
                            }
                        }
                        ?>
                    </td>
                    <td class="editable" data-field="admin_tags">
                        <?php
                        if (!empty($article['tags'])) {
                            foreach (explode(',', $article['tags']) as $tag) {
                                $tag = trim($tag);
                                if ($tag !== '' && strpos($tag, '_admin_') === 0) {
                                    $tag_name = substr($tag, 7);
                                    echo '<span class="badge bg-danger me-1">' . htmlspecialchars($tag_name) . '</span>';
                                }
                            }
                        }
                        ?>
                    </td>
                    <td>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input hide-checkbox" <?= !empty($article['hide_from_list']) ? 'checked' : '' ?>>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Модалка -->
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Редактирование</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
            </div>
            <div class="modal-body">
                <form id="editForm">
                    <input type="hidden" id="editArticleId">
                    <input type="hidden" id="editField">
                    <div class="mb-3">
                        <label class="form-label" id="editLabel"></label>
                        <textarea class="form-control" id="editValue" rows="3" style="display:none;"></textarea>
                        <input type="text" class="form-control" id="editTagifyInput" style="display:none;">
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

</body>
</html>
