# 2.74.3 — Local expiry integration

Run from the clean feature checkout in PowerShell with the existing test image.
Check each container exits 0. Both clone into disposable storage and verify HEAD.

```powershell
$sha=git rev-parse HEAD
if(git status --porcelain){throw 'Dirty'}
docker run --rm --network none --mount "type=bind,source=$PWD,target=/repo,readonly" -e "EXPECTED=$sha" -w /fresh raspitajse-data-readiness-2715 bash -c 'set -eu; git config --global --add safe.directory /repo; git clone -q --shared /repo /fresh; test "$(git rev-parse HEAD)" = "$EXPECTED"; git diff --check f51c92c3 HEAD; bash -n tools/mail/run.sh; for f in tools/mail/*.php wp-content/plugins/raspitajse-communications/raspitajse-communications.php wp-content/themes/superio-child/functions.php; do php -l "$f"; done; python3 -c "import ast; ast.parse(open(\"tools/mail/test.py\").read())"; bash tools/mail/run.sh; test -z "$(git status --porcelain)"'
$sha=git rev-parse HEAD
if(git status --porcelain){throw 'Dirty'}
docker run --rm --network none --mount "type=bind,source=$PWD,target=/repo,readonly" -e "EXPECTED=$sha" -w /fresh raspitajse-data-readiness-2715 bash -c 'set -eu; git config --global --add safe.directory /repo; git clone -q --shared /repo /fresh; test "$(git rev-parse HEAD)" = "$EXPECTED"; git diff --check f51c92c3 HEAD; bash tools/account/run.sh >/tmp/reg 2>&1 || { grep  "^FAIL" /tmp/reg | cut -c1-40; exit 1; }; grep -c  "^PASS" /tmp/reg; echo PASS-account; test -z "$(git status --porcelain)"'
```

Expected and observed local results (wp_mail calls / SMTP attempts / accepted):

| Scenario | Expected | Observed | Assertions |
|---|---|---|---|
| seed | 0/0/0 | 0/0/0 | one hourly event, first due in 300 seconds |
| dates | 0/0/0 | 0/0/0 | yesterday publish → expired in both zones, today and tomorrow remain published |
| batch | 0/0/0 | 0/0/0 | 51 due behind 50 impossible dates, transitions 50 then 1 then 0 |
| overlap | 0/0/0 | 0/0/0 | two PHP workers, cached miss loses to active owner |
| renewal | 0/0/0 | 0/0/0 | second selected job renewed by another process, one expired and one skipped |
| takeover | 0/0/0 | 0/0/0 | old worker stops after one, independent observer confirms successor owns lease, successor finishes two and releases |
| cron | 0/0/0 | 0/0/0 | only expiry due in wp-cron.php, one expired, one retained, next due +3600 |
| alert | 1/1/1 | 1/1/1 | only matching active ID in ledger and link in message to owning candidate |
| repeat | 0/0/0 | 0/0/0 | completed alert stays completed |

Real local WordPress, WPJB, child theme, communications plugin, MariaDB and loopback STARTTLS. Synthetic sender environment label only. Each expiry invocation checks init, schedule uniqueness and absence of six legacy WPJB callbacks. No broad cron run. Post and metadata hashes cover two candidates with old dates, employer and unrelated listings. Missing, malformed, impossible, draft, expired and renewed controls stay unchanged.

Real clock with relative fixture dates. Site zone Europe/Belgrade then a temporary timezone filter forces a calendar date different from UTC. Only fixture cron due time and old lease expiry are advanced into the past. Alert evaluation receives current GMT. Barriers pause workers during the first transition.

Baseline failures reproduced independently. A cached miss let add_option overwrite a live lease, primed metadata hid a renewal, and impossible dates filled the SQL limit. Unique insertion, fresh ownership reads, cache invalidation before eligibility checks and calendar validation before LIMIT address those paths. Recheck and wp_update_post remain separate operations, so this does not guarantee atomicity against a change during the final write. No hosting cron or external delivery evidence. See [alert regressions](JOB-ALERTS.md) and [mail matrix](README.md).
