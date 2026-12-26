<?php
/**
 * Kitchen — sign-in gate. Same method as Boston Begins: an emailed six-digit
 * code for addresses on the member list, then a signed HttpOnly cookie.
 * Members, codes and the signing secret all live in the private folder,
 * outside the web root and outside git.
 */
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/lib/auth.php';     // once the shared sign-in is on, it decides who is a member

const GATE_COOKIE = 'kitchen_access';

function gate_config(): array
{
    static $c = null;
    if ($c === null) {
        $f = KITCHEN_PRIVATE . '/config.php';
        $c = (is_file($f) ? require $f : []) + [
            'members' => [], 'mail_from' => 'kitchen@nanoranch.org', 'mail_from_name' => 'Kitchen',
            'contact' => '', 'session_days' => 30, 'code_ttl_minutes' => 10, 'max_attempts' => 5,
            'resend_seconds' => 60, 'max_codes_per_day' => 12, 'max_ip_per_day' => 60,
            'reply_floor_seconds' => 3,
        ];
        $m = [];
        foreach ($c['members'] as $email => $info) {
            $m[strtolower(trim((string) $email))] = (array) $info + ['name' => '', 'role' => 'member'];
        }
        $c['members'] = $m;
    }
    return $c;
}

function gate_secret(): string
{
    $file = KITCHEN_PRIVATE . '/secret.key';
    if (!is_file($file)) {
        $secret = bin2hex(random_bytes(32));
        file_put_contents($file, $secret, LOCK_EX);
        @chmod($file, 0600);
        return $secret;
    }
    return trim((string) file_get_contents($file));
}

function gate_norm(string $email): string { return strtolower(trim($email)); }
function gate_member(string $email): ?array
{
    if (nr_auth_on()) return ($role = nr_role('kitchen', $email)) ? ['name' => '', 'role' => $role] : null;
    return gate_config()['members'][gate_norm($email)] ?? null;
}
function gate_sign(string $payload): string { return hash_hmac('sha256', $payload, gate_secret()); }
function gate_secure(): bool { return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'; }

function gate_cookie_opts(int $expires): array
{
    return ['expires' => $expires, 'path' => BASE, 'secure' => gate_secure(), 'httponly' => true, 'samesite' => 'Lax'];
}

function gate_issue_session(string $email): void
{
    $expires = time() + gate_config()['session_days'] * 86400;
    $payload = bin2hex(gate_norm($email)) . '.' . $expires;
    $value = $payload . '.' . gate_sign($payload);
    setcookie(GATE_COOKIE, $value, gate_cookie_opts($expires));
    $_COOKIE[GATE_COOKIE] = $value;
}

/** The signed-in member's email, or null. A removed member stops working at once. */
function gate_session_email(): ?string
{
    if (nr_auth_on()) return nr_role('kitchen') ? nr_user()['email'] : null;
    $raw = $_COOKIE[GATE_COOKIE] ?? '';
    if (!is_string($raw) || substr_count($raw, '.') !== 2) return null;
    [$hex, $expires, $sig] = explode('.', $raw);
    if (!ctype_xdigit($hex) || strlen($hex) % 2 !== 0 || !ctype_digit($expires)) return null;
    if ((int) $expires < time()) return null;
    if (!hash_equals(gate_sign($hex . '.' . $expires), $sig)) return null;
    $email = (string) hex2bin($hex);
    return gate_member($email) ? $email : null;
}

function gate_sign_out(): void
{
    if (nr_auth_on()) { nr_sign_out(); return; }
    setcookie(GATE_COOKIE, '', gate_cookie_opts(time() - 3600));
    unset($_COOKIE[GATE_COOKIE]);
}

/** Per-member token that every state-changing POST must carry. */
function gate_csrf(string $email): string { return gate_sign('csrf|' . gate_norm($email)); }

function gate_store_path(string $kind, string $key): string
{
    return KITCHEN_PRIVATE . '/codes/' . $kind . '-' . hash('sha256', $key) . '.json';
}
function gate_store_read(string $file): array
{
    if (!is_file($file)) return [];
    $d = json_decode((string) file_get_contents($file), true);
    return is_array($d) ? $d : [];
}
function gate_store_write(string $file, array $data): void
{
    if (!is_dir(dirname($file))) @mkdir(dirname($file), 0700, true);
    file_put_contents($file, json_encode($data), LOCK_EX);
}

/**
 * Email step. Returns [ok, state('code'|'email'), message].
 * The reply is the same whether or not the address is a member, so the page
 * cannot be used to find out who belongs.
 */
function gate_request_code(string $email): array
{
    // Sending takes a moment. Every reply waits the same minimum, so the wait
    // does not reveal who is a member either.
    $until = microtime(true) + (float) gate_config()['reply_floor_seconds'];
    $result = gate_request_code_now($email);
    if ($result[0]) usleep((int) max(0, ($until - microtime(true)) * 1e6));
    return $result;
}

function gate_request_code_now(string $email): array
{
    $cfg = gate_config();
    $email = gate_norm($email);
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return [false, 'email', 'That doesn’t look like an email address. Try again?'];
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $ipFile = gate_store_path('ip', $ip . '-' . date('Y-m-d'));
    $ipData = gate_store_read($ipFile);
    if (($ipData['count'] ?? 0) >= $cfg['max_ip_per_day']) {
        return [false, 'email', 'Too many requests from this connection today. Please try again tomorrow.'];
    }
    gate_store_write($ipFile, ['count' => ($ipData['count'] ?? 0) + 1]);
    $same = [true, 'code', 'If that address is on the member list, a six-digit code is on its way. It’s good for '
        . $cfg['code_ttl_minutes'] . ' minutes. If nothing arrives in a couple of minutes, ask again.'];
    if (!gate_member($email)) return $same;
    $file = gate_store_path('code', $email);
    $data = gate_store_read($file);
    $now = time();
    if (($data['last_sent'] ?? 0) > $now - $cfg['resend_seconds']) return $same;
    $sameDay = date('Y-m-d', (int) ($data['day'] ?? 0)) === date('Y-m-d');
    if ($sameDay && ($data['sent_today'] ?? 0) >= $cfg['max_codes_per_day']) return $same;
    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    gate_store_write($file, [
        'hash' => password_hash($code, PASSWORD_DEFAULT), 'expires' => $now + $cfg['code_ttl_minutes'] * 60,
        'attempts' => 0, 'last_sent' => $now, 'day' => $now,
        'sent_today' => ($sameDay ? ($data['sent_today'] ?? 0) : 0) + 1,
    ]);
    if (!gate_send_code_email($email, $code)) {          // let them ask again straight away
        $failed = gate_store_read($file);
        $failed['last_sent'] = 0;
        gate_store_write($file, $failed);
    }
    return $same;
}

function gate_send_code_email(string $email, string $code): bool
{
    $cfg = gate_config();
    $subject = 'Your Kitchen sign-in code: ' . $code;
    $body = "Your sign-in code for Kitchen at nanoranch:\n\n    {$code}\n\n"
        . "Enter it on the page where you asked for it. It expires in {$cfg['code_ttl_minutes']} minutes.\n\n"
        . "If you didn’t ask for this, you can ignore this email.\n";
    if ((PHP_SAPI === 'cli-server' || PHP_SAPI === 'cli') && !getenv('NANORANCH_MAIL_LIVE')) {   // local preview and tests: no mail server
        error_log("[kitchen] sign-in code for {$email}: {$code}");
        if (getenv('KITCHEN_TEST_CODE_FILE')) file_put_contents(getenv('KITCHEN_TEST_CODE_FILE'), $code);
        return true;
    }
    return nr_send_mail($email, $subject, $body, ['from_name' => $cfg['mail_from_name'], 'reply_to' => $cfg['contact'], 'legacy_from' => $cfg['mail_from']]);
}

/** Code step. Returns [ok, state('done'|'code'|'email'), message]. */
function gate_verify_code(string $email, string $code): array
{
    $cfg = gate_config();
    $email = gate_norm($email);
    $code = preg_replace('/\D+/', '', $code);
    $file = gate_store_path('code', $email);
    $data = gate_member($email) ? gate_store_read($file) : [];
    if (empty($data['hash']) || ($data['expires'] ?? 0) < time()) {
        return [false, 'code', 'That code didn’t match or has expired. Check the digits, or ask for a fresh one.'];
    }
    if (($data['attempts'] ?? 0) >= $cfg['max_attempts']) {
        @unlink($file);
        return [false, 'email', 'Too many tries. Enter your email to get a fresh code.'];
    }
    $data['attempts'] = ($data['attempts'] ?? 0) + 1;
    gate_store_write($file, $data);
    if (strlen($code) !== 6 || !password_verify($code, $data['hash'])) {
        return [false, 'code', 'That code didn’t match or has expired. Check the digits, or ask for a fresh one.'];
    }
    @unlink($file);
    gate_issue_session($email);
    return [true, 'done', 'Welcome in.'];
}

/** POSTs must come from this site. */
function gate_origin_ok(): bool
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin === '') {
        $site = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
        return $site === '' || $site === 'same-origin' || $site === 'none';
    }
    return parse_url($origin, PHP_URL_HOST) === parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
}
