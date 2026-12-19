<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';
ini_set('display_errors','0');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
try {
    ob_start();
    require_once dirname(__DIR__,2).'/config/config.php';
    ini_set('display_errors','0');
    require_once dirname(__DIR__,2).'/config/auth.php';
    if (!isAdmin()) {
        ob_end_clean(); http_response_code(403);
        exit('Войдите на старый сайт как администратор и снова откройте эту страницу.');
    }
    require_once dirname(__DIR__,2).'/config/database.php';
    $user = getCurrentUser();
    ob_end_clean();
    if (!$user || ($user['role'] ?? '') !== 'admin') { http_response_code(403); exit('Требуются права администратора.'); }
    extendSession();
    if (!function_exists('mb_strtolower') || !function_exists('simplexml_load_string')) { http_response_code(500); exit('Для модуля включите PHP mbstring и SimpleXML.'); }
    $articles = pm_articles($pdo);
    $state = pm_state();
} catch (Throwable $e) {
    if (ob_get_level()) ob_end_clean();
    http_response_code(500); exit('Не удалось подключиться к старому сайту. Проверьте конфигурацию и права доступа.');
}
if (empty($_SESSION['pm_csrf'])) $_SESSION['pm_csrf'] = bin2hex(random_bytes(32));
$token = $_SESSION['pm_csrf'];
$msg = $_SESSION['pm_flash'] ?? ''; unset($_SESSION['pm_flash']);
$error = '';
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$filter = is_string($_GET['filter'] ?? null) ? $_GET['filter'] : 'all';
$page = max(1,pm_id($_GET['page'] ?? 1));
$back = '?'.http_build_query(['q'=>$search,'filter'=>$filter,'page'=>$page]);
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($token,$_POST['csrf'])) { http_response_code(403); exit('Неверный защитный токен. Обновите страницу.'); }
    try {
        $action = $_POST['action'] ?? '';
        if ($action === 'install' || $action === 'uninstall') {
            if (($_POST['confirm'] ?? '') !== 'yes') throw new RuntimeException('Подтвердите операцию.');
            pm_change_install($articles,$action === 'install');
            $_SESSION['pm_flash'] = $action === 'install' ? 'Модуль установлен или восстановлен. Проверьте сохранённые соответствия.' : 'Модуль отключён, служебные вставки удалены. Адреса сохранены как черновики.';
        } elseif ($action === 'backup_download') {
            $name = $_POST['file'] ?? '';
            if (!in_array($name,['article.php','generate_sitemap.php','sitemap.xml'],true)) throw new RuntimeException('Неизвестный резервный файл.');
            $backup = pm_read('backup');
            if (!isset($backup['files'][$name]) || ($bytes = base64_decode($backup['files'][$name],true)) === false) throw new RuntimeException('Резервный файл отсутствует.');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="original-'.$name.'"');
            echo $bytes; exit;
        } elseif ($action === 'export') {
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="postmo-redirects.json"');
            echo json_encode(pm_export($state['map'] ?? []),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR); exit;
        } elseif ($action === 'suggest' || $action === 'suggest_upload') {
            if ($action === 'suggest') $index = pm_fetch_sitemap();
            else {
                $f = $_FILES['sitemap'] ?? [];
                if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']) || $f['size'] > PM_LIMIT)
                    throw new RuntimeException('Выберите XML-файл не более 4 МБ.');
                $index = pm_candidates(file_get_contents($f['tmp_name']));
            }
            pm_lock(function () use ($index) { pm_write('suggestions',$index); });
            $_SESSION['pm_flash'] = 'Карта загружена. Совпадения показаны в таблице; проверьте их вручную.';
        } elseif (in_array($action,['save','refresh','import'],true)) {
            $import = [];
            if ($action === 'import') {
                $f = $_FILES['mapping'] ?? [];
                if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']) || $f['size'] > PM_LIMIT)
                    throw new RuntimeException('Выберите JSON-файл не более 4 МБ.');
                $import = pm_import(file_get_contents($f['tmp_name']),$articles,($_POST['enable_import'] ?? '') === 'yes');
            }
            pm_lock(function () use ($action,$articles,$import) {
                $s = pm_state();
                if (empty($s['installed']) || !pm_hooks()) throw new RuntimeException('Сначала завершите установку модуля.');
                if ($action === 'save') {
                    $id = pm_id($_POST['id'] ?? null);
                    if (!$id || !isset($articles[$id])) throw new RuntimeException('Статья не найдена.');
                    $s['map'][$id] = pm_entry($_POST['url'] ?? null,($_POST['enabled'] ?? '') === 'yes');
                    if ($s['map'][$id]['url'] === '') unset($s['map'][$id]);
                } elseif ($action === 'import') {
                    foreach ($import as $id=>$entry) $s['map'][$id] = $entry;
                }
                pm_save($articles,$s);
            });
            $_SESSION['pm_flash'] = 'Сохранено. Карта старого сайта обновлена.';
        } else throw new RuntimeException('Неизвестная операция.');
        header('Location: index.php'.$back,true,303); exit;
    } catch (Throwable $e) {
        $error = $e instanceof RuntimeException && !$e instanceof PDOException ? $e->getMessage() : 'Операция не завершилась. Проверьте файл, права доступа и повторите попытку.';
        $state = pm_state();
    }
}
$map = $state['map'] ?? [];
$installed = !empty($state['installed']) && pm_hooks();
$partial = !empty($state['installed']) && !$installed;
try { $suggestions = pm_read('suggestions'); } catch (Throwable $e) { $suggestions = []; }
$active = 0; $drafts = 0; $rows = [];
foreach ($articles as $id=>$article) {
    $entry = $map[$id] ?? ['url'=>'','enabled'=>false];
    $on = $installed && !empty($entry['enabled']);
    if ($on) $active++; elseif ($entry['url']) $drafts++;
    if ($search !== '' && mb_stripos($article['title'],$search,0,'UTF-8') === false && (string)$id !== $search && mb_stripos($entry['url'],$search,0,'UTF-8') === false) continue;
    if (($filter === 'active' && !$on) || ($filter === 'draft' && ($on || !$entry['url'])) || ($filter === 'missing' && ($on || $entry['url']))) continue;
    $rows[$id] = $article;
}
$pages = max(1,(int)ceil(count($rows)/40)); $page=min($page,$pages);
$rows = array_slice($rows,($page-1)*40,40,true);
function pm_csrf(string $token): string { return '<input type="hidden" name="csrf" value="'.pm_h($token).'">'; }
?>
<!doctype html>
<html lang="ru"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Переезд сайта — Postmo Migration</title><link rel="stylesheet" href="style.css"><script src="panel.js" defer></script></head>
<body><main>
<header><div><h1>Переезд сайта</h1><p>Postmo Migration <?= pm_h(PM_VERSION) ?> · postmo.ru → postmo.space</p></div><a href="../index.php">На старый сайт</a></header>
<?php if ($msg): ?><div class="notice"><?= pm_h($msg) ?></div><?php endif; ?>
<?php if ($error): ?><div role="alert" class="error"><?= pm_h($error) ?></div><?php endif; ?>
<?php if (!$installed): ?>
<section><h2><?= $partial ? 'Восстановление установки' : 'Установка модуля' ?></h2>
<p>Установщик сохранит исходные файлы статьи, генератора и sitemap, добавит две небольшие вставки и обновит карту сайта. База данных не изменится.</p>
<form method="post"><?= pm_csrf($token) ?><input type="hidden" name="action" value="install"><label><input type="checkbox" name="confirm" value="yes" required> Подтверждаю установку</label> <button>Установить / восстановить</button></form>
<?php if ($partial): ?><p>Если установка была прервана, повторите её или воспользуйтесь удалением ниже.</p><?php endif; ?>
</section>
<?php else: ?>
<div class="stats"><div><strong><?= count($articles) ?></strong>Всего статей</div><div><strong><?= $active ?></strong>Редирект 301</div><div><strong><?= $drafts ?></strong>Адрес задан, отключён</div><div><strong><?= count($articles)-$active-$drafts ?></strong>Без нового адреса</div></div>
<section><p>Введите адрес опубликованной статьи, проверьте его, отметьте «301» и нажмите «Сохранить». Снятие отметки возвращает старую статью; ранее закэшированный 301 может сохраняться в браузере.</p>
<form method="get" class="toolbar"><input type="search" name="q" aria-label="Поиск" placeholder="Название, ID или адрес" value="<?= pm_h($search) ?>"><select name="filter" aria-label="Фильтр">
<?php foreach (['all'=>'Все статьи','active'=>'Перенаправляются','draft'=>'Адрес задан, отключён','missing'=>'Без нового адреса'] as $k=>$v): ?><option value="<?= $k ?>" <?= $filter===$k?'selected':'' ?>><?= pm_h($v) ?></option><?php endforeach; ?></select><button>Найти</button><a href="index.php">Сбросить</a></form>
<form method="post" class="toolbar"><?= pm_csrf($token) ?><button name="action" value="suggest" class="secondary">Подобрать по sitemap нового сайта</button></form>
<details><summary>Загрузить XML-карту вручную</summary><form method="post" enctype="multipart/form-data" class="toolbar"><?= pm_csrf($token) ?><input type="file" name="sitemap" accept=".xml,application/xml,text/xml" required><button name="action" value="suggest_upload">Загрузить</button></form></details>
<p class="muted">Подбор по транслитерации заголовка — подсказка, а не доказательство совпадения материалов. Проверяйте каждый предложенный адрес.</p>
</section>
<div class="table-wrap"><table><thead><tr><th>Статья на postmo.ru</th><th>Новый адрес</th><th>301</th><th>Действие</th></tr></thead><tbody>
<?php foreach ($rows as $id=>$article): $entry=$map[$id]??['url'=>'','enabled'=>false]; $form='row-'.$id; ?>
<tr><td><a href="<?= PM_OLD.'/article.php?id='.$id ?>" target="_blank" rel="noopener"><?= pm_h($article['title']) ?></a><div class="muted">#<?= $id ?> · article.php?id=<?= $id ?><?= !empty($article['noindex'])?' · noindex':'' ?></div></td>
<td><input form="<?= $form ?>" id="url-<?= $id ?>" type="url" name="url" aria-label="Новый адрес статьи <?= $id ?>" placeholder="https://postmo.space/..." value="<?= pm_h($entry['url']) ?>" maxlength="2048">
<?php if ($entry['url']): ?><a class="small" href="<?= pm_h($entry['url']) ?>" target="_blank" rel="noopener">Открыть новый адрес</a><?php endif; ?>
<?php if (!$entry['url']): foreach (pm_suggestions($article['title'],$suggestions) as $candidate): ?><div class="candidate"><a href="<?= pm_h($candidate) ?>" target="_blank" rel="noopener"><?= pm_h($candidate) ?></a> <button type="button" class="secondary small choose" data-field="url-<?= $id ?>" data-url="<?= pm_h($candidate) ?>">Выбрать</button></div><?php endforeach; endif; ?>
</td><td><input form="<?= $form ?>" type="checkbox" name="enabled" value="yes" aria-label="Включить 301 для статьи <?= $id ?>" <?= $entry['enabled']?'checked':'' ?>></td>
<td><form method="post" id="<?= $form ?>"><?= pm_csrf($token) ?><input type="hidden" name="id" value="<?= $id ?>"><button name="action" value="save">Сохранить</button></form></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="4">Статьи не найдены.</td></tr><?php endif; ?>
</tbody></table></div>
<nav class="toolbar" aria-label="Страницы"><?php if ($page>1): ?><a href="?<?= pm_h(http_build_query(['q'=>$search,'filter'=>$filter,'page'=>$page-1])) ?>">← Назад</a><?php endif; ?><span>Страница <?= $page ?> из <?= $pages ?></span><?php if ($page<$pages): ?><a href="?<?= pm_h(http_build_query(['q'=>$search,'filter'=>$filter,'page'=>$page+1])) ?>">Вперёд →</a><?php endif; ?></nav>
<?php endif; ?>
<section><h2>Обслуживание</h2>
<form method="post" class="toolbar"><?= pm_csrf($token) ?><button name="action" value="export" class="secondary">Экспорт адресов JSON</button><?php if ($installed): ?><button name="action" value="refresh" class="secondary">Обновить sitemap</button><a href="../sitemap.xml" target="_blank" rel="noopener">Открыть sitemap</a><?php endif; ?></form>
<?php if ($installed): ?><details><summary>Импорт адресов JSON</summary><p>Записи из файла заменят записи с теми же ID, остальные сохранятся. По умолчанию импортированные редиректы отключены.</p><form method="post" enctype="multipart/form-data"><?= pm_csrf($token) ?><input type="file" name="mapping" accept=".json,application/json" required><label><input type="checkbox" name="enable_import" value="yes"> Восстановить активные 301 из проверенного файла</label><button name="action" value="import">Импортировать</button></form></details><?php endif; ?>
<details><summary>Скачать исходные файлы</summary><p>Резервная копия сделана до первой установки. Скачайте нужный файл и при аварийном восстановлении верните его под исходным именем.</p><form method="post"><?= pm_csrf($token) ?><select name="file" aria-label="Резервный файл"><option>article.php</option><option>generate_sitemap.php</option><option>sitemap.xml</option></select><button name="action" value="backup_download">Скачать оригинал</button></form></details>
<details><summary>Удаление модуля</summary><p>Сначала экспортируйте адреса. Операция уберёт служебные вставки, отключит редиректы и вернёт неперенаправляемые статьи в sitemap (кроме noindex). Файлы модуля и резервная копия остаются для ручного удаления.</p><form method="post"><?= pm_csrf($token) ?><label><input type="checkbox" name="confirm" value="yes" required> Подтверждаю отключение всех 301</label> <button name="action" value="uninstall" class="danger">Отключить и удалить вставки</button></form></details>
</section></main></body></html>
