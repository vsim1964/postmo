<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/partials/modal-helper.php';

// Генерируем nonce для CSP
$nonce = base64_encode(random_bytes(16));

// Проверяем права доступа
checkAccess('admin');

try {
    // Если ID не указан, это создание новой статьи
    $id = isset($_GET['id']) ? Security::validateId($_GET['id']) : null;

    // Если ID указан, проверяем существование статьи
    if ($id) {
        Security::checkRecordExists($pdo, 'articles', $id);

        // Получаем статью
        $stmt = $pdo->prepare("SELECT * FROM articles WHERE id = ?");
        $stmt->execute([$id]);
        $article = $stmt->fetch();

        if (!$article) {
            throw new Exception("Статья не найдена", 404);
        }
    } else {
        // Для новой статьи создаем пустой массив
        $article = [
            'title' => '',
            'motto' => '',
            'content' => '',
            'main_image' => '',
            'hide_from_list' => 0
        ];
    }
} catch (Exception $e) {
    Security::handleError($e);
    exit;
}

// Получаем список соавторов для отображения
$stmt = $pdo->query("SELECT * FROM coauthors ORDER BY name");
$coauthors = $stmt->fetchAll();

// Получаем список имен соавторов для автодополнения
$coauthor_names = array_column($coauthors, 'name');

// Получаем список тегов для автодополнения
$stmt = $pdo->query("SELECT DISTINCT name FROM tags WHERE name NOT LIKE '_admin_%' ORDER BY name");
$regular_tag_names = $stmt->fetchAll(PDO::FETCH_COLUMN);

$stmt = $pdo->query("SELECT DISTINCT name FROM tags WHERE name LIKE '_admin_%' ORDER BY name");
$admin_tag_names = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Получаем выбранные теги для редактирования
$selected_tags = [];
$selected_admin_tags = [];
$selected_coauthors = [];
if ($id) {
    $stmt = $pdo->prepare("
        SELECT t.name
        FROM tags t
        JOIN article_tag at ON t.id = at.tag_id
        WHERE at.article_id = ? AND t.name NOT LIKE '_admin_%'
    ");
    $stmt->execute([$id]);
    $selected_tags = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Получаем служебные теги
    $stmt = $pdo->prepare("
        SELECT t.name
        FROM tags t
        JOIN article_tag at ON t.id = at.tag_id
        WHERE at.article_id = ? AND t.name LIKE '_admin_%'
    ");
    $stmt->execute([$id]);
    $selected_admin_tags = array_map(function($tag) {
        return str_replace('_admin_', '', $tag);
    }, $stmt->fetchAll(PDO::FETCH_COLUMN));

    // Получаем выбранных соавторов
    $stmt = $pdo->prepare("
        SELECT c.id, c.name, ac.mention_context
        FROM coauthors c
        JOIN article_coauthor ac ON c.id = ac.coauthor_id
        WHERE ac.article_id = ?
    ");
    $stmt->execute([$id]);
    $selected_coauthors_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Извлекаем только имена соавторов
    $selected_coauthors = array_column($selected_coauthors_data, 'name');
}

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $motto = $_POST['motto'] ?? '';
    $content = $_POST['content'] ?? '';
    $hide_from_list = isset($_POST['hide_from_list']) ? 1 : 0;

    // Обработка загрузки изображения
    $main_image = $article['main_image'] ?? null;
    if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === UPLOAD_ERR_OK) {
        require_once __DIR__ . '/../config/image_processor.php';
        $upload_dir = PUBLIC_PATH . '/uploads/';
        $result = processUploadedImage($_FILES['main_image'], $upload_dir, true);

        if ($result) {
            // Сохраняем только имя файла, путь будет добавляться при отображении
            $main_image = $result['filename'];
        }
    }

    if ($id) {
        // Редактирование
        $stmt = $pdo->prepare("UPDATE articles SET title = ?, motto = ?, content = ?, main_image = ?, hide_from_list = ? WHERE id = ?");
        $stmt->execute([$title, $motto, $content, $main_image, $hide_from_list, $id]);

        // Сохраняем уведомление в сессии
        require_once __DIR__ . '/partials/article_notifications.php';
        setArticleNotification('edit', $title);
    } else {
        // Создание
        $stmt = $pdo->prepare("INSERT INTO articles (title, motto, content, main_image, hide_from_list) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$title, $motto, $content, $main_image, $hide_from_list]);
        $id = $pdo->lastInsertId();

        // Сохраняем уведомление в сессии
        require_once __DIR__ . '/partials/article_notifications.php';
        setArticleNotification('create', $title);
    }

    // Обработка соавторов
    $pdo->prepare("DELETE FROM article_coauthor WHERE article_id = ?")->execute([$id]);
    if (!empty($_POST['coauthors'])) {
        $coauthor_names_post = [];

        // Пробуем декодировать JSON
        $coauthors_data = json_decode($_POST['coauthors'], true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($coauthors_data)) {
            // Если это JSON, извлекаем значения из объектов
            $coauthor_names_post = array_map(function($coauthor) {
                return trim($coauthor['value']);
            }, $coauthors_data);
        } else {
            // Если это не JSON, обрабатываем как обычную строку
            $coauthor_names_post = array_map('trim', explode(',', $_POST['coauthors']));
        }

        $coauthor_names_post = array_filter($coauthor_names_post); // Удаляем пустые значения
        $coauthor_names_post = array_unique($coauthor_names_post); // Удаляем дубликаты

        if (!empty($coauthor_names_post)) {
            // Подготавливаем запросы
            $stmt_coauthor = $pdo->prepare("INSERT IGNORE INTO coauthors (name) VALUES (?)");
            $stmt_link = $pdo->prepare("INSERT IGNORE INTO article_coauthor (article_id, coauthor_id) VALUES (?, ?)");

            foreach ($coauthor_names_post as $coauthor_name) {
                if (!empty($coauthor_name)) {
                    // Проверяем существование соавтора
                    $stmt = $pdo->prepare("SELECT id FROM coauthors WHERE name = ?");
                    $stmt->execute([$coauthor_name]);
                    $coauthor_id = $stmt->fetchColumn();

                    if (!$coauthor_id) {
                        // Создаем соавтора, если его нет
                        $stmt_coauthor->execute([$coauthor_name]);
                        $coauthor_id = $pdo->lastInsertId();
                    }

                    if ($coauthor_id) {
                        // Добавляем связь (IGNORE предотвратит дубли)
                        $stmt_link->execute([$id, $coauthor_id]);
                    }
                }
            }
        }
    }

    // Обработка тегов
    $pdo->prepare("DELETE FROM article_tag WHERE article_id = ?")->execute([$id]);
    if (!empty($_POST['tags'])) {
        $tag_names = [];

        // Пробуем декодировать JSON
        $tags_data = json_decode($_POST['tags'], true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($tags_data)) {
            // Если это JSON, извлекаем значения из объектов
            $tag_names = array_map(function($tag) {
                return trim($tag['value']);
            }, $tags_data);
        } else {
            // Если это не JSON, обрабатываем как обычную строку
            $tag_names = array_map('trim', explode(',', $_POST['tags']));
        }

        $tag_names = array_filter($tag_names); // Удаляем пустые значения
        $tag_names = array_unique($tag_names); // Удаляем дубликаты

        if (!empty($tag_names)) {
            // Сначала получаем все существующие теги
            $stmt = $pdo->prepare("SELECT id, name FROM tags WHERE name IN (" . str_repeat('?,', count($tag_names) - 1) . "?)");
            $stmt->execute($tag_names);
            $existing_tags = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

            // Подготавливаем запросы
            $stmt_tag = $pdo->prepare("INSERT IGNORE INTO tags (name) VALUES (?)");
            $stmt_link = $pdo->prepare("INSERT IGNORE INTO article_tag (article_id, tag_id) VALUES (?, ?)");

            foreach ($tag_names as $tag_name) {
                if (!empty($tag_name)) {
                    // Проверяем существование тега
                    $stmt = $pdo->prepare("SELECT id FROM tags WHERE name = ?");
                    $stmt->execute([$tag_name]);
                    $tag_id = $stmt->fetchColumn();

                    if (!$tag_id) {
                        // Создаем тег, если его нет
                        $stmt_tag->execute([$tag_name]);
                        $tag_id = $pdo->lastInsertId();
                    }

                    if ($tag_id) {
                        // Добавляем связь (IGNORE предотвратит дубли)
                        $stmt_link->execute([$id, $tag_id]);
                    }
                }
            }
        }
    }

    // Обработка служебных тегов
    if (isset($_POST['admin_tags']) && isAdmin()) {
        $admin_tags = json_decode($_POST['admin_tags'], true);
        if (is_array($admin_tags)) {
            foreach ($admin_tags as $tag) {
                $tag_name = trim($tag['value']);
                if (!empty($tag_name)) {
                    // Проверяем, не начинается ли тег уже с _admin_
                    if (strpos($tag_name, '_admin_') !== 0) {
                        $tag_name = '_admin_' . $tag_name;
                    }

                    // Проверяем существование тега
                    $stmt = $pdo->prepare("SELECT id FROM tags WHERE name = ?");
                    $stmt->execute([$tag_name]);
                    $tag = $stmt->fetch();

                    if (!$tag) {
                        // Создаем новый тег
                        $stmt = $pdo->prepare("INSERT INTO tags (name) VALUES (?)");
                        $stmt->execute([$tag_name]);
                        $tag_id = $pdo->lastInsertId();
                    } else {
                        $tag_id = $tag['id'];
                    }

                    // Создаем связь с статьей
                    $stmt = $pdo->prepare("INSERT IGNORE INTO article_tag (article_id, tag_id) VALUES (?, ?)");
                    $stmt->execute([$id, $tag_id]);
                }
            }
        }
    }

    // Обработка чекбокса noindex
    if (isset($_POST['noindex_checkbox']) && $_POST['noindex_checkbox'] == 'on') {
        // Проверяем существование тега _admin_noindex
        $stmt = $pdo->prepare("SELECT id FROM tags WHERE name = '_admin_noindex'");
        $stmt->execute();
        $noindex_tag = $stmt->fetch();

        if (!$noindex_tag) {
            // Создаем тег _admin_noindex
            $stmt = $pdo->prepare("INSERT INTO tags (name) VALUES ('_admin_noindex')");
            $stmt->execute();
            $noindex_tag_id = $pdo->lastInsertId();
        } else {
            $noindex_tag_id = $noindex_tag['id'];
        }

        // Добавляем связь с статьей
        $stmt = $pdo->prepare("INSERT IGNORE INTO article_tag (article_id, tag_id) VALUES (?, ?)");
        $stmt->execute([$id, $noindex_tag_id]);
    }

    // Вместо прямого перенаправления, выводим страницу с мета-тегом refresh
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Перенаправление...</title>
        <meta http-equiv="refresh" content="0;url=<?php echo url('article.php?id=' . $id); ?>">
    </head>
    <body>
        <p>Перенаправление...</p>
    </body>
    </html>
    <?php
    exit;
}

// Получаем выбранных соавторов и теги для редактирования
if ($id) {
    $stmt = $pdo->prepare("SELECT c.id, c.name, ac.mention_context FROM coauthors c JOIN article_coauthor ac ON c.id = ac.coauthor_id WHERE ac.article_id = ?");
    $stmt->execute([$id]);
    $selected_coauthors_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Извлекаем только имена соавторов
    $selected_coauthors = array_column($selected_coauthors_data, 'name');
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $id ? 'Редактирование статьи' : 'Новая статья' ?> - <?= SITE_NAME ?></title>
    <link rel="canonical" href="<?= canonical_url('article_edit.php', ['id' => $id]) ?>" />
    <meta name="description" content="Редактирование статьи в энциклопедии постмодерна">
    <!-- Добавляем CSP с nonce -->
    <meta http-equiv="Content-Security-Policy" content="script-src 'self' 'unsafe-inline' 'nonce-<?php echo $nonce; ?>' https://cdn.ckeditor.com; style-src 'self' 'unsafe-inline';">
    <!-- Bootstrap CSS -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="<?php echo url('css/bootstrap-icons.css'); ?>">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo url('css/style.css?v=' . time()); ?>">
    <link rel="stylesheet" href="<?php echo url('css/inline-styles.css?v=' . time()); ?>">
    <!-- Tagify CSS -->
    <link href="<?= url('tagify/tagify.css') ?>" rel="stylesheet">
    <style>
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
    </style>
    <!-- Используем CDN версию CKEditor с дополнительными плагинами -->
    <script src="https://cdn.ckeditor.com/ckeditor5/40.0.0/classic/ckeditor.js"></script>
    <script src="https://cdn.ckeditor.com/ckeditor5/40.0.0/classic/translations/ru.js"></script>


</head>
<body>
    <?php include __DIR__ . '/partials/header.php'; ?>

    <main class="main-content">
        <div class="container">
            <div class="row">
                <div class="col-md-8">
                    <h1><?= $id ? 'Редактирование' : 'Создание' ?> статьи</h1>

                    <form method="POST" enctype="multipart/form-data" class="mt-4">
                        <div class="mb-4">
                            <button type="submit" class="btn btn-primary">Сохранить</button>
                            <a href="<?= $id ? url('article.php?id=' . $id) : url('index.php') ?>" class="btn btn-secondary">Отмена</a>
                        </div>

                        <div class="mb-3">
                            <label for="title" class="form-label">Название статьи</label>
                            <input type="text" class="form-control" id="title" name="title"
                                   value="<?= htmlspecialchars($article['title'] ?? '') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="motto" class="form-label">Девиз статьи</label>
                            <input type="text" class="form-control" id="motto" name="motto"
                                   value="<?= htmlspecialchars($article['motto'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label for="main_image" class="form-label">Главная картинка (формат 16:9)</label>
                            <input type="file" class="form-control" id="main_image" name="main_image" accept="image/*">
                            <?php if (!empty($article['main_image'])): ?>
                                <div class="mt-2">
                                    <img src="<?= 'https://postmo.ru/' . (strpos($article['main_image'], 'uploads/') === 0 ? $article['main_image'] : 'uploads/' . $article['main_image']) ?>" alt="Текущая картинка" class="img-fluid" style="max-width: 300px;">
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="coauthors" class="form-label">Соавторы</label>
                            <input type="text" class="form-control" id="coauthors" name="coauthors"
                                   value="<?= htmlspecialchars(implode(', ', $selected_coauthors)) ?>"
                                   placeholder="Введите имена соавторов через запятую"
                                   list="coauthors-list">
                            <datalist id="coauthors-list">
                                <?php if (!empty($coauthor_names)): ?>
                                    <?php foreach ($coauthor_names as $coauthor): ?>
                                        <option value="<?= htmlspecialchars($coauthor) ?>">
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </datalist>
                            <div class="form-text">Введите имена соавторов через запятую</div>
                        </div>

                        <div class="mb-3">
                            <label for="tags" class="form-label">Теги</label>
                            <input type="text" class="form-control" id="tags" name="tags"
                                   value="<?= htmlspecialchars(implode(', ', $selected_tags)) ?>"
                                   placeholder="Введите теги через запятую"
                                   list="tags-list">
                            <datalist id="tags-list">
                                <?php if (!empty($regular_tag_names)): ?>
                                    <?php foreach ($regular_tag_names as $tag): ?>
                                        <option value="<?= htmlspecialchars($tag) ?>">
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </datalist>
                            <div class="form-text">Введите теги через запятую</div>
                        </div>

                        <?php if (isAdmin()): ?>
                        <div class="mb-3">
                            <label for="admin_tags" class="form-label">Служебные теги</label>
                            <input type="text" class="form-control" id="admin_tags" name="admin_tags"
                                   value="<?= htmlspecialchars(implode(', ', $selected_admin_tags)) ?>"
                                   placeholder="Введите служебные теги через запятую"
                                   list="admin-tags-list">
                            <datalist id="admin-tags-list">
                                <?php
                                if (!empty($admin_tag_names)) {
                                    $admin_tags = array_map(function($tag) {
                                        return str_replace('_admin_', '', $tag);
                                    }, array_filter($admin_tag_names, function($tag) {
                                        return strpos($tag, '_admin_') === 0;
                                    }));
                                    foreach ($admin_tags as $tag):
                                ?>
                                        <option value="<?= htmlspecialchars($tag) ?>">
                                <?php
                                    endforeach;
                                }
                                ?>
                            </datalist>
                            <div class="form-text">Эти теги будут видны только администраторам</div>
                        </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="hide_from_list" name="hide_from_list"
                                       <?= isset($article['hide_from_list']) && $article['hide_from_list'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="hide_from_list">
                                    Не показывать в списке статей
                                </label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="noindex_checkbox" name="noindex_checkbox">
                                <label class="form-check-label" for="noindex_checkbox">
                                    Исключить из индексации поисковиками
                                </label>
                                <div class="form-text">Добавит служебный тег "_admin_noindex" и meta robots="noindex"</div>
                            </div>
                        </div>



                        <div class="mb-3">
                            <label for="content" class="form-label">Содержание статьи</label>



                            <textarea class="form-control" id="content" name="content" rows="20"><?= htmlspecialchars($article['content'] ?? '') ?></textarea>
                            <div class="form-text">
                                <strong>Подсказки по редактированию:</strong><br>
                                <strong>Модальные ссылки:</strong> Для создания ссылки на другую статью во всплывающем окне используйте формат: <code>[modal:ID_статьи:текст_ссылки]</code><br>
                                Примеры: <code>[modal:288:Повелители хаоса]</code>, <code>[modal:278:историей России]</code><br>
                                <strong>HTML вставка:</strong> Используйте кнопку ниже для вставки HTML кода с форматированием
                            </div>

                            <!-- Кнопка для вставки HTML кода -->
                            <div class="mb-3">
                                <button type="button" class="btn btn-outline-secondary" id="insertHtmlBtn">
                                    <i class="bi bi-code-slash"></i> Вставить HTML код
                                </button>
                            </div>

                            <!-- Кнопка для вставки справки в модальном окне -->
                            <div class="form-text">

                                <strong>Модальная справка:</strong> Для создания ссылки на справку:
                                <code><a href="#" class="modal-link" data-file="modal-content.html" data-id="block1" data-prefetch="hover">Открыть блок 1</a></code><br>
                                a href="#" class="modal-link" data-file="modal-content.html" data-id="block1" data-prefetch="hover">Открыть блок 1</a<br>

                            </div>


                            <!-- Модальное окно для вставки HTML -->
                            <div class="modal fade" id="htmlModal" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Вставка HTML кода</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label for="htmlCode" class="form-label">HTML код:</label>
                                                <textarea class="form-control" id="htmlCode" rows="10" placeholder="Вставьте HTML код здесь..."></textarea>
                                            </div>
                                            <div class="mb-3">
                                                <label for="htmlLanguage" class="form-label">Тип вставки:</label>
                                                <select class="form-control" id="htmlLanguage">
                                                    <option value="html">Вставить как HTML</option>
                                                    <option value="code">Вставить как код</option>
                                                    <option value="css">CSS код</option>
                                                    <option value="javascript">JavaScript код</option>
                                                    <option value="php">PHP код</option>
                                                    <option value="sql">SQL код</option>
                                                    <option value="xml">XML код</option>
                                                    <option value="json">JSON код</option>
                                                    <option value="plaintext">Текст</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                                            <button type="button" class="btn btn-primary" id="insertHtmlConfirm">Вставить</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>



                        <div class="mb-4">
                            <button type="submit" class="btn btn-primary">Сохранить</button>
                            <a href="<?= $id ? url('article.php?id=' . $id) : url('index.php') ?>" class="btn btn-secondary">Отмена</a>
                        </div>
                    </form>
                </div>
                <div class="col-md-4">
                    <?php include __DIR__ . '/partials/sidebar.php'; ?>
                </div>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/partials/footer.php'; ?>

    <!-- Bootstrap Bundle with Popper -->
    <script src="<?= url('js/bootstrap.bundle.min.js') ?>"></script>
    <!-- Tagify JS -->
    <script src="<?= url('tagify/tagify.js') ?>"></script>
    <script src="<?= url('tagify/tagify.polyfills.min.js') ?>"></script>

    <!-- Инициализация CKEditor -->
    <script nonce="<?php echo $nonce; ?>">
        class MyUploadAdapter {
            constructor(loader) {
                this.loader = loader;
            }

            upload() {
                return this.loader.file
                    .then(file => {
                        const data = new FormData();
                        data.append('upload', file);

                        return fetch('<?= url('upload.php') ?>', {
                            method: 'POST',
                            body: data
                        })
                        .then(response => response.json())
                        .then(response => {
                            if (response.uploaded) {
                                return {
                                    default: response.url
                                };
                            } else {
                                throw new Error(response.error.message);
                            }
                        });
                    });
            }

            abort() {
                // Отмена загрузки
            }
        }

        function MyCustomUploadAdapterPlugin(editor) {
            editor.plugins.get('FileRepository').createUploadAdapter = (loader) => {
                return new MyUploadAdapter(loader);
            };
        }



        ClassicEditor
            .create(document.querySelector('#content'), {
                language: 'ru',
                heading: {
                    options: [
                        { model: 'paragraph', title: 'Параграф', class: 'ck-heading_paragraph' },
                        { model: 'heading1', view: 'h1', title: 'Основной заголовок', class: 'ck-heading_heading1' },
                        { model: 'heading2', view: 'h2', title: 'Заголовок 2', class: 'ck-heading_heading2' },
                        { model: 'heading3', view: 'h3', title: 'Заголовок 3', class: 'ck-heading_heading3' },
                        { model: 'heading4', view: 'h4', title: 'Подзаголовок', class: 'ck-heading_heading4' }
                    ]
                },
                extraPlugins: [MyCustomUploadAdapterPlugin],
                toolbar: [
                    'heading',
                    '|',
                    'bold',
                    'italic',
                    '|',
                    'link',
                    'bulletedList',
                    'numberedList',
                    '|',
                    'imageUpload',
                    'blockQuote',
                    'insertTable',
                    '|',
                    'undo',
                    'redo'
                ],
                // Разрешаем HTML теги включая iframe
                htmlSupport: {
                    allow: [
                        {
                            name: /^(div|p|h1|h2|h3|h4|h5|h6|ul|ol|li|strong|em|u|s|sub|sup|br|hr|blockquote|pre|code|table|thead|tbody|tr|td|th|img|a|iframe)$/,
                            styles: true,
                            attributes: true,
                            classes: true
                        }
                    ]
                }
            })
            .then(editor => {
                // Сохраняем ссылку на редактор
                window.ckEditor = editor;

                // Обработчик для кнопки вставки HTML
                const insertHtmlBtn = document.getElementById('insertHtmlBtn');
                if (insertHtmlBtn) {
                    insertHtmlBtn.addEventListener('click', function() {
                        const modal = new bootstrap.Modal(document.getElementById('htmlModal'));
                        modal.show();
                    });
                }

                // Обработчик для подтверждения вставки HTML
                const insertHtmlConfirm = document.getElementById('insertHtmlConfirm');
                if (insertHtmlConfirm) {
                    insertHtmlConfirm.addEventListener('click', function() {
                        const htmlCode = document.getElementById('htmlCode').value;
                        const language = document.getElementById('htmlLanguage').value;

                        if (htmlCode.trim()) {
                            let codeHtml;
                            if (htmlCode.includes('<iframe')) {
                                // Для iframe создаем div с iframe внутри
                                const iframeMatch = htmlCode.match(/<iframe[^>]*src="([^"]*)"[^>]*>/);
                                if (iframeMatch) {
                                    const src = iframeMatch[1];
                                    codeHtml = `<div class="iframe-container" style="margin: 1rem 0; padding: 1rem; background: #f8f9fa; border-radius: 8px; border: 1px solid #dee2e6;">
                                        <p><strong>Встроенный контент:</strong></p>
                                        <div style="text-align: center;">
                                            <a href="${src}" target="_blank" class="btn btn-primary">Открыть в новой вкладке</a>
                                        </div>
                                        <div style="margin-top: 1rem; padding: 1rem; background: #e9ecef; border-radius: 4px; font-family: monospace; font-size: 0.9rem; overflow-x: auto;">
                                            <strong>HTML код:</strong><br>
                                            ${htmlCode.replace(/</g, '&lt;').replace(/>/g, '&gt;')}
                                        </div>
                                    </div>`;
                                } else {
                                    codeHtml = `<div class="iframe-container" style="margin: 1rem 0; padding: 1rem; background: #f8f9fa; border-radius: 8px; border: 1px solid #dee2e6;">
                                        <p><strong>Встроенный контент:</strong></p>
                                        <div style="margin-top: 1rem; padding: 1rem; background: #e9ecef; border-radius: 4px; font-family: monospace; font-size: 0.9rem; overflow-x: auto;">
                                            ${htmlCode.replace(/</g, '&lt;').replace(/>/g, '&gt;')}
                                        </div>
                                    </div>`;
                                }
                                                        } else if (language === 'html') {
                                // Вставить как HTML
                                codeHtml = htmlCode;
                            } else {
                                // Вставить как код
                                codeHtml = `<pre><code class="language-${language}">${htmlCode.replace(/</g, '&lt;').replace(/>/g, '&gt;')}</code></pre>`;
                            }

                            try {
                                // Используем model.change для всех типов вставки
                                editor.model.change(writer => {
                                    const insertPosition = editor.model.document.selection.getFirstPosition();
                                    const viewFragment = editor.data.processor.toView(codeHtml);
                                    const modelFragment = editor.data.toModel(viewFragment);
                                    editor.model.insertContent(modelFragment, insertPosition);
                                });
                            } catch (error) {
                                console.error('Ошибка при вставке:', error);
                            }

                            // Закрываем модальное окно
                            const modal = bootstrap.Modal.getInstance(document.getElementById('htmlModal'));
                            modal.hide();

                            // Очищаем поле
                            document.getElementById('htmlCode').value = '';
                        }
                    });
                }
            })
            .catch(error => {
                console.error(error);
            });
    </script>
    <script nonce="<?php echo $nonce; ?>">
    document.addEventListener('DOMContentLoaded', function() {
        // Инициализация Tagify для обычных тегов
        const input = document.querySelector('input[name="tags"]');
        const tagify = new Tagify(input, {
            whitelist: <?php echo json_encode($regular_tag_names); ?>,
            dropdown: {
                maxItems: 20,
                classname: "tags-look",
                enabled: 0,
                closeOnSelect: false
            },
            enforceWhitelist: false,
            editTags: true,
            duplicates: false,
            placeholder: "Введите теги через запятую",
            delimiters: ",", // Разделитель - запятая
            pattern: /^.{1,}$/, // Минимум 1 символ
            keepInvalidTags: false, // Не сохранять невалидные теги
            trim: true // Убирать пробелы
        });

        // Инициализация Tagify для служебных тегов
        const adminInput = document.querySelector('input[name="admin_tags"]');
        if (adminInput) {
            const adminTagify = new Tagify(adminInput, {
                whitelist: <?php
                    // Подготавливаем список служебных тегов без префикса для отображения
                    $admin_tags = array_map(function($tag) {
                        return str_replace('_admin_', '', $tag);
                    }, $admin_tag_names);
                    echo json_encode($admin_tags);
                ?>,
                dropdown: {
                    maxItems: 20,
                    classname: "tags-look",
                    enabled: 0,
                    closeOnSelect: false
                },
                enforceWhitelist: false,
                editTags: true,
                duplicates: false,
                placeholder: "Введите служебные теги через запятую",
                delimiters: ",", // Разделитель - запятая
                pattern: /^.{1,}$/, // Минимум 1 символ
                keepInvalidTags: false, // Не сохранять невалидные теги
                trim: true, // Убирать пробелы
                transformTag: function(tagData) {
                    // При сохранении добавляем префикс, если его нет
                    if (tagData.value && !tagData.value.startsWith('_admin_')) {
                        tagData.value = '_admin_' + tagData.value;
                    }
                }
            });
        }

        // Инициализация Tagify для соавторов
        const coauthorsInput = document.querySelector('input[name="coauthors"]');
        if (coauthorsInput) {
            const coauthorsTagify = new Tagify(coauthorsInput, {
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
                placeholder: "Введите имена соавторов через запятую",
                delimiters: ",", // Разделитель - запятая
                pattern: /^.{1,}$/, // Минимум 1 символ
                keepInvalidTags: false, // Не сохранять невалидные теги
                trim: true // Убирать пробелы
            });
        }
    });
    </script>
            <script nonce="<?php echo $nonce; ?>">
        document.addEventListener('DOMContentLoaded', function() {
            // Инициализация всех ссылок
            const links = document.querySelectorAll('a');
            links.forEach(link => {
                link.addEventListener('click', function(e) {
                    // Проверяем, является ли ссылка внутренней
                    if (this.href && this.href.startsWith(window.location.origin)) {
                        e.preventDefault();
                        window.location.href = this.href;
                    }
                });
            });
        });
    </script>
</body>
</html>
