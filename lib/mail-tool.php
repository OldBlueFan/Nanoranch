<?php
/**
 * nanoranch mail — command-line helper, run on the host over ssh:
 *   php ~/nanoranch.org/lib/mail-tool.php setup             save the Proton SMTP token
 *   php ~/nanoranch.org/lib/mail-tool.php test you@you.com  send a test message
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/mailer.php';

$cmd = $argv[1] ?? '';
if ($cmd === 'setup') {
    $file = nr_mail_file();
    echo "Sending address [noreply@nanoranch.org]: ";
    $user = trim((string) fgets(STDIN)) ?: 'noreply@nanoranch.org';
    if (filter_var($user, FILTER_VALIDATE_EMAIL) === false) { fwrite(STDERR, "That isn't an email address. Nothing saved.\n"); exit(1); }
    echo "Paste the SMTP token, then press Return (it stays hidden): ";
    $tty = stream_isatty(STDIN);
    if ($tty) shell_exec('stty -echo');
    try { $token = trim((string) fgets(STDIN)); } finally { if ($tty) shell_exec('stty echo'); }
    echo "\n";
    if ($token === '') { fwrite(STDERR, "No token entered. Nothing saved.\n"); exit(1); }
    if (!is_dir(dirname($file))) mkdir(dirname($file), 0700, true);
    umask(0077);
    $tmp = $file . '.new';
    $ok = file_put_contents($tmp, "<?php\n// Written by lib/mail-tool.php. Keep private.\nreturn " . var_export(['username' => $user, 'password' => $token], true) . ";\n") !== false
        && rename($tmp, $file);
    if (!$ok) { fwrite(STDERR, "Could not write $file\n"); exit(1); }
    echo "Saved to $file\n";
    exit(0);
}
if ($cmd === 'test' && isset($argv[2])) {
    if (!nr_mail_config()) { fwrite(STDERR, "No token saved yet. Run setup first.\n"); exit(1); }
    ini_set('error_log', ''); ini_set('log_errors', '1');
    $ok = nr_send_mail($argv[2], 'nanoranch mail test', "This is a test from nanoranch.org.\n\nIf there is no authentication warning on it, sending is set up correctly.\n");
    echo $ok ? "Accepted by the mail server. Check that inbox.\n" : "Not sent. The reason is on the line above.\n";
    exit($ok ? 0 : 1);
}
echo "Usage: php mail-tool.php setup | test ADDRESS\n";
exit(1);
