# Kitchen

The app behind **https://nanoranch.org/space/kitchen**. Visitors see Lori's
Gallery. Members sign in with an emailed code and see the Vault: every source
in the archive, including scans that have not been transcribed yet.

This folder is the code only. It is not an address: the site's root
`.htaccess` rewrites `/space/kitchen...` to `index.php` here, and redirects
`/kitchen` and `/space/kitchen/` to the canonical address. Nothing may be
created at `space/kitchen/`, or Apache will add a trailing slash to it.

**People and access** are managed at `/account/people.php` once the shared
sign-in is on (see `lib/README.md`). `members` in `config.php` is then ignored.

## Where things live

| What | Where | In git? |
|---|---|---|
| Code, styles, tests | `space/kitchen-app/` | yes |
| The original archive | `~/Sites/nanoranch-private/Kitchen` on the Mac | never |
| Built catalogue and previews | `~/Sites/nanoranch-private/kitchen-build/` on the Mac | never |
| Live data | `~/kitchen-private/` on the host, beside the web folder | never |

`~/kitchen-private/` holds `config.php` (members), `archive.sqlite` (the
read-only catalogue), `media/` (previews with metadata removed), `archive/`
(original files, members only), `export/` (volume ZIPs for stewards),
`app.sqlite` (favorites; created automatically), `codes/` and `secret.key`.

A deploy replaces code only. It never touches `~/kitchen-private/`.

## Rebuilding the catalogue (on the Mac)

```sh
cd ~/Sites/nanoranch
T=space/kitchen-app/tools/import_archive.py
A="--archive $HOME/Sites/nanoranch-private/Kitchen --out $HOME/Sites/nanoranch-private/kitchen-build"
python3 $T $A hash && python3 $T $A validate && python3 $T $A db && python3 $T $A media
```

Needs Python 3 with Pillow, plus `pdftoppm` and `pdftotext` (poppler). The
archive is only read. Running it again is safe: unchanged files are skipped
and the catalogue is rebuilt whole. Member data is in a different file on the
host, so a rebuild cannot disturb favorites.

`validate` writes `dry-run-report.json`. Read it before uploading anything.

## Uploading data to the host

```sh
H=malloy@pdx1-shared-a2-06.dreamhost.com
B=~/Sites/nanoranch-private
ssh $H 'mkdir -m 700 -p ~/kitchen-private/export'
rsync -av $B/kitchen-build/archive.sqlite $B/kitchen-build/media $H:kitchen-private/
rsync -av --exclude '*.zip' --exclude '.DS_Store' $B/Kitchen/ $H:kitchen-private/archive/
rsync -av $B/Kitchen/Kitchen-0*.zip $H:kitchen-private/export/      # optional: steward downloads
```

Then create `~/kitchen-private/config.php` on the host from
`config.example.php`.

## Local preview and tests

```sh
KITCHEN_PRIVATE=~/Sites/nanoranch-private/kitchen-build php -S localhost:8931 space/kitchen-app/dev-router.php
```

Put a `config.php` in that folder first. Locally, sign-in codes are printed in
the terminal instead of emailed. Open http://localhost:8931/space/kitchen.

`space/kitchen-app/tests/run.sh` builds an invented archive, starts a server
and checks addresses, the visitor boundary, sign-in, search, favorites,
revocation and export. It uses no family data.

## If something goes wrong

- **Take Kitchen offline:** rename `~/kitchen-private/archive.sqlite` on the
  host. Every Kitchen page then shows a "being set up" notice.
- **Undo a release:** revert the merge commit on `main` and push. The data
  folder is untouched either way.
- **Sign everyone out:** delete `~/kitchen-private/secret.key`.
- **Codes not arriving:** check that `mail_from` exists on the domain.
