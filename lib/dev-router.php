<?php
// Local preview of the private areas together, from the repo root:
//   NANORANCH_PRIVATE=/tmp/private KITCHEN_PRIVATE=/path php -S localhost:8931 lib/dev-router.php
$root = dirname(__DIR__); $p = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (preg_match('#^/space/kitchen(-app)?(/|$)|^/kitchen/?$#', $p)) return require $root . '/space/kitchen-app/dev-router.php';
if (preg_match('#^/space/boston/(.*)$#', $p, $m)) { if ($m[1] !== '') $_GET['path'] = $m[1]; require $root . '/space/boston/index.php'; return true; }
if (preg_match('#^/soul/arcana/(?!assets/)(.*)$#', $p, $m)) { if ($m[1] !== '') $_GET['path'] = $m[1]; require $root . '/soul/arcana/index.php'; return true; }
if (preg_match('#^/account/(|index\.php|people\.php|page\.php)$#', $p, $m)) { $f = $root . '/account/' . ($m[1] ?: 'index.php'); $_SERVER['SCRIPT_FILENAME'] = $f; require $f; return true; }
if (preg_match('#^/soul/arcana/assets/fonts/[\w-]+\.woff2$#', $p) && is_file($root . $p)) { header('Content-Type: font/woff2'); readfile($root . $p); return true; }
if (preg_match('#^/(css|account|soul/arcana/assets)/[\w./-]+\.css$#', $p) && !str_contains($p, '..') && is_file($root . $p)) { header('Content-Type: text/css'); readfile($root . $p); return true; }
http_response_code(404); echo 'Not found (dev router).'; return true;
