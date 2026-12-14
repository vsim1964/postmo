<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

// Инициализация сессии
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Отладочный код
echo "<!-- Debug: Session data = " . print_r($_SESSION, true) . " -->\n";

// Получаем список соавторов
$stmt = $pdo->query("SELECT * FROM coauthors ORDER BY name");
$coauthors = $stmt->fetchAll();

// Получаем список тегов
$stmt = $pdo->query("SELECT * FROM tags ORDER BY name");
$tags = $stmt->fetchAll();

// Определяем текущую страницу
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="card mb-4">
    <div class="card-body">
        <?php if (isAdmin()): ?>
            <a href="<?= url('article_edit.php') ?>" class="btn btn-primary w-100 mb-3">
                <i class="bi bi-plus-circle"></i> Создать статью
            </a>
            <a href="<?= url('admin/articles.php') ?>" class="btn btn-success w-100 mb-3">
                <i class="bi bi-gear"></i> Управление статьями
            </a>
        <?php endif; ?>
        <form action="<?= url('index.php') ?>" method="GET" class="mb-3">
            <div class="input-group">
                <input type="text" class="form-control" name="q" placeholder="Поиск по сайту...">
                <button class="btn btn-primary" type="submit">
                    <i class="bi bi-search"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<?php if (isAdmin()): ?>
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="card-title mb-0">Служебные теги</h5>
        </div>
        <div class="card-body">
            <?php
            $stmt = $pdo->query("
                SELECT
                    MIN(t.id) as id,
                    CONCAT(REPLACE(t.name, '_admin_', ''), ' ') as tag_name,
                    COUNT(at.article_id) as article_count
                FROM tags t
                LEFT JOIN article_tag at ON t.id = at.tag_id
                WHERE t.name LIKE '_admin_%'
                GROUP BY REPLACE(t.name, '_admin_', '')
                ORDER BY article_count DESC
            ");
            $admin_tags = $stmt->fetchAll();

            if (empty($admin_tags)): ?>
                <div class="text-muted">Нет служебных тегов</div>
            <?php else:
                foreach ($admin_tags as $tag):
            ?>
                <a href="<?php echo url('tag.php?id=' . $tag['id']); ?>" class="badge bg-secondary text-decoration-none me-1 mb-1">
                    <?php echo htmlspecialchars(trim($tag['tag_name'])); ?>
                    <span class="badge bg-light text-dark"><?php echo $tag['article_count']; ?></span>
                </a>
            <?php
                endforeach;
            endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if (isAdmin()): ?>
<div class="card mb-4">
    <div class="card-header">
        <h5 class="card-title mb-0">Повелители хаоса</h5>
    </div>
    <div class="card-body">
        <a href="<?= url('/books/') ?>" class="bg-light p-2 text-decoration-none card-body-link mb-2">
           Books
        </a>    
        <a href="<?= url('article.php?id=526') ?>" class="bg-light p-2 text-decoration-none card-body-link mb-2">
           Обзор тезисов
        </a>
        <a href="<?= url('article.php?id=582') ?>" class="bg-light p-2 text-decoration-none card-body-link mb-2">
            - Макроистория мира
        </a>        
    </div>
</div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-header">
        <h5 class="card-title mb-0">Теги</h5>
    </div>
    <div class="card-body">
        <?php
        $stmt = $pdo->query("
            SELECT t.*, COUNT(at.article_id) as article_count
            FROM tags t
            LEFT JOIN article_tag at ON t.id = at.tag_id
            WHERE t.name NOT LIKE '_admin_%'
            GROUP BY t.id
            ORDER BY article_count DESC
        ");
        $tags = $stmt->fetchAll();

        foreach ($tags as $tag):
        ?>
            <a href="<?php echo url('tag.php?id=' . $tag['id']); ?>" class="badge bg-secondary text-decoration-none me-1 mb-1">
                <?php echo htmlspecialchars($tag['name']); ?>
                <span class="badge bg-light text-dark"><?php echo $tag['article_count']; ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">
        <h5 class="card-title mb-0">Соавторы</h5>
    </div>
    <div class="card-body">
        <?php
        $stmt = $pdo->query("
            SELECT c.*, COUNT(ac.article_id) as article_count
            FROM coauthors c
            LEFT JOIN article_coauthor ac ON c.id = ac.coauthor_id
            GROUP BY c.id
            ORDER BY article_count DESC, c.name ASC
        ");
        $coauthors = $stmt->fetchAll();

        if (empty($coauthors)): ?>
            <div class="text-muted">Нет соавторов</div>
        <?php else: ?>
            <div class="coauthors-list">
                <?php foreach ($coauthors as $coauthor): ?>
                    <a href="<?php echo url('coauthor.php?id=' . $coauthor['id']); ?>"
                       class="d-flex justify-content-between align-items-center text-decoration-none mb-2 p-2 rounded bg-light text-danger">
                        <span><?php echo htmlspecialchars($coauthor['name']); ?></span>
                        <span class="badge bg-primary"><?php echo $coauthor['article_count']; ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="cover-image-wrapper">
        <img src="<?= url('uploads/cover.png') ?>" alt="Cover" class="img-fluid">
    </div>
</div>

<?php if (isAdmin()): ?>
<div class="card mt-4">
    <div class="card-body">
        <h5 class="card-title">Управление тегами</h5>
        <form action="<?= url('delete_tag.php') ?>" method="POST" class="mb-3">
            <div class="input-group">
                <select class="form-select" name="id" required>
                    <option value="">Выберите тег для удаления</option>
                    <?php foreach ($tags as $tag): ?>
                        <option value="<?= $tag['id'] ?>"><?= htmlspecialchars($tag['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-danger" type="submit">
                    <i class="bi bi-trash"></i> Удалить
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card mt-4">
    <div class="card-body">
        <h5 class="card-title">Управление соавторами</h5>
        <form action="<?= url('delete_coauthor.php') ?>" method="POST" class="mb-3">
            <div class="input-group">
                <select class="form-select" name="id" required>
                    <option value="">Выберите соавтора для удаления</option>
                    <?php foreach ($coauthors as $coauthor): ?>
                        <option value="<?= $coauthor['id'] ?>"><?= htmlspecialchars($coauthor['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-danger" type="submit">
                    <i class="bi bi-trash"></i> Удалить
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Подключаем JavaScript Bootstrap -->
<script src="<?= url('js/bootstrap.bundle.min.js') ?>"></script>
