<?php
// Included before the legacy article starts a session or emits HTML.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== realpath(dirname(__DIR__).'/article.php')) return;
require_once __DIR__.'/core.php';
try {
    $target = pm_target(pm_map(), $_GET['id'] ?? null, $_SERVER['REQUEST_METHOD'] ?? '');
    if ($target !== null && !headers_sent()) {
        header('Location: '.$target, true, 301);
        exit;
    }
} catch (Throwable $e) {
    // A damaged or inaccessible map must not take the legacy article offline.
    error_log('Postmo Migration: redirect map unavailable');
}
