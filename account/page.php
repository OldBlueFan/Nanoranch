<?php
/** nanoranch account pages — shared frame. No scripts are used or allowed. */
declare(strict_types=1);
if (realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }

require dirname(__DIR__) . '/lib/auth.php';

header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

function h(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function go(string $to): never { header('Location: ' . $to, true, 303); exit; }
function csrf(): string { return '<input type="hidden" name="csrf" value="' . h(nr_csrf()) . '">'; }
function flash(string $msg, bool $bad = false): string { return $msg === '' ? '' : '<p class="a-flash' . ($bad ? ' a-flash--bad' : '') . '" role="' . ($bad ? 'alert' : 'status') . '">' . h($msg) . '</p>'; }

/** $card: the link-preview card of the area a signed-out visitor was sent here from, if it has one. */
function page(string $title, string $main, bool $wide = false, ?array $card = null): never
{
    $u = nr_user(); $site = 'https://nanoranch.org'; ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= h($title) ?> — nano};{ranch</title>
<?php if ($card): ?><meta property="og:title" content="<?= h($card['title']) ?>">
<meta property="og:description" content="<?= h($card['description']) ?>">
<meta property="og:url" content="<?= h($site . $card['url']) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="nanoranch">
<meta property="og:image" content="<?= h($site . $card['image']) ?>">
<meta name="twitter:card" content="summary">
<?php endif; ?><link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="/css/tokens/fonts.css"><link rel="stylesheet" href="/css/tokens/colors.css">
<link rel="stylesheet" href="/css/tokens/typography.css"><link rel="stylesheet" href="/css/tokens/spacing.css">
<link rel="stylesheet" href="/account/account.css?v=1">
</head>
<body>
<header class="a-top">
  <a class="a-mark" href="/" aria-label="nanoranch home">nano<span>};{</span>ranch</a>
  <?php if ($u): ?><nav aria-label="Account"><a href="/account/">Account</a><?php if ($u['admin']): ?><a href="/account/people.php">People</a><?php endif; ?></nav><?php endif; ?>
</header>
<main class="<?= $wide ? 'a-wide' : '' ?>"><h1><?= h($title) ?></h1>
<?= $main ?>
</main>
</body>
</html>
<?php exit;
}

if (!nr_auth_on()) { http_response_code(503); page('Not open yet', '<p>The shared sign-in hasn’t been switched on.</p>'); }
