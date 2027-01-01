<?php
/** nanoranch account — sign in, see what you can open, sign out. */
declare(strict_types=1);
require __DIR__ . '/page.php';

$user = nr_user();
$next = nr_next((string) ($_POST['next'] ?? $_GET['next'] ?? ''));
$confirm = $user && ($_POST['confirm'] ?? $_GET['confirm'] ?? '') === '1' && !nr_confirmed();
$step = 'email'; $msg = ''; $bad = false; $email = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $do = (string) ($_POST['do'] ?? '');
    if (!nr_post_ok($user !== null)) { http_response_code(403); page('Please try again', '<p>That form had expired. <a href="/account/">Back to your account</a>.</p>'); }
    if ($do === 'signout') { nr_sign_out(); go('/account/'); }
    if ($do === 'signout-all' && $user) { nr_end_sessions($user['email'], $user['email']); nr_sign_out(); go('/account/'); }
    if ($do === 'email') {
        $email = $user ? $user['email'] : (string) ($_POST['email'] ?? '');
        $msg = nr_request_code($email); $bad = $msg !== '';
        if (!$bad) {
            $step = 'code';
            $msg = 'If that address has access, a six-digit code is on its way. It’s good for ' . NR_CODE_MINUTES . ' minutes. If nothing arrives in a couple of minutes, ask again.';
        }
    }
    if ($do === 'code') {
        if (nr_verify_code((string) ($_POST['code'] ?? ''))) go($next !== '' ? $next : '/account/');
        $step = 'code'; $bad = true; $msg = 'That code didn’t match or has expired. Check the digits, or ask for a new one.';
    }
}

$hidden = ($next !== '' ? '<input type="hidden" name="next" value="' . h($next) . '">' : '') . ($confirm ? '<input type="hidden" name="confirm" value="1">' : '') . ($user ? csrf() : '');

if (!$user || $confirm) {
    $area = nr_area_of($next);
    ob_start(); ?>
<p class="a-lede"><?= $confirm ? 'This step needs a fresh code, sent to ' . h($user['email']) . '.' : ($area ? 'Sign in to open ' . h(nr_areas()[$area]['name']) . '.' : 'One sign-in for every private part of nanoranch.') ?></p>
<?= flash($msg, $bad) ?>
<?php if ($step === 'code'): ?>
<form method="post" action="/account/" class="a-form"><input type="hidden" name="do" value="code"><?= $hidden ?>
  <label for="code">Six-digit code</label>
  <input id="code" name="code" class="a-code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="7" required autofocus>
  <button type="submit">Continue</button></form>
<p><a href="/account/<?= $next !== '' || $confirm ? '?' . h(http_build_query(array_filter(['next' => $next, 'confirm' => $confirm ? '1' : '']))) : '' ?>">Ask for a new code</a></p>
<?php else: ?>
<form method="post" action="/account/" class="a-form"><input type="hidden" name="do" value="email"><?= $hidden ?>
  <?php if (!$confirm): ?><label for="email">Email address</label>
  <input id="email" name="email" type="email" autocomplete="email" value="<?= h($email) ?>" required autofocus><?php endif; ?>
  <button type="submit">Email me a code</button></form>
<?php endif;
    $card = !$confirm && $area && isset(nr_areas()[$area]['card']) ? nr_areas()[$area]['card'] + ['url' => nr_areas()[$area]['url']] : null;
    page($confirm ? 'Confirm it’s you' : 'Sign in', (string) ob_get_clean(), false, $card);
}

$denied = ($a = nr_area_of($next)) && !nr_role($a) ? nr_areas()[$a]['name'] : '';
if ($next !== '' && !$denied && !str_starts_with($next, '/account')) go($next);
ob_start(); ?>
<p class="a-lede">Signed in as <?= h($user['name']) ?>, <?= h($user['email']) ?>.</p>
<?= flash($denied !== '' ? "Your account doesn’t have access to $denied yet." : '', true) ?>
<h2>You can open</h2>
<ul class="a-areas"><?php $any = false; foreach (nr_areas() as $key => $a) if (nr_role($key)): $any = true; ?>
  <li><a href="<?= h($a['url']) ?>"><?= h($a['name']) ?></a></li><?php endif; ?>
</ul>
<?php if (!$any): ?><p>Nothing yet.</p><?php endif; ?>
<div class="a-row">
  <form method="post" action="/account/"><?= csrf() ?><input type="hidden" name="do" value="signout"><button type="submit" class="quiet">Sign out</button></form>
  <form method="post" action="/account/"><?= csrf() ?><input type="hidden" name="do" value="signout-all"><button type="submit" class="quiet">Sign out on every device</button></form>
</div>
<?php page('Your account', (string) ob_get_clean());
