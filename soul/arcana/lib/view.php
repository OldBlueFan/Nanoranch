<?php
/** Weird Arcana — pages. Server-rendered, no scripts. Everything printed passes through h(). */
declare(strict_types=1);

const WA = '/soul/arcana/';

function h(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function wa_csrf(): string { return '<input type="hidden" name="csrf" value="' . h(nr_csrf()) . '">'; }

/** One button that posts one action. */
function wa_act(string $do, string $label, array $fields = [], string $class = ''): string
{
    $html = '<form method="post" action="' . WA . '">' . wa_csrf() . '<input type="hidden" name="do" value="' . h($do) . '">';
    foreach ($fields as $k => $v) $html .= '<input type="hidden" name="' . h($k) . '" value="' . h((string) $v) . '">';
    return $html . '<button' . ($class ? ' class="' . $class . '"' : '') . '>' . h($label) . '</button></form>';
}

function wa_page(string $title, string $body, array $person, string $flash = '', bool $bad = false): never
{
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<title><?= h($title) ?> — nano};{ranch</title>
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="/css/tokens/fonts.css"><link rel="stylesheet" href="/css/tokens/colors.css">
<link rel="stylesheet" href="/css/tokens/typography.css"><link rel="stylesheet" href="/css/tokens/spacing.css">
<link rel="stylesheet" href="/css/tokens/motion.css">
<link rel="stylesheet" href="<?= WA ?>assets/arcana.css?v=6">
</head>
<body>
<?= wa_sky() ?>
<a class="wa-skip" href="#main">Skip to the cards</a>
<header class="wa-top">
  <a class="wa-mark" href="/" aria-label="nanoranch home">nano<span>};{</span>ranch</a>
<?php $links = '<a href="' . WA . '">Draw</a><a href="' . WA . 'deck">The deck</a><a href="' . WA . 'played">Played</a><a href="' . WA . 'add">Add a card</a>'; ?>
  <nav class="wa-nav" aria-label="Weird Arcana"><?= $links ?></nav>
  <details class="wa-menu">
    <summary aria-label="Menu"><span class="wa-bars" aria-hidden="true"><i></i><i></i><i></i></span></summary>
    <nav aria-label="Weird Arcana"><?= $links ?></nav>
  </details>
</header>
<main id="main">
<?php // A message after an action arrives on a fresh page and hovers for three seconds. A form's own error stays put, beside the form.
if ($flash !== '' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST'): ?>
<div class="wa-poof<?= $bad ? ' wa-poof--bad' : '' ?>" role="<?= $bad ? 'alert' : 'status' ?>"><span class="wa-poof__in" aria-hidden="true"></span><span class="wa-poof__out" aria-hidden="true"></span><p><?= h($flash) ?></p></div>
<?php elseif ($flash !== ''): ?><p class="wa-flash<?= $bad ? ' wa-flash--bad' : '' ?>" role="<?= $bad ? 'alert' : 'status' ?>"><?= h($flash) ?></p><?php endif; ?>
<?= $body ?>
</main>
<footer class="wa-foot"><p>Signed in as <?= h($person['name']) ?>. <a href="/account/">Account</a> <span aria-hidden="true">·</span> <a href="<?= WA ?>reset">Start the deck over</a></p></footer>
</body>
</html>
<?php exit;
}

/**
 * The star field: the home page's seeded generator (seed 42), with more stars
 * and drawn on the server because this area runs no scripts. A few twinkle.
 */
function wa_sky(): string
{
    $s = 42;
    $rnd = function () use (&$s): float { $s = ($s * 1664525 + 1013904223) & 0xFFFFFFFF; return $s / 4294967296; };
    $svg = '<svg class="wa-sky" width="100%" height="100%" aria-hidden="true" focusable="false">';
    for ($i = 0; $i < 420; $i++) {
        $big = $rnd() < 0.1;
        $r = $big ? 1.1 + $rnd() * 0.7 : 0.35 + $rnd() * 0.7;
        $x = number_format($rnd() * 100, 2); $y = number_format(pow($rnd(), 1.25) * 94, 2);   // a little thinner toward the horizon
        $a = number_format(0.3 + $rnd() * 0.7, 2);
        $tw = $rnd() < 0.16 ? ' class="wa-tw wa-tw' . (1 + (int) ($rnd() * 6)) . '"' : '';
        if ($big) $svg .= '<circle cx="' . $x . '%" cy="' . $y . '%" r="' . number_format($r * 2.1, 1) . '" fill-opacity=".07"/>';
        $svg .= '<circle cx="' . $x . '%" cy="' . $y . '%" r="' . number_format($r, 2) . '" fill-opacity="' . $a . '"' . $tw . '/>';
    }
    return $svg . '</svg>';
}

/** The name. "Weird" is set one letter per typeface, on purpose off-brand. */
function wa_name(): string
{
    $html = '<h1 class="wa-h1 wa-name"><span class="wa-vh">Weird Arcana</span><span class="wa-weird" aria-hidden="true">';
    foreach (['W', 'e', 'I', 'r', 'D'] as $i => $ch) $html .= '<span class="wa-w' . ($i + 1) . '">' . $ch . '</span>';
    return $html . '</span> <span aria-hidden="true">Arcana</span></h1>';
}

function wa_days(string $closed): string
{
    $names = array_map(fn($d) => ARCANA_DAYS[(int) $d] . 's', str_split($closed));
    return $closed === '' ? '' : 'Closed ' . (count($names) > 1 ? implode(', ', array_slice($names, 0, -1)) . ' and ' . end($names) : $names[0]);
}
function wa_last_day(string $expires): string
{
    return $expires === '' ? '' : 'Last day ' . (DateTimeImmutable::createFromFormat('!Y-m-d', $expires) ?: new DateTimeImmutable())->format('F j, Y');
}

/** A card, face up. $turn makes it start face down and turn over; $i staggers a spread. */
function wa_card(array $c, bool $turn = false, int $i = 0): string
{
    $major = $c['suit'] === 'major';
    $rank = $major ? 'Major Weirdness' : ARCANA_SUITS[$c['suit']];
    $facts = array_filter([wa_days($c['closed']), wa_last_day($c['expires'])]);
    $html = '<article class="wa-card wa-card--' . h($c['suit']) . ($turn ? ' wa-turn wa-i' . min(2, $i) : '') . '">'
        . '<div class="wa-card__in"><div class="wa-face"><p class="wa-rank">' . h($rank) . '</p>'
        . arc_svg($major ? ($c['art'] ?: 'llama') : $c['suit'])
        . ($major && $c['arcana'] !== '' ? '<p class="wa-arcana">' . h($c['arcana']) . '</p>' : '')
        . '<h3 class="wa-title">' . h($c['title']) . '</h3>'
        . ($c['note'] !== '' ? '<p class="wa-note">' . h($c['note']) . '</p>' : '')
        . ($facts ? '<p class="wa-facts">' . h(implode('. ', $facts)) . '</p>' : '')
        . '</div><div class="wa-back" aria-hidden="true">' . wa_back() . '</div></div>';
    return $html . '</article>';
}

/** The card's link, kept outside the card so rows of buttons line up. */
function wa_link(array $c): string
{
    return $c['url'] === '' ? '' : '<p class="wa-link"><a href="' . h($c['url']) . '" target="_blank" rel="noopener noreferrer" aria-label="' . h($c['title']) . ' website (opens in new window)">Look it up <span aria-hidden="true">&#8599;</span></a></p>';
}

function wa_back(): string { return arc_svg('tetherball') . '<p class="wa-back__mark">};{</p>'; }

// ── Pages ───────────────────────────────────────────────────────────────────

function wa_home(array $person, ?array $draw, array $counts, array $pledged, bool $fresh): string
{
    $html = wa_name();
    if ($draw) {
        $held = array_values(array_filter($draw['cards'], fn($c) => $c['status'] === 'held'));
        $majorUp = (bool) array_filter($held, fn($c) => $c['suit'] === 'major');
        $html .= '<p class="wa-lede">' . ($majorUp ? 'The deck has other plans.' : ($draw['mode'] === 'spread' ? 'The spread for the day.' : 'The card for tonight.'))
            . ' <span class="wa-dim">Drawn by ' . h($draw['by']) . ', ' . h(arc_date((int) $draw['at'])) . '.</span></p>';
        $html .= '<div class="wa-table wa-table--' . count($draw['cards']) . '">';
        foreach ($draw['cards'] as $i => $c) {
            $html .= '<div class="wa-seat">' . wa_card($c, $fresh && $c['status'] === 'held', $i) . '<div class="wa-acts">';
            if ($c['status'] !== 'held') $html .= '<p class="wa-dim">Done. In the played pile.</p>';
            elseif ($c['suit'] === 'major') $html .= '<p class="wa-rule">No redraw on a Major. This one is happening.</p>' . wa_act('pledge', 'So be it', ['dc' => $c['dc']]);
            else {
                $html .= wa_act('done', 'Did it. Back in the deck', ['dc' => $c['dc'], 'keep' => 1]) . wa_act('done', 'Did it. Retire it', ['dc' => $c['dc'], 'keep' => 0], 'quiet');
                if ((int) $draw['redraws'] === 0) $html .= wa_act('redraw', 'Pass on it', ['dc' => $c['dc']], 'quiet');
            }
            $html .= wa_link($c) . '</div></div>';
        }
        $html .= '</div>';
        if (!$majorUp) $html .= '<div class="wa-under"><p class="wa-dim">' . ((int) $draw['redraws'] === 0 ? 'One redraw, if a card isn’t right. The card passed on stays in the deck.' : 'The one redraw is spent.')
            . ' Back in the deck means it rests ' . ARCANA_REST_WEEKS . ' weeks first.</p>' . wa_act('putback', 'It didn’t happen. Put the cards back', [], 'quiet') . '</div>';
    } else {
        $minor = $counts['food'] + $counts['fun'] + $counts['home'];
        $html .= '<p class="wa-lede">Shuffle, draw, and do what the card says.</p>'
            . '<div class="wa-pile" aria-hidden="true"><div class="wa-card wa-card--back"><div class="wa-back">' . wa_back() . '</div></div></div>'
            . '<div class="wa-draw">' . wa_act('draw', 'Draw one', ['mode' => 'one']) . wa_act('draw', 'Draw a spread', ['mode' => 'spread'], 'quiet') . '</div>'
            . '<p class="wa-dim wa-center">One card for an evening. A spread of three, one from each suit, for a whole day.</p>'
            . '<ul class="wa-counts" aria-label="Cards that can be drawn today">';
        foreach (ARCANA_MINORS as $s) $html .= '<li><b>' . $counts[$s] . '</b> ' . h(ARCANA_SUITS[$s]) . '</li>';
        $html .= '<li><b>' . $counts['major'] . '</b> ' . ($counts['major'] === 1 ? 'Major' : 'Majors') . '</li></ul>';
        if ($minor === 0) $html .= '<p class="wa-dim wa-center">The deck is empty. <a href="' . WA . 'add">Add the first cards</a>.</p>';
        else foreach (ARCANA_MINORS as $s) if ($counts[$s] < 3) { $html .= '<p class="wa-dim wa-center">' . h(ARCANA_SUITS[$s]) . ' is running thin. <a href="' . WA . 'add">Add a card</a>.</p>'; break; }
    }
    if ($pledged) {
        $html .= '<section class="wa-section"><h2 class="wa-h2">Pledged</h2><p class="wa-dim">Majors that were drawn and are still to be done.</p><div class="wa-table wa-table--' . min(3, count($pledged)) . '">';
        foreach ($pledged as $c) $html .= '<div class="wa-seat">' . wa_card($c) . '<div class="wa-acts">' . wa_act('kept', 'Did it. Back in the deck', ['card' => $c['id'], 'keep' => 1]) . wa_act('kept', 'Did it. Retire it', ['card' => $c['id'], 'keep' => 0], 'quiet') . wa_link($c) . '</div></div>';
        $html .= '</div></section>';
    }
    return $html;
}

function wa_status(array $c): string
{
    return match (arc_where($c)) {
        'deck' => 'In the deck',
        'resting' => 'Resting until ' . arc_date((int) $c['rest_until']),
        'pledged' => 'Pledged',
        'retired' => 'Retired',
        default => 'Past its last day',
    };
}

function wa_deck(array $cards): string
{
    $html = '<h1 class="wa-h1">The deck</h1><p class="wa-lede">Every card, whether or not it can be drawn today.</p>';
    if (!$cards) return $html . '<p class="wa-dim">No cards yet. <a href="' . WA . 'add">Add the first</a>.</p>';
    foreach (ARCANA_SUITS as $suit => $name) {
        $in = array_filter($cards, fn($c) => $c['suit'] === $suit);
        $html .= '<section class="wa-section"><h2 class="wa-h2">' . h($suit === 'major' ? 'Major Weirdness' : $name) . ' <span class="wa-dim">' . count($in) . '</span></h2>';
        if (!$in) { $html .= '<p class="wa-dim">Nothing here yet.</p></section>'; continue; }
        $html .= '<ul class="wa-list">';
        foreach ($in as $c) {
            $facts = array_filter([wa_status($c), wa_days($c['closed']), wa_last_day($c['expires'])]);
            $html .= '<li class="wa-row' . (arc_where($c) === 'deck' ? '' : ' wa-row--out') . '"><div><a class="wa-row__title" href="' . WA . 'card/' . (int) $c['id'] . '">'
                . h(($c['arcana'] !== '' ? $c['arcana'] . ': ' : '') . $c['title']) . '</a>'
                . ($c['note'] !== '' ? '<p class="wa-row__note">' . h($c['note']) . '</p>' : '') . '<p class="wa-dim">' . h(implode('. ', $facts)) . '</p></div></li>';
        }
        $html .= '</ul></section>';
    }
    return $html . '<p class="wa-center wa-after"><a class="wa-cta" href="' . WA . 'add">Add a card</a></p>';
}

function wa_played(array $plays): string
{
    $html = '<h1 class="wa-h1">Played</h1><p class="wa-lede">What the deck has had us do.</p>';
    if (!$plays) return $html . '<p class="wa-dim">Nothing yet. The first card is waiting.</p>';
    $html .= '<ul class="wa-list">'; $seen = [];
    foreach ($plays as $p) {
        $latest = !isset($seen[$p['id']]); $seen[$p['id']] = true; $where = arc_where($p);
        $html .= '<li class="wa-row"><div><p class="wa-row__date">' . h(arc_date((int) $p['at'])) . '</p><a class="wa-row__title" href="' . WA . 'card/' . (int) $p['id'] . '">' . h($p['title']) . '</a>'
            . '<p class="wa-dim">' . h(($p['suit'] === 'major' ? 'Major Weirdness' : ARCANA_SUITS[$p['suit']]) . '. Marked done by ' . $p['played_by'] . '. ' . wa_status($p)) . '.</p></div>';
        if ($latest && in_array($where, ['retired', 'resting'], true)) $html .= wa_act('shuffle', 'Shuffle back in now', ['card' => $p['id'], 'to' => 'played'], 'quiet');
        $html .= '</li>';
    }
    return $html . '</ul>';
}

/** The confirmation before the deck is started over. $n counts what would be cleared. */
function wa_reset(array $n): string
{
    $plural = fn(int $k, string $one, string $many) => $k . ' ' . ($k === 1 ? $one : $many);
    $lost = array_filter([$n['table'] ? 'the cards on the table' : '', $n['pledged'] ? $plural($n['pledged'], 'pledged Major', 'pledged Majors') : '',
        $n['plays'] ? $plural($n['plays'], 'entry in the played pile, with its date', 'entries in the played pile, with their dates') : '']);
    return '<h1 class="wa-h1">Start over</h1><p class="wa-lede">A reader wouldn’t. This is for showing someone how the deck works.</p>'
        . '<div class="wa-form"><p>All ' . $plural($n['cards'], 'card stays', 'cards stay') . ' and every one goes back in the deck, rested or retired or not.</p>'
        . '<p>' . ($lost ? 'This clears ' . h(implode(', ', $lost)) . '. That history can’t be brought back.' : 'Nothing has been played yet, so nothing is lost.') . '</p></div>'
        . '<form class="wa-form" method="post" action="' . WA . 'reset">' . wa_csrf() . '<input type="hidden" name="do" value="reset">'
        . '<label class="wa-check"><input type="checkbox" name="sure" value="1" required>Yes, start the deck over</label><button>Start over</button></form>'
        . '<p class="wa-center"><a href="' . WA . '">Leave it as it is</a></p>';
}

function wa_form(array $c, ?int $id): string
{
    $closed = str_split($c['closed'] ?? '');
    $html = '<form class="wa-form" method="post" action="' . WA . ($id ? 'card/' . $id : 'add') . '">' . wa_csrf() . '<input type="hidden" name="do" value="save">'
        . '<label>What is it<input name="title" required maxlength="80" value="' . h($c['title'] ?? '') . '"></label>'
        . '<label>Suit<select name="suit" required>';
    foreach (ARCANA_SUITS as $k => $name) $html .= '<option value="' . $k . '"' . (($c['suit'] ?? 'fun') === $k ? ' selected' : '') . '>' . h($k === 'major' ? 'Major: a big one, drawn rarely' : $name) . '</option>';
    $html .= '</select></label>'
        . '<label>A line about it <span class="wa-opt">optional</span><input name="note" maxlength="400" value="' . h($c['note'] ?? '') . '"></label>'
        . '<label>Link <span class="wa-opt">optional</span><input name="url" type="url" inputmode="url" maxlength="300" placeholder="https://" value="' . h($c['url'] ?? '') . '"></label>'
        . '<fieldset><legend>Closed on <span class="wa-opt">the deck skips it those days</span></legend><div class="wa-daygrid">';
    foreach (ARCANA_DAYS as $d => $name) $html .= '<label class="wa-check"><input type="checkbox" name="closed[]" value="' . $d . '"' . (in_array((string) $d, $closed, true) ? ' checked' : '') . '>' . substr($name, 0, 3) . '</label>';
    $html .= '</div></fieldset>'
        . '<label>Last day <span class="wa-opt">for things that end. It leaves the deck after this</span><input name="expires" type="date" value="' . h($c['expires'] ?? '') . '"></label>'
        . '<fieldset><legend>For a Major only</legend><label>Its name <span class="wa-opt">The Star, The Moon</span><input name="arcana" maxlength="40" value="' . h($c['arcana'] ?? '') . '"></label>'
        . '<label>Its picture<select name="art">';
    foreach (ARCANA_ART as $k => $name) $html .= '<option value="' . $k . '"' . (($c['art'] ?? '') === $k ? ' selected' : '') . '>' . h($name) . '</option>';
    return $html . '</select></label></fieldset><button>' . ($id ? 'Save the card' : 'Add to the deck') . '</button></form>';
}

function wa_add(array $c): string
{
    return '<h1 class="wa-h1">Add a card</h1><p class="wa-lede">It goes straight into the deck.</p>' . wa_form($c, null)
        . '<details class="wa-more"><summary>Add several at once</summary><p class="wa-dim">Paste a prepared list of cards. Cards already in the deck are skipped.</p>'
        . '<form class="wa-form" method="post" action="' . WA . 'add">' . wa_csrf() . '<input type="hidden" name="do" value="import">'
        . '<label>The list<textarea name="json" rows="8" required spellcheck="false"></textarea></label><button class="quiet">Add them all</button></form></details>';
}

function wa_edit(array $c): string
{
    $id = (int) $c['id']; $where = arc_where($c);
    $html = '<h1 class="wa-h1">' . h($c['title']) . '</h1><p class="wa-lede">' . h(wa_status($c)) . '.</p><div class="wa-editcard">' . wa_card($c) . wa_link($c) . '</div>' . wa_form($c, $id) . '<div class="wa-under">';
    if (in_array($where, ['retired', 'resting'], true)) $html .= wa_act('shuffle', 'Shuffle back in now', ['card' => $id], 'quiet');
    if ($where === 'deck') $html .= wa_act('retire', 'Take it out of the deck', ['card' => $id], 'quiet');
    return $html . '</div><details class="wa-more"><summary>Remove this card for good</summary><form class="wa-form" method="post" action="' . WA . 'card/' . $id . '">' . wa_csrf()
        . '<input type="hidden" name="do" value="remove"><label class="wa-check"><input type="checkbox" name="sure" value="1" required>Yes, remove it and its history</label><button class="quiet">Remove</button></form></details>';
}
