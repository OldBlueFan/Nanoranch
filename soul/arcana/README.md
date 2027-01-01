# Weird Arcana

A private deck of things to do, drawn like tarot. Lives at
**nanoranch.org/soul/arcana/**, behind the shared nanoranch sign-in.

## How it works

- `index.php` answers every address here (see `.htaccess`) and asks
  `nr_require('arcana')` before anything else. Only `assets/arcana.css` is
  served directly.
- `lib/deck.php` holds the rules and the data layer, `lib/view.php` the pages,
  `lib/art.php` the pictures (hand-written SVG line drawings).
- **No card is in this repository.** Cards, draws and the played pile are in
  `~/nanoranch-private/arcana.sqlite` on the host, created on first visit.
- The star field is drawn on the server with the home page's seeded generator.
  The fonts for the word "Weird" are in `assets/fonts/` (see its README).
- No scripts. Every action is a form; the card turn is a CSS animation.

## The rules

| Rule | Where to change it (`lib/deck.php`) |
|---|---|
| Three suits (food, fun, home) and Majors | `ARCANA_SUITS` |
| Draw one card, or a spread with one from each suit | `arc_draw()` |
| A Major turns up in 1 draw in 12, alone | `ARCANA_MAJOR_ODDS` |
| One redraw per draw, never on a Major; the passed card stays in the deck | `arc_redraw()` |
| A drawn Major is pledged and waits on the front page until done | `arc_pledge()` |
| A done card is retired, or rests 8 weeks and returns | `ARCANA_REST_WEEKS` |
| A place closed today is skipped; a card past its last day leaves the deck | `arc_pool()` |
| A card within 21 days of its last day is 3 times as likely | `ARCANA_SOON_DAYS`, `ARCANA_SOON_WEIGHT` |

"Today" is the date in Austin (`ARCANA_TZ`).

**Start the deck over** (footer of every page, `/soul/arcana/reset`) is for
demonstrations. It keeps every card and returns it to the deck, and clears the
table, pledges, rests and the played pile after a ticked confirmation.

## Adding cards

One at a time at `/soul/arcana/add`. Or paste a list under "Add several at
once": a JSON array of objects with `suit` (`food`, `fun`, `home`, `major`)
and `title`, and optionally `note`, `url`, `closed` (weekday numbers, Sunday
is 0), `expires` (`YYYY-MM-DD`), and for a Major `arcana` (its name) and
`art` (one of the keys in `ARCANA_ART`).

## Local preview and tests

```sh
mkdir -p /tmp/private
NANORANCH_PRIVATE=/tmp/private php -r 'require "lib/auth.php"; nr_auth_schema(); nr_save_person("me","me@example.test","Me",true,["arcana"=>"member"],true);'
NANORANCH_PRIVATE=/tmp/private php -S localhost:8931 lib/dev-router.php
```

The sign-in code is printed to the server's console. `ARCANA_MAJOR_ODDS=1`
makes every draw a Major, `0` none.

`soul/arcana/tests/run.sh` runs 49 checks with invented people and cards.
