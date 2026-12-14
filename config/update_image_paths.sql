-- Обновление путей к изображениям в базе данных
UPDATE articles
SET main_image = REPLACE(REPLACE(main_image, '/uploads/', ''), 'uploads/', 'uploads/')
WHERE main_image LIKE '%uploads/%';

-- Добавляем префикс uploads/ к путям, где его нет
UPDATE articles
SET main_image = CONCAT('uploads/', main_image)
WHERE main_image NOT LIKE '%uploads/%' AND main_image IS NOT NULL AND main_image != '';
