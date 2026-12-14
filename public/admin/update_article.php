<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/functions.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';

// Проверка подключения к базе данных
if (!isset($pdo)) {
    error_log("Database connection failed in update_article.php");
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Ошибка подключения к базе данных']);
    exit;
}

// Проверка авторизации администратора
if (!isAdmin()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
    exit;
}

// Получаем данные из POST запроса
$input = file_get_contents('php://input');
$json_data = json_decode($input, true);

if ($json_data) {
    // Данные пришли в формате JSON
    $article_id = $json_data['article_id'] ?? null;
    $field = $json_data['field'] ?? null;
    $value = $json_data['value'] ?? null;
} else {
    // Данные пришли в формате FormData
    $article_id = $_POST['article_id'] ?? null;
    $field = $_POST['field'] ?? null;
    $value = $_POST['value'] ?? null;
}

// Отладочная информация
error_log("Update article: article_id=$article_id, field=$field, value=$value");

if (!$article_id || !$field) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Не указаны необходимые параметры']);
    exit;
}

try {
    // Обновляем данные в зависимости от поля
    if ($field === 'tags') {
        try {
            // Начинаем транзакцию
            $pdo->beginTransaction();

            // Удаляем старые теги (только обычные, не служебные)
            $stmt = $pdo->prepare("DELETE FROM article_tag WHERE article_id = ? AND tag_id IN (SELECT id FROM tags WHERE name NOT LIKE '_admin_%')");
            $stmt->execute([$article_id]);
            error_log("Deleted old tags for article $article_id");

            // Очищаем и разбиваем теги
            $tags = array_filter(array_map('trim', explode(',', $value)));
            error_log("Processing tags: " . implode(', ', $tags));

            // Подготавливаем запросы
            $checkTagStmt = $pdo->prepare("SELECT id FROM tags WHERE name = ?");
            $insertTagStmt = $pdo->prepare("INSERT INTO tags (name) VALUES (?)");
            $linkTagStmt = $pdo->prepare("INSERT INTO article_tag (article_id, tag_id) VALUES (?, ?)");

            foreach ($tags as $tag) {
                if (!empty($tag)) {
                    // Проверяем существование тега
                    $checkTagStmt->execute([$tag]);
                    $tag_id = $checkTagStmt->fetchColumn();

                    if (!$tag_id) {
                        // Создаем новый тег
                        $insertTagStmt->execute([$tag]);
                        $tag_id = $pdo->lastInsertId();
                        error_log("Created new tag: '$tag' with id $tag_id");
                    }

                    // Связываем статью с тегом
                    $linkTagStmt->execute([$article_id, $tag_id]);
                    error_log("Linked article $article_id with tag $tag_id");
                }
            }

            // Получаем обновленный список тегов
            $getTagsStmt = $pdo->prepare("
                SELECT GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR ', ')
                FROM article_tag at
                JOIN tags t ON at.tag_id = t.id
                WHERE at.article_id = ?
            ");
            $getTagsStmt->execute([$article_id]);
            $updated_tags = $getTagsStmt->fetchColumn();
            error_log("Updated tags for article $article_id: " . $updated_tags);

            // Завершаем транзакцию
            $pdo->commit();

            // Возвращаем успешный ответ
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Теги успешно обновлены',
                'tags' => $updated_tags
            ]);
            exit;
        } catch (Exception $e) {
            // Откатываем транзакцию в случае ошибки
            $pdo->rollBack();
            error_log("Error updating tags: " . $e->getMessage());
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Ошибка при обновлении тегов: ' . $e->getMessage()
            ]);
            exit;
        }
    } elseif ($field === 'admin_tags') {
        try {
            // Начинаем транзакцию
            $pdo->beginTransaction();

            // Удаляем старые служебные теги
            $stmt = $pdo->prepare("DELETE FROM article_tag WHERE article_id = ? AND tag_id IN (SELECT id FROM tags WHERE name LIKE '_admin_%')");
            $stmt->execute([$article_id]);
            error_log("Deleted old admin tags for article $article_id");

            // Очищаем и разбиваем служебные теги
            $admin_tags = array_filter(array_map('trim', explode(',', $value)));
            error_log("Processing admin tags: " . implode(', ', $admin_tags));

            // Подготавливаем запросы
            $checkTagStmt = $pdo->prepare("SELECT id FROM tags WHERE name = ?");
            $insertTagStmt = $pdo->prepare("INSERT INTO tags (name) VALUES (?)");
            $linkTagStmt = $pdo->prepare("INSERT INTO article_tag (article_id, tag_id) VALUES (?, ?)");

            foreach ($admin_tags as $tag) {
                if (!empty($tag)) {
                    // Добавляем префикс, если его нет
                    if (!str_starts_with($tag, '_admin_')) {
                        $tag = '_admin_' . $tag;
                    }

                    // Проверяем существование тега
                    $checkTagStmt->execute([$tag]);
                    $tag_id = $checkTagStmt->fetchColumn();

                    if (!$tag_id) {
                        // Создаем новый тег
                        $insertTagStmt->execute([$tag]);
                        $tag_id = $pdo->lastInsertId();
                        error_log("Created new admin tag: '$tag' with id $tag_id");
                    }

                    // Связываем статью с тегом
                    $linkTagStmt->execute([$article_id, $tag_id]);
                    error_log("Linked article $article_id with admin tag $tag_id");
                }
            }

            // Завершаем транзакцию
            $pdo->commit();
            error_log("Admin tags updated successfully for article $article_id");
        } catch (Exception $e) {
            // Откатываем транзакцию в случае ошибки
            $pdo->rollBack();
            error_log("Error updating admin tags: " . $e->getMessage());
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Ошибка при обновлении служебных тегов: ' . $e->getMessage()
            ]);
            exit;
        }
    } elseif ($field === 'coauthors') {
        // Удаляем старых соавторов
        $stmt = $pdo->prepare("DELETE FROM article_coauthor WHERE article_id = ?");
        $stmt->execute([$article_id]);
        error_log("Deleted old coauthors for article $article_id");

        // Добавляем новых соавторов
        $coauthors = array_map('trim', explode(',', $value));
        foreach ($coauthors as $coauthor) {
            if (!empty($coauthor)) {
                // Проверяем существование соавтора
                $stmt = $pdo->prepare("SELECT id FROM coauthors WHERE name = ?");
                $stmt->execute([$coauthor]);
                $coauthor_id = $stmt->fetchColumn();

                if (!$coauthor_id) {
                    // Создаем нового соавтора
                    $stmt = $pdo->prepare("INSERT INTO coauthors (name) VALUES (?)");
                    $stmt->execute([$coauthor]);
                    $coauthor_id = $pdo->lastInsertId();
                    error_log("Created new coauthor: $coauthor with id $coauthor_id");
                }

                // Связываем статью с соавтором
                $stmt = $pdo->prepare("INSERT INTO article_coauthor (article_id, coauthor_id) VALUES (?, ?)");
                $stmt->execute([$article_id, $coauthor_id]);
                error_log("Linked article $article_id with coauthor $coauthor_id");
            }
        }
    } else {
        // Обновляем другие поля
        $stmt = $pdo->prepare("UPDATE articles SET $field = ? WHERE id = ?");
        $stmt->execute([$value, $article_id]);
        error_log("Updated article $article_id field $field to $value");
    }

    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Ошибка базы данных: ' . $e->getMessage()]);
}
?>
