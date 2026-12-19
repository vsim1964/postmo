<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== realpath(dirname(__DIR__).'/generate_sitemap.php')) return;
require_once __DIR__.'/core.php';
try {
    if (!empty(pm_state()['installed'])) {
        // The authenticated panel owns writes. The legacy generator serves the synchronized file.
        $file = pm_public().'/sitemap.xml';
        if (!is_readable($file)) { http_response_code(503); exit; }
        header('Content-Type: application/xml; charset=utf-8');
        readfile($file);
        exit;
    }
} catch(Throwable $e) { http_response_code(503); exit; }
