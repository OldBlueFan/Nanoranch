<?php
// Local preview only:  KITCHEN_PRIVATE=/path/to/private php -S localhost:8931 space/kitchen-app/dev-router.php
// (run from the repo root). Mirrors the production rewrite rules.
$p = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (preg_match('#^/kitchen/?$#', $p)) { header('Location: /space/kitchen' . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''), true, 301); return true; }
if (preg_match('#^/space/kitchen-app/assets/[\w.-]+\.(css|js)$#', $p, $m)) {
    header('Content-Type: ' . ($m[1] === 'css' ? 'text/css' : 'text/javascript')); readfile(dirname(__DIR__, 2) . $p); return true;
}
if (preg_match('#^/space/kitchen(/|$)#', $p) || preg_match('#^/space/kitchen-app(/|$)#', $p)) { require __DIR__ . '/index.php'; return true; }
if ($p === '/favicon.svg' && is_file(dirname(__DIR__, 2) . $p)) { header('Content-Type: image/svg+xml'); readfile(dirname(__DIR__, 2) . $p); return true; }
http_response_code(404); echo 'Not part of Kitchen (dev router).'; return true;
