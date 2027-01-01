# 1. System overview

Last reviewed: January 1, 2027. Facts here were checked against the
repository and the host on December 25 and 26, 2026 unless marked unverified.

## What nanoranch.org is made of

| Address | What it is | Who can see it | Code |
|---|---|---|---|
| `/` | Home page: soil, space and soul sections with content cards | Everyone | `index.html`, `js/main.js`, `css/`, `content/*.json` |
| `/admin/` | Content editor (Sveltia CMS) for the home page cards. A fallback since January 1, 2027: cards are normally managed by chat, see `11-content-by-chat.md` | Anyone can load it; only a GitHub token with write access can save | `admin/` |
| `/api/message.php` | "Message me about this" form on cards. Emails the owner and sends a phone alert | Everyone, with spam protection | `api/` |
| `/account/` | The one sign-in for every private area | Everyone can load it; only listed people get in | `account/`, `lib/auth.php` |
| `/account/people.php` | Who can open what | Admins only, with a recent code | `account/people.php` |
| `/space/kitchen` | Kitchen: Lori's Gallery (55 public recipes) and the Vault (the family collection) | Gallery: everyone. Vault: people granted Kitchen | `space/kitchen-app/` |
| `/space/boston/` | Boston Begins: a private family travel guide | People granted Boston Begins | `space/boston/` |
| `/soul/travel/` | Earth & Cosmos: a public travel microsite | Everyone | `soul/travel/` |
| `/soul/arcana/` | Weird Arcana: a private deck of things to do, drawn like tarot | People granted Weird Arcana | `soul/arcana/` |

Also in the repository, and therefore reachable as files on the site, but not
linked from anywhere: `seed/` (the Seed app's source), `hero-spike/` (an
earlier design experiment) and `memory/` (files kept for old inbound links).
Their purpose and whether they are still needed is **unverified**.

## The one fact that shapes everything

**The website is the repository.** DreamHost serves a checkout of the `main`
branch exactly as it is: no build step. The repository is also public on
GitHub. So any file committed to `main` is published twice, and anything
private must live outside the repository.

## Where it runs

| Service | Used for | Notes |
|---|---|---|
| DreamHost | Hosting, PHP, the private data folders | Shared Unlimited plan, billed yearly, account open since 2006. PHP 8.2 with SQLite, GD, Imagick and Zip. The same account hosts other family websites |
| GitHub | Source code (`OldBlueFan/Nanoranch`, public) and automatic deploys | A GitHub Action pushes `main` to DreamHost on every push |
| Proton Mail | Email for nanoranch.org, and sending sign-in codes | The site signs in to Proton's mail server with a token limited to one address |
| DNS and domain registration | Pointing nanoranch.org at DreamHost and Proton | **Unverified** where the domain is registered and where DNS is edited. Recorded in the Continuity Kit |
| Cloudflare Turnstile | Spam check on the message form | Free |
| Pushover | Phone alert when a message arrives | One-time licence |
| Google Fonts | Crimson Pro and Outfit typefaces | Loaded from Google by every page |
| unpkg | Delivers the content editor script | Pinned to an exact version with an integrity hash |
| OpenStreetMap, YouTube, Vimeo | Map tiles and embedded video on some pages | Loaded only where used |
| Claude | Design, build and documentation help | Project "nanoranch" in the owner's account |

Cost: hosting is an existing yearly bill. Nothing built in December 2026
added a recurring cost.

## Where the data is

**On the host (DreamHost), outside the web folder and outside Git**

| Folder | Holds |
|---|---|
| `~/nanoranch-private/` | `auth.sqlite` (people, access, sign-in sessions, activity log), `mail.php` (the Proton token), `messages.php` (message-form secrets), rate-limit counters, `arcana.sqlite` (Weird Arcana's cards, draws and played pile, created on first visit) |
| `~/kitchen-private/` | `archive.sqlite` (the recipe catalogue, read-only), `media/` (previews with photo metadata removed), `archive/` (original files), `export/` (five volume ZIPs for stewards), `app.sqlite` (favorites, created on first use), plus `config.php`, `codes/` and `secret.key` from the earlier sign-in |

**On the host, inside the web folder**

| Folder | Holds |
|---|---|
| `~/nanoranch.org/` | The live site: a checkout of `main` |
| `~/nanoranch.org.git/` | The repository deploys are pushed to. Its publish hook is **unverified** (not inspected) |
| `~/nanoranch.org/space/boston/private/` | Boston's earlier sign-in files. Blocked from the web by `.htaccess`. Its `config.php` is tracked in Git (see risk R5) |

**On the owner's Mac**

| Folder | Holds |
|---|---|
| `~/Sites/nanoranch/` | The working copy of the repository. Use this one |
| `~/nanoranch/` | An older copy, on an old branch. Do not use; candidate for removal |
| `~/Sites/nanoranch-private/Kitchen/` | **The master copy of Lori's recipe archive**: five volumes and their five ZIP backups, 4.2 GB. Read-only by rule |
| `~/Sites/nanoranch-private/kitchen-build/` | The catalogue and previews built from the archive, ready to upload |

## How a change reaches the site

```
edit on a branch  ->  merge to main  ->  push to GitHub
                                           |
                        GitHub Action pushes main to DreamHost
                                           |
                              live within about a minute
```

The content editor at `/admin/` takes the same route: saving there commits to
`main`. Deploys replace code only. They never touch the private folders.

## How sign-in works

A person enters their email at `/account/`. If they are on the list, the site
emails a six-digit code, good for ten minutes and usable only in the browser
that asked. Entering it starts a session kept in a cookie. Every private page
then asks the same central list whether this person may open this area, and
with which role. Admins change that list at `/account/people.php`, and changes
apply at once. Details are in `04-security.md`.

## How Kitchen's data gets there

```
archive on the Mac (never changed)
      |  tools/import_archive.py: check every file, build catalogue and previews
      v
kitchen-build/ on the Mac
      |  rsync, run by a person
      v
~/kitchen-private/ on the host  ->  served by space/kitchen-app/
```

The archive holds 1,352 sources: 1,297 Evernote notes and 55 gallery entries,
with 1,507 attachments (1,441 distinct files, 2.09 GB). On December 25, 2026
every record validated with no problems and every checksum matched.
