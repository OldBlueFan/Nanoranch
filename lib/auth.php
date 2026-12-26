<?php
/**
 * nanoranch — one sign-in for every private area of the site.
 *
 * A person signs in once at /account/ with an emailed six-digit code. What
 * they can open is decided here, on the server, from one private list that
 * admins edit at /account/people.php. Being an admin does not by itself open
 * any area; access is always granted explicitly.
 *
 * Everything is in nanoranch-private/auth.sqlite, outside the web root and
 * git. Until `php lib/auth-tool.php init` creates that file, nr_auth_on() is
 * false and each area keeps using its own earlier sign-in.
 */
declare(strict_types=1);

require_once __DIR__ . '/mailer.php';

const NR_IDLE_DAYS = 30;        // signed out after this long without a visit
const NR_MAX_DAYS = 180;        // and always after this long
const NR_CODE_MINUTES = 10;
const NR_CODE_TRIES = 5;
const NR_CONFIRM_HOURS = 12;    // sensitive actions need a code this recent

function nr_auth_file(): string { return dirname(nr_mail_file()) . '/auth.sqlite'; }
function nr_auth_on(): bool { static $on = null; return $on ??= is_file(nr_auth_file()); }
function nr_areas(): array { static $a = null; return $a ??= require __DIR__ . '/areas.php'; }
function nr_norm(string $email): string { return strtolower(trim($email)); }

function nr_db(): PDO
{
    static $db = null;
    if ($db === null) {
        $db = new PDO('sqlite:' . nr_auth_file(), null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $db->exec('PRAGMA busy_timeout = 4000');
        $db->exec('PRAGMA foreign_keys = ON');
    }
    return $db;
}

function nr_auth_schema(): void
{
    nr_db()->exec('
      CREATE TABLE IF NOT EXISTS people(email TEXT PRIMARY KEY, name TEXT NOT NULL, admin INTEGER NOT NULL DEFAULT 0, created INTEGER NOT NULL);
      CREATE TABLE IF NOT EXISTS access(email TEXT NOT NULL REFERENCES people ON DELETE CASCADE, area TEXT NOT NULL, role TEXT NOT NULL, PRIMARY KEY(email, area));
      CREATE TABLE IF NOT EXISTS sessions(id TEXT PRIMARY KEY, email TEXT NOT NULL REFERENCES people ON DELETE CASCADE, created INTEGER NOT NULL, seen INTEGER NOT NULL, confirmed INTEGER NOT NULL);
      CREATE TABLE IF NOT EXISTS codes(id TEXT PRIMARY KEY, email TEXT NOT NULL, hash TEXT NOT NULL, created INTEGER NOT NULL, tries INTEGER NOT NULL DEFAULT 0);
      CREATE TABLE IF NOT EXISTS hits(k TEXT NOT NULL, at INTEGER NOT NULL);
      CREATE INDEX IF NOT EXISTS hits_k ON hits(k, at);
      CREATE TABLE IF NOT EXISTS log(at INTEGER NOT NULL, who TEXT NOT NULL, what TEXT NOT NULL);');
    @chmod(nr_auth_file(), 0600);
}

function nr_run(string $sql, array $args = []): PDOStatement { $s = nr_db()->prepare($sql); $s->execute($args); return $s; }
function nr_log(string $who, string $what): void { nr_run('INSERT INTO log VALUES(?,?,?)', [time(), $who, $what]); }

// ── Cookies ─────────────────────────────────────────────────────────────────

function nr_https(): bool { return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'; }
function nr_cookie_name(string $what): string { return (nr_https() ? '__Host-' : '') . 'nr_' . $what; }
function nr_cookie(string $what): string
{
    $v = $_COOKIE[nr_cookie_name($what)] ?? '';
    return is_string($v) && preg_match('/^[a-f0-9]{64}$/', $v) ? $v : '';
}
function nr_set_cookie(string $what, string $value, int $expires): void
{
    setcookie(nr_cookie_name($what), $value, ['expires' => $expires, 'path' => '/', 'secure' => nr_https(), 'httponly' => true, 'samesite' => 'Lax']);
    if ($value === '') unset($_COOKIE[nr_cookie_name($what)]); else $_COOKIE[nr_cookie_name($what)] = $value;
}

// ── Who is this, and what may they open ─────────────────────────────────────

/** The signed-in person: email, name, admin, confirmed. Null for a visitor. */
function nr_user(bool $fresh = false): ?array
{
    static $user = false;
    if ($user !== false && !$fresh) return $user;
    $token = nr_auth_on() ? nr_cookie('session') : '';
    if ($token === '') return $user = null;
    $now = time(); $id = hash('sha256', $token);
    $r = nr_run('SELECT s.seen, s.confirmed, p.email, p.name, p.admin FROM sessions s JOIN people p ON p.email = s.email
        WHERE s.id = ? AND s.seen > ? AND s.created > ?', [$id, $now - NR_IDLE_DAYS * 86400, $now - NR_MAX_DAYS * 86400])->fetch();
    if (!$r) return $user = null;
    if ($r['seen'] < $now - 86400) {
        nr_run('UPDATE sessions SET seen = ? WHERE id = ?', [$now, $id]);
        nr_set_cookie('session', $token, $now + NR_IDLE_DAYS * 86400);
    }
    return $user = $r;
}

/** This person's role in an area, or null if they have no access. */
function nr_role(string $area, ?string $email = null): ?string
{
    $email ??= nr_user()['email'] ?? null;
    if ($email === null || !isset(nr_areas()[$area])) return null;
    $role = nr_run('SELECT role FROM access WHERE email = ? AND area = ?', [$email, $area])->fetchColumn();
    return is_string($role) && isset(nr_areas()[$area]['roles'][$role]) ? $role : null;
}

/** True if this person entered a code recently enough for a sensitive action. */
function nr_confirmed(): bool { return (nr_user()['confirmed'] ?? 0) > time() - NR_CONFIRM_HOURS * 3600; }

function nr_signin_url(string $next, bool $confirm = false): string
{
    return '/account/?' . http_build_query(['next' => $next] + ($confirm ? ['confirm' => 1] : []));
}

/** For new areas: lets people with access through and sends everyone else to sign in. */
function nr_require(string $area): array
{
    header('Cache-Control: private, no-store');
    header('X-Robots-Tag: noindex');
    $u = nr_user(); $role = nr_role($area);
    if (!$u || !$role) {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') header('Location: ' . nr_signin_url((string) ($_SERVER['REQUEST_URI'] ?? '/')), true, 302);
        else http_response_code(403);
        exit;
    }
    return $u + ['role' => $role];
}

/** Only ever returns an address inside a known area or the account pages. */
function nr_next(string $next): string
{
    if (!preg_match('#^/[A-Za-z0-9/_?=&.%+-]*$#D', $next) || str_starts_with($next, '//') || str_contains($next, '..')) return '';
    foreach (array_merge(array_column(nr_areas(), 'base'), ['/account']) as $base) {
        if ($next === $base || str_starts_with($next, $base . '/') || str_starts_with($next, $base . '?')) return $next;
    }
    return '';
}
function nr_area_of(string $path): ?string
{
    foreach (nr_areas() as $key => $a) if ($path === $a['base'] || preg_match('#^' . preg_quote($a['base'], '#') . '[/?]#', $path)) return $key;
    return null;
}

/** Every signed-in form carries this; it is tied to the one session. */
function nr_csrf(): string { return hash('sha256', 'csrf|' . nr_cookie('session')); }
function nr_post_ok(bool $signedIn): bool
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '') {
        if (parse_url($origin, PHP_URL_HOST) !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) return false;
    } elseif (!in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin', ['same-origin', 'none'], true)) return false;
    return !$signedIn || (nr_user() && hash_equals(nr_csrf(), (string) ($_POST['csrf'] ?? '')));
}

// ── Signing in ──────────────────────────────────────────────────────────────

/** Counts one use of $key and says whether it is still under $max in $seconds. */
function nr_under(string $key, int $max, int $seconds): bool
{
    $k = hash('sha256', $key);
    if (nr_run('SELECT COUNT(*) FROM hits WHERE k = ? AND at > ?', [$k, time() - $seconds])->fetchColumn() >= $max) return false;
    nr_run('INSERT INTO hits VALUES(?,?)', [$k, time()]);
    return true;
}

/**
 * Email step. Returns an error message, or '' when the person should look for
 * a code. The answer and the wait are the same whoever asks, so this cannot be
 * used to find out who has an account. A code only works in the browser that
 * asked for it.
 */
function nr_request_code(string $email): string
{
    $until = microtime(true) + (float) (getenv('NANORANCH_REPLY_FLOOR') ?: 3);
    $email = nr_norm($email); $now = time();
    if (strlen($email) > 200 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) return 'That doesn’t look like an email address. Try again?';
    nr_run('DELETE FROM codes WHERE created < ?', [$now - 86400]);
    nr_run('DELETE FROM hits WHERE at < ?', [$now - 86400]);
    nr_run('DELETE FROM sessions WHERE seen < ?', [$now - NR_IDLE_DAYS * 86400]);
    if (!nr_under('ip|' . ($_SERVER['REMOTE_ADDR'] ?? ''), 60, 86400)) return 'Too many requests from this connection today. Please try again tomorrow.';
    $prior = nr_cookie('code');                      // a double tap keeps the code already on its way
    if ($prior !== '' && nr_run('SELECT 1 FROM codes WHERE id = ? AND email = ? AND created > ?', [hash('sha256', $prior), $email, $now - 20])->fetchColumn()) return '';
    $nonce = bin2hex(random_bytes(32));
    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    nr_run('INSERT INTO codes(id, email, hash, created) VALUES(?,?,?,?)', [hash('sha256', $nonce), $email, password_hash($code, PASSWORD_DEFAULT), $now]);
    nr_set_cookie('code', $nonce, $now + NR_CODE_MINUTES * 60);
    $known = nr_run('SELECT 1 FROM people WHERE email = ?', [$email])->fetchColumn();
    if ($known && nr_under('mail|' . $email, 5, 900) && nr_under('mailday|' . $email, 20, 86400)) nr_send_code($email, $code);
    usleep((int) max(0, ($until - microtime(true)) * 1e6));
    return '';
}

function nr_send_code(string $email, string $code): bool
{
    if (PHP_SAPI === 'cli-server' && !getenv('NANORANCH_MAIL_LIVE')) {      // local preview: no mail server
        error_log("[nanoranch] sign-in code for {$email}: {$code}");
        if (getenv('NANORANCH_TEST_CODE_FILE')) file_put_contents(getenv('NANORANCH_TEST_CODE_FILE'), $code);
        return true;
    }
    return nr_send_mail($email, 'Your nanoranch sign-in code: ' . $code,
        "Your sign-in code for nanoranch:\n\n    {$code}\n\nEnter it on the page where you asked for it. It expires in " . NR_CODE_MINUTES
        . " minutes.\n\nNo one will ever ask you for this code. If you didn’t request it, you can ignore this email.\n",
        ['from_name' => 'nanoranch', 'legacy_from' => 'noreply@nanoranch.org']);
}

/** Code step. Signs the person in and returns true, or false if the code is no good. */
function nr_verify_code(string $code): bool
{
    $nonce = nr_cookie('code'); $now = time();
    if ($nonce === '') return false;
    $id = hash('sha256', $nonce);
    $took = nr_run('UPDATE codes SET tries = tries + 1 WHERE id = ? AND tries < ? AND created > ?', [$id, NR_CODE_TRIES, $now - NR_CODE_MINUTES * 60])->rowCount();
    if ($took !== 1) return false;
    $row = nr_run('SELECT c.email, c.hash, p.email AS known FROM codes c LEFT JOIN people p ON p.email = c.email WHERE c.id = ?', [$id])->fetch();
    if (!$row || !password_verify((string) preg_replace('/\D+/', '', $code), $row['hash']) || !$row['known']) return false;
    if (nr_run('DELETE FROM codes WHERE id = ?', [$id])->rowCount() !== 1) return false;       // one use only
    nr_set_cookie('code', '', $now - 3600);
    if (nr_cookie('session') !== '') nr_run('DELETE FROM sessions WHERE id = ?', [hash('sha256', nr_cookie('session'))]);
    $token = bin2hex(random_bytes(32));
    nr_run('INSERT INTO sessions VALUES(?,?,?,?,?)', [hash('sha256', $token), $row['email'], $now, $now, $now]);
    nr_set_cookie('session', $token, $now + NR_IDLE_DAYS * 86400);
    nr_user(true);
    nr_log($row['email'], 'signed in');
    return true;
}

function nr_sign_out(): void
{
    if (nr_cookie('session') !== '') nr_run('DELETE FROM sessions WHERE id = ?', [hash('sha256', nr_cookie('session'))]);
    nr_set_cookie('session', '', time() - 3600);
    nr_user(true);
}

// ── Managing people (the caller checks for a confirmed admin first) ─────────

function nr_people(): array
{
    $people = nr_run('SELECT p.*, (SELECT MAX(seen) FROM sessions s WHERE s.email = p.email) AS seen,
        (SELECT COUNT(*) FROM sessions s WHERE s.email = p.email) AS devices FROM people p ORDER BY p.name COLLATE NOCASE, p.email')->fetchAll();
    $access = [];
    foreach (nr_run('SELECT * FROM access')->fetchAll() as $a) $access[$a['email']][$a['area']] = $a['role'];
    foreach ($people as &$p) $p['access'] = $access[$p['email']] ?? [];
    return $people;
}

/** Adds or updates one person. $access maps area to role. Returns an error or ''. */
function nr_save_person(string $by, string $email, string $name, bool $admin, array $access, bool $new): string
{
    $email = nr_norm($email); $name = mb_substr(nr_mail_line($name), 0, 80);
    if (strlen($email) > 200 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) return 'That doesn’t look like an email address.';
    if ($name === '') return 'Please give them a name.';
    $db = nr_db(); $db->exec('BEGIN IMMEDIATE');
    try {
        $was = nr_run('SELECT * FROM people WHERE email = ?', [$email])->fetch();
        $error = $new && $was ? 'That address is already on the list.' : (!$new && !$was ? 'That person is no longer on the list.' : '');
        if ($error === '' && $was && $was['admin'] && !$admin && nr_last_admin($email)) $error = 'nanoranch needs at least one admin.';
        if ($error !== '') { $db->exec('ROLLBACK'); return $error; }
        nr_run('INSERT INTO people VALUES(?,?,?,?) ON CONFLICT(email) DO UPDATE SET name = excluded.name, admin = excluded.admin', [$email, $name, (int) $admin, time()]);
        nr_run('DELETE FROM access WHERE email = ?', [$email]);
        $can = [];
        foreach (nr_areas() as $key => $a) {
            $role = $access[$key] ?? '';
            if (!is_string($role) || !isset($a['roles'][$role])) continue;
            nr_run('INSERT INTO access VALUES(?,?,?)', [$email, $key, $role]);
            $can[] = $key . '=' . $role;
        }
        nr_log($by, ($new ? 'added ' : 'updated ') . $email . ': ' . (implode(', ', $can) ?: 'no areas') . ($admin ? ', admin' : ''));
        $db->exec('COMMIT');
        return '';
    } catch (Throwable $e) { $db->exec('ROLLBACK'); throw $e; }
}
function nr_last_admin(string $email): bool { return !nr_run('SELECT 1 FROM people WHERE admin = 1 AND email <> ?', [$email])->fetchColumn(); }

function nr_remove_person(string $by, string $email): string
{
    $email = nr_norm($email);
    $db = nr_db(); $db->exec('BEGIN IMMEDIATE');
    $p = nr_run('SELECT admin FROM people WHERE email = ?', [$email])->fetch();
    if ($p && $p['admin'] && nr_last_admin($email)) { $db->exec('ROLLBACK'); return 'nanoranch needs at least one admin.'; }
    nr_run('DELETE FROM people WHERE email = ?', [$email]);          // access and sessions go with it
    if ($p) nr_log($by, 'removed ' . $email);
    $db->exec('COMMIT');
    return '';
}
function nr_end_sessions(string $by, string $email): void
{
    nr_run('DELETE FROM sessions WHERE email = ?', [nr_norm($email)]);
    nr_log($by, 'signed out all devices for ' . nr_norm($email));
}

function nr_send_invite(string $byName, string $email): bool
{
    $areas = [];
    foreach (nr_areas() as $key => $a) if (nr_role($key, nr_norm($email))) $areas[] = $a['name'];
    if (!$areas) return false;
    $list = implode(' and ', $areas);
    if (PHP_SAPI === 'cli-server' && !getenv('NANORANCH_MAIL_LIVE')) return true;
    return nr_send_mail($email, "You have access to $list on nanoranch",
        "$byName gave you access to $list on nanoranch.\n\nSign in with this email address:\nhttps://nanoranch.org/account/\n\nThere is no password. You’ll be emailed a six-digit code each time you sign in.\n",
        ['from_name' => 'nanoranch', 'legacy_from' => 'noreply@nanoranch.org']);
}
