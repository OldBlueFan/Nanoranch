<?php
/**
 * Weird Arcana — front controller. A private deck of things to do, drawn like
 * tarot. Every request under /soul/arcana/ lands here except /assets (see
 * .htaccess), and nothing is answered before the shared sign-in says yes.
 *
 * The cards themselves are data on the host, never in this repository.
 */
declare(strict_types=1);

require dirname(__DIR__, 2) . '/lib/auth.php';
$person = nr_require('arcana');                       // email, name, role — or off to sign in

require __DIR__ . '/lib/deck.php';
require __DIR__ . '/lib/art.php';
require __DIR__ . '/lib/view.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

$path = trim((string) ($_GET['path'] ?? ''), '/');
if ($path === 'index.php') $path = '';
$post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$who = $person['name'];

/** One message carried across the redirect after a form. */
function wa_go(string $to, string $msg = '', bool $bad = false): never
{
    if ($msg !== '') setcookie('wa_flash', ($bad ? '!' : '') . $msg, ['expires' => time() + 60, 'path' => WA, 'secure' => nr_https(), 'httponly' => true, 'samesite' => 'Lax']);
    header('Location: ' . WA . $to, true, 303);
    exit;
}
$flash = (string) ($_COOKIE['wa_flash'] ?? ''); $bad = false;
if ($flash !== '') {
    setcookie('wa_flash', '', ['expires' => time() - 3600, 'path' => WA, 'secure' => nr_https(), 'httponly' => true, 'samesite' => 'Lax']);
    if ($bad = $flash[0] === '!') $flash = substr($flash, 1);
    $flash = mb_substr($flash, 0, 200);
}

if ($post && !nr_post_ok(true)) { http_response_code(403); header('Content-Type: text/plain; charset=UTF-8'); echo "That form has expired. Go back, reload and try again.\n"; exit; }
$do = $post ? (string) ($_POST['do'] ?? '') : '';
$int = fn(string $k): int => (int) (is_scalar($_POST[$k] ?? null) ? $_POST[$k] : 0);

// ── The table ───────────────────────────────────────────────────────────────
if ($path === '') {
    if ($post) {
        $error = match ($do) {
            'draw' => arc_draw($who, (string) ($_POST['mode'] ?? '')),
            'redraw' => arc_redraw($int('dc')),
            'done' => arc_done($who, $int('dc'), $int('keep') === 1),
            'pledge' => arc_pledge($int('dc')),
            'kept' => arc_kept($who, $int('card'), $int('keep') === 1),
            'putback' => arc_put_back(),
            'shuffle' => arc_set_state($int('card'), 'deck'),
            'retire' => arc_set_state($int('card'), 'retired'),
            default => 'Nothing to do.',
        };
        if ($error !== '') wa_go('', $error, true);
        $to = $do === 'shuffle' && ($_POST['to'] ?? '') === 'played' ? 'played' : (in_array($do, ['shuffle', 'retire'], true) ? 'card/' . $int('card') : (in_array($do, ['draw', 'redraw'], true) ? '?turn=1' : ''));
        wa_go($to, match ($do) {
            'done', 'kept' => $int('keep') === 1 ? 'In the played pile. It rests ' . ARCANA_REST_WEEKS . ' weeks, then it’s back in the deck.' : 'In the played pile, and retired.',
            'pledge' => 'Pledged. It waits below until it’s done.',
            'putback' => 'Back in the deck.',
            'shuffle' => 'Shuffled back in.',
            'retire' => 'Out of the deck.',
            default => '',
        });
    }
    wa_page('Weird Arcana', wa_home($person, arc_open_draw(), arc_counts(), arc_pledged(), isset($_GET['turn'])), $person, $flash, $bad);
}

if ($path === 'deck' && !$post) wa_page('The deck', wa_deck(arc_cards()), $person, $flash, $bad);
if ($path === 'played' && !$post) wa_page('Played', wa_played(arc_plays()), $person, $flash, $bad);

if ($path === 'add') {
    $card = [];
    if ($do === 'save') {
        $error = arc_save($who, $_POST);
        if ($error === '') wa_go('add', '“' . mb_substr(trim((string) $_POST['title']), 0, 80) . '” is in the deck. Another?');
        $card = arc_clean($_POST)[0]; $flash = $error; $bad = true;
    } elseif ($do === 'import') {
        [$n, $error] = arc_import($who, (string) ($_POST['json'] ?? ''));
        if ($error === '') wa_go('deck', $n === 0 ? 'Those cards were already in the deck.' : $n . ($n === 1 ? ' card' : ' cards') . ' added.');
        $flash = $error; $bad = true;
    }
    wa_page('Add a card', wa_add($card), $person, $flash, $bad);
}

if (preg_match('#^card/(\d{1,9})$#D', $path, $m)) {
    $id = (int) $m[1]; $card = arc_card($id);
    if (!$card) { http_response_code(404); wa_page('Not in the deck', '<h1 class="wa-h1">Not in the deck</h1><p class="wa-lede">That card isn’t here. <a href="' . WA . 'deck">See the deck</a>.</p>', $person); }
    if ($do === 'save') {
        $error = arc_save($who, $_POST, $id);
        if ($error === '') wa_go('card/' . $id, 'Saved.');
        $card = arc_clean($_POST)[0] + $card; $flash = $error; $bad = true;
    } elseif ($do === 'remove' && ($_POST['sure'] ?? '') === '1') {
        arc_run('DELETE FROM cards WHERE id = ?', [$id]);
        arc_run("UPDATE draws SET closed = ? WHERE closed = 0 AND NOT EXISTS (SELECT 1 FROM draw_cards dc WHERE dc.draw_id = draws.id AND dc.status = 'held')", [time()]);
        wa_go('deck', 'Removed.');
    }
    wa_page($card['title'], wa_edit($card), $person, $flash, $bad);
}

if ($path === 'reset') {
    if ($do === 'reset' && ($_POST['sure'] ?? '') === '1') { arc_reset(); wa_go('', 'The deck is whole again. Every card is back in.'); }
    $n = ['cards' => count(arc_cards()), 'plays' => count(arc_plays()), 'pledged' => count(arc_pledged()), 'table' => arc_open_draw() ? 1 : 0];
    wa_page('Start over', wa_reset($n), $person, $post ? 'Tick the box to start over.' : $flash, $post || $bad);
}

http_response_code($post ? 405 : 404);
wa_page('Not found', '<h1 class="wa-h1">Not found</h1><p class="wa-lede"><a href="' . WA . '">Back to the deck</a>.</p>', $person);
