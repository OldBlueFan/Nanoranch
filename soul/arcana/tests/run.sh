#!/usr/bin/env bash
# Weird Arcana checks, with invented people and invented cards. Needs php, python3, curl.
set -u
R="$(cd "$(dirname "$0")/../../.." && pwd)"; T="$(mktemp -d)"; U=http://127.0.0.1:8971; M=http://127.0.0.1:8972; A=/soul/arcana; SP=; SM=
trap 'kill $SP $SM 2>/dev/null; rm -rf "$T"' EXIT
pass=0; fail=0; ok() { if eval "$2"; then pass=$((pass+1)); else fail=$((fail+1)); echo "FAIL  $1"; fi; }
mkdir -p "$T/nr"; export NANORANCH_PRIVATE="$T/nr" NANORANCH_TEST_CODE_FILE="$T/code" NANORANCH_REPLY_FLOOR=0.05
(cd "$R" && php -r 'require "lib/auth.php"; nr_auth_schema(); nr_save_person("t","ann@example.test","Ann",false,["arcana"=>"member"],true); nr_save_person("t","bo@example.test","Bo",false,["arcana"=>"member"],true); nr_save_person("t","guest@example.test","Guest",true,["boston"=>"member"],true);')
(cd "$R" && ARCANA_MAJOR_ODDS=0 exec php -S 127.0.0.1:8971 lib/dev-router.php >"$T/log" 2>&1) & SP=$!
(cd "$R" && ARCANA_MAJOR_ODDS=1 exec php -S 127.0.0.1:8972 lib/dev-router.php >"$T/logm" 2>&1) & SM=$!; sleep .8
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }; loc() { curl -s -o /dev/null -w '%{redirect_url}' "$@"; }
sql() { python3 -c "import sqlite3,sys; c=sqlite3.connect('$T/nr/'+sys.argv[1]); r=c.execute(sys.argv[2]).fetchone(); c.commit(); print(r[0] if r else '')" "$1" "$2"; }
q() { sql arcana.sqlite "$1"; }
signin() { rm -f "$T/code" "$2"; curl -s -b "$2" -c "$2" -o /dev/null --data-urlencode "email=$1" -d do=email "$U/account/"; curl -s -b "$2" -c "$2" -o /dev/null -d "do=code&code=$(cat "$T/code")" "$U/account/"; }
tok() { curl -s -b "$1" "$U$A/add" | grep -o 'name="csrf" value="[a-f0-9]*"' | head -1 | cut -d'"' -f4; }
# post JAR BASE PATH fields... -> "code redirect", body (after following) in $T/body
post() { j=$1; b=$2; p=$3; shift 3; curl -s -b "$j" -c "$j" -o /dev/null -w '%{http_code} %{redirect_url}' -d "csrf=$(tok "$j")" "$@" "$b$A/$p" > "$T/res"; curl -s -b "$j" -c "$j" "$b$A/" > "$T/body"; cat "$T/res"; }
held() { q "select group_concat(c.$1) from (select c.* from draw_cards dc join cards c on c.id=dc.card_id join draws d on d.id=dc.draw_id where d.closed=0 and dc.status='held' order by dc.slot) c"; }
dc() { q "select dc.id from draw_cards dc join draws d on d.id=dc.draw_id where d.closed=0 and dc.status='held' order by dc.slot limit 1 offset ${1:-0}"; }

# Who gets in
ok "visitor is sent to sign in and brought back" '[ "$(loc $U$A/)" = "$U/account/?next=%2Fsoul%2Farcana%2F" ] && [ "$(loc $U$A/deck)" = "$U/account/?next=%2Fsoul%2Farcana%2Fdeck" ]'
ok "visitor cannot post" '[ "$(code -d do=draw -d mode=one $U$A/)" = 403 ]'
signin guest@example.test "$T/g"
ok "a signed-in person without the area is refused, admin or not" '[ "$(code -b "$T/g" $U$A/)" = 302 ] && [ "$(code -b "$T/g" $U$A/deck)" = 302 ]'
ok "the area is on the People page list" 'curl -s -b "$T/g" $U/account/people.php | grep -q "Weird Arcana"'
signin ann@example.test "$T/a"; signin bo@example.test "$T/b"
ok "member opens every page" '[ "$(code -b "$T/a" $U$A/)" = 200 ] && [ "$(code -b "$T/a" $U$A/deck)" = 200 ] && [ "$(code -b "$T/a" $U$A/played)" = 200 ] && [ "$(code -b "$T/a" $U$A/add)" = 200 ]'
ok "pages are private, unindexed and script-free" 'curl -s -D - -o /dev/null -b "$T/a" $U$A/ | tr -d "\r" | grep -i -c -E "^cache-control: private, no-store|^x-robots-tag: noindex|^content-security-policy: default-src .none." | grep -q 3 && ! curl -s -b "$T/a" $U$A/ | grep -qi "<script"'
ok "empty deck says so and cannot be drawn" 'curl -s -b "$T/a" $U$A/ | grep -q "The deck is empty" && post "$T/a" $U "" -d do=draw -d mode=one >/dev/null && grep -q "Nothing in the deck" "$T/body"'
ok "unknown page is a 404" '[ "$(code -b "$T/a" $U$A/nope)" = 404 ] && [ "$(code -b "$T/a" $U$A/card/999)" = 404 ]'
ok "database is private" '[ "$(stat -c %a "$T/nr/arcana.sqlite")" = 600 ]'
# Forms
ok "a form needs the token" '[ "$(code -b "$T/a" -d do=save -d suit=fun -d title=X $U$A/add)" = 403 ]'
ok "a form from another site is refused" '[ "$(code -b "$T/a" -H "Origin: https://evil.test" -d "csrf=$(tok "$T/a")" -d do=save -d suit=fun -d title=X $U$A/add)" = 403 ] && [ "$(q "select count(*) from cards")" = 0 ]'
ok "add a card" 'post "$T/a" $U add -d do=save -d suit=food -d "title=Tacos" -d "note=Al pastor" -d "url=https://example.test/t" -d "closed[]=1" -d "closed[]=0" >/dev/null && [ "$(q "select suit||title||note||closed||by from cards")" = "foodTacosAl pastor01Ann" ]'
ok "a card needs a name and a real suit" 'post "$T/a" $U add -d do=save -d suit=food -d "title=  " >/dev/null; post "$T/a" $U add -d do=save -d suit=cups -d title=X >/dev/null; [ "$(q "select count(*) from cards")" = 1 ]'
ok "links must be web links" 'post "$T/a" $U add -d do=save -d suit=fun -d title=Bad --data-urlencode "url=javascript:alert(1)" >/dev/null; [ "$(q "select count(*) from cards")" = 1 ]'
ok "bad date and closed-every-day refused" 'post "$T/a" $U add -d do=save -d suit=fun -d title=Bad -d expires=2027-02-31 >/dev/null; post "$T/a" $U add -d do=save -d suit=fun -d title=Bad -d "closed=0123456" >/dev/null; [ "$(q "select count(*) from cards")" = 1 ]'
ok "hostile text is escaped everywhere" 'post "$T/a" $U add -d do=save -d suit=fun --data-urlencode "title=<script>x</script>" --data-urlencode "note=\"><img src=x>" >/dev/null; for p in deck card/2; do curl -s -b "$T/a" $U$A/$p | grep -q "&lt;script&gt;x" || exit 1; curl -s -b "$T/a" $U$A/$p | grep -q -E "<script|<img src=x" && exit 1; done; true'
ok "the deck page ends with a way to add a card" 'curl -s -b "$T/a" $U$A/deck | grep -q "class=.wa-cta. href=./soul/arcana/add."'
ok "edit a card" 'post "$T/a" $U card/2 -d do=save -d suit=fun -d "title=Kites" >/dev/null && [ "$(q "select title||note from cards where id=2")" = Kites ]'
ok "removing needs the tick" 'post "$T/a" $U card/2 -d do=remove >/dev/null; [ "$(q "select count(*) from cards")" = 2 ] && post "$T/a" $U card/2 -d do=remove -d sure=1 >/dev/null && [ "$(q "select count(*) from cards")" = 1 ]'
L='[{"suit":"food","title":"Noodles"},{"suit":"fun","title":"Kites"},{"suit":"fun","title":"Caves","expires":"2099-01-01"},{"suit":"home","title":"Puzzle"},{"suit":"home","title":"Records"},{"suit":"major","title":"Desert","arcana":"The Star","art":"star"},{"suit":"food","title":"tacos"}]'
ok "paste a list; cards already there are skipped" 'post "$T/a" $U add -d do=import --data-urlencode "json=$L" | grep -q "303 .*deck" && [ "$(q "select count(*) from cards")" = 7 ]'
ok "pasting it twice adds nothing" 'post "$T/a" $U add -d do=import --data-urlencode "json=$L" >/dev/null; [ "$(q "select count(*) from cards")" = 7 ]'
ok "a bad list adds nothing at all" 'post "$T/a" $U add -d do=import --data-urlencode "json=[{\"suit\":\"fun\",\"title\":\"Ok\"},{\"suit\":\"nope\",\"title\":\"X\"}]" >/dev/null; post "$T/a" $U add -d do=import -d "json=hello" >/dev/null; [ "$(q "select count(*) from cards")" = 7 ]'
# Drawing
ok "a spread is one card from each suit" 'post "$T/a" $U "" -d do=draw -d mode=spread | grep -q "turn=1" && [ "$(held suit)" = "food,fun,home" ]'
ok "both people see the same table" 'curl -s -b "$T/b" $U$A/ | grep -q "Drawn by Ann"'
ok "no second draw while cards are out" 'post "$T/b" $U "" -d do=draw -d mode=one >/dev/null; grep -q "on the table already" "$T/body" && [ "$(q "select count(*) from draws")" = 1 ]'
F=$(held id | cut -d, -f2)
ok "one redraw swaps a card within its suit" 'post "$T/a" $U "" -d do=redraw -d dc=$(dc 1) >/dev/null && [ "$(held suit)" = "food,fun,home" ] && [ "$(held id | cut -d, -f2)" != "$F" ]'
ok "the card passed on stays in the deck" '[ "$(q "select state from cards where id=$F")" = deck ]'
ok "the redraw is spent after one" 'post "$T/b" $U "" -d do=redraw -d dc=$(dc 0) >/dev/null; grep -q "one redraw is spent" "$T/body" && ! grep -q "Pass on it" "$T/body"'
D1=$(held id | cut -d, -f1); D2=$(held id | cut -d, -f2)
ok "done and kept: played pile, resting 8 weeks" 'post "$T/a" $U "" -d do=done -d dc=$(dc 0) -d keep=1 >/dev/null && [ "$(q "select state from cards where id=$D1")" = resting ] && [ "$(q "select (rest_until-strftime(\"%s\",\"now\"))/86400 between 55 and 56 from cards where id=$D1")" = 1 ] && [ "$(q "select by||kept from plays")" = Ann1 ]'
ok "done and retired" 'post "$T/b" $U "" -d do=done -d dc=$(dc 0) -d keep=0 >/dev/null && [ "$(q "select state from cards where id=$D2")" = retired ]'
ok "the same card cannot be marked done twice" '[ "$(q "select count(*) from plays")" = 2 ]'
ok "putting the rest back clears the table and keeps the card" 'post "$T/a" $U "" -d do=putback >/dev/null && [ "$(q "select count(*) from draws where closed=0")" = 0 ] && [ "$(q "select count(*) from cards where suit=\"home\" and state=\"deck\"")" = 2 ]'
ok "played pile lists both, with who and when" 'curl -s -b "$T/b" $U$A/played | grep -o "Marked done by" | wc -l | grep -q 2'
ok "resting and retired cards are not drawn" 'for i in 1 2 3 4 5 6; do post "$T/a" $U "" -d do=draw -d mode=spread >/dev/null; held id | tr , "\n" | grep -q -x -e "$D1" -e "$D2" && exit 1; post "$T/a" $U "" -d do=putback >/dev/null; done; true'
ok "after the rest it is back" 'q "update cards set rest_until=1 where id=$D1" >/dev/null; curl -s -b "$T/a" $U$A/card/$D1 | grep -q "In the deck"'
ok "shuffle a retired card back in" 'post "$T/a" $U "" -d do=shuffle -d card=$D2 -d to=played | grep -q "played" && [ "$(q "select state from cards where id=$D2")" = deck ]'
ok "a place closed today is skipped; a card past its last day is gone" 'q "update cards set closed=\"0123456\" where suit=\"food\" and id<>1" >/dev/null; q "update cards set expires=\"2020-01-01\" where id=1" >/dev/null; post "$T/a" $U "" -d do=draw -d mode=spread >/dev/null; [ "$(held suit)" = "fun,home" ] && curl -s -b "$T/a" $U$A/deck | grep -q "Past its last day"'
post "$T/a" $U "" -d do=putback >/dev/null; q "update cards set closed=\"\", expires=\"\"" >/dev/null
ok "one card is a single card, never a Major at zero odds" 'for i in 1 2 3 4 5 6 7 8; do post "$T/a" $U "" -d do=draw -d mode=one >/dev/null; [ "$(held suit | grep -c -E "^(food|fun|home)$")" = 1 ] || exit 1; post "$T/a" $U "" -d do=putback >/dev/null; done; true'
# Majors (second server: every draw is fated)
MJ=$(q "select id from cards where suit='major'")
ok "a Major turns up alone, even for a spread" 'post "$T/a" $M "" -d do=draw -d mode=spread >/dev/null && [ "$(held suit)" = major ] && grep -q "The deck has other plans" "$T/body"'
ok "no redraw on a Major" 'post "$T/a" $M "" -d do=redraw -d dc=$(dc 0) >/dev/null; grep -q "No redraw on a Major" "$T/body" && [ "$(held suit)" = major ]'
ok "a Major cannot be put back" 'post "$T/a" $M "" -d do=putback >/dev/null; [ "$(held suit)" = major ]'
ok "accepting a Major pledges it and clears the table" 'post "$T/b" $M "" -d do=pledge -d dc=$(dc 0) >/dev/null && [ "$(q "select state from cards where suit=\"major\"")" = pledged ] && [ "$(q "select count(*) from draws where closed=0")" = 0 ] && grep -q "Pledged" "$T/body"'
ok "a pledged Major is out of the deck and cannot be shuffled in by hand" 'post "$T/a" $M "" -d do=draw -d mode=one >/dev/null; [ "$(held suit | grep -c major)" = 0 ]; post "$T/a" $M "" -d do=shuffle -d card=$MJ >/dev/null; [ "$(q "select state from cards where id=$MJ")" = pledged ]'
post "$T/a" $M "" -d do=putback >/dev/null
ok "a pledged Major, once done, goes to the played pile" 'post "$T/a" $M "" -d do=kept -d card=$MJ -d keep=0 >/dev/null && [ "$(q "select state from cards where id=$MJ")" = retired ] && [ "$(q "select count(*) from plays where card_id=$MJ")" = 1 ]'
ok "a redraw of one card can turn up a Major" 'q "update cards set state=\"deck\" where id=$MJ" >/dev/null; post "$T/a" $U "" -d do=draw -d mode=one >/dev/null; [ "$(held suit)" != major ] && post "$T/a" $M "" -d do=redraw -d dc=$(dc 0) >/dev/null && [ "$(held suit)" = major ]'
ok "removing the card on the table clears the table" 'post "$T/a" $U card/$MJ -d do=remove -d sure=1 >/dev/null && [ "$(q "select count(*) from draws where closed=0")" = 0 ] && [ "$(code -b "$T/a" $U$A/)" = 200 ]'
post "$T/a" $U "" -d do=draw -d mode=one >/dev/null; post "$T/a" $U "" -d do=done -d dc=$(dc 0) -d keep=1 >/dev/null; N=$(q "select count(*) from cards")
ok "starting over asks first, and says what is lost" 'curl -s -b "$T/a" $U$A/reset | grep -q "entries in the played pile" && [ "$(code -b "$T/a" -d do=reset -d sure=1 $U$A/reset)" = 403 ] && post "$T/a" $U reset -d do=reset >/dev/null && [ "$(q "select count(*) from plays")" != 0 ]'
ok "starting over keeps every card and clears the rest" 'post "$T/a" $U reset -d do=reset -d sure=1 >/dev/null && [ "$(q "select count(*) from cards")" = "$N" ] && [ "$(q "select (select count(*) from plays)+(select count(*) from draws)+(select count(*) from draw_cards)+(select count(*) from cards where state<>\"deck\" or rest_until<>0)")" = 0 ] && grep -q "whole again" "$T/body"'
ok "withdrawing access applies at once" 'sql auth.sqlite "delete from access where email=\"bo@example.test\"" >/dev/null; [ "$(code -b "$T/b" $U$A/)" = 302 ]'
ok "no PHP warnings" '! grep -i -E "warning|fatal|deprecated|notice:" "$T/log" "$T/logm"'
echo "passed $pass, failed $fail"; [ $fail = 0 ]
