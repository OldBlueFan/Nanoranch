<?php
/**
 * nanoranch — the one place this site sends email from.
 *
 * Sends through the mail provider's authenticated SMTP (Proton), so messages
 * are DKIM-signed and pass the domain's DMARC policy. Used by Kitchen,
 * Boston Begins and the message form.
 *
 * The token lives outside the web root and outside git, in
 *   <parent of the site folder>/nanoranch-private/mail.php
 * written by `php lib/mail-tool.php setup`. NANORANCH_PRIVATE overrides the
 * folder for tests.
 *
 * Until that file exists, mail goes out through PHP's mail() as it did before.
 * Once it exists, a failed send is reported as failed. It never falls back to
 * unsigned mail.
 */
declare(strict_types=1);

function nr_mail_file(): string
{
    $dir = getenv('NANORANCH_PRIVATE') ?: dirname(__DIR__, 2) . '/nanoranch-private';
    return rtrim($dir, '/') . '/mail.php';
}

function nr_mail_config(): ?array
{
    $file = nr_mail_file();
    if (!is_file($file)) return null;
    $c = require $file;
    if (!is_array($c)) $c = [];
    return $c + ['host' => 'smtp.protonmail.ch', 'port' => 587, 'username' => '', 'password' => '', 'timeout' => 10, 'cafile' => ''];
}

function nr_mail_line(string $s): string
{
    return trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $s));
}

function nr_mail_word(string $s): string
{
    $s = nr_mail_line($s);
    if (preg_match('/^[\x20-\x7E]*$/', $s)) return $s;
    $out = [];                                   // RFC 2047: each encoded word stays under 75 characters
    foreach (mb_str_split($s, 10, 'UTF-8') as $part) $out[] = '=?UTF-8?B?' . base64_encode($part) . '?=';
    return implode("\r\n ", $out);
}

/**
 * Sends one plain-text message. $o: from_name, reply_to, legacy_from.
 * With SMTP configured, the From address is always the token's own address.
 */
function nr_send_mail(string $to, string $subject, string $body, array $o = []): bool
{
    $to = nr_mail_line($to);
    if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) return false;
    $cfg = nr_mail_config();
    $from = nr_mail_line($cfg ? (string) $cfg['username'] : (string) ($o['legacy_from'] ?? ''));
    if (filter_var($from, FILTER_VALIDATE_EMAIL) === false) {
        error_log('[nanoranch-mail] no valid sender address');
        return false;
    }
    $name = nr_mail_word((string) ($o['from_name'] ?? 'nanoranch'));
    if (!str_starts_with($name, '=?')) $name = '"' . addcslashes($name, '"\\') . '"';
    $h = [
        'From: ' . $name . ' <' . $from . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ];
    $reply = nr_mail_line((string) ($o['reply_to'] ?? ''));
    if (filter_var($reply, FILTER_VALIDATE_EMAIL) !== false) $h[] = 'Reply-To: ' . $reply;
    $payload = rtrim(chunk_split(base64_encode((string) preg_replace('/\r\n|\r|\n/', "\r\n", $body)), 76, "\r\n"));

    if (!$cfg) return @mail($to, nr_mail_word($subject), $payload, implode("\r\n", $h), '-f' . $from);

    $h[] = 'To: <' . $to . '>';
    $h[] = 'Subject: ' . nr_mail_word($subject);
    $h[] = 'Date: ' . date(DATE_RFC2822);
    $h[] = 'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . substr(strrchr($from, '@'), 1) . '>';
    try {
        nr_smtp_send($cfg, $from, $to, implode("\r\n", $h) . "\r\n\r\n" . $payload);
        return true;
    } catch (RuntimeException $e) {
        error_log('[nanoranch-mail] ' . $e->getMessage());   // server replies only; never the token, recipient or message
        return false;
    }
}

function nr_smtp_send(array $cfg, string $from, string $to, string $data): void
{
    $deadline = microtime(true) + (int) $cfg['timeout'];
    $ssl = ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $cfg['host'], 'SNI_enabled' => true];
    if ($cfg['cafile'] !== '') $ssl['cafile'] = $cfg['cafile'];
    $s = @stream_socket_client('tcp://' . $cfg['host'] . ':' . (int) $cfg['port'], $no, $err, (float) $cfg['timeout'],
        STREAM_CLIENT_CONNECT, stream_context_create(['ssl' => $ssl]));
    if (!$s) throw new RuntimeException('connect failed: ' . nr_mail_line((string) $err));
    try {
        $read = function (string $step, int $want) use ($s, $deadline): string {
            $all = '';
            do {
                $left = $deadline - microtime(true);
                if ($left <= 0) throw new RuntimeException($step . ': timed out');
                stream_set_timeout($s, (int) max(1, ceil($left)));
                $line = fgets($s, 2048);
                if ($line === false) throw new RuntimeException($step . ': connection lost or timed out');
                $all .= $line;
            } while (isset($line[3]) && $line[3] === '-');
            if ((int) substr($line, 0, 3) !== $want) throw new RuntimeException($step . ': server replied ' . (int) substr($line, 0, 3));
            return $all;
        };
        $say = function (string $cmd) use ($s): void {
            for ($cmd .= "\r\n"; $cmd !== ''; $cmd = substr($cmd, $n)) {
                $n = @fwrite($s, $cmd);
                if (!$n) throw new RuntimeException('connection lost while sending');
            }
        };
        $read('greeting', 220);
        $say('EHLO nanoranch.org');
        if (!preg_match('/^250[ -]STARTTLS\s*$/mi', $read('hello', 250))) throw new RuntimeException('server does not offer encryption');
        $say('STARTTLS');
        $read('starttls', 220);
        if (@stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT) !== true) {
            throw new RuntimeException('could not establish a verified encrypted connection');
        }
        $say('EHLO nanoranch.org');
        $read('hello again', 250);
        $say('AUTH PLAIN ' . base64_encode("\0" . $cfg['username'] . "\0" . $cfg['password']));
        $read('sign-in', 235);
        $say('MAIL FROM:<' . $from . '>');
        $read('sender', 250);
        $say('RCPT TO:<' . $to . '>');
        $read('recipient', 250);
        $say('DATA');
        $read('data', 354);
        $say(preg_replace('/^\./m', '..', $data) . "\r\n.");
        $read('message', 250);
        @fwrite($s, "QUIT\r\n");
    } finally {
        fclose($s);
    }
}
