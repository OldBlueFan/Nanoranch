#!/usr/bin/env bash
# End-to-end checks against a synthetic archive. No family data is used.
#   tests/run.sh        (run from space/kitchen-app; needs php, python3 with Pillow, curl)
set -u
APP="$(cd "$(dirname "$0")/.." && pwd)"; ROOT="$(cd "$APP/../.." && pwd)"
T="$(mktemp -d)"; P="$T/private"; mkdir -p "$P"; PORT=8931; U="http://127.0.0.1:$PORT"; K="$U/space/kitchen"
python3 "$APP/tests/make_fixture.py" "$T/Kitchen" >/dev/null || exit 1
for c in hash validate db media; do python3 "$APP/tools/import_archive.py" --archive "$T/Kitchen" --out "$P" $c >/dev/null || exit 1; done
ln -s "$T/Kitchen" "$P/archive"; mkdir "$P/export"; printf 'PK-fake' > "$P/export/Kitchen-01.zip"
cat > "$P/config.php" <<'PHP'
<?php return ['reply_floor_seconds' => 0, 'members' => [
  'steward@example.test' => ['name' => 'Steward', 'role' => 'steward'],
  'member@example.test'  => ['name' => 'Member',  'role' => 'member'],
]];
PHP
(cd "$ROOT" && KITCHEN_PRIVATE="$P" KITCHEN_TEST_CODE_FILE="$T/code" exec php -S 127.0.0.1:$PORT space/kitchen-app/dev-router.php >"$T/server.log" 2>&1) &
SP=$!; trap 'kill $SP 2>/dev/null; rm -rf "$T"' EXIT; sleep 1
pass=0; fail=0
ok()   { if eval "$2"; then pass=$((pass+1)); else fail=$((fail+1)); echo "FAIL  $1"; fi; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
loc()  { curl -s -o /dev/null -w '%{redirect_url}' "$@"; }
db()   { python3 -c "import sqlite3,sys; print(sqlite3.connect(sys.argv[1]).execute(sys.argv[2]).fetchone()[0])" "$P/archive.sqlite" "$1"; }
PUB=$(db "select a.sha256 from assets a join sources s on s.id=a.source_id where s.visibility='public' limit 1")
VSHA=$(db "select a.sha256 from assets a join sources s on s.id=a.source_id where s.title like 'Secret%'")
VID=$(db "select id from sources where title like 'Secret%'")
AID=$(db "select a.id from assets a join sources s on s.id=a.source_id where s.title like 'Secret%'")
AUD=$(db "select id from assets where kind='audio'")
signin() { # email jar
  curl -s -c "$2" -o /dev/null -d "step=email&email=$1" "$K/signin"
  curl -s -b "$2" -c "$2" -o /dev/null -d "step=code&email=$1&code=$(cat "$T/code")" "$K/signin"; }

# Addresses
ok "canonical opens"            '[ "$(code "$K")" = 200 ]'
ok "trailing slash redirects"   '[ "$(code "$K/")" = 301 ] && [ "$(loc "$K/")" = "https://nanoranch.org/space/kitchen" ]'
ok "trailing slash keeps query" '[ "$(loc "$K/?a=1")" = "https://nanoranch.org/space/kitchen?a=1" ]'
ok "/kitchen alias"             '[ "$(code "$U/kitchen?a=1")" = 301 ] && [ "$(loc "$U/kitchen?a=1")" = "$U/space/kitchen?a=1" ]'
ok "code folder is not an address" '[ "$(code "$U/space/kitchen-app/index.php")" = 301 ]'
# Visitor
H=$(curl -s "$K")
ok "landing shows the public shelf"  'grep -q "Public Carnitas" <<<"$H" && grep -q "Public Lemonade" <<<"$H"'
ok "landing carries a link card"     'grep -q "og:image\" content=\"https://nanoranch.org/img/share/kitchen.jpg\"" <<<"$H" && grep -q "og:description\" content=\"Recipe gallery from the home kitchen" <<<"$H"'
ok "landing hides vault titles"      '! grep -q -e "Secret Vault" -e "Scanned Card" -e "Lemon Bars" <<<"$H"'
ok "landing has no vault counts"     '! grep -q "of 8" <<<"$H"'
ok "landing is Light by default"     'grep -q "data-theme=\"light\"" <<<"$H"'
ok "parent mark links home"          'grep -q "class=\"k-parent\" href=\"/\"" <<<"$H"'
ok "shelf filter"                    'curl -s "$K?shelf=Drinks" | grep -q "Public Lemonade" && ! curl -s "$K?shelf=Drinks" | grep -q "Public Carnitas"'
ok "public record opens"             '[ "$(code "$K/gallery/gallery-aaaaaaa")" = 200 ]'
G=$(curl -s "$K/gallery/gallery-aaaaaaa")
ok "public record: no related links, no originals" '! grep -q -e "Possibly related" -e "/o/" -e "Carnitas Test" <<<"$G"'
ok "public record has canonical"     'grep -q "rel=\"canonical\" href=\"https://nanoranch.org/space/kitchen/gallery/gallery-aaaaaaa\"" <<<"$G"'
ok "vault record not reachable as gallery" '[ "$(code "$K/gallery/$VID")" = 404 ]'
ok "vault list sends visitor to sign-in"   '[ "$(code "$K/vault")" = 302 ]'
ok "vault record sends visitor to sign-in" '[ "$(code "$K/vault/$VID")" = 302 ]'
ok "vault search closed to visitor"  '! curl -sL "$K/vault?q=vaultonlyword" | grep -q "Secret"'
ok "public preview served"           '[ "$(code "$K/m/$PUB/t.jpg")" = 200 ]'
ok "vault preview refused"           '[ "$(code "$K/m/$VSHA/t.jpg")" = 404 ] && [ "$(code "$K/m/$VSHA/v.jpg")" = 404 ]'
ok "original refused"                '[ "$(code "$K/o/$AID")" = 404 ]'
ok "export refused"                  '[ "$(code "$K/export")" = 404 ] && [ "$(code "$K/export/Kitchen-01.zip")" = 404 ]'
ok "favorite refused"                '[ "$(code -d "id=$VID&on=1" "$K/favorite")" = 403 ]'
ok "private files not web-reachable" '[ "$(code "$U/space/kitchen-app/lib/gate.php")" = 301 ]'
ok "previews carry no EXIF"          'curl -s "$K/m/$PUB/v.jpg" | python3 -c "import sys,io; from PIL import Image; im=Image.open(io.BytesIO(sys.stdin.buffer.read())); sys.exit(1 if im.getexif() else 0)"'
# Sign-in
rm -f "$T/code"
R=$(curl -s -d "step=email&email=stranger@example.test" "$K/signin")
ok "stranger gets the same reply and no code" 'grep -q "If that address is on the member list" <<<"$R" && [ ! -f "$T/code" ]'
curl -s -c "$T/j0" -o /dev/null -d "step=email&email=member@example.test" "$K/signin"
ok "wrong code rejected" '[ "$(code -b "$T/j0" -c "$T/j0" -d "step=code&email=member@example.test&code=000000" "$K/signin")" = 200 ] && [ "$(code -b "$T/j0" "$K/vault")" = 302 ]'
ok "forged cookie rejected" '[ "$(code -H "Cookie: kitchen_access=$(printf member@example.test | od -An -tx1 | tr -d " \n").9999999999.deadbeef" "$K/vault")" = 302 ]'
signin member@example.test "$T/jm"; sleep 1; rm -f "$P"/codes/code-*; signin steward@example.test "$T/js"
ok "member reaches the vault"   '[ "$(code -b "$T/jm" "$K/vault")" = 200 ]'
V=$(curl -s -b "$T/jm" "$K/vault")
ok "vault lists everything"     'grep -q "8 of 8" <<<"$V" && grep -q "Scanned Card" <<<"$V"'
ok "search finds body text"     'curl -s -b "$T/jm" "$K/vault?q=vaultonlyword" | grep -q "1 of 8"'
ok "search prefix and plural"   'curl -s -b "$T/jm" "$K/vault?q=lemon+bar" | grep -q "Test Lemon Bars"'
ok "search survives odd input"  '[ "$(code -b "$T/jm" "$K/vault?q=%22%27%29%3B--+OR+NEAR%28")" = 200 ]'
ok "scan filter"                'curl -s -b "$T/jm" "$K/vault?kind=scan" | grep -q "2 of 8"'
ok "list view"                  'curl -s -b "$T/jm" "$K/vault?view=list" | grep -q "k-list__title"'
X=$(curl -s -b "$T/jm" "$K/vault/$VID")
ok "record renders for member"  'grep -q "Possibly related\|vaultonlyword" <<<"$X"'
ok "script tags are escaped"    '! grep -q "<script>alert" <<<"$X" && ! grep -q "<img src=x" <<<"$X" && grep -q "&lt;script&gt;" <<<"$X"'
ok "remote image not loaded"    '! grep -q "evil.example" <<<"$X" && grep -q "image not in the archive" <<<"$X"'
ok "javascript: link dropped"   '! curl -s -b "$T/jm" "$K/vault/evernote-000000000000000000000001" | grep -q "javascript:"'
ok "member preview and original" '[ "$(code -b "$T/jm" "$K/m/$VSHA/v.jpg")" = 200 ] && [ "$(code -b "$T/jm" "$K/o/$AID")" = 200 ]'
ok "range request"              '[ "$(code -b "$T/jm" -H "Range: bytes=0-9" "$K/o/$AID")" = 206 ]'
ok "audio hidden from members"  '[ "$(code -b "$T/jm" "$K/o/$AUD")" = 404 ] && [ "$(code -b "$T/js" "$K/o/$AUD")" = 200 ]'
ok "related shown to member on gallery record" 'curl -s -b "$T/jm" "$K/vault/gallery-aaaaaaa" | grep -q "Carnitas Test"'
CS=$(grep -o 'name="csrf" value="[a-f0-9]*"' <<<"$X" | head -1 | sed 's/.*value="//;s/"//')
ok "favorite needs the token"   '[ "$(code -b "$T/jm" -d "id=$VID&on=1" "$K/favorite")" = 403 ]'
ok "cross-site post refused"    '[ "$(code -b "$T/jm" -H "Origin: https://evil.example" -d "id=$VID&on=1&csrf=$CS" "$K/favorite")" = 403 ]'
ok "favorite saves"             '[ "$(code -b "$T/jm" -d "id=$VID&on=1&csrf=$CS" "$K/favorite")" = 303 ] && curl -s -b "$T/jm" "$K/vault?fav=1" | grep -q "1 of 8"'
ok "favorites are personal"     'curl -s -b "$T/js" "$K/vault?fav=1" | grep -q "0 of 8"'
ok "unfavorite"                 '[ "$(code -b "$T/jm" -d "id=$VID&on=0&csrf=$CS" "$K/favorite")" = 303 ] && curl -s -b "$T/jm" "$K/vault?fav=1" | grep -q "0 of 8"'
ok "export: stewards only"      '[ "$(code -b "$T/jm" "$K/export")" = 404 ] && [ "$(code -b "$T/js" "$K/export")" = 200 ] && [ "$(code -b "$T/js" "$K/export/Kitchen-01.zip")" = 200 ] && [ "$(code -b "$T/js" "$K/export/..%2Fconfig.php")" = 404 ]'
ok "vault pages are noindex, no-store" 'curl -s -D - -o /dev/null -b "$T/jm" "$K/vault" | grep -qi "x-robots-tag: noindex" && curl -s -D - -o /dev/null -b "$T/jm" "$K/vault" | grep -qi "cache-control: private, no-store"'
ok "security headers"           'curl -s -D - -o /dev/null "$K" | grep -qi "content-security-policy" && curl -s -D - -o /dev/null "$K" | grep -qi "x-frame-options: DENY"'
# Revocation and sign-out
sed -i.bak "/member@example.test/d" "$P/config.php"; sleep 3   # allow for PHP's file cache
ok "removed member loses access at once" '[ "$(code -b "$T/jm" "$K/vault")" = 302 ] && [ "$(code -b "$T/jm" "$K/m/$VSHA/v.jpg")" = 404 ]'
SC=$(curl -s -b "$T/js" "$K/vault" | grep -o 'name="csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//')
curl -s -b "$T/js" -c "$T/js" -o /dev/null -d "csrf=$SC" "$K/signout"
ok "sign-out ends the session"  '[ "$(code -b "$T/js" "$K/vault")" = 302 ]'
# No data yet
mv "$P/archive.sqlite" "$P/a.bak"
ok "missing data shows a setup page, not an error" '[ "$(code "$K")" = 503 ]'
mv "$P/a.bak" "$P/archive.sqlite"
ok "no PHP warnings or errors logged" '! grep -q -i -e "warning" -e "fatal" -e "deprecated" -e "notice:" "$T/server.log"'
echo "passed $pass, failed $fail"; [ "$fail" = 0 ]
