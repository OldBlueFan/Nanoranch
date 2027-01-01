# 6. Testing and release

Last reviewed: January 1, 2027.

Two kinds of checking. **QA** is what the builder does before a change goes
live: automated suites and inspection. **UAT** is the owner, or whoever
stands in for them, using the live site on real devices.

## Automated suites

All use invented people and an invented archive. None touches family data,
the live site or a real mail server. Run from the repository root on a
machine with PHP, Python 3 with Pillow, curl and openssl.

| Suite | Checks | Covers |
|---|---|---|
| `space/kitchen-app/tests/run.sh` | 56 | Addresses and redirects; what a visitor can and cannot reach; the earlier Kitchen sign-in; search; favorites; steward export; escaping of hostile content; behaviour with no data |
| `lib/tests/run.sh` | 21 | The mailer against a stand-in mail server: encryption, sign-in, message format, header injection, every failure mode, the setup tool, the message form, Boston's code email |
| `soul/arcana/tests/run.sh` | 50 | Weird Arcana: who gets in; form protection; adding, editing, pasting and removing cards; escaping; every deck rule (spread, redraw, done, rest, closed days, last day, Majors, pledging, starting over) | 
| `lib/tests/auth.sh` | 49 | The shared sign-in: bringing people over, visitors, code rules, cross-area access, the People page, immediate withdrawal, fresh-code checks, expiry, lockout recovery, the undo switch |

All 124 passed on December 26, 2026, on PHP 8.3. With Weird Arcana's suite
added, all 171 passed on December 31, 2026, on PHP 8.3. Weird Arcana's suite
grew to 49 on January 1, 2027 and passed; the other three were not re-run, as
nothing they cover changed.

With the link-card checks added (one each in Kitchen's suite and the shared
sign-in's), all 175 passed on January 1, 2027, on PHP 8.3. That run also
found the mailer suite failing on `main`: its message-form check used the
first card in `content/space.json`, which the owner had hidden that morning.
The check now picks the first visible card. Hiding every card in Space would
break it again.

**A change is not ready until all four pass.** A change to sign-in, file
delivery or email also needs new checks for what it adds.

## What automation does not cover

| Gap | How it is covered instead |
|---|---|
| The web server's rewrite rules (no Apache in the test environment) | Checked on the live site after each release |
| PHP 8.2 on the host (tests ran on 8.3) | Live checks |
| Real delivery through Proton | `mail-tool.php test` on the host |
| Real phones, iPads, printers | UAT |
| The home page, content editor and Earth & Cosmos | No automated tests exist for these. The January 1, 2027 card change was checked by the builder in a browser at phone and desktop widths: both button kinds, deep links, Esc, and the round crop. Not checked: the real fonts, a real phone, and the two new fields inside the editor |
| Weird Arcana's look, and its card turn on a real phone | UAT. The builder checked screenshots at phone and desktop widths only |
| Link cards as a messaging app draws them | UAT: text each address to yourself. The builder checked only that the tags are in the page. Apps keep a copy of a card for hours or days, so an old one can linger |
| The importer on the real archive | Its own validation report, read before each upload |

## Before a release (QA)

1. All four suites pass.
2. Nothing private is staged: `git status` and `git diff --stat` show only
   intended files.
3. The builder states what was verified and what was not.
4. The handbook is updated in the same change.

## After a release (live checks)

1. The home page loads. Do this first after any change to the site-wide
   `.htaccess`.
2. `/space/kitchen` shows the gallery; `/kitchen` redirects to it.
3. `/account/` shows the sign-in form; a code arrives without a warning.
4. A private page asks a signed-out visitor to sign in.
5. `/lib/README.md` and `/docs/README.md` are refused.
6. Signed out, `/soul/arcana/` and `/soul/arcana/lib/deck.php` both send the
   visitor to sign in or refuse; neither shows a page.

## UAT record

What a person has confirmed on the live site.

| Date | Confirmed by the owner |
|---|---|
| 2026-12-25 | Home page loads after Kitchen's release; `/space/kitchen` shows the gallery; `/kitchen` redirects; emailed-code sign-in reaches the Vault |
| 2026-12-26 | Sign-in emails arrive without the authentication warning; the shared sign-in was switched on with the owner as admin |

Checked from outside by the builder on 2026-12-26: `/account/` shows the
sign-in form; Boston Begins sends visitors to it; `/lib/` is refused; the
public gallery lists 55 recipes.

## UAT still to do

| Item | Why it matters |
|---|---|
| Send a message through a home-page card's message form | Its email path changed on December 26 and has not been tried live |
| People page: change, sign out, remove, invite | Tested automatically. The owner has added two people for real |
| Open Boston Begins after signing in at `/account/` | First real use under the shared sign-in |
| Weird Arcana, first use: grant the area, paste the first list, draw one and a spread on a phone, pass on a card, mark one done | New on December 31; its rewrite rules have never run on the real web server |
| Kitchen on an iPad: cooking mode at arm's length, screen staying awake | A stated requirement (K8) |
| Kitchen on a phone: browse, search, original viewer | |
| Print a recipe | Requirement K9 |
| Dark mode: choose it, reload, switch back | Requirement K11 |
| Download a volume from "Take the archive with you", and open it offline | Requirement K12; also proves the fresh-code check |
| A second person signs in | As of the December 26 backup, nobody but the owner had |

Record results in the table above as they are done.
