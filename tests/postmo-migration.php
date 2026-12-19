<?php
declare(strict_types=1);
// Run from any directory: php tests/postmo-migration.php
$root = sys_get_temp_dir().'/pm-test-'.bin2hex(random_bytes(6));
mkdir($root.'/public/postmo-migration',0700,true); mkdir($root.'/config',0700);
foreach (glob(__DIR__.'/../public/postmo-migration/*.php') as $f) copy($f,$root.'/public/postmo-migration/'.basename($f));
require $root.'/public/postmo-migration/core.php';
function check($condition,string $name): void { if (!$condition) throw new RuntimeException('FAIL: '.$name); echo "PASS: $name\n"; }
function rejects(callable $fn,string $name): void { try { $fn(); } catch(Throwable $e) { check(true,$name); return; } check(false,$name); }
function clean($path): void { if (is_dir($path) && !is_link($path)) { foreach (scandir($path) as $f) if ($f!=='.'&&$f!=='..') clean($path.'/'.$f); rmdir($path); } else unlink($path); }
try {
    $src = "<?php\nrequire_once __DIR__ . '/../config/config.php';\nrequire_once __DIR__ . '/../config/database.php';\necho 'legacy';\n";
    foreach (['article.php','generate_sitemap.php'] as $f) {
        $source = is_file(__DIR__.'/../public/'.$f) ? file_get_contents(__DIR__.'/../public/'.$f) : $src;
        file_put_contents($root.'/public/'.$f,$source);
        check(pm_unpatch($f,pm_patch($f,$source))===$source,'roundtrip '.$f);
        check(pm_patch($f,pm_patch($f,$source))===pm_patch($f,$source),'idempotence '.$f);
    }
    check(pm_url('https://www.postmo.space/avtor')==='https://postmo.space/avtor','canonical target');
    foreach (['https://evil.com/avtor','https://postmo.space.evil.com/avtor','https://postmo.space@evil.com/x','https://postmo.space:443/x',"https://postmo.space/a\r\nX-Foo: x",'https://postmo.space/%0a','https://postmo.space/','//postmo.space/a','https://postmo.space/a\\b'] as $bad)
        rejects(fn()=>pm_url($bad),'reject invalid URL '.json_encode($bad));
    check(pm_id('192')===192 && pm_id(['192'])===0 && pm_id('192x')===0,'strict ID');
    rejects(fn()=>pm_entry('',true),'no empty active target');
    $articles=[192=>['title'=>'Автор','updated_at'=>'2025-01-01','noindex'=>0],193=>['title'=>'Текст','updated_at'=>'2025-01-02','noindex'=>0],194=>['title'=>'Скрытый','noindex'=>1]];
    file_put_contents($root.'/public/sitemap.xml','original sitemap');
    pm_change_install($articles,true);
    check(pm_hooks() && pm_state()['installed'] && !pm_map(),'installation without redirects');
    check(base64_decode(pm_read('backup')['files']['sitemap.xml'])==='original sitemap','backup original sitemap');
    $map=[192=>pm_entry('https://postmo.space/avtor',true),193=>pm_entry('https://postmo.space/text',false)];
    pm_lock(fn()=>pm_save($articles,['installed'=>true,'map'=>$map]));
    check(pm_target(pm_map(),'192','GET')==='https://postmo.space/avtor','GET target');
    check(pm_target(pm_map(),192,'HEAD')==='https://postmo.space/avtor','HEAD target');
    check(pm_target(pm_map(),192,'POST')===null && pm_target(pm_map(),193,'GET')===null && pm_target(pm_map(),999,'GET')===null,'POST, disabled and unknown stay old');
    $xml=file_get_contents($root.'/public/sitemap.xml');
    check(simplexml_load_string($xml)!==false && !str_contains($xml,'id=192') && str_contains($xml,'id=193') && !str_contains($xml,'id=194'),'valid sitemap excludes active and noindex');
    $raw=json_encode(pm_export($map));
    check(pm_import($raw,$articles,true)===$map,'export/import roundtrip');
    check(!pm_import($raw,$articles,false)[192]['enabled'],'import defaults to disabled');
    rejects(fn()=>pm_import('{"format":"postmo-migration-1","entries":[{"id":999,"url":"https://postmo.space/a","enabled":true}]}',$articles,true),'reject unknown imported ID');
    rejects(fn()=>pm_import('{"format":"postmo-migration-1","entries":[{"id":192,"url":"https://evil.com/a","enabled":true}]}',$articles,true),'reject foreign imported URL');
    $c=pm_candidates('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://postmo.space/avtor</loc></url><url><loc>https://www.postmo.space/avtor-2</loc></url><url><loc>https://evil.com/avtor</loc></url></urlset>');
    check(pm_suggestions('Автор',$c)===['https://postmo.space/avtor','https://postmo.space/avtor-2'],'suggest exact and suffixed only, no activation');
    check(pm_slug('Субъект и ёлка')==='subekt-i-yolka','Arzamas transliteration');
    rejects(fn()=>pm_candidates('<!DOCTYPE x [<!ENTITY xx SYSTEM "file:///etc/passwd">]><urlset>&xx;</urlset>'),'reject XML external entities');
    $m=pm_map(); $m[192]['enabled']=false;
    pm_lock(fn()=>pm_save($articles,['installed'=>true,'map'=>$m]));
    check(pm_target(pm_map(),192,'GET')===null && str_contains(file_get_contents($root.'/public/sitemap.xml'),'id=192'),'disable restores article and sitemap');
    pm_change_install($articles,false);
    check(!pm_hooks() && !pm_state()['installed'] && !pm_map(),'uninstall removes hooks and disables all');
    foreach (['article.php','generate_sitemap.php'] as $f)
        check(file_get_contents($root.'/public/'.$f)===base64_decode(pm_read('backup')['files'][$f]),'original restored '.$f);
    pm_change_install($articles,true);
    check(pm_hooks() && pm_target(pm_map(),192,'GET')===null,'reinstall leaves disabled drafts');
    pm_change_install($articles,false);
    file_put_contents($root.'/public/generate_sitemap.php','<?php declare(strict_types=1);');
    rejects(fn()=>pm_change_install($articles,true),'unknown source blocks installation');
    check(!str_contains(file_get_contents($root.'/public/article.php'),'POSTMO MIGRATION'),'failed preflight leaves article untouched');
} finally { clean($root); }
