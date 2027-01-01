<?php
/**
 * Weird Arcana — the deck and its rules.
 *
 * The cards are private. They live in nanoranch-private/arcana.sqlite on the
 * host, outside the web folder and outside git. This file holds no card.
 *
 * The rules, as the owner set them on 2026-12-31:
 *   - Three suits for everyday draws (food, fun, home) and a small stack of
 *     Majors for the big things. Majors are shuffled in at low odds.
 *   - Draw one card, or a spread of three, one from each suit.
 *   - One redraw per draw. Never on a Major. The card passed on stays in the deck.
 *   - A card that was done is retired, or goes back in the deck after a rest.
 *   - A card can carry a last day and the weekdays its place is closed.
 */
declare(strict_types=1);

const ARCANA_SUITS = ['food' => 'Food', 'fun' => 'Fun', 'home' => 'Home', 'major' => 'Major'];
const ARCANA_MINORS = ['food', 'fun', 'home'];
const ARCANA_REST_WEEKS = 8;
const ARCANA_MAJOR_ODDS = 12;       // one draw in this many turns up a Major
const ARCANA_SOON_DAYS = 21;        // a card this close to its last day is drawn more often
const ARCANA_SOON_WEIGHT = 3;
const ARCANA_TZ = 'America/Chicago';
const ARCANA_DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
/** Pictures a Major can carry. The three suits each have one picture of their own. */
const ARCANA_ART = ['llama' => 'The llama', 'star' => 'The star', 'world' => 'The world', 'moon' => 'The moon',
    'machine' => 'The time machine', 'figure' => 'The action figure', 'tetherball' => 'The tetherball'];

function arc_file(): string { return dirname(nr_mail_file()) . '/arcana.sqlite'; }

function arc_db(): PDO
{
    static $db = null;
    if ($db !== null) return $db;
    $new = !is_file(arc_file());
    $db = new PDO('sqlite:' . arc_file(), null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $db->exec('PRAGMA busy_timeout = 4000');
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec("
      CREATE TABLE IF NOT EXISTS cards(id INTEGER PRIMARY KEY, suit TEXT NOT NULL, title TEXT NOT NULL, note TEXT NOT NULL DEFAULT '',
        url TEXT NOT NULL DEFAULT '', arcana TEXT NOT NULL DEFAULT '', art TEXT NOT NULL DEFAULT '', closed TEXT NOT NULL DEFAULT '',
        expires TEXT NOT NULL DEFAULT '', state TEXT NOT NULL DEFAULT 'deck', rest_until INTEGER NOT NULL DEFAULT 0,
        created INTEGER NOT NULL, by TEXT NOT NULL);
      CREATE TABLE IF NOT EXISTS draws(id INTEGER PRIMARY KEY, at INTEGER NOT NULL, by TEXT NOT NULL, mode TEXT NOT NULL,
        redraws INTEGER NOT NULL DEFAULT 0, closed INTEGER NOT NULL DEFAULT 0);
      CREATE TABLE IF NOT EXISTS draw_cards(id INTEGER PRIMARY KEY, draw_id INTEGER NOT NULL REFERENCES draws ON DELETE CASCADE,
        slot INTEGER NOT NULL, card_id INTEGER NOT NULL REFERENCES cards ON DELETE CASCADE, status TEXT NOT NULL DEFAULT 'held');
      CREATE TABLE IF NOT EXISTS plays(id INTEGER PRIMARY KEY, card_id INTEGER NOT NULL REFERENCES cards ON DELETE CASCADE,
        at INTEGER NOT NULL, by TEXT NOT NULL, kept INTEGER NOT NULL);");
    if ($new) @chmod(arc_file(), 0600);
    return $db;
}

function arc_run(string $sql, array $args = []): PDOStatement { $s = arc_db()->prepare($sql); $s->execute($args); return $s; }
function arc_now(): DateTimeImmutable { return new DateTimeImmutable('now', new DateTimeZone(ARCANA_TZ)); }
function arc_today(): string { return arc_now()->format('Y-m-d'); }
function arc_date(int $at): string { return (new DateTimeImmutable('@' . $at))->setTimezone(new DateTimeZone(ARCANA_TZ))->format('F j, Y'); }
function arc_major_odds(): int { $e = getenv('ARCANA_MAJOR_ODDS'); return $e === false || $e === '' ? ARCANA_MAJOR_ODDS : max(0, (int) $e); }

// ── Cards ───────────────────────────────────────────────────────────────────

function arc_card(int $id): ?array { return arc_run('SELECT * FROM cards WHERE id = ?', [$id])->fetch() ?: null; }

function arc_cards(): array { return arc_run("SELECT * FROM cards ORDER BY CASE suit WHEN 'food' THEN 1 WHEN 'fun' THEN 2 WHEN 'home' THEN 3 ELSE 4 END, title COLLATE NOCASE")->fetchAll(); }

/** Past its last day. */
function arc_expired(array $c): bool { return $c['expires'] !== '' && $c['expires'] < arc_today(); }

/** Where a card is right now, in a word: deck, resting, pledged, retired or expired. */
function arc_where(array $c): string
{
    if ($c['state'] === 'resting' && $c['rest_until'] <= time()) return arc_expired($c) ? 'expired' : 'deck';
    if ($c['state'] === 'deck' && arc_expired($c)) return 'expired';
    return $c['state'];
}

/** Cleans one card's fields. Returns [fields, error]. */
function arc_clean(array $in): array
{
    $line = fn($v, int $max) => mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', is_scalar($v) ? (string) $v : '')), 0, $max);
    $suit = strtolower($line($in['suit'] ?? '', 10));
    $c = ['suit' => $suit, 'title' => $line($in['title'] ?? '', 80), 'note' => $line($in['note'] ?? '', 400), 'url' => $line($in['url'] ?? '', 300),
        'arcana' => $line($in['arcana'] ?? '', 40), 'art' => $line($in['art'] ?? '', 20), 'expires' => $line($in['expires'] ?? '', 10)];
    $closed = $in['closed'] ?? [];
    if (is_string($closed)) $closed = str_split(preg_replace('/\D/', '', $closed) ?? '');
    $days = array_values(array_unique(array_filter(array_map('intval', is_array($closed) ? $closed : []), fn($d) => $d >= 0 && $d <= 6)));
    sort($days);
    $c['closed'] = implode('', $days);
    if (!isset(ARCANA_SUITS[$suit])) return [$c, 'Pick a suit for the card.'];
    if ($c['title'] === '') return [$c, 'The card needs a name.'];
    if ($c['url'] !== '' && !preg_match('#^https?://[^\s<>"\']+$#i', $c['url'])) return [$c, 'The link should start with https://'];
    if ($c['expires'] !== '' && !(preg_match('/^\d{4}-\d{2}-\d{2}$/', $c['expires']) && checkdate((int) substr($c['expires'], 5, 2), (int) substr($c['expires'], 8, 2), (int) substr($c['expires'], 0, 4)))) return [$c, 'The last day should be a date.'];
    if (count($days) === 7) return [$c, 'A place closed every day can never be drawn.'];
    if ($suit !== 'major') { $c['arcana'] = ''; $c['art'] = ''; }
    elseif (!isset(ARCANA_ART[$c['art']])) $c['art'] = 'llama';
    return [$c, ''];
}

/** Adds a card, or changes card $id. Returns an error or ''. */
function arc_save(string $by, array $in, ?int $id = null): string
{
    [$c, $error] = arc_clean($in);
    if ($error !== '') return $error;
    if ($id === null) {
        arc_run('INSERT INTO cards(suit, title, note, url, arcana, art, closed, expires, created, by) VALUES(?,?,?,?,?,?,?,?,?,?)',
            [$c['suit'], $c['title'], $c['note'], $c['url'], $c['arcana'], $c['art'], $c['closed'], $c['expires'], time(), $by]);
        return '';
    }
    arc_run('UPDATE cards SET suit = ?, title = ?, note = ?, url = ?, arcana = ?, art = ?, closed = ?, expires = ? WHERE id = ?',
        [$c['suit'], $c['title'], $c['note'], $c['url'], $c['arcana'], $c['art'], $c['closed'], $c['expires'], $id]);
    return '';
}

/** Adds many cards from pasted JSON. All or none. Returns [count, error]. */
function arc_import(string $by, string $json): array
{
    $list = json_decode($json, true);
    if (!is_array($list) || !array_is_list($list) || !$list) return [0, 'That isn’t a list of cards.'];
    if (count($list) > 200) return [0, 'That is more than 200 cards at once.'];
    $have = array_map(fn($c) => $c['suit'] . '|' . mb_strtolower($c['title']), arc_cards());
    $db = arc_db(); $db->exec('BEGIN IMMEDIATE'); $n = 0;
    foreach ($list as $i => $row) {
        [$c, $error] = arc_clean(is_array($row) ? $row : []);
        if ($error !== '') { $db->exec('ROLLBACK'); return [0, 'Card ' . ($i + 1) . ': ' . $error]; }
        $key = $c['suit'] . '|' . mb_strtolower($c['title']);
        if (in_array($key, $have, true)) continue;                    // pasting the same list twice adds nothing
        arc_save($by, $c); $have[] = $key; $n++;
    }
    $db->exec('COMMIT');
    return [$n, ''];
}

/** Retired or resting cards can be shuffled back in at once; deck cards can be taken out. */
function arc_set_state(int $id, string $state): string
{
    if (in_array($state, ['deck', 'retired'], true)) arc_run("UPDATE cards SET state = ?, rest_until = 0 WHERE id = ? AND state <> 'pledged'", [$state, $id]);
    return '';
}

// ── Drawing ─────────────────────────────────────────────────────────────────

/** Cards that can be drawn today from one suit, each with its weight. */
function arc_pool(string $suit, array $not = []): array
{
    $today = arc_today(); $dow = arc_now()->format('w'); $pool = [];
    $soon = arc_now()->modify('+' . ARCANA_SOON_DAYS . ' days')->format('Y-m-d');
    foreach (arc_run("SELECT * FROM cards WHERE suit = ? AND (state = 'deck' OR (state = 'resting' AND rest_until <= ?))", [$suit, time()])->fetchAll() as $c) {
        if (in_array((int) $c['id'], $not, true)) continue;
        if ($c['expires'] !== '' && $c['expires'] < $today) continue;
        if ($suit !== 'major' && str_contains($c['closed'], $dow)) continue;
        $pool[] = [(int) $c['id'], $c['expires'] !== '' && $c['expires'] <= $soon ? ARCANA_SOON_WEIGHT : 1];
    }
    return $pool;
}

function arc_pick(array $pool): ?int
{
    $total = array_sum(array_column($pool, 1));
    if ($total < 1) return null;
    $r = random_int(1, $total);
    foreach ($pool as [$id, $w]) { if (($r -= $w) <= 0) return $id; }
    return null;
}

/** A Major, if the deck decides this is the day. */
function arc_fate(array $not = []): ?int
{
    $odds = arc_major_odds();
    if ($odds < 1 || random_int(1, $odds) !== 1) return null;
    return arc_pick(arc_pool('major', $not));
}

function arc_open_draw(): ?array
{
    $d = arc_run('SELECT * FROM draws WHERE closed = 0 ORDER BY id DESC LIMIT 1')->fetch();
    if (!$d) return null;
    $d['cards'] = arc_run("SELECT dc.id AS dc, dc.slot, dc.status, c.* FROM draw_cards dc JOIN cards c ON c.id = dc.card_id
        WHERE dc.draw_id = ? AND dc.status <> 'passed' ORDER BY dc.slot", [$d['id']])->fetchAll();
    return $d;
}

/** Draws one card or a spread. Returns an error or ''. */
function arc_draw(string $by, string $mode): string
{
    if (!in_array($mode, ['one', 'spread'], true)) return 'Pick a way to draw.';
    $db = arc_db(); $db->exec('BEGIN IMMEDIATE');
    try {
        if (arc_run('SELECT 1 FROM draws WHERE closed = 0')->fetchColumn()) { $db->exec('ROLLBACK'); return 'There are cards on the table already.'; }
        $picks = [];
        if (($major = arc_fate()) !== null) $picks = [$major];          // the deck has other plans
        elseif ($mode === 'one') {
            $pool = []; foreach (ARCANA_MINORS as $s) $pool = array_merge($pool, arc_pool($s));
            if (($id = arc_pick($pool)) !== null) $picks = [$id];
        } else foreach (ARCANA_MINORS as $s) if (($id = arc_pick(arc_pool($s))) !== null) $picks[] = $id;
        if (!$picks) { $db->exec('ROLLBACK'); return 'Nothing in the deck can be drawn today. Add a card?'; }
        arc_run('INSERT INTO draws(at, by, mode) VALUES(?,?,?)', [time(), $by, $mode]);
        $draw = (int) $db->lastInsertId();
        foreach ($picks as $slot => $id) arc_run('INSERT INTO draw_cards(draw_id, slot, card_id) VALUES(?,?,?)', [$draw, $slot, $id]);
        $db->exec('COMMIT');
        return '';
    } catch (Throwable $e) { $db->exec('ROLLBACK'); throw $e; }
}

/** The one redraw. Swaps the held card in a slot for another. Returns an error or ''. */
function arc_redraw(int $dc): string
{
    $db = arc_db(); $db->exec('BEGIN IMMEDIATE');
    try {
        $row = arc_run("SELECT dc.*, d.redraws, d.mode, c.suit FROM draw_cards dc JOIN draws d ON d.id = dc.draw_id JOIN cards c ON c.id = dc.card_id
            WHERE dc.id = ? AND dc.status = 'held' AND d.closed = 0", [$dc])->fetch();
        $error = !$row ? 'That card is no longer on the table.' : ($row['suit'] === 'major' ? 'No redraw on a Major. This one is happening.'
            : ($row['redraws'] > 0 ? 'The one redraw is spent.' : ''));
        if ($error !== '') { $db->exec('ROLLBACK'); return $error; }
        $seen = array_map('intval', arc_run('SELECT card_id FROM draw_cards WHERE draw_id = ?', [$row['draw_id']])->fetchAll(PDO::FETCH_COLUMN));
        $next = $row['mode'] === 'one' ? arc_fate($seen) : null;
        if ($next === null) {
            $pool = [];
            foreach ($row['mode'] === 'one' ? ARCANA_MINORS : [$row['suit']] as $s) $pool = array_merge($pool, arc_pool($s, $seen));
            $next = arc_pick($pool);
        }
        if ($next === null) { $db->exec('ROLLBACK'); return 'Nothing else to draw there today. This is the card.'; }
        arc_run("UPDATE draw_cards SET status = 'passed' WHERE id = ?", [$dc]);
        arc_run('INSERT INTO draw_cards(draw_id, slot, card_id) VALUES(?,?,?)', [$row['draw_id'], $row['slot'], $next]);
        arc_run('UPDATE draws SET redraws = redraws + 1 WHERE id = ?', [$row['draw_id']]);
        $db->exec('COMMIT');
        return '';
    } catch (Throwable $e) { $db->exec('ROLLBACK'); throw $e; }
}

function arc_close_if_done(int $draw): void
{
    if (!arc_run("SELECT 1 FROM draw_cards WHERE draw_id = ? AND status = 'held'", [$draw])->fetchColumn()) arc_run('UPDATE draws SET closed = ? WHERE id = ?', [time(), $draw]);
}

/** Records that a card was done: into the played pile, then retired or resting. */
function arc_played(string $by, int $card, bool $keep): void
{
    arc_run('INSERT INTO plays(card_id, at, by, kept) VALUES(?,?,?,?)', [$card, time(), $by, (int) $keep]);
    if ($keep) arc_run("UPDATE cards SET state = 'resting', rest_until = ? WHERE id = ?", [time() + ARCANA_REST_WEEKS * 7 * 86400, $card]);
    else arc_run("UPDATE cards SET state = 'retired', rest_until = 0 WHERE id = ?", [$card]);
}

/** A card on the table was done. */
function arc_done(string $by, int $dc, bool $keep): string
{
    $db = arc_db(); $db->exec('BEGIN IMMEDIATE');
    $row = arc_run("SELECT dc.* FROM draw_cards dc JOIN draws d ON d.id = dc.draw_id WHERE dc.id = ? AND dc.status = 'held' AND d.closed = 0", [$dc])->fetch();
    if (!$row) { $db->exec('ROLLBACK'); return 'That card is no longer on the table.'; }
    arc_run("UPDATE draw_cards SET status = 'played' WHERE id = ?", [$dc]);
    arc_played($by, (int) $row['card_id'], $keep);
    arc_close_if_done((int) $row['draw_id']);
    $db->exec('COMMIT');
    return '';
}

/** A Major was drawn and accepted. It leaves the deck and waits until it is done. */
function arc_pledge(int $dc): string
{
    $db = arc_db(); $db->exec('BEGIN IMMEDIATE');
    $row = arc_run("SELECT dc.*, c.suit FROM draw_cards dc JOIN draws d ON d.id = dc.draw_id JOIN cards c ON c.id = dc.card_id
        WHERE dc.id = ? AND dc.status = 'held' AND d.closed = 0", [$dc])->fetch();
    if (!$row || $row['suit'] !== 'major') { $db->exec('ROLLBACK'); return 'That card is no longer on the table.'; }
    arc_run("UPDATE draw_cards SET status = 'pledged' WHERE id = ?", [$dc]);
    arc_run("UPDATE cards SET state = 'pledged' WHERE id = ?", [$row['card_id']]);
    arc_close_if_done((int) $row['draw_id']);
    $db->exec('COMMIT');
    return '';
}

/** A pledged Major was done. */
function arc_kept(string $by, int $card, bool $keep): string
{
    $c = arc_card($card);
    if (!$c || $c['state'] !== 'pledged') return 'That card isn’t waiting to be done.';
    arc_played($by, $card, $keep);
    return '';
}

/** Clears the table. Cards not done stay in the deck. A Major cannot be put back. */
function arc_put_back(): string
{
    $d = arc_open_draw();
    if (!$d) return '';
    foreach ($d['cards'] as $c) if ($c['status'] === 'held' && $c['suit'] === 'major') return 'A Major can’t be put back. This one is happening.';
    arc_run("UPDATE draw_cards SET status = 'returned' WHERE draw_id = ? AND status = 'held'", [$d['id']]);
    arc_run('UPDATE draws SET closed = ? WHERE id = ?', [time(), $d['id']]);
    return '';
}

/**
 * Starts the deck over, for showing someone how it works. Every card stays and
 * goes back in the deck; the table, the pledges, the rests and the played pile
 * are cleared. The played pile's dates cannot be brought back.
 */
function arc_reset(): void
{
    $db = arc_db(); $db->exec('BEGIN IMMEDIATE');
    $db->exec('DELETE FROM draw_cards'); $db->exec('DELETE FROM draws'); $db->exec('DELETE FROM plays');
    $db->exec("UPDATE cards SET state = 'deck', rest_until = 0");
    $db->exec('COMMIT');
}

// ── Reading the deck ────────────────────────────────────────────────────────

/** How many cards could be drawn today, by suit, and how many Majors are in the deck. */
function arc_counts(): array
{
    $n = [];
    foreach (array_keys(ARCANA_SUITS) as $s) $n[$s] = count(arc_pool($s));
    return $n;
}

function arc_pledged(): array { return arc_run("SELECT * FROM cards WHERE state = 'pledged' ORDER BY title COLLATE NOCASE")->fetchAll(); }

function arc_plays(): array
{
    return arc_run('SELECT p.at, p.by AS played_by, p.kept, c.* FROM plays p JOIN cards c ON c.id = p.card_id ORDER BY p.at DESC, p.id DESC')->fetchAll();
}
