<?php
/** nanoranch account — who can open what. Admins only, with a recent code. */
declare(strict_types=1);
require __DIR__ . '/page.php';

$user = nr_user();
if (!$user) go(nr_signin_url('/account/people.php'));
if (!$user['admin']) { http_response_code(404); page('Not found', '<p><a href="/account/">Back to your account</a></p>'); }
if (!nr_confirmed()) go(nr_signin_url('/account/people.php', true));

$msg = ''; $bad = false; $draft = [];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!nr_post_ok(true)) { http_response_code(403); page('Please try again', '<p>That form had expired. <a href="/account/people.php">Back to People</a>.</p>'); }
    $do = (string) ($_POST['do'] ?? ''); $email = (string) ($_POST['email'] ?? '');
    if ($do === 'add' || $do === 'save') {
        $access = is_array($_POST['access'] ?? null) ? $_POST['access'] : [];
        $err = nr_save_person($user['email'], $email, (string) ($_POST['name'] ?? ''), ($_POST['admin'] ?? '') === '1', $access, $do === 'add');
        if ($err !== '') { $msg = $err; $bad = true; if ($do === 'add') $draft = ['email' => $email, 'name' => (string) ($_POST['name'] ?? ''), 'access' => $access, 'admin' => ($_POST['admin'] ?? '') === '1']; }
        elseif ($do === 'add' && ($_POST['invite'] ?? '') === '1') {
            $sent = nr_send_invite($user['name'], $email);
            go('/account/people.php?done=' . ($sent ? 'invited' : 'added-unsent'));
        } else go('/account/people.php?done=' . ($do === 'add' ? 'added' : 'saved'));
    } elseif ($do === 'remove') {
        $msg = nr_remove_person($user['email'], $email); $bad = $msg !== '';
        if (!$bad) go('/account/people.php?done=removed');
    } elseif ($do === 'signout') { nr_end_sessions($user['email'], $email); go('/account/people.php?done=signedout'); }
}
if ($msg === '') $msg = ['added' => 'Added.', 'invited' => 'Added, and the invitation was sent.', 'added-unsent' => 'Added, but no invitation was sent. They need at least one area, and the mail server has to accept it.',
    'saved' => 'Saved.', 'removed' => 'Removed. They’re signed out everywhere.', 'signedout' => 'Signed out on every device.'][(string) ($_GET['done'] ?? '')] ?? '';

$fields = function (array $p, string $id): string {
    $o = '<div class="a-grants">';
    foreach (nr_areas() as $key => $a) {
        $o .= '<label>' . h($a['name']) . '<select name="access[' . h($key) . ']"><option value="">No access</option>';
        foreach ($a['roles'] as $r => $label) $o .= '<option value="' . h($r) . '"' . (($p['access'][$key] ?? '') === $r ? ' selected' : '') . '>' . h($label) . '</option>';
        $o .= '</select></label>';
    }
    return $o . '</div><label class="a-check"><input type="checkbox" name="admin" value="1"' . (!empty($p['admin']) ? ' checked' : '') . '> Admin: can manage this page</label>';
};
ob_start(); ?>
<p class="a-lede">Choose what each person can open. Changes apply immediately, including on devices already signed in.</p>
<?= flash($msg, $bad) ?>
<?php foreach (nr_people() as $i => $p): ?>
<section class="a-card" aria-labelledby="p<?= $i ?>">
  <h2 id="p<?= $i ?>"><?= h($p['name']) ?></h2>
  <p class="a-dim"><?= h($p['email']) ?> · <?= $p['devices'] ? 'signed in on ' . (int) $p['devices'] . ((int) $p['devices'] === 1 ? ' device' : ' devices') . ', last seen ' . h(gmdate('M j', (int) $p['seen'])) : 'not signed in' ?></p>
  <form method="post" action="/account/people.php"><?= csrf() ?><input type="hidden" name="do" value="save"><input type="hidden" name="email" value="<?= h($p['email']) ?>">
    <label>Name<input name="name" value="<?= h($p['name']) ?>" maxlength="80" required></label>
    <?= $fields($p, "p$i") ?><button type="submit">Save <?= h($p['name']) ?></button></form>
  <details><summary>Sign out or remove</summary><div class="a-row">
    <form method="post" action="/account/people.php"><?= csrf() ?><input type="hidden" name="do" value="signout"><input type="hidden" name="email" value="<?= h($p['email']) ?>"><button class="quiet" type="submit">Sign out everywhere</button></form>
    <form method="post" action="/account/people.php"><?= csrf() ?><input type="hidden" name="do" value="remove"><input type="hidden" name="email" value="<?= h($p['email']) ?>"><button class="quiet" type="submit">Remove <?= h($p['name']) ?></button></form>
  </div></details>
</section>
<?php endforeach; ?>
<section class="a-card" aria-labelledby="add"><h2 id="add">Add someone</h2>
  <form method="post" action="/account/people.php"><?= csrf() ?><input type="hidden" name="do" value="add">
    <label>Name<input name="name" value="<?= h($draft['name'] ?? '') ?>" maxlength="80" required></label>
    <label>Email address<input name="email" type="email" value="<?= h($draft['email'] ?? '') ?>" autocomplete="off" required></label>
    <?= $fields($draft, 'new') ?>
    <label class="a-check"><input type="checkbox" name="invite" value="1"> Email them a link to sign in</label>
    <button type="submit">Add person</button></form>
</section>
<details class="a-log"><summary>Recent activity</summary><ul><?php foreach (nr_run('SELECT * FROM log ORDER BY rowid DESC LIMIT 40')->fetchAll() as $l): ?>
  <li><?= h(gmdate('M j, H:i', (int) $l['at'])) ?> UTC · <?= h($l['who']) ?> <?= h($l['what']) ?></li><?php endforeach; ?></ul></details>
<?php page('People', (string) ob_get_clean(), true);
