#!/usr/bin/env bash
# Shared sign-in checks with invented people. Needs php, python3 with Pillow, curl.
set -u
R="$(cd "$(dirname "$0")/../.." && pwd)"; T="$(mktemp -d)"; U=http://127.0.0.1:8951; SP=
trap 'kill $SP 2>/dev/null; rm -rf "$T"' EXIT
pass=0; fail=0; ok() { if eval "$2"; then pass=$((pass+1)); else fail=$((fail+1)); echo "FAIL  $1"; fi; }
mkdir -p "$T/site" "$T/nr" "$T/kp/export"; for d in lib account css api; do [ -d "$R/$d" ] && cp -r "$R/$d" "$T/site/"; done
mkdir -p "$T/site/space"; cp -r "$R/space/boston" "$R/space/kitchen-app" "$T/site/space/"; mkdir -p "$T/site/space/boston/private"
python3 "$R/space/kitchen-app/tests/make_fixture.py" "$T/A" >/dev/null
for c in hash db media; do python3 "$R/space/kitchen-app/tools/import_archive.py" --archive "$T/A" --out "$T/kp" $c >/dev/null; done
printf PK > "$T/kp/export/Kitchen-01.zip"
echo "<?php return ['reply_floor_seconds'=>0,'members'=>['max@example.test'=>['name'=>'Max','role'=>'steward']]];" > "$T/kp/config.php"
echo "<?php return ['allowed_emails'=>['Guest@example.test'],'mail_from'=>'x@example.test','mail_from_name'=>'B','contact'=>'c@example.test','session_days'=>30,'code_ttl_minutes'=>10,'max_attempts'=>5,'resend_seconds'=>60,'max_codes_per_day'=>12,'max_ip_per_day'=>60];" > "$T/site/space/boston/private/config.php"
export NANORANCH_PRIVATE="$T/nr" KITCHEN_PRIVATE="$T/kp" NANORANCH_TEST_CODE_FILE="$T/code" NANORANCH_REPLY_FLOOR=0.05
(cd "$T/site" && exec php -S 127.0.0.1:8951 lib/dev-router.php >"$T/log" 2>&1) & SP=$!; sleep .7
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }; loc() { curl -s -o /dev/null -w '%{redirect_url}' "$@"; }
sql() { python3 -c "import sqlite3,sys; c=sqlite3.connect('$T/nr/auth.sqlite'); r=c.execute(sys.argv[1]).fetchone(); c.commit(); print(r[0] if r else '')" "$1"; }
ask() { curl -s -b "$2" -c "$2" -o /dev/null --data-urlencode "email=$1" -d do=email "$U/account/"; }
signin() { rm -f "$T/code" "$2"; ask "$1" "$2"; curl -s -b "$2" -c "$2" -o /dev/null -w '%{redirect_url}' -d "do=code&code=$(cat "$T/code")&next=${3:-}" "$U/account/"; }
tok() { curl -s -b "$1" "$U/account/$2" | grep -o 'name="csrf" value="[a-f0-9]*"' | head -1 | cut -d'"' -f4; }
people() { j=$1; shift; curl -s -b "$j" -c "$j" -o "$T/body" -w '%{http_code} %{redirect_url}' -d "csrf=$(tok "$j" people.php)" "$@" "$U/account/people.php"; }

# Before switch-on, the old sign-ins still work
ok "off: account page says so" '[ "$(code $U/account/)" = 503 ]'
ok "off: Kitchen and Boston keep their own sign-in" '[ "$(code $U/space/kitchen/signin)" = 200 ] && curl -s $U/space/boston/ | grep -q "Email me an access code"'
echo | php "$T/site/lib/auth-tool.php" init > "$T/init"
ok "init brings people over; steward becomes admin" '[ "$(sql "select group_concat(email||admin) from (select * from people order by email)")" = "guest@example.test0,max@example.test1" ] && [ "$(sql "select group_concat(email||area||role) from (select * from access order by email)")" = "guest@example.testbostonmember,max@example.testkitchensteward" ]'
ok "init twice changes nothing" 'echo | php "$T/site/lib/auth-tool.php" init | grep -q "already on"'
ok "database is private" '[ "$(stat -c %a "$T/nr/auth.sqlite")" = 600 ]'
# Visitors
ok "public Kitchen still open" '[ "$(code $U/space/kitchen)" = 200 ]'
ok "Vault sends to shared sign-in and remembers the page" '[ "$(loc "$U/space/kitchen/vault/abc")" = "$U/account/?next=%2Fspace%2Fkitchen%2Fvault%2Fabc" ]'
ok "Boston sends to shared sign-in; files refused" '[ "$(loc $U/space/boston/)" = "$U/account/?next=%2Fspace%2Fboston%2F" ] && [ "$(code $U/space/boston/boston-guide.json)" = 403 ]'
ok "people page closed to visitors" '[ "$(code $U/account/people.php)" = 303 ]'
rm -f "$T/code"; A=$(curl -s -c "$T/x" -d "do=email&email=nobody@example.test" $U/account/ | sed 's/nobody/E/g'); ok "stranger gets no code" '[ ! -f "$T/code" ]'
B=$(curl -s -c "$T/y" -d "do=email&email=guest@example.test" $U/account/ | sed 's/guest/E/g'); ok "stranger and member see the same page" '[ "$A" = "$B" ]'
ok "code is tied to the browser that asked" '[ "$(code -d "do=code&code=$(cat "$T/code")" $U/account/)" = 200 ]'
for i in 1 2 3 4 5; do curl -s -o /dev/null -b "$T/y" -d "do=code&code=999x99$i" $U/account/; done
ok "five wrong tries burn the code" '[ "$(code -b "$T/y" -d "do=code&code=$(cat "$T/code")" $U/account/)" = 200 ]'
sql "delete from hits" >/dev/null
# Guest: Boston only
ok "sign-in returns to the page asked for" '[ "$(signin guest@example.test "$T/g" /space/boston/)" = "$U/space/boston/" ]'
ok "code works once" '[ "$(sql "select count(*) from codes where email=\"guest@example.test\" and tries<5")" = 0 ]'
ok "guest opens Boston" '[ "$(code -b "$T/g" $U/space/boston/)" = 200 ] && [ "$(code -b "$T/g" $U/space/boston/boston-guide.json)" = 200 ]'
ok "guest cannot open the Vault" '[ "$(code -b "$T/g" $U/space/kitchen/vault)" = 302 ] && [ "$(code -b "$T/g" $U/space/kitchen/export)" = 404 ]'
ok "guest told plainly, without a redirect loop" 'curl -s -L --max-redirs 3 -b "$T/g" $U/space/kitchen/vault | grep -q "have access to Kitchen yet"'
ok "guest cannot see or use People" '[ "$(code -b "$T/g" $U/account/people.php)" = 404 ] && [ "$(code -b "$T/g" -d "csrf=$(tok "$T/g" "")&do=save&email=guest@example.test&name=G&admin=1" $U/account/people.php)" = 404 ] && [ "$(sql "select admin from people where email=\"guest@example.test\"")" = 0 ]'
for n in https://evil.test //evil.test '/\evil.test' /space/kitchenevil /admin/ '/space/kitchen/../../admin'; do ok "next refuses $n" 'sql "delete from hits" >/dev/null; [ "$(signin guest@example.test "$T/n" "$n")" = "$U/account/" ]'; done
sql "delete from hits" >/dev/null
# Admin
signin max@example.test "$T/m" >/dev/null
ok "admin opens the Vault, not Boston, until granted" '[ "$(code -b "$T/m" $U/space/kitchen/vault)" = 200 ] && [ "$(code -b "$T/m" $U/space/boston/)" = 302 ]'
ok "People lists everyone" 'curl -s -b "$T/m" $U/account/people.php | grep -q "guest@example.test"'
ok "changes need the token and same site" '[ "$(code -b "$T/m" -d "do=remove&email=guest@example.test" $U/account/people.php)" = 403 ] && [ "$(code -b "$T/m" -H "Origin: https://evil.test" -d "csrf=$(tok "$T/m" people.php)&do=remove&email=guest@example.test" $U/account/people.php)" = 403 ]'
ok "add a person" 'people "$T/m" -d do=add -d name=Luna -d email=Luna@Example.test -d "access[kitchen]=steward" -d "access[boston]=bogus" -d "access[nope]=x" -d invite=1 | grep -q "done=invited" && [ "$(sql "select group_concat(area||role) from access where email=\"luna@example.test\"")" = kitchensteward ]'
ok "duplicate refused" 'people "$T/m" -d do=add -d name=L -d email=luna@example.test >/dev/null; grep -q "already on the list" "$T/body"'
ok "names are escaped" 'people "$T/m" -d do=save -d email=luna@example.test --data-urlencode "name=<script>x</script>" -d "access[kitchen]=steward" >/dev/null; curl -s -b "$T/m" $U/account/people.php | grep -q "&lt;script&gt;x" && ! curl -s -b "$T/m" $U/account/people.php | grep -q "<script"'
signin luna@example.test "$T/l" >/dev/null; ok "new person gets in" '[ "$(code -b "$T/l" $U/space/kitchen/vault)" = 200 ]'
ok "steward export with a recent code" '[ "$(code -b "$T/l" $U/space/kitchen/export/Kitchen-01.zip)" = 200 ]'
sql "update sessions set confirmed=confirmed-90000" >/dev/null
ok "export asks for a fresh code later" '[ "$(loc -b "$T/l" $U/space/kitchen/export/Kitchen-01.zip)" = "$U/account/?next=%2Fspace%2Fkitchen%2Fexport&confirm=1" ] && [ "$(code -b "$T/l" $U/space/kitchen/vault)" = 200 ]'
ok "People asks for a fresh code later" 'loc -b "$T/m" $U/account/people.php | grep -q "confirm=1"'
rm -f "$T/code"; Q="next=/account/people.php&confirm=1&csrf=$(tok "$T/m" "?confirm=1&next=/account/people.php")"
curl -s -o /dev/null -b "$T/m" -c "$T/m" -d "do=email&$Q" $U/account/; OLD=$(grep nr_session "$T/m" | awk '{print $7}')
ok "confirming restores it" '[ "$(curl -s -o /dev/null -w "%{redirect_url}" -b "$T/m" -c "$T/m" -d "do=code&code=$(cat "$T/code")&$Q" $U/account/)" = "$U/account/people.php" ] && [ "$(code -b "$T/m" $U/account/people.php)" = 200 ]'
ok "old session token retired" '[ "$(code -H "Cookie: nr_session=$OLD" $U/space/kitchen/vault)" = 302 ]'
ok "withdrawing access applies at once" 'people "$T/m" -d do=save -d email=luna@example.test -d name=Luna -d "access[boston]=member" | grep -q saved && [ "$(code -b "$T/l" $U/space/kitchen/vault)" = 302 ] && [ "$(code -b "$T/l" $U/space/boston/)" = 200 ]'
ok "sign out everywhere" 'people "$T/m" -d do=signout -d email=luna@example.test >/dev/null; [ "$(code -b "$T/l" $U/space/boston/)" = 302 ]'
ok "remove a person ends their session" 'people "$T/m" -d do=remove -d email=guest@example.test | grep -q removed && [ "$(code -b "$T/g" $U/space/boston/)" = 302 ] && [ "$(sql "select count(*) from access where email=\"guest@example.test\"")" = 0 ]'
ok "last admin cannot be removed or demoted" 'people "$T/m" -d do=remove -d email=max@example.test >/dev/null; people "$T/m" -d do=save -d email=max@example.test -d name=Max -d "access[kitchen]=steward" >/dev/null; grep -q "at least one admin" "$T/body" && [ "$(sql "select admin from people where email=\"max@example.test\"")" = 1 ]'
ok "idle session expires" 'sql "update sessions set seen=seen-31*86400" >/dev/null; [ "$(code -b "$T/m" $U/space/kitchen/vault)" = 302 ]'
sql "delete from hits" >/dev/null; signin max@example.test "$T/m" >/dev/null
ok "Kitchen sign-out signs out of everything" 'C=$(curl -s -b "$T/m" $U/space/kitchen/vault | grep -o "name=\"csrf\" value=\"[a-f0-9]*\"" | head -1 | cut -d\" -f4); curl -s -o /dev/null -b "$T/m" -d "csrf=$C" $U/space/kitchen/signout; [ "$(code -b "$T/m" $U/account/people.php)" = 303 ]'
rm -f "$T/code"; for i in 1 2 3 4 5 6 7; do rm -f "$T/z" ; ask max@example.test "$T/z"; done; ok "mail flood is capped" '[ "$(sql "select count(*) from hits where k=\"$(printf "mail|max@example.test" | sha256sum | cut -c1-64)\"")" = 5 ]'
ok "a shared link to Weird Arcana carries its card; other areas and the plain sign-in carry none" 'curl -s "$U/account/?next=%2Fsoul%2Farcana%2F" | grep -q "og:title\" content=\"Weird Arcana\"" && curl -s "$U/account/?next=%2Fsoul%2Farcana%2F" | grep -q "og:image\" content=\"https://nanoranch.org/img/share/weird-arcana.jpg\"" && ! curl -s "$U/account/?next=%2Fspace%2Fboston%2F" | grep -q "og:" && ! curl -s "$U/account/" | grep -q "og:"'
ok "session cookie flags" 'sql "delete from hits" >/dev/null; rm -f "$T/w"; ask max@example.test "$T/w"; curl -s -D - -o /dev/null -b "$T/w" -d "do=code&code=$(cat "$T/code")" $U/account/ | grep -i "set-cookie: nr_session" | grep -qi "httponly; samesite=lax"'
ok "locked-out recovery command" 'php "$T/site/lib/auth-tool.php" admin luna@example.test | grep -q "is an admin"'
ok "rename the file and the old sign-ins return" 'mv "$T/nr/auth.sqlite" "$T/nr/off"; [ "$(code $U/space/kitchen/signin)" = 200 ]'; mv "$T/nr/off" "$T/nr/auth.sqlite"
ok "no PHP warnings" '! grep -i -E "warning|fatal|deprecated|notice:" "$T/log"'
echo "passed $pass, failed $fail"; [ $fail = 0 ]
