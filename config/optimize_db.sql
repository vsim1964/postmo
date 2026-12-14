-- Оптимизация таблицы articles
ALTER TABLE articles ADD INDEX idx_id (id);
ALTER TABLE articles ADD INDEX idx_title (title);
ALTER TABLE articles ADD INDEX idx_created_at (created_at);

-- Оптимизация таблицы article_coauthor
ALTER TABLE article_coauthor ADD INDEX idx_article_id (article_id);
ALTER TABLE article_coauthor ADD INDEX idx_coauthor_id (coauthor_id);
ALTER TABLE article_coauthor ADD UNIQUE INDEX idx_article_coauthor (article_id, coauthor_id);

-- Оптимизация таблицы article_tag
ALTER TABLE article_tag ADD INDEX idx_article_id (article_id);
ALTER TABLE article_tag ADD INDEX idx_tag_id (tag_id);
ALTER TABLE article_tag ADD UNIQUE INDEX idx_article_tag (article_id, tag_id);

-- Оптимизация таблицы coauthors
ALTER TABLE coauthors ADD INDEX idx_id (id);
ALTER TABLE coauthors ADD INDEX idx_name (name);

-- Оптимизация таблицы tags
ALTER TABLE tags ADD INDEX idx_id (id);
ALTER TABLE tags ADD INDEX idx_name (name);

-- Оптимизация таблицы users
ALTER TABLE users ADD INDEX idx_id (id);
ALTER TABLE users ADD INDEX idx_email (email);
ALTER TABLE users ADD INDEX idx_username (username);
