# 2.74.4 — Last-write expiry test

From the clean feature checkout in PowerShell. Both runs must exit zero.

```powershell
$sha=git rev-parse HEAD
if(git status --porcelain){throw 'Dirty'}
docker run --rm --network none --mount "type=bind,source=$PWD,target=/repo,readonly" -e "EXPECTED=$sha" -w /fresh raspitajse-data-readiness-2715 bash -c 'set -eu; git config --global --add safe.directory /repo; git clone -q --shared /repo /fresh; test "$(git rev-parse HEAD)" = "$EXPECTED"; git diff --check 0f713789 HEAD; bash -n tools/mail/run.sh; for f in tools/mail/*.php wp-content/plugins/raspitajse-communications/raspitajse-communications.php wp-content/themes/superio-child/functions.php; do php -l "$f"; done; python3 -c "import ast; ast.parse(open(\"tools/mail/test.py\").read())"; bash tools/mail/run.sh; test -z "$(git status --porcelain)"'
$sha=git rev-parse HEAD
if(git status --porcelain){throw 'Dirty'}
docker run --rm --network none --mount "type=bind,source=$PWD,target=/repo,readonly" -e "EXPECTED=$sha" -w /fresh raspitajse-data-readiness-2715 bash -c 'set -eu; git config --global --add safe.directory /repo; git clone -q --shared /repo /fresh; test "$(git rev-parse HEAD)" = "$EXPECTED"; git diff --check 0f713789 HEAD; bash tools/account/run.sh >/tmp/reg 2>&1 || { grep  "^FAIL" /tmp/reg | cut -c1-40; exit 1; }; grep -c  "^PASS" /tmp/reg; echo PASS-account; test -z "$(git status --porcelain)"'
```

Reproduce the original bug separately with the current test files and unchanged 2.74.3 application. The following assumes the original commit exists locally. Only the disposable clone receives the harness overlay.

```powershell
$sha='0f7137891325bb90f1830ecf6d708c89e45cbc5b'; docker run --rm --network none --mount "type=bind,source=$PWD,target=/repo,readonly" -e "EXPECTED=$sha" -w /fresh raspitajse-data-readiness-2715 bash -c 'set -eu; git config --global --add safe.directory /repo; git clone -q --shared /repo /fresh; git checkout -q --detach "$EXPECTED"; cp /repo/tools/mail/* tools/mail/; test "$(git rev-parse HEAD)" = "$EXPECTED"; git diff --check f51c92c3 HEAD; bash -n tools/mail/run.sh; for f in tools/mail/*.php wp-content/plugins/raspitajse-communications/raspitajse-communications.php wp-content/themes/superio-child/functions.php; do php -l "$f"; done; python3 -c "import ast; ast.parse(open(\"tools/mail/test.py\").read())"; sed "/^php -S /,\$d" tools/mail/run.sh >/tmp/part; source /tmp/part; cd tools/mail; sed -i "s|tools/mail/alerts.php|/fresh/tools/mail/alerts.php|;s|stdout=subprocess.DEVNULL|cwd=\"/fresh\",stdout=subprocess.DEVNULL|g" expiry.py; python3 -c "from expiry import *; execute(\"seed\"); race(\"baseline\"); print(\"REPRODUCED-renewed-then-expired\")"'
```

The query filter pauses the evaluator immediately before the posts UPDATE. File barriers with deadlines enforce ordering regardless of process speed. Separate PHP connections check distinct MariaDB connection IDs. A synthetic CMB2 field invokes the registered WPJB Post_Type_Job_Listing::save_expiry_date listener. Its real update_post_meta write is confirmed by SQL before resuming. This exercises the date save, not a UI submission, order or republish. WPJB save_post handles status edits independently and set_expiry_date honors an existing date. The evaluator now changes only status and modification timestamps with an exact date and lease match. Core transition, edit, post_updated, save and after-insert callbacks run outside the statement only for a changed row.

| Order | Observed result | publish → expired |
|---|---|---|
| 0f713789 read, renew, write | future date but expired, reproduced | 1 |
| renew before write | published with new date, skipped | 0 |
| withdraw before write | draft with edited title, skipped | 0 |
| replace lease before write (simulated owner) | published, replacement preserved, skipped | 0 |
| simulate wpdb failure via empty query | published, one failure, own lease released | 0 |
| competitor refused, expire first, then change date and rerun | expired, future date, no automatic republication | 1 |

Fresh WordPress process verifies persisted state. All five fixed cases expect and observed zero wp_mail calls, SMTP attempts and acceptances. Real takeover, batch, profile, cron and alert tests remain in the same suite. No hosting evidence. The guarded status write does not serialize later edits or provide transactional delivery of callbacks. Duplicate expiry metadata is skipped conservatively.
