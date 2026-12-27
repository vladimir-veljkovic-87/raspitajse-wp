# 2.74.2 — Candidate job alert integration

Baseline f993df4efd571da3a89637c538aff7f157658b89. Test implementation 76b70c609eaa61b99599b1bcda5863cf6a58d71d. No application or delivery policy change was needed for the tested cases.

## Reproduction

From a clean PowerShell 7 checkout with the existing image, run both blocks sequentially. Each clones the exact HEAD into a fresh container and uses disposable socket-only MariaDB. The first includes the [transactional regression](README.md) and the alert suite. The second includes communication harnesses, accounts, private documents, HTTP flows and log privacy.

```powershell
$sha=git rev-parse HEAD
if(git status --porcelain){throw 'Dirty'}
docker run --rm --network none --mount "type=bind,source=$PWD,target=/repo,readonly" -e "EXPECTED=$sha" -w /fresh raspitajse-data-readiness-2715 bash -c 'set -eu; git config --global --add safe.directory /repo; git clone -q --shared /repo /fresh; test "$(git rev-parse HEAD)" = "$EXPECTED"; git diff --check f993df4e HEAD; bash -n tools/mail/run.sh; for f in tools/mail/*.php wp-content/plugins/raspitajse-communications/raspitajse-communications.php wp-content/themes/superio-child/functions.php; do php -l "$f"; done; python3 -c "import ast; ast.parse(open(\"tools/mail/test.py\").read())"; bash tools/mail/run.sh; test -z "$(git status --porcelain)"'
if ($LASTEXITCODE) { throw 'Mail regression' }
$sha=git rev-parse HEAD
if(git status --porcelain){throw 'Dirty'}
docker run --rm --network none --mount "type=bind,source=$PWD,target=/repo,readonly" -e "EXPECTED=$sha" -w /fresh raspitajse-data-readiness-2715 bash -c 'set -eu; git config --global --add safe.directory /repo; git clone -q --shared /repo /fresh; test "$(git rev-parse HEAD)" = "$EXPECTED"; git diff --check f993df4e HEAD; bash tools/account/run.sh >/tmp/reg 2>&1 || { grep  "^FAIL" /tmp/reg | cut -c1-40; exit 1; }; grep -c  "^PASS" /tmp/reg; echo PASS-account; test -z "$(git status --porcelain)"'
if ($LASTEXITCODE) { throw 'Account regression' }
```

The CLI uses real WordPress, Superio child, WPJB and Communications. The disposable loader keeps its local environment and database checks. An isolated copy defines the WordPress environment label as staging solely to exercise the supported candidate sender policy. The local label cannot resolve that channel. No server or external transport is involved. Docker networking is disabled, PHP system mail is denied and SMTP is restricted to the local STARTTLS sink. Synthetic alert records and jobs are seeded through WordPress, bypassing the creation UI. The sink checks envelope and message recipient, no CC/BCC, sender, reply identity, UTF-8 subject, ordered job titles and corresponding local permalinks, with no unrelated fixture details or attachments.

## Counts

Pairs are SMTP envelope attempts / accepted messages. Zero unexpected duplicates. Counts exclude the separate 2.74.1 regression.

| Case | Expected | Measured | State and evidence |
|---|---|---|---|
| Daily | 3/3 | 3/3 | New → delivered ×3 → empty, ledger 0 → 2 → 4 → 5 |
| Weekly | 3/3 | 3/3 | New → delivered ×3 → empty, ledger 0 → 2 → 4 → 5 |
| Fortnightly | 3/3 | 3/3 | New → delivered ×3 → empty, ledger 0 → 2 → 4 → 5 |
| Monthly | 3/3 | 3/3 | New → delivered ×3 → empty, ledger 0 → 2 → 4 → 5 |
| Early and repeated windows in each row | 0/0 | 0/0 | already_completed, no additional entries |
| Empty first window per frequency | 0/0 | 0/0 | New → empty, next boundary retained |
| Removed before processing | 0/0 | 0/0 | Deleted record excluded, direct deleted lookup fails closed |
| Two workers | 1/1 | 1/1 | snapshot with empty ledger, second already_claimed, winner delivered once |
| Replay after release | 0/0 | 0/0 | already_completed, ledger still 1 |
| Refusal and premature retry | 1/0 | 1/0 | retryable_failed, attempt 1, ledger 0, retry_not_due at +3599 s |
| Retry at +1 hour | 1/1 | 1/1 | delivered on attempt 2, ledger 1 |
| Persistent refusal | 3/0 | 3/0 | +1 hour and another +6 hours, terminal_failed, ledger 0, replay suppressed |
| Main WP-Cron event | 1/1 | 1/1 | 20 processed, 1 delivered and 19 empty, record 21 untouched |
| Continuation | 1/1 | 1/1 | Record 21 delivered to second candidate, cursor consumed |
| **Total** | **20/16** | **20/16** | **4 explicit refusals** |

## Clocks and bounds

* Calendar tests inject UTC through Delivery Service options, using Europe/Belgrade. Activation is 9 January 2024 at 08:00 UTC and initial evaluation at 09:00 UTC. Independent first due expectations are 9, 14, 21 and 31 January respectively at 23:00 UTC. The lower cutoff is included. A job one second earlier is excluded. Jobs exactly at the initial upper limit and next boundary are deferred until the following pass. Nonmatching, draft and expired records are excluded. Expiry checks use the real local date with a fixed long-expired fixture. Replays and the second before the due time produce no extra mail.
* Real PHP processes share the database. The sink pauses one transaction at recipient negotiation until the second process has observed the claim. This tests overlap inside the claim lifetime. It does not simulate stale-lock takeover.
* Independent WordPress init cycles retain one hourly raspitajse_candidate_job_alert_evaluator at the same timestamp. The legacy WPJB sender method exists but is detached from the daily hook. The daily hook is never dispatched. Only the evaluator and raspitajse_candidate_job_alert_evaluator_continue may be scheduled. Their due timestamps are advanced individually in the disposable database. Core wp-cron.php consumes the verified single ready event, runs real callbacks and schedules the next hour. The continuation originally scheduled about 300 seconds ahead consumes the saved cursor and preserves that next hourly occurrence.
* Explicit refusal is observable. If SMTP accepts DATA but the acknowledgment is lost or the process dies before acceptance is persisted, the outcome may be unknown. A later attempt can duplicate delivery. This run does not prove exactly-once delivery across that gap and adds no retries. Local acceptance does not validate hosting cron, inbox delivery or monitoring.
