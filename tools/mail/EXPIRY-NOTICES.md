# 2.74.5 — Employer expiry reminders

Run from a clean checkout in PowerShell with the existing offline image. Require exit 0 for both clones.

```powershell
$sha=git rev-parse HEAD
if(git status --porcelain){throw 'Dirty'}
docker run --rm --network none --mount "type=bind,source=$PWD,target=/repo,readonly" -e "EXPECTED=$sha" -w /fresh raspitajse-data-readiness-2715 bash -c 'set -eu; git config --global --add safe.directory /repo; git clone -q --shared /repo /fresh; test "$(git rev-parse HEAD)" = "$EXPECTED"; git diff --check 7e08247f HEAD; bash -n tools/mail/run.sh; for f in tools/mail/*.php wp-content/plugins/raspitajse-communications/raspitajse-communications.php wp-content/themes/superio-child/functions.php; do php -l "$f"; done; python3 -c "import ast; ast.parse(open(\"tools/mail/test.py\").read())"; bash tools/mail/run.sh; test -z "$(git status --porcelain)"'
$sha=git rev-parse HEAD
if(git status --porcelain){throw 'Dirty'}
docker run --rm --network none --mount "type=bind,source=$PWD,target=/repo,readonly" -e "EXPECTED=$sha" -w /fresh raspitajse-data-readiness-2715 bash -c 'set -eu; git config --global --add safe.directory /repo; git clone -q --shared /repo /fresh; test "$(git rev-parse HEAD)" = "$EXPECTED"; git diff --check 7e08247f HEAD; bash tools/account/run.sh >/tmp/reg 2>&1 || { grep  "^FAIL" /tmp/reg | cut -c1-40; exit 1; }; grep -c  "^PASS" /tmp/reg; echo PASS-account; test -z "$(git status --porcelain)"'
```

Each triple is wp_mail calls / SMTP attempts / local DATA acceptances. Counts include repeat and competing workers within each case.

| Case | Expected | Measured | Evidence |
|---|---|---|---|
| seed | 0/0/0 | 0/0/0 | single hourly event due in 300 s |
| cron | 2/2/2 | 2/2/2 | one per employer, next scheduled at due +3600 |
| repeat | 0/0/0 | 0/0/0 | same revision remains delivered |
| later | 2/2/2 | 2/2/2 | renewed before first processing and renewed after delivery, each new date delivered once |
| batch | 50/50/50 | 50/50/50 | first 50 delivered, last untouched |
| last | 1/1/1 | 1/1/1 | 51st delivered and replay silent |
| parallel | 1/1/1 | 1/1/1 | active claim refused, delayed worker rechecks delivered state |
| reject | 1/1/0 | 1/1/0 | explicit RCPT rejection, failed, 900 s delay |
| early | 0/0/0 | 0/0/0 | attempt count stays one |
| recover | 1/1/1 | 1/1/1 | second attempt delivered |
| terminal | 3/3/0 | 3/3/0 | 900 then 3600 s, no fourth attempt |
| unknown | 1/1/1 | 1/1/1 | simulated exception after SMTP success, in_flight, 600 s, immediate replay silent |
| window | 1/1/0 | 1/1/0 | rejected, retry made due |
| outside | 0/0/0 | 0/0/0 | now expiry day, no retry |

Real WordPress, WPJB, Superio child, communications, MariaDB and loopback STARTTLS. Disposable sender policy label only. Only the targeted ready event enters wp-cron.php. Repeated init checks verify a single schedule and absence of old daily notices. The fixture advances cron due time and retry timestamps. UTC−12 and UTC+12 model successive local dates on a real clock, including disagreement with UTC. Today, yesterday, day after tomorrow, absent or invalid date, draft and expired controls remain untouched. Envelope, sole recipient, profile preference and account fallback, sender, reply target, title, formatted date and sole listing link are checked in memory.

On 7e08247f the second page failed to deliver and a separate overlap run accepted two messages for one revision. An INSERT barrier holds the stale PHP process. A second connection sends while an observer verifies the live claim at RCPT. Once the sender exits, the first resumes with stale cached state. The fix uses insert-only acquisition and fresh post/meta reads under the claim. SQL excludes canonical delivered state for the same date before LIMIT. This optimization depends on the serialized field order in state(). Revisit it when changing the schema.

The sink's acceptance is observable independently of the application. Lost confirmation can still lead to a later retry under existing policy. No guarantee of external delivery or exactly-once SMTP under ambiguous outcomes.
