# 5. Operations

Last reviewed: January 1, 2027.

How to do each routine job. Commands marked **Mac** run in Terminal on the
owner's Mac; **host** means on DreamHost, reached with
`ssh malloy@pdx1-shared-a2-06.dreamhost.com` (the owner's SSH key is needed).

## People and access

Sign in at `nanoranch.org/account/`, then open **People**.

| Job | How |
|---|---|
| Add someone | "Add someone": name, email, a role per area. Tick "Email them a link" to send the invitation. It sends as soon as you press Add |
| Change what someone can open | Change their dropdowns, press Save. Applies at once |
| Make someone an admin | Tick Admin, press Save |
| Sign someone out everywhere | "Sign out or remove", then "Sign out everywhere" |
| Remove someone | "Sign out or remove", then Remove. Their favorites in Kitchen are kept |
| Locked out, or no admin can sign in | **host:** `php ~/nanoranch.org/lib/auth-tool.php admin you@example.com` |

Before inviting anyone: ask them first, and tell them that copies of sign-in
codes appear in the owner's Sent mail.

## Publishing a change

1. **Mac:** work on a branch in `~/Sites/nanoranch`. Never commit private files.
2. Run the checks in `06-testing-and-release.md`.
3. Merge and push:
   ```sh
   git checkout main && git pull --ff-only origin main
   git merge <branch> && git push origin main
   ```
4. The site updates in about a minute. The run is visible in the repository's
   Actions tab on GitHub.
5. Check the live site, then record the release in `09-changelog.md`.

**Undo a release:** `git revert -m 1 HEAD --no-edit && git push origin main`
for a merge, or `git revert HEAD` for a single commit. Private data is never
affected by a deploy or a revert.

## Switches

| To | Do this on the host |
|---|---|
| Take Kitchen offline | `mv ~/kitchen-private/archive.sqlite ~/kitchen-private/archive.off` (every Kitchen page shows "being set up"). Reverse to restore |
| Go back to the earlier per-area sign-ins | `mv ~/nanoranch-private/auth.sqlite ~/nanoranch-private/auth.off` |
| Sign everyone out at once | `php -r 'require getenv("HOME")."/nanoranch.org/lib/auth.php"; nr_run("DELETE FROM sessions"); echo "done\n";'` |
| Stop all site email | `mv ~/nanoranch-private/mail.php ~/nanoranch-private/mail.off` reverts to unsigned mail, which recipients may reject. Prefer fixing the token |

## Email

| Job | How |
|---|---|
| Replace the mail token | In Proton: Settings, All settings, IMAP/SMTP, SMTP tokens. Create a new one for the sending address, then **Mac:** `ssh -t malloy@pdx1-shared-a2-06.dreamhost.com 'php ~/nanoranch.org/lib/mail-tool.php setup'`. Then delete the old token in Proton |
| Send a test | **host:** `php ~/nanoranch.org/lib/mail-tool.php test you@example.com` |
| Codes not arriving | Run the test; it prints the mail server's reply. Check spam. Check the token still exists in Proton |

The domain's SPF record should list Proton only:
`v=spf1 include:_spf.protonmail.ch ~all`. Check with
`dig +short TXT nanoranch.org`.

## Kitchen data

The archive on the Mac is the master and is never changed. To rebuild the
catalogue and previews after the importer changes, and upload them, follow
`space/kitchen-app/README.md`. Read `dry-run-report.json` before uploading.

## Weird Arcana

Grant the area on the People page. Cards are added at `/soul/arcana/add`;
"Add several at once" takes a prepared list (JSON) and skips cards already in
the deck. The rules are constants at the top of `soul/arcana/lib/deck.php`:
rest period, Major odds, how close to its last day a card is favoured. See
`soul/arcana/README.md`.

## Backups

**Current state: manual, and incomplete. See risk R1.**

| Data | Copies today |
|---|---|
| Recipe archive | Mac (master and five ZIPs); host (originals and ZIPs). Stewards can download the ZIPs |
| Catalogue and previews | Mac and host; can be rebuilt from the archive |
| People, access and favorites | Host; manual copies on the Mac |
| Weird Arcana's cards and played pile | Host only, until the line below is run |
| Code | GitHub and every clone |

Until automated backups exist, pull the host-only data to the Mac after any
change to people, and at least monthly:

```sh
D=~/Sites/nanoranch-private/host-backup/$(date +%F); mkdir -p "$D"
rsync -av malloy@pdx1-shared-a2-06.dreamhost.com:nanoranch-private/auth.sqlite "$D/"
rsync -av malloy@pdx1-shared-a2-06.dreamhost.com:kitchen-private/app.sqlite "$D/" || true
rsync -av malloy@pdx1-shared-a2-06.dreamhost.com:nanoranch-private/arcana.sqlite "$D/" || true
```

The second line fails harmlessly until someone has saved a favorite, and the
third until Weird Arcana has been opened once. To
restore, copy a file back to the same place on the host. Never keep backups
on DreamHost itself: its policy forbids using the account for backup storage.

## Adding a private area

See `lib/README.md`. In short: add it to `lib/areas.php`, call
`nr_require('its-key')` at the top of its code, and make sure every file in
it passes through that check.

## Link cards

What a link shows when it is sent in a message. No part of nanoranch goes
live without one.

| Part | Where its card is set |
|---|---|
| Home page (and Soil, Space, Soul) | `index.html`, top of the file |
| A public static sub-site, e.g. Earth & Cosmos | The top of its own `index.html` |
| Kitchen | `space/kitchen-app/lib/view.php`; every public Kitchen page shares it |
| A private area, e.g. Weird Arcana | Its `card` in `lib/areas.php` |

The picture is a square JPEG in `img/share/`, at most 1200 pixels, metadata
removed. The owner approves the sentence. After a change, text the link to
yourself; an app may show the old card for a day or so.

## Home page content

Cards are normally added, changed and removed in a conversation with an AI
assistant that can push to the repository: see `11-content-by-chat.md`. The
owner's "yes, publish" is the approval.

Without an assistant, edit cards at `nanoranch.org/admin/`, signed in with a
GitHub token; see `admin/README.md`. Saving publishes.

## Calendar

| When | What |
|---|---|
| After any change to people | Run the backup above |
| Monthly | Run the backup; glance at the People page activity log |
| Yearly | Renew the content-editor GitHub token before it expires |
| Yearly | Confirm the domain and DreamHost renewals went through, and that the payment card on each is current |
| Yearly | Review this handbook and the Continuity Kit; confirm successors still have access and have done a practice run |
| Yearly | Check that DreamHost still offers the PHP version in use, and move up when it retires one |
| When convenient | Update the pinned content-editor version (`admin/README.md`) |

## Where to look when something breaks

| Symptom | Look at |
|---|---|
| A deploy did not reach the site | The Actions tab on GitHub; then `git log` on the host's `~/nanoranch.org` |
| A page shows a server error | **host:** the site's error log, somewhere under `~/logs/` (exact path **unverified**) |
| Sign-in loops or refuses | The People page (is the person listed, with that area?); then the mail test |
| Kitchen shows "being set up" | `archive.sqlite` is missing from `~/kitchen-private/` |
