<?php
declare(strict_types=1);

// Shared library; no action on direct access.
const PM_VERSION = '1.0';
const PM_PREFIX = "<?php http_response_code(404); exit; __halt_compiler();\n";
const PM_OLD = 'https://postmo.ru';
const PM_NEW = 'https://postmo.space';
const PM_LIMIT = 4194304;

function pm_public(): string { return dirname(__DIR__); }
function pm_dir(): string { return dirname(pm_public()) . '/config/postmo-migration-data'; }
function pm_h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function pm_id($id): int {
    if ((!is_int($id) && !is_string($id)) || !preg_match('/^[1-9][0-9]{0,9}$/D', (string)$id)
        || (int)$id > 2147483647) return 0;
    return (int)$id;
}
function pm_url($raw): string {
    if (!is_string($raw) || strlen($raw) > 2048 || preg_match('/[\x00-\x20\x7f\\\\]/', $raw))
        throw new RuntimeException('Недопустимый адрес.');
    if ($raw === '') return '';
    $p = parse_url($raw);
    if (!$p || !in_array(strtolower($p['scheme'] ?? ''), ['http','https'], true)
        || !in_array(strtolower($p['host'] ?? ''), ['postmo.space','www.postmo.space'], true)
        || isset($p['user']) || isset($p['pass']) || isset($p['port']) || isset($p['fragment']))
        throw new RuntimeException('Укажите полный адрес страницы на postmo.space.');
    $path = $p['path'] ?? '';
    if ($path === '' || $path === '/' || str_starts_with($path, '//')
        || preg_match('/%(?:0[0-9a-f]|1[0-9a-f]|7f|5c|2f)/i', $raw))
        throw new RuntimeException('Укажите адрес конкретной статьи, а не главной страницы.');
    return PM_NEW . $path . (isset($p['query']) ? '?' . $p['query'] : '');
}
function pm_atomic(string $path, string $bytes, int $mode = 0644): void {
    if (is_link($path) || !is_dir(dirname($path))) throw new RuntimeException('Небезопасный путь записи.');
    $tmp = dirname($path) . '/.pm-' . bin2hex(random_bytes(12)) . '.php';
    $f = @fopen($tmp, 'xb');
    if (!$f) throw new RuntimeException('Нет прав на запись файлов.');
    try {
        if (!@chmod($tmp, $mode) || fwrite($f, $bytes) !== strlen($bytes) || !fflush($f))
            throw new RuntimeException('Не удалось записать файл полностью.');
        fclose($f); $f = null;
        if (!@rename($tmp, $path)) throw new RuntimeException('Не удалось заменить файл.');
        if (function_exists('opcache_invalidate') && str_ends_with($path, '.php')) @opcache_invalidate($path, true);
    } finally { if (is_resource($f)) fclose($f); if (is_file($tmp)) @unlink($tmp); }
}
function pm_write(string $name, array $value): void {
    pm_atomic(pm_dir() . '/' . $name . '.php', PM_PREFIX . json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), 0600);
}
function pm_read(string $name, array $default = []): array {
    $path = pm_dir() . '/' . $name . '.php';
    if (!file_exists($path)) return $default;
    if (is_link($path) || filesize($path) > 4 * PM_LIMIT) throw new RuntimeException('Хранилище недоступно.');
    $raw = @file_get_contents($path);
    if ($raw === false || !str_starts_with($raw, PM_PREFIX)) throw new RuntimeException('Хранилище повреждено.');
    $decoded = json_decode(substr($raw, strlen(PM_PREFIX)), true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($decoded)) throw new RuntimeException('Хранилище повреждено.');
    return $decoded;
}
function pm_lock(callable $fn) {
    $dir = pm_dir();
    if (is_link($dir) || (!is_dir($dir) && !@mkdir($dir, 0700))) throw new RuntimeException('Не удалось создать защищённое хранилище в config.');
    if (!is_file($dir . '/.htaccess')) pm_atomic($dir . '/.htaccess', "Require all denied\n", 0600);
    $path = $dir . '/lock.php';
    if (is_link($path)) throw new RuntimeException('Небезопасное хранилище.');
    $lock = @fopen($path, 'c+b');
    if (!$lock) throw new RuntimeException('Хранилище недоступно.');
    try {
        if (!flock($lock, LOCK_EX)) throw new RuntimeException('Не удалось заблокировать хранилище.');
        if (fstat($lock)['size'] === 0) { fwrite($lock, PM_PREFIX); fflush($lock); @chmod($path, 0600); }
        return $fn();
    } finally { flock($lock, LOCK_UN); fclose($lock); }
}
function pm_state(): array { return pm_read('state', ['installed'=>false,'map'=>[]]); }
function pm_map(): array { $s = pm_state(); return !empty($s['installed']) ? ($s['map'] ?? []) : []; }
function pm_target(array $map, $id, string $method): ?string {
    $id = pm_id($id);
    if (!$id || !in_array($method, ['GET','HEAD'], true) || empty($map[$id]['enabled'])) return null;
    try { return pm_url($map[$id]['url'] ?? '') ?: null; } catch (Throwable $e) { return null; }
}
function pm_articles(PDO $pdo): array {
    $sql = "SELECT a.id, a.title, a.updated_at, EXISTS (SELECT 1 FROM article_tag atg JOIN tags t ON t.id=atg.tag_id WHERE atg.article_id=a.id AND t.name='_admin_noindex') AS noindex FROM articles a ORDER BY a.title, a.id";
    $result = [];
    foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $row) $result[(int)$row['id']] = $row;
    return $result;
}
function pm_sitemap(array $articles, array $map): string {
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n"
        . '<url><loc>' . PM_OLD . '/</loc></url>' . "\n";
    foreach ($articles as $id => $a) {
        if (!empty($a['noindex']) || pm_target($map, $id, 'GET') !== null || !pm_id($id)) continue;
        $xml .= '<url><loc>' . PM_OLD . '/article.php?id=' . (int)$id . '</loc>';
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', (string)($a['updated_at'] ?? ''), $m) && $m[0] !== '0000-00-00') $xml .= '<lastmod>' . $m[0] . '</lastmod>';
        $xml .= '</url>' . "\n";
    }
    return $xml . '</urlset>' . "\n";
}
function pm_save(array $articles, array $state): void {
    $path = pm_public() . '/sitemap.xml';
    $old = is_file($path) ? file_get_contents($path) : null;
    if ($old === false) throw new RuntimeException('Не удалось прочитать прежний sitemap.');
    // Commit sitemap first; if state write fails, restore the previous sitemap.
    pm_atomic($path, pm_sitemap($articles, !empty($state['installed']) ? $state['map'] : []));
    try { pm_write('state', $state); }
    catch (Throwable $e) { if ($old !== null) pm_atomic($path, $old); else @unlink($path); throw $e; }
}
function pm_hook(string $file): string {
    $target = $file === 'article.php' ? 'redirect.php' : 'sitemap.php';
    return "// BEGIN POSTMO MIGRATION 1.0\nif (is_file(__DIR__ . '/postmo-migration/$target')) { require __DIR__ . '/postmo-migration/$target'; }\n// END POSTMO MIGRATION 1.0\n";
}
function pm_patch(string $file, string $source): string {
    $hook = pm_hook($file);
    if (substr_count($source, $hook) === 1) return $source;
    if (str_contains($source, 'POSTMO MIGRATION') || !preg_match('/^<\?php\r?\n/', $source, $m)
        || preg_match('/^<\?php\s*(?:declare|namespace)\b/', $source)
        || !str_contains($source, '/config/config.php') || !str_contains($source, '/config/database.php'))
        throw new RuntimeException('Неизвестная структура ' . $file . '. Установка остановлена.');
    return $m[0] . $hook . substr($source, strlen($m[0]));
}
function pm_unpatch(string $file, string $source): string {
    $hook = pm_hook($file);
    if (substr_count($source, $hook) > 1 || (str_contains($source, 'POSTMO MIGRATION') && !str_contains($source, $hook)))
        throw new RuntimeException('Изменён служебный блок ' . $file . '. Требуется ручная проверка.');
    return str_replace($hook, '', $source);
}
function pm_hooks(): bool {
    foreach (['article.php','generate_sitemap.php'] as $f) {
        $raw = @file_get_contents(pm_public() . '/' . $f);
        if ($raw === false || substr_count($raw, pm_hook($f)) !== 1) return false;
    }
    return true;
}
function pm_change_install(array $articles, bool $install): void {
    pm_lock(function () use ($articles,$install) {
        $state = pm_state(); $old = []; $next = [];
        foreach (['article.php','generate_sitemap.php'] as $f) {
            $path = pm_public() . '/' . $f;
            if (is_link($path) || !is_file($path) || !is_writable($path)) throw new RuntimeException('Нет доступа к ' . $f);
            $old[$f] = file_get_contents($path);
            if ($old[$f] === false) throw new RuntimeException('Не удалось прочитать ' . $f);
            $next[$f] = $install ? pm_patch($f,$old[$f]) : pm_unpatch($f,$old[$f]);
        }
        if ($install && empty(pm_read('backup'))) {
            $backup = ['created'=>gmdate('c'),'files'=>[]];
            foreach ($old as $f=>$bytes) $backup['files'][$f] = base64_encode(pm_unpatch($f,$bytes));
            $sitemap = pm_public() . '/sitemap.xml';
            if (is_file($sitemap)) { $bytes = file_get_contents($sitemap); if ($bytes === false) throw new RuntimeException('Не удалось резервировать sitemap.'); $backup['files']['sitemap.xml'] = base64_encode($bytes); }
            pm_write('backup', $backup);
        }
        try {
            foreach ($next as $f=>$bytes) if ($bytes !== $old[$f]) pm_atomic(pm_public().'/'.$f,$bytes,fileperms(pm_public().'/'.$f)&0777);
            $state['installed'] = $install;
            $state['map'] = $state['map'] ?? [];
            // Removing the module disables redirects; retain draft mappings for possible reinstallation.
            if (!$install) foreach ($state['map'] as &$entry) $entry['enabled'] = false;
            unset($entry);
            pm_save($articles,$state);
        } catch (Throwable $e) {
            foreach ($old as $f=>$bytes) if (file_get_contents(pm_public().'/'.$f) !== $bytes) pm_atomic(pm_public().'/'.$f,$bytes,fileperms(pm_public().'/'.$f)&0777);
            throw $e;
        }
    });
}
function pm_entry($url, bool $enabled): array {
    $url = pm_url(is_string($url) ? trim($url) : $url);
    if ($enabled && $url === '') throw new RuntimeException('Перед включением укажите новый адрес.');
    return ['url'=>$url,'enabled'=>$enabled];
}
function pm_import(string $raw, array $articles, bool $enable): array {
    if (strlen($raw) > PM_LIMIT) throw new RuntimeException('Файл слишком большой.');
    $d = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($d) || ($d['format'] ?? '') !== 'postmo-migration-1' || !isset($d['entries']) || !is_array($d['entries']))
        throw new RuntimeException('Неверный формат файла экспорта.');
    $out = [];
    foreach ($d['entries'] as $row) {
        if (!is_array($row) || !($id = pm_id($row['id'] ?? null)) || !isset($articles[$id]) || isset($out[$id]) || !is_bool($row['enabled'] ?? null))
            throw new RuntimeException('Неизвестный или повторяющийся ID статьи.');
        $out[$id] = pm_entry($row['url'] ?? null, $enable && $row['enabled']);
    }
    return $out;
}
function pm_export(array $map): array {
    $rows = [];
    foreach ($map as $id=>$entry) $rows[] = ['id'=>(int)$id,'url'=>$entry['url'],'enabled'=>$entry['enabled']];
    return ['format'=>'postmo-migration-1','entries'=>$rows];
}
function pm_slug(string $title): string {
    $map = array_combine(preg_split('//u','абвгдеёжзийклмнопрстуфхцчшщъыьэюя',-1,PREG_SPLIT_NO_EMPTY),
        ['a','b','v','g','d','e','yo','zh','z','i','y','k','l','m','n','o','p','r','s','t','u','f','kh','ts','ch','sh','shch','','y','','e','yu','ya']);
    $title = strtr(mb_strtolower($title,'UTF-8'),$map);
    if (function_exists('iconv')) { $ascii = @iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$title); if (is_string($ascii)) $title = $ascii; }
    return rtrim(substr(trim(preg_replace('/[^a-z0-9]+/','-',$title),'-'),0,140),'-');
}
function pm_candidates(string $raw): array {
    if (strlen($raw) > PM_LIMIT || stripos($raw,'<!DOCTYPE') !== false) throw new RuntimeException('Некорректная карта нового сайта.');
    $xml = @simplexml_load_string($raw, 'SimpleXMLElement', LIBXML_NONET);
    if (!$xml || $xml->getName() !== 'urlset') throw new RuntimeException('Нужна XML-карта со списком страниц нового сайта.');
    $out = [];
    foreach ($xml->xpath('//*[local-name()="url"]/*[local-name()="loc"]') ?: [] as $loc) {
        try { $url = pm_url(trim((string)$loc)); } catch (Throwable $e) { continue; }
        if (!$url) continue;
        $slug = basename(rtrim((string)parse_url($url, PHP_URL_PATH),'/'));
        if ($slug !== '') $out[$slug][$url] = $url;
    }
    return $out;
}
function pm_suggestions(string $title, array $index): array {
    $slug = pm_slug($title);
    if (!$slug) return [];
    $out = $index[$slug] ?? [];
    foreach ($index as $key=>$urls) if (preg_match('/^'.preg_quote($slug,'/').'-[0-9]+$/D',$key)) $out += $urls;
    return array_slice(array_values($out),0,8);
}
function pm_fetch_sitemap(): array {
    $context = stream_context_create(['http'=>['timeout'=>8,'follow_location'=>0,'max_redirects'=>0,'header'=>"Accept: application/xml, text/xml\r\nUser-Agent: PostmoMigration/1.0\r\n"],
        'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
    $raw = @file_get_contents(PM_NEW.'/sitemap.xml', false, $context, 0, PM_LIMIT+1);
    if ($raw === false) throw new RuntimeException('Не удалось загрузить sitemap нового сайта. Можно загрузить XML вручную.');
    return pm_candidates($raw);
}
