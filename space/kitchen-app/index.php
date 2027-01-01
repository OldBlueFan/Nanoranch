<?php
/**
 * Kitchen — front controller for https://nanoranch.org/space/kitchen
 *
 * Every Kitchen URL is rewritten here (see the site's root .htaccess).
 * Two audiences:
 *   visitors  see Lori's Gallery (sources marked public) and nothing else
 *   members   sign in by emailed code and see the Vault
 * Access is decided here and at file delivery, never in the browser.
 *
 * Private data lives outside the web root in KITCHEN_PRIVATE:
 *   config.php      members and mail settings
 *   archive.sqlite  read-only catalogue built by tools/import_archive.py
 *   app.sqlite      member data (favorites), created on first use
 *   media/          metadata-free thumbnails and view copies
 *   archive/        the original files (optional; members only)
 *   export/         downloadable packages for stewards (optional)
 */
declare(strict_types=1);

const BASE = '/space/kitchen';
const ASSETS = '/space/kitchen-app/assets';
const SITE = 'https://nanoranch.org';
const PER_PAGE = 48;

define('KITCHEN_PRIVATE', rtrim(getenv('KITCHEN_PRIVATE') ?: dirname(rtrim($_SERVER['DOCUMENT_ROOT'] ?? __DIR__, '/')) . '/kitchen-private', '/'));
define('NONCE', bin2hex(random_bytes(12)));

require __DIR__ . '/lib/gate.php';
require __DIR__ . '/lib/md.php';
require __DIR__ . '/lib/view.php';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; media-src 'self'; "
    . "style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; "
    . "script-src 'self' 'nonce-" . NONCE . "'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");

function e(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = '', array $q = []): string
{
    $q = array_filter($q, fn($v) => $v !== null && $v !== '' && $v !== false);
    return BASE . $path . ($q ? '?' . http_build_query($q) : '');
}
function redirect(string $to, int $code = 302): never { header('Location: ' . $to, true, $code); exit; }
function not_found(): never { http_response_code(404); header('X-Robots-Tag: noindex'); view_page('Not found', view_message('Not found', 'Nothing lives at this address.'), ['robots' => false]); exit; }

function archive_db(): ?PDO
{
    static $db = false;
    if ($db === false) {
        $f = KITCHEN_PRIVATE . '/archive.sqlite';
        if (!is_file($f)) return $db = null;
        $db = new PDO('sqlite:' . $f, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $db->exec('PRAGMA query_only = 1');
    }
    return $db;
}
function app_db(): PDO
{
    static $db = null;
    if ($db === null) {
        $db = new PDO('sqlite:' . KITCHEN_PRIVATE . '/app.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $db->exec('PRAGMA busy_timeout = 4000');
        $db->exec('CREATE TABLE IF NOT EXISTS favorites(email TEXT NOT NULL, source_id TEXT NOT NULL, created_at TEXT NOT NULL, PRIMARY KEY(email, source_id))');
    }
    return $db;
}
function q(string $sql, array $args = []): array { $st = archive_db()->prepare($sql); $st->execute($args); return $st->fetchAll(); }
function q1(string $sql, array $args = []): ?array { $r = q($sql, $args); return $r[0] ?? null; }

function favorites(?string $email): array
{
    if (!$email) return [];
    $st = app_db()->prepare('SELECT source_id FROM favorites WHERE email = ?');
    $st->execute([$email]);
    return array_fill_keys($st->fetchAll(PDO::FETCH_COLUMN), true);
}

/** Streams a file with caching and Range support (large exports resume). */
function send_file(string $file, string $mime, string $cache, ?string $downloadName = null, bool $inline = true): never
{
    if (!is_file($file)) not_found();
    $size = filesize($file);
    $etag = '"' . md5($file . '|' . $size . '|' . filemtime($file)) . '"';
    header('Content-Type: ' . $mime);
    header('Cache-Control: ' . $cache);
    header('ETag: ' . $etag);
    header('Accept-Ranges: bytes');
    if ($downloadName !== null) {
        $safe = preg_replace('/[^A-Za-z0-9._ -]+/', '_', $downloadName) ?: 'file';
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $safe . '"');
    }
    if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) { http_response_code(304); exit; }
    $start = 0; $end = $size - 1;
    if (preg_match('/^bytes=(\d*)-(\d*)$/', $_SERVER['HTTP_RANGE'] ?? '', $m) && ($m[1] !== '' || $m[2] !== '')) {
        if ($m[1] === '') { $start = max(0, $size - (int) $m[2]); }
        else { $start = (int) $m[1]; if ($m[2] !== '') $end = min($end, (int) $m[2]); }
        if ($start > $end || $start >= $size) { http_response_code(416); header("Content-Range: bytes */$size"); exit; }
        http_response_code(206);
        header("Content-Range: bytes $start-$end/$size");
    }
    header('Content-Length: ' . ($end - $start + 1));
    if ($_SERVER['REQUEST_METHOD'] === 'HEAD') exit;
    @set_time_limit(0);
    while (ob_get_level()) ob_end_clean();
    $fh = fopen($file, 'rb'); fseek($fh, $start);
    $left = $end - $start + 1;
    while ($left > 0 && !feof($fh) && !connection_aborted()) {
        $chunk = fread($fh, (int) min(1 << 18, $left));
        if ($chunk === false) break;
        echo $chunk; $left -= strlen($chunk); flush();
    }
    exit;
}

/** Joins a relative path under a root and refuses anything that escapes it. */
function safe_path(string $root, string $rel): ?string
{
    $real = realpath($root . '/' . $rel); $rootReal = realpath($root);
    if ($real === false || $rootReal === false) return null;
    return str_starts_with($real, $rootReal . DIRECTORY_SEPARATOR) ? $real : null;
}

// ── Routing ─────────────────────────────────────────────────────────────────

$uriPath = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
if (str_starts_with($uriPath, '/space/kitchen-app')) redirect(SITE . BASE, 301);     // the code folder is not an address
if (!str_starts_with($uriPath, BASE)) not_found();
$path = substr($uriPath, strlen(BASE));
if ($path === '/') redirect(SITE . BASE . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''), 301);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$me = is_dir(KITCHEN_PRIVATE) ? gate_session_email() : null;
$member = $me ? gate_member($me) : null;
$steward = $member && ($member['role'] ?? '') === 'steward';
view_context($me, $member);

if (!archive_db()) {
    http_response_code(503); header('Retry-After: 3600'); header('X-Robots-Tag: noindex');
    view_page('Kitchen', view_message('Kitchen is being set up', 'The collection isn’t on the server yet. Check back soon.'), ['robots' => false]);
    exit;
}
if ($method === 'POST' && !gate_origin_ok()) { http_response_code(403); exit('Forbidden'); }
$memberPost = function () use ($me): void {
    if (!$me || !hash_equals(gate_csrf($me), (string) ($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Forbidden'); }
};

// Previews: /m/<sha>/t.jpg or v.jpg. Public only if the file belongs to a public source.
if (preg_match('#^/m/([a-f0-9]{64})/(t|v)\.jpg$#', $path, $m)) {
    $row = q1("SELECT MAX(s.visibility = 'public') AS pub FROM assets a JOIN sources s ON s.id = a.source_id
               WHERE a.sha256 = ? AND a.hidden = 0", [$m[1]]);
    if (!$row || $row['pub'] === null || (!$row['pub'] && !$me)) not_found();
    send_file(KITCHEN_PRIVATE . "/media/" . substr($m[1], 0, 2) . "/{$m[1]}_{$m[2]}.jpg", 'image/jpeg',
        $row['pub'] ? 'public, max-age=2592000, immutable' : 'private, max-age=2592000, immutable');
}

// Originals: members only, never public.
if (preg_match('#^/o/(\d+)$#', $path, $m)) {
    if (!$me) not_found();
    $a = q1('SELECT * FROM assets WHERE id = ?', [(int) $m[1]]);
    if (!$a || ($a['hidden'] && !$steward)) not_found();
    $file = safe_path(KITCHEN_PRIVATE . '/archive', $a['rel_path']);
    if ($file === null) { http_response_code(404); view_page('Original', view_message('Original not on the server', 'This file hasn’t been uploaded to the site yet. The preview is still available.'), ['robots' => false]); exit; }
    $inlineTypes = ['image/jpeg' => 1, 'image/png' => 1, 'image/gif' => 1, 'application/pdf' => 1, 'audio/x-m4a' => 1];
    $mime = isset($inlineTypes[$a['mime']]) ? ($a['mime'] === 'audio/x-m4a' ? 'audio/mp4' : $a['mime']) : 'application/octet-stream';
    header('X-Robots-Tag: noindex');
    send_file($file, $mime, 'private, max-age=86400', $a['original_name'] ?: basename($a['rel_path']), isset($inlineTypes[$a['mime']]));
}

if ($path === '/signin') {
    header('X-Robots-Tag: noindex'); header('Cache-Control: no-store');
    if ($me) redirect(url('/vault'));
    if (nr_auth_on()) redirect(nr_signin_url(url('/vault')));
    $state = 'email'; $msg = ''; $ok = true; $email = '';
    if ($method === 'POST') {
        $email = (string) ($_POST['email'] ?? '');
        if (($_POST['step'] ?? '') === 'code') {
            [$ok, $state, $msg] = gate_verify_code($email, (string) ($_POST['code'] ?? ''));
            if ($state === 'done') redirect(url('/vault'));
        } else {
            [$ok, $state, $msg] = gate_request_code($email);
        }
    }
    view_page('Sign in', view_signin($state, $msg, $ok, $email), ['robots' => false]);
    exit;
}
if ($path === '/signout' && $method === 'POST') { $memberPost(); gate_sign_out(); redirect(url()); }

if ($path === '/favorite' && $method === 'POST') {
    $memberPost();
    $id = (string) ($_POST['id'] ?? '');
    if (!q1('SELECT 1 AS x FROM sources WHERE id = ?', [$id])) not_found();
    if (($_POST['on'] ?? '') === '1') {
        app_db()->prepare('INSERT OR IGNORE INTO favorites VALUES(?,?,?)')->execute([$me, $id, gmdate('c')]);
    } else {
        app_db()->prepare('DELETE FROM favorites WHERE email = ? AND source_id = ?')->execute([$me, $id]);
    }
    $back = (string) ($_POST['back'] ?? '');
    redirect(str_starts_with($back, BASE) && !str_contains($back, "\n") ? $back : url('/vault/' . rawurlencode($id)), 303);
}

if (str_starts_with($path, '/export') && $steward && nr_auth_on() && !nr_confirmed()) redirect(nr_signin_url(url('/export'), true));
if (preg_match('#^/export/([A-Za-z0-9._-]+\.zip)$#', $path, $m)) {
    if (!$steward) not_found();
    $file = safe_path(KITCHEN_PRIVATE . '/export', $m[1]);
    if ($file === null) not_found();
    header('X-Robots-Tag: noindex');
    send_file($file, 'application/zip', 'private, no-store', $m[1], false);
}
if ($path === '/export') {
    if (!$steward) not_found();
    header('X-Robots-Tag: noindex'); header('Cache-Control: no-store');
    if (($_GET['what'] ?? '') === 'favorites') {
        $ids = array_keys(favorites($me));
        $rows = $ids ? q('SELECT id, title, source_type, source_group FROM sources WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY title', $ids) : [];
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="kitchen-favorites.json"');
        echo json_encode(['format' => 'kitchen-favorites', 'version' => 1, 'exported_at' => gmdate('c'), 'favorites' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    $files = [];
    foreach (glob(KITCHEN_PRIVATE . '/export/*.zip') ?: [] as $f) $files[] = ['name' => basename($f), 'bytes' => filesize($f)];
    view_page('Take the archive with you', view_export($files), ['robots' => false]);
    exit;
}

// Landing: Lori's Gallery, open to everyone.
if ($path === '') {
    $group = (string) ($_GET['shelf'] ?? '');
    $groups = array_column(q("SELECT source_group g, COUNT(*) n FROM sources WHERE visibility = 'public' GROUP BY g ORDER BY n DESC"), 'n', 'g');
    if (!isset($groups[$group])) $group = '';
    $rows = q("SELECT id, title, source_group, cover_sha, capture_type, source_type FROM sources WHERE visibility = 'public'"
        . ($group !== '' ? ' AND source_group = ?' : '') . ' ORDER BY gallery_order, title', $group !== '' ? [$group] : []);
    header('Cache-Control: ' . ($me ? 'private, no-cache' : 'public, max-age=300'));
    view_page('Kitchen', view_landing($rows, $groups, $group, favorites($me)), ['canonical' => SITE . BASE, 'landing' => true,
        'description' => 'Recipe gallery from the home kitchen and access to the full library.']);
    exit;
}

// One public record.
if (preg_match('#^/gallery/([A-Za-z0-9_-]{1,80})$#', $path, $m)) {
    $s = q1("SELECT * FROM sources WHERE id = ? AND visibility = 'public'", [$m[1]]);
    if (!$s) not_found();
    header('Cache-Control: ' . ($me ? 'private, no-cache' : 'public, max-age=300'));
    view_record($s, false, favorites($me));
    exit;
}

// Everything below is the Vault.
if ($path === '/vault' || str_starts_with($path, '/vault/')) {
    header('X-Robots-Tag: noindex'); header('Cache-Control: private, no-store');
    if (!$me) { if ($method === 'GET') redirect(nr_auth_on() ? nr_signin_url($uriPath) : url('/signin')); not_found(); }

    if (preg_match('#^/vault/([A-Za-z0-9_-]{1,80})$#', $path, $m)) {
        $s = q1('SELECT * FROM sources WHERE id = ?', [$m[1]]);
        if (!$s) not_found();
        view_record($s, true, favorites($me));
        exit;
    }
    if ($path !== '/vault') not_found();

    $f = [
        'q' => trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 120)),
        'from' => (string) ($_GET['from'] ?? ''),
        'kind' => (string) ($_GET['kind'] ?? ''),
        'fav' => ($_GET['fav'] ?? '') === '1' ? '1' : '',
        'view' => ($_GET['view'] ?? '') === 'list' ? 'list' : '',
        'sort' => ($_GET['sort'] ?? '') === 'recent' ? 'recent' : '',
    ];
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $favs = favorites($me);
    $where = []; $args = []; $join = ''; $order = 's.title COLLATE NOCASE';
    $groups = array_column(q('SELECT source_group g, COUNT(*) n FROM sources GROUP BY g ORDER BY n DESC'), 'n', 'g');
    if ($f['from'] !== '' && isset($groups[$f['from']])) { $where[] = 's.source_group = ?'; $args[] = $f['from']; } else $f['from'] = '';
    $kinds = ['typed' => "s.capture_type IN ('text','text_and_attachments')", 'scan' => "s.capture_type = 'attachment_only'",
        'gallery' => "s.source_type = 'gallery'", 'pdf' => "EXISTS (SELECT 1 FROM assets a WHERE a.source_id = s.id AND a.kind = 'pdf')"];
    if (isset($kinds[$f['kind']])) $where[] = $kinds[$f['kind']]; else $f['kind'] = '';
    if ($f['fav']) {
        if (!$favs) $where[] = '0';
        else { $where[] = 's.id IN (' . implode(',', array_fill(0, count($favs), '?')) . ')'; array_push($args, ...array_map('strval', array_keys($favs))); }
    }
    if ($f['q'] !== '') {
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower($f['q']), $tok);
        $terms = array_slice($tok[0], 0, 8);
        if ($terms) {
            try {
                archive_db()->query('SELECT 1 FROM search LIMIT 1');
                $join = ' JOIN search ON search.id = s.id';
                $where[] = 'search MATCH ?';
                $args[] = implode(' ', array_map(fn($t) => '"' . $t . '"*', $terms));
                if (!$f['sort']) $order = 'bm25(search, 0, 0, 8, 1, 1)';
            } catch (PDOException $ex) {                       // no full-text support on this server: plain matching
                foreach ($terms as $t) { $where[] = "(s.title LIKE ? OR s.body_md LIKE ?)"; $args[] = "%$t%"; $args[] = "%$t%"; }
            }
        }
    }
    if ($f['sort'] === 'recent') $order = 'COALESCE(s.updated_at, s.gallery_published, s.created_at) DESC';
    $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $st = archive_db()->prepare("SELECT COUNT(*) FROM sources s$join$w"); $st->execute($args);
    $total = (int) $st->fetchColumn();
    $pages = max(1, (int) ceil($total / PER_PAGE)); $page = min($page, $pages);
    $rows = q("SELECT s.id, s.title, s.source_group, s.cover_sha, s.capture_type, s.source_type, s.asset_count, s.source_author
               FROM sources s$join$w ORDER BY $order, s.id LIMIT " . PER_PAGE . ' OFFSET ' . (($page - 1) * PER_PAGE), $args);
    $all = (int) q1('SELECT COUNT(*) n FROM sources')['n'];
    view_page('Vault', view_vault($rows, $f, $groups, $total, $all, $page, $pages, $favs), ['robots' => false]);
    exit;
}

not_found();
