<?php
/**
 * nanoranch sign-in — command-line helper, run on the host over ssh:
 *   php ~/nanoranch.org/lib/auth-tool.php init          turn on the shared sign-in
 *   php ~/nanoranch.org/lib/auth-tool.php admin EMAIL   make someone an admin (if you are ever locked out)
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/auth.php';

$cmd = $argv[1] ?? '';
$file = nr_auth_file();
if ($cmd === 'admin' && isset($argv[2])) {
    if (!is_file($file)) { fwrite(STDERR, "Not set up yet. Run init first.\n"); exit(1); }
    $email = nr_norm($argv[2]);
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) { fwrite(STDERR, "That isn't an email address.\n"); exit(1); }
    nr_run('INSERT INTO people VALUES(?,?,1,?) ON CONFLICT(email) DO UPDATE SET admin = 1', [$email, explode('@', $email)[0], time()]);
    nr_log('command line', "made $email an admin");
    echo "$email is an admin.\n";
    exit(0);
}
if ($cmd !== 'init') { echo "Usage: php auth-tool.php init | admin EMAIL\n"; exit(1); }
if (is_file($file)) { echo "The shared sign-in is already on. Nothing changed.\n"; exit(0); }

// Bring over the people who can already sign in, with the access they have now.
$people = [];
$kitchen = (getenv('KITCHEN_PRIVATE') ?: dirname(dirname($file)) . '/kitchen-private') . '/config.php';
if (is_file($kitchen)) foreach ((require $kitchen)['members'] ?? [] as $email => $m) {
    $people[nr_norm((string) $email)] = ['name' => (string) ($m['name'] ?? ''), 'access' => ['kitchen' => ($m['role'] ?? '') === 'steward' ? 'steward' : 'member']];
}
$boston = dirname(__DIR__) . '/space/boston/private/config.php';
if (is_file($boston)) foreach ((require $boston)['allowed_emails'] ?? [] as $email) {
    $email = nr_norm((string) $email);
    $people[$email] ??= ['name' => '', 'access' => []];
    $people[$email]['access']['boston'] = 'member';
}
$people = array_filter($people, fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL) !== false, ARRAY_FILTER_USE_KEY);
echo "People who can sign in today:\n";
foreach ($people as $email => $p) echo "  $email  (" . implode(', ', array_keys($p['access'])) . ")\n";
if (!$people) echo "  none found\n";
$default = '';
foreach ($people as $email => $p) if (($p['access']['kitchen'] ?? '') === 'steward') { $default = $email; break; }
echo "Which email address is the admin?" . ($default ? " [$default]" : '') . ' ';
$admin = nr_norm((string) fgets(STDIN)) ?: $default;
if (filter_var($admin, FILTER_VALIDATE_EMAIL) === false) { fwrite(STDERR, "That isn't an email address. Nothing changed.\n"); exit(1); }
$people[$admin] ??= ['name' => '', 'access' => []];

if (!is_dir(dirname($file))) mkdir(dirname($file), 0700, true);
umask(0077);
nr_auth_schema();
foreach ($people as $email => $p) nr_save_person('setup', (string) $email, $p['name'] ?: explode('@', (string) $email)[0], $email === $admin, $p['access'], true);
echo "The shared sign-in is on. Admin: $admin\nSign in at https://nanoranch.org/account/\n";
