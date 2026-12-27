# 6. Testing and release

Last reviewed: December 27, 2026.

Two kinds of checking. **QA** is what the builder does before a change goes
live: automated suites and inspection. **UAT** is the owner, or whoever
stands in for them, using the live site on real devices.

## Automated suites

All use invented people and an invented archive. None touches family data,
the live site or a real mail server. Run from the repository root on a
machine with PHP, Python 3 with Pillow, curl and openssl.

| Suite | Checks | Covers |
|---|---|---|
| `space/kitchen-app/tests/run.sh` | 55 | Addresses and redirects; what a visitor can and cannot reach; the earlier Kitchen sign-in; search; favorites; steward export; escaping of hostile content; behaviour with no data |
| `lib/tests/run.sh` | 21 | The mailer against a stand-in mail server: encryption, sign-in, message format, header injection, every failure mode, the setup tool, the message form, Boston's code email |
| `lib/tests/auth.sh` | 48 | The shared sign-in: bringing people over, visitors, code rules, cross-area access, the People page, immediate withdrawal, fresh-code checks, expiry, lockout recovery, the undo switch |

All 124 passed on December 26, 2026, on PHP 8.3.

**A change is not ready until all three pass.** A change to sign-in, file
delivery or email also needs new checks for what it adds.

## What automation does not cover

| Gap | How it is covered instead |
|---|---|
| The web server's rewrite rules (no Apache in the test environment) | Checked on the live site after each release |
| PHP 8.2 on the host (tests ran on 8.3) | Live checks |
| Real delivery through Proton | `mail-tool.php test` on the host |
| Real phones, iPads, printers | UAT |
| The home page, content editor and Earth & Cosmos | No automated tests exist for these |
| The importer on the real archive | Its own validation report, read before each upload |

## Before a release (QA)

1. All three suites pass.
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
| Kitchen on an iPad: cooking mode at arm's length, screen staying awake | A stated requirement (K8) |
| Kitchen on a phone: browse, search, original viewer | |
| Print a recipe | Requirement K9 |
| Dark mode: choose it, reload, switch back | Requirement K11 |
| Download a volume from "Take the archive with you", and open it offline | Requirement K12; also proves the fresh-code check |
| A second person signs in | As of the December 26 backup, nobody but the owner had |

Record results in the table above as they are done.
