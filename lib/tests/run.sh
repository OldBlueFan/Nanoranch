#!/usr/bin/env bash
# Mailer checks against a local stand-in mail server. Run from anywhere; needs
# php, python3, openssl and curl. Nothing leaves this machine.
set -u
R="$(cd "$(dirname "$0")/../.." && pwd)"; T="$(mktemp -d)"; PIDS=(); M=""
trap 'kill ${PIDS[@]:-} $M 2>/dev/null; rm -rf "$T"' EXIT
pass=0; fail=0; ok() { if eval "$2"; then pass=$((pass+1)); else fail=$((fail+1)); echo "FAIL  $1"; fi; }
openssl req -x509 -newkey rsa:2048 -nodes -days 2 -subj /CN=localhost -addext subjectAltName=DNS:localhost -keyout "$T/k" -out "$T/c" 2>/dev/null
export NANORANCH_PRIVATE="$T/private" NANORANCH_MAIL_LIVE=1; mkdir -p "$T/private" "$T/out"
conf() { echo "<?php return ['host'=>'$1','port'=>8941,'username'=>'noreply@example.test','password'=>'tok-SECRET','timeout'=>2,'cafile'=>'$2'];" > "$T/private/mail.php"; }
mock() { [ -n "$M" ] && { kill $M; wait $M; } 2>/dev/null; rm -f "$T"/out/*; python3 "$R/lib/tests/smtp_mock.py" 8941 "$T/c" "$T/k" "$T/out" "$1" & M=$!; sleep .4; }
send() { php -d error_log= -d log_errors=1 -r 'require $argv[1]; exit(nr_send_mail($argv[2],$argv[3],$argv[4],["from_name"=>$argv[5]??"X","reply_to"=>"r@example.test"])?0:1);' "$R/lib/mailer.php" "$@" 2>"$T/err"; }
f() { python3 -c "import json,sys,glob,email,email.policy; r=json.load(open(sorted(glob.glob('$T/out/*.json'))[-1])); m=email.message_from_string(r.get('data',''),policy=email.policy.default); print(eval(sys.argv[1]))" "$1"; }

conf localhost "$T/c"; mock ok
ok "sends" 'send a@example.test "Code: 012345 — ok é" "$(printf "line one\n.dot line\nünï")" "Test \"Kitchen\""'; sleep .2
ok "signs in only after encryption" '[ "$(f "r[\"tls\"] and not r[\"plain_auth\"] and r[\"auth\"]==[\"noreply@example.test\",\"tok-SECRET\"]")" = True ]'
ok "envelope and From match the token address" '[ "$(f "r[\"from\"]==\"MAIL FROM:<noreply@example.test>\" and m[\"From\"].addresses[0].addr_spec==\"noreply@example.test\"")" = True ]'
ok "subject, name and body survive" '[ "$(f "m[\"Subject\"]==\"Code: 012345 — ok é\" and m[\"From\"].addresses[0].display_name==chr(84)+\"est \\\"Kitchen\\\"\" and m.get_content().replace(chr(13),\"\").strip()==\"line one\n.dot line\nünï\"")" = True ]'
ok "header injection is flattened" 'send a@example.test "$(printf "Hi\r\nBcc: x@evil.test")" body "$(printf "N\r\nBcc: y@evil.test")"; sleep .2; [ "$(f "m[\"Bcc\"] is None")" = True ]'
ok "bad recipient refused" '! send "$(printf "a@example.test>\r\nRCPT TO:<b@evil.test")" s b'
for m in badauth notls reject; do mock $m; ok "$m is reported as a failure" '! send a@example.test s b'; ok "$m logs no secret" '! grep -q -e SECRET -e a@example.test "$T/err" && [ -s "$T/err" ]'; done
mock notls; send a@example.test s b; sleep .2; ok "token never sent without encryption" '[ "$(f "r[\"auth\"]")" = None ]'
mock ok; conf localhost ""; ok "untrusted certificate refused" '! send a@example.test s b'
conf 127.0.0.1 "$T/c"; ok "wrong host name refused" '! send a@example.test s b'; conf localhost "$T/c"
mock stall; S=$(date +%s); ok "silent server times out quickly" '! send a@example.test s b && [ $(( $(date +%s) - S )) -le 4 ]'

# Setup tool
rm "$T/private/mail.php"; printf "\nabc'def\n" | php "$R/lib/mail-tool.php" setup > "$T/setup"
ok "setup saves privately and hides the token" '[ "$(stat -c %a "$T/private/mail.php")" = 600 ] && ! grep -q "abc" "$T/setup" && [ "$(php -r "echo (require \"$T/private/mail.php\")[\"password\"];")" = "abc'"'"'def" ]'

# Message form end to end
if [ -f "$R/api/message.php" ]; then
  conf localhost "$T/c"; mock ok; mkdir -p "$T/site/content"; ln -s "$R/api" "$T/site/api"; ln -s "$R/lib" "$T/site/lib"
  echo "<?php return ['email_to'=>'max@example.test','allowed_origins'=>['http://t'],'turnstile_secret'=>''];" > "$T/private/messages.php"
  sec=$(ls "$R/content/" | sed -n 's/\.json$//p' | grep -m1 space); id=$(python3 -c "import json;print(next(c['id'] for c in json.load(open('$R/content/space.json'))['cards'] if c.get('published') is not False))")
  (cd "$R" && exec php -S 127.0.0.1:8942 -t "$R" >"$T/web" 2>&1) & PIDS+=($!); sleep .6
  J="{\"section\":\"$sec\",\"card\":\"$id\",\"message\":\"Hello\",\"phone\":\"5125550100\",\"elapsed\":9000,\"website\":\"\"}"
  ok "message form delivers" '[ "$(curl -s -o /dev/null -w "%{http_code}" -H "Origin: http://t" -d "$J" http://127.0.0.1:8942/api/message.php)" = 200 ] && sleep .2 && [ "$(f "r[\"to\"]+str(\"Hello\" in m.get_content())")" = "RCPT TO:<max@example.test>True" ]'
  mock badauth
  ok "message form reports a failure" '[ "$(curl -s -o /dev/null -w "%{http_code}" -H "Origin: http://t" -d "$J" http://127.0.0.1:8942/api/message.php)" = 502 ]'
fi
# Boston sign-in code
conf localhost "$T/c"; mock ok; mkdir -p "$T/b/space/boston/lib" "$T/b/space/boston/private" "$T/b/lib"; cp "$R/space/boston/lib/gate.php" "$T/b/space/boston/lib/"; cp "$R"/lib/*.php "$T/b/lib/"
echo "<?php return ['allowed_emails'=>['g@example.test'],'mail_from'=>'old@example.test','mail_from_name'=>'Boston Begins','contact'=>'c@example.test','session_days'=>30,'code_ttl_minutes'=>10,'max_attempts'=>5,'resend_seconds'=>60,'max_codes_per_day'=>12,'max_ip_per_day'=>60];" > "$T/b/space/boston/private/config.php"
bos() { php -r 'require $argv[1]; [$ok,$st]=gate_request_code("g@example.test"); echo $ok?"yes":"no",$st;' "$T/b/space/boston/lib/gate.php" 2>/dev/null; }
mock badauth; ok "Boston reports a failed send" '[ "$(bos)" = noemail ]'
mock ok; ok "Boston retries at once and sends" '[ "$(bos)" = yescode ] && sleep .2 && [ "$(f "\"Boston Begins\" in str(m[\"From\"]) and \"access code\" in m[\"Subject\"]")" = True ]'
echo "passed $pass, failed $fail"; [ $fail = 0 ]
