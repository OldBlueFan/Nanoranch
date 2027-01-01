<?php
/** Kitchen — page templates. Everything printed here passes through e(). */
declare(strict_types=1);

function view_context(?string $email = null, ?array $member = null): array
{
    static $ctx = ['email' => null, 'member' => null];
    if (func_num_args()) $ctx = ['email' => $email, 'member' => $member];
    return $ctx;
}

function csrf_field(): string
{
    $c = view_context();
    return $c['email'] ? '<input type="hidden" name="csrf" value="' . e(gate_csrf($c['email'])) . '">' : '';
}

function view_page(string $title, string $main, array $o = []): void
{
    $c = view_context();
    $full = $title === 'Kitchen' ? 'Kitchen — nano};{ranch' : $title . ' — Kitchen — nano};{ranch';
    $robots = $o['robots'] ?? true;
    $crumbs = $o['crumbs'] ?? [];
    header('Content-Type: text/html; charset=utf-8');
    ?><!doctype html>
<html lang="en" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($full) ?></title>
<script nonce="<?= NONCE ?>">try{if(localStorage.getItem('kitchen-theme')==='dark')document.documentElement.dataset.theme='dark'}catch(e){}</script>
<?php if (!$robots): ?><meta name="robots" content="noindex, nofollow">
<?php endif; if (!empty($o['canonical'])): ?><link rel="canonical" href="<?= e($o['canonical']) ?>">
<meta property="og:url" content="<?= e($o['canonical']) ?>">
<meta property="og:title" content="<?= e($title === 'Kitchen' ? 'Kitchen' : $title . ' — Kitchen') ?>">
<meta property="og:site_name" content="nanoranch">
<meta property="og:type" content="website">
<meta property="og:image" content="<?= e($o['og_image'] ?? SITE . '/img/share/kitchen.jpg') ?>">
<meta property="og:description" content="<?= e($o['description'] ?? 'Recipe gallery from the home kitchen and access to the full library.') ?>">
<meta name="twitter:card" content="summary">
<?php endif; if (!empty($o['description'])): ?><meta name="description" content="<?= e($o['description']) ?>">
<?php endif; ?>
<meta name="application-name" content="Kitchen">
<meta name="apple-mobile-web-app-title" content="Kitchen">
<meta name="color-scheme" content="light dark">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Crimson+Pro:ital,wght@0,300..700;1,300..700&family=Outfit:wght@300..600&display=swap">
<link rel="stylesheet" href="<?= ASSETS ?>/kitchen.css?v=1">
<script src="<?= ASSETS ?>/kitchen.js?v=1" defer></script>
</head>
<body class="<?= e($o['body'] ?? '') ?>">
<a class="k-skip" href="#main">Skip to content</a>
<header class="k-top">
  <div class="k-top__row">
    <a class="k-parent" href="/" aria-label="nanoranch home">nano<span class="k-parent__mark">};{</span>ranch</a>
    <nav class="k-tools" aria-label="Kitchen">
      <?php if ($c['email']): ?>
        <a href="<?= url('/vault') ?>">Vault</a>
        <a href="<?= url('/vault', ['fav' => 1]) ?>">Favorites</a>
        <?php if (nr_auth_on()): ?><a href="/account/">Account</a><?php endif; ?>
        <form method="post" action="<?= url('/signout') ?>"><?= csrf_field() ?><button class="k-link" type="submit">Sign out</button></form>
      <?php else: ?>
        <a href="<?= url('/signin') ?>">Sign in</a>
      <?php endif; ?>
      <button class="k-theme" type="button" data-theme-toggle aria-pressed="false"><span data-theme-label>Dark</span></button>
    </nav>
  </div>
  <nav class="k-crumbs" aria-label="Breadcrumb">
    <ol>
      <li><a href="/#space">Space</a></li>
      <?php if (!empty($o['landing'])): ?><li aria-current="page">Kitchen</li>
      <?php else: ?><li><a href="<?= url() ?>">Kitchen</a></li>
      <?php foreach ($crumbs as $label => $href): ?><li><?= $href ? '<a href="' . e($href) . '">' . e((string) $label) . '</a>' : '<span aria-current="page">' . e((string) $label) . '</span>' ?></li>
      <?php endforeach; endif; ?>
    </ol>
  </nav>
</header>
<main id="main" class="k-main" tabindex="-1">
<?= $main ?>
</main>
<footer class="k-foot">
  <p>From Lori’s collection · <a href="https://beinglori.org/" rel="noopener">About Lori</a></p>
  <p><a class="k-parent k-parent--small" href="/" aria-label="nanoranch home">nano<span class="k-parent__mark">};{</span>ranch</a></p>
</footer>
</body>
</html>
<?php
}

function view_message(string $h, string $p): string
{
    return '<section class="k-note"><h1 class="k-title">' . e($h) . '</h1><p>' . e($p) . '</p><p><a href="' . url() . '">Back to Kitchen</a></p></section>';
}

function view_signin(string $state, string $msg, bool $ok, string $email): string
{
    ob_start(); ?>
<section class="k-signin">
  <h1 class="k-title">Sign in to the Vault</h1>
  <p class="k-lede">The Vault is the family’s working collection. Enter your email and we’ll send a six-digit code.</p>
  <?php if ($msg !== ''): ?><p class="k-flash<?= $ok ? '' : ' k-flash--bad' ?>" role="status"><?= e($msg) ?></p><?php endif; ?>
  <?php if ($state === 'code'): ?>
  <form method="post" action="<?= url('/signin') ?>" class="k-form">
    <input type="hidden" name="step" value="code"><input type="hidden" name="email" value="<?= e($email) ?>">
    <label for="code">Six-digit code</label>
    <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="7" required autofocus>
    <button class="k-btn" type="submit">Sign in</button>
  </form>
  <p><a href="<?= url('/signin') ?>">Use a different email</a></p>
  <?php else: ?>
  <form method="post" action="<?= url('/signin') ?>" class="k-form">
    <input type="hidden" name="step" value="email">
    <label for="email">Email address</label>
    <input id="email" name="email" type="email" autocomplete="email" value="<?= e($email) ?>" required autofocus>
    <button class="k-btn" type="submit">Email me a code</button>
  </form>
  <?php endif; ?>
</section>
<?php return (string) ob_get_clean();
}

function kind_label(array $r): string
{
    if (($r['source_type'] ?? '') === 'gallery') return 'Lori’s Gallery';
    return match ($r['capture_type'] ?? '') {
        'attachment_only' => 'Scan or photo, not yet transcribed',
        'text_and_attachments' => 'Typed note with attachments',
        'text' => 'Typed note',
        'empty_body' => 'Empty note',
        default => 'Note',
    };
}

function view_card(array $r, bool $vault, array $favs): string
{
    $href = url(($vault ? '/vault/' : '/gallery/') . rawurlencode($r['id']));
    $img = $r['cover_sha']
        ? '<img src="' . url('/m/' . $r['cover_sha'] . '/t.jpg') . '" alt="" loading="lazy" decoding="async">'
        : '<span class="k-card__text" aria-hidden="true">' . e(mb_substr((string) $r['title'], 0, 1)) . '</span>';
    return '<li class="k-card"><a href="' . $href . '"><span class="k-card__img">' . $img . '</span>'
        . '<span class="k-card__title">' . e($r['title']) . '</span>'
        . '<span class="k-card__meta">' . e($vault ? kind_label($r) : (string) $r['source_group']) . (isset($favs[$r['id']]) ? ' · ♥ <span class="k-sr">favorite</span>' : '') . '</span></a></li>';
}

function view_landing(array $rows, array $groups, string $group, array $favs): string
{
    $c = view_context();
    ob_start(); ?>
<section class="k-hero">
  <h1 class="k-brand">Kitchen</h1>
  <p class="k-lede">Recipes from Lori’s collection. Her gallery is open to everyone; the family’s working collection is in the Vault.</p>
  <p class="k-hero__actions">
    <?php if ($c['email']): ?><a class="k-btn" href="<?= url('/vault') ?>">Open the Vault</a>
    <?php else: ?><a class="k-btn k-btn--quiet" href="<?= url('/signin') ?>">Family sign-in</a><?php endif; ?>
  </p>
</section>
<section aria-labelledby="gallery-h">
  <div class="k-bar">
    <h2 id="gallery-h" class="k-h2">Lori’s Gallery</h2>
    <ul class="k-chips" aria-label="Shelves">
      <li><a class="k-chip" href="<?= url() ?>"<?= $group === '' ? ' aria-current="true"' : '' ?>>All <span><?= array_sum($groups) ?></span></a></li>
      <?php foreach ($groups as $g => $n): ?>
      <li><a class="k-chip" href="<?= url('', ['shelf' => $g]) ?>"<?= $group === (string) $g ? ' aria-current="true"' : '' ?>><?= e((string) $g) ?> <span><?= (int) $n ?></span></a></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <ul class="k-grid"><?php foreach ($rows as $r) echo view_card($r, false, $favs); ?></ul>
</section>
<?php return (string) ob_get_clean();
}

function view_vault(array $rows, array $f, array $groups, int $total, int $all, int $page, int $pages, array $favs): string
{
    $link = fn(array $over) => url('/vault', array_merge($f, ['page' => null], $over));
    $kinds = ['' => 'Everything', 'typed' => 'Typed notes', 'scan' => 'Scans and photos', 'pdf' => 'Has a PDF', 'gallery' => 'Lori’s Gallery'];
    ob_start(); ?>
<section>
  <h1 class="k-title">Vault</h1>
  <form class="k-search" method="get" action="<?= url('/vault') ?>" role="search">
    <label class="k-sr" for="q">Search the collection</label>
    <input id="q" name="q" type="search" value="<?= e($f['q']) ?>" placeholder="Search titles, text, sources" autocomplete="off">
    <?php foreach (['from', 'kind', 'fav', 'view', 'sort'] as $k) if ($f[$k] !== '') echo '<input type="hidden" name="' . $k . '" value="' . e($f[$k]) . '">'; ?>
    <button class="k-btn" type="submit">Search</button>
  </form>
  <div class="k-filters">
    <ul class="k-chips" aria-label="Kind">
      <?php foreach ($kinds as $k => $label): ?><li><a class="k-chip" href="<?= $link(['kind' => $k]) ?>"<?= $f['kind'] === $k ? ' aria-current="true"' : '' ?>><?= e($label) ?></a></li><?php endforeach; ?>
      <li><a class="k-chip" href="<?= $link(['fav' => $f['fav'] ? '' : '1']) ?>"<?= $f['fav'] ? ' aria-current="true"' : '' ?>>♥ My favorites</a></li>
    </ul>
    <ul class="k-chips" aria-label="Source">
      <li><a class="k-chip" href="<?= $link(['from' => '']) ?>"<?= $f['from'] === '' ? ' aria-current="true"' : '' ?>>All sources</a></li>
      <?php foreach ($groups as $g => $n): ?><li><a class="k-chip" href="<?= $link(['from' => $g]) ?>"<?= $f['from'] === (string) $g ? ' aria-current="true"' : '' ?>><?= e((string) $g) ?> <span><?= (int) $n ?></span></a></li><?php endforeach; ?>
    </ul>
  </div>
  <div class="k-bar">
    <p class="k-count" role="status"><?= number_format($total) ?> of <?= number_format($all) ?> sources<?= $f['q'] !== '' ? ' for “' . e($f['q']) . '”' : '' ?></p>
    <p class="k-switch">
      <a href="<?= $link(['view' => '', 'page' => $page]) ?>"<?= $f['view'] === '' ? ' aria-current="true"' : '' ?>>Photos</a>
      <a href="<?= $link(['view' => 'list', 'page' => $page]) ?>"<?= $f['view'] === 'list' ? ' aria-current="true"' : '' ?>>List</a>
      <span aria-hidden="true">·</span>
      <a href="<?= $link(['sort' => '']) ?>"<?= $f['sort'] === '' ? ' aria-current="true"' : '' ?>><?= $f['q'] !== '' ? 'Best match' : 'A–Z' ?></a>
      <a href="<?= $link(['sort' => 'recent']) ?>"<?= $f['sort'] === 'recent' ? ' aria-current="true"' : '' ?>>Recent</a>
    </p>
  </div>
  <?php if (!$rows): ?>
    <p class="k-empty">Nothing matches. <a href="<?= url('/vault') ?>">Clear the search and filters</a>.</p>
  <?php elseif ($f['view'] === 'list'): ?>
    <ul class="k-list"><?php foreach ($rows as $r): ?>
      <li><a href="<?= url('/vault/' . rawurlencode($r['id'])) ?>"><span class="k-list__title"><?= e($r['title']) ?></span>
        <span class="k-list__meta"><?= e(kind_label($r)) ?><?= $r['source_author'] ? ' · ' . e($r['source_author']) : '' ?><?= isset($favs[$r['id']]) ? ' · ♥' : '' ?></span></a></li>
    <?php endforeach; ?></ul>
  <?php else: ?>
    <ul class="k-grid"><?php foreach ($rows as $r) echo view_card($r, true, $favs); ?></ul>
  <?php endif; ?>
  <?php if ($pages > 1): ?>
  <nav class="k-pages" aria-label="Pages">
    <?= $page > 1 ? '<a class="k-btn k-btn--quiet" rel="prev" href="' . $link(['page' => $page - 1]) . '">Previous</a>' : '<span></span>' ?>
    <span>Page <?= $page ?> of <?= $pages ?></span>
    <?= $page < $pages ? '<a class="k-btn k-btn--quiet" rel="next" href="' . $link(['page' => $page + 1]) . '">Next</a>' : '<span></span>' ?>
  </nav>
  <?php endif; ?>
  <?php if ((view_context()['member']['role'] ?? '') === 'steward'): ?><p class="k-aside"><a href="<?= url('/export') ?>">Take the archive with you</a></p><?php endif; ?>
</section>
<?php return (string) ob_get_clean();
}

function fmt_date(?string $iso): string
{
    if (!$iso) return '';
    $t = strtotime($iso);
    return $t ? date('F j, Y', $t) : $iso;
}

function view_record(array $s, bool $vault, array $favs): void
{
    $c = view_context();
    $isMember = (bool) $c['email'];
    $steward = ($c['member']['role'] ?? '') === 'steward';
    $assets = q('SELECT a.*, p.ok, p.width, p.height, p.pages FROM assets a LEFT JOIN previews p ON p.sha256 = a.sha256 WHERE a.source_id = ? ORDER BY a.ord', [$s['id']]);
    $byName = [];
    foreach ($assets as $i => $a) { $byName[basename($a['rel_path'])] = $i; }
    $used = [];
    $figure = function (array $a, string $alt) use ($isMember): string {
        if ($a['hidden']) return '';
        if (!$a['ok']) return '';
        $pdf = $a['kind'] === 'pdf';
        $cap = $pdf ? 'PDF' . ($a['pages'] ? ', ' . (int) $a['pages'] . ' page' . ($a['pages'] > 1 ? 's' : '') : '') : '';
        $full = url('/m/' . $a['sha256'] . '/v.jpg');
        return '<figure class="k-fig"><a href="' . $full . '" data-viewer data-original="' . ($isMember ? url('/o/' . (int) $a['id']) : '') . '">'
            . '<img src="' . $full . '" alt="' . e($alt) . '" loading="lazy" decoding="async"'
            . ($a['width'] && !$pdf ? ' width="' . (int) $a['width'] . '" height="' . (int) $a['height'] . '"' : '') . '></a>'
            . ($cap || $a['credit'] ? '<figcaption>' . e(trim($cap . ($a['credit'] ? ' · ' . $a['credit'] : ''), ' ·')) . '</figcaption>' : '') . '</figure>';
    };
    $image = function (string $src, string $alt) use (&$used, $byName, $assets, $figure): string {
        $name = basename(rawurldecode($src));
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $src) || !isset($byName[$name])) return '<span class="k-noimg">[image not in the archive]</span>';
        $used[$byName[$name]] = true;
        return $figure($assets[$byName[$name]], $alt);
    };
    $body = md_render((string) $s['body_md'], $image);
    $rest = [];
    foreach ($assets as $i => $a) if (!isset($used[$i])) $rest[] = $a;
    $isGallery = $s['source_type'] === 'gallery';
    $facts = [];
    if ($s['source_author']) $facts['Source'] = e($s['source_author']);
    if ($s['source_credit']) $facts['Credit'] = e($s['source_credit']);
    if ($s['source_url'] && preg_match('#^https?://#i', $s['source_url'])) {
        $facts[$isGallery ? 'Gallery page' : 'Link'] = '<a href="' . e($s['source_url']) . '" rel="noopener noreferrer nofollow" target="_blank">' . e((string) parse_url($s['source_url'], PHP_URL_HOST)) . '<span class="k-ext" aria-hidden="true"> ↗</span><span class="k-sr"> (opens in new window)</span></a>';
    }
    if ($s['gallery_published']) $facts['Published'] = e(fmt_date($s['gallery_published']));
    if ($s['photo_taken_local']) $facts['Photographed'] = e(fmt_date($s['photo_taken_local']));
    if ($vault && $s['created_at']) $facts['Note created'] = e(fmt_date($s['created_at']));
    if ($vault && $s['updated_at']) $facts['Note updated'] = e(fmt_date($s['updated_at']));
    $related = [];
    if ($isMember) {
        $related = $isGallery
            ? q('SELECT s.id, s.title, m.comparison FROM matches m JOIN sources s ON s.id = m.source_id WHERE m.gallery_id = ?', [$s['id']])
            : q('SELECT s.id, s.title, m.comparison FROM matches m JOIN sources s ON s.id = m.gallery_id WHERE m.source_id = ?', [$s['id']]);
    }
    $issues = $vault ? array_column(q('SELECT text FROM issues WHERE source_id = ?', [$s['id']]), 'text') : [];
    $self = url(($vault ? '/vault/' : '/gallery/') . rawurlencode($s['id']));
    $fav = isset($favs[$s['id']]);
    ob_start(); ?>
<article class="k-rec" data-record="<?= e($s['id']) ?>">
  <header class="k-rec__head">
    <h1 class="k-title"><?= e($s['title']) ?></h1>
    <p class="k-attr">From Lori’s collection<?= $s['source_group'] ? ' · ' . e($isGallery ? 'Lori’s Gallery, ' . $s['source_group'] : $s['source_group']) : '' ?></p>
    <?php if (!$isGallery && $s['capture_type'] === 'attachment_only'): ?><p class="k-chipline"><span class="k-tag">Scan or photo · not yet transcribed</span></p><?php endif; ?>
    <div class="k-actions">
      <?php if ($isMember): ?>
      <form method="post" action="<?= url('/favorite') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($s['id']) ?>"><input type="hidden" name="back" value="<?= e($self) ?>"><input type="hidden" name="on" value="<?= $fav ? '0' : '1' ?>">
        <button class="k-btn k-btn--quiet" type="submit" aria-pressed="<?= $fav ? 'true' : 'false' ?>"><?= $fav ? '♥ Favorite' : '♡ Favorite' ?></button></form>
      <?php endif; ?>
      <button class="k-btn k-btn--quiet" type="button" data-cook>Cook</button>
      <button class="k-btn k-btn--quiet" type="button" data-print>Print</button>
      <?php if (!$vault && $isMember): ?><a class="k-btn k-btn--quiet" href="<?= url('/vault/' . rawurlencode($s['id'])) ?>">Open in the Vault</a><?php endif; ?>
    </div>
  </header>
  <div class="k-cookbar" hidden>
    <span>Cooking mode · tap a line to mark it done</span>
    <button class="k-btn k-btn--quiet" type="button" data-cook-reset>Reset</button>
    <button class="k-btn" type="button" data-cook-exit>Done cooking</button>
  </div>
  <div class="k-body"><?= $body ?></div>
  <?php if ($rest): $shown = array_filter($rest, fn($a) => !$a['hidden'] && $a['ok']); $files = array_filter($rest, fn($a) => !$a['ok'] && (!$a['hidden'] || $steward)); ?>
  <?php if ($shown): ?><section class="k-originals" aria-label="Attachments"><?php foreach ($shown as $a) echo $figure($a, $a['kind'] === 'pdf' ? 'First page of an attached PDF' : 'Attached image'); ?></section><?php endif; ?>
  <?php if ($files && $isMember): ?><section class="k-files"><h2 class="k-h3">Other files</h2><ul><?php foreach ($files as $a): ?>
    <li><a href="<?= url('/o/' . (int) $a['id']) ?>"><?= e($a['original_name'] ?: basename($a['rel_path'])) ?></a> <span class="k-dim">(<?= e($a['kind'] === 'audio' ? 'audio, stewards only until reviewed' : (string) $a['mime']) ?>)</span></li>
  <?php endforeach; ?></ul></section><?php endif; ?>
  <?php endif; ?>
  <?php if ($facts): ?><dl class="k-facts"><?php foreach ($facts as $k => $v): ?><div><dt><?= e($k) ?></dt><dd><?= $v ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
  <?php if ($related): ?><section class="k-related"><h2 class="k-h3">Possibly related</h2><p class="k-dim">Suggested by title only. Nothing has been linked or combined.</p><ul><?php foreach ($related as $r): ?>
    <li><a href="<?= url('/vault/' . rawurlencode($r['id'])) ?>"><?= e($r['title']) ?></a> <span class="k-dim">(<?= e(strtolower((string) $r['comparison'])) ?>)</span></li>
  <?php endforeach; ?></ul></section><?php endif; ?>
  <?php if ($issues): ?><details class="k-issues"><summary>Archive notes (<?= count($issues) ?>)</summary><ul><?php foreach ($issues as $t) echo '<li>' . e($t) . '</li>'; ?></ul></details><?php endif; ?>
</article>
<div class="k-viewer" hidden role="dialog" aria-modal="true" aria-label="Original">
  <div class="k-viewer__bar">
    <button class="k-btn k-btn--quiet" type="button" data-viewer-rotate>Rotate</button>
    <button class="k-btn k-btn--quiet" type="button" data-viewer-zoom>Zoom</button>
    <a class="k-btn k-btn--quiet" data-viewer-original hidden>Original file</a>
    <button class="k-btn" type="button" data-viewer-close>Close</button>
  </div>
  <div class="k-viewer__stage"><img alt=""></div>
</div>
<?php
    $main = (string) ob_get_clean();
    $o = ['crumbs' => $vault ? ['Vault' => url('/vault'), $s['title'] => null] : [$s['title'] => null], 'robots' => !$vault];
    if (!$vault) {
        $o['canonical'] = SITE . BASE . '/gallery/' . rawurlencode($s['id']);
        if ($s['cover_sha']) $o['og_image'] = SITE . BASE . '/m/' . $s['cover_sha'] . '/v.jpg';
    }
    view_page((string) $s['title'], $main, $o);
}

function view_export(array $files): string
{
    ob_start(); ?>
<section class="k-note">
  <h1 class="k-title">Take the archive with you</h1>
  <p class="k-lede">Stewards can download the complete collection. Each volume is a ZIP that opens offline: originals, readable Markdown, an index page and checksums. No account or connection is needed to read it.</p>
  <p><strong>Downloaded copies can’t be recalled.</strong> Keep them somewhere you’d keep family photos.</p>
  <?php if ($files): ?><ul class="k-list"><?php foreach ($files as $f): ?>
    <li><a href="<?= url('/export/' . rawurlencode($f['name'])) ?>"><span class="k-list__title"><?= e($f['name']) ?></span><span class="k-list__meta"><?= number_format($f['bytes'] / 1048576, 0) ?> MB</span></a></li>
  <?php endforeach; ?></ul>
  <?php else: ?><p class="k-empty">The volume files aren’t on the server yet.</p><?php endif; ?>
  <p><a href="<?= url('/export', ['what' => 'favorites']) ?>">Download my favorites list</a> (a small JSON file).</p>
  <p><a href="<?= url('/vault') ?>">Back to the Vault</a></p>
</section>
<?php return (string) ob_get_clean();
}
