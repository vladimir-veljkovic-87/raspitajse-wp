# 2.74.1 — Transactional delivery in a disposable WordPress

The current runner also executes [2.74.2 job alerts](JOB-ALERTS.md).

Run from the clean repository root with PowerShell 7 and the existing local image. Each command creates its own clean clone and socket-only MariaDB. Do not expose the fixture router on a host or publish ports.

```powershell
$sha=git rev-parse HEAD
if(git status --porcelain){throw 'Dirty'}
docker run --rm --network none --mount "type=bind,source=$PWD,target=/repo,readonly" -e "EXPECTED=$sha" -w /fresh raspitajse-data-readiness-2715 bash -c 'set -eu; git config --global --add safe.directory /repo; git clone -q --shared /repo /fresh; test "$(git rev-parse HEAD)" = "$EXPECTED"; git diff --check 42d0204b HEAD; bash -n tools/mail/run.sh; for f in tools/mail/*.php wp-content/plugins/raspitajse-communications/raspitajse-communications.php wp-content/themes/superio-child/functions.php; do php -l "$f"; done; python3 -c "import ast; ast.parse(open(\"tools/mail/test.py\").read())"; bash tools/mail/run.sh; test -z "$(git status --porcelain)"'
if ($LASTEXITCODE) { throw 'SMTP regression' }
$sha=git rev-parse HEAD
if(git status --porcelain){throw 'Dirty'}
docker run --rm --network none --mount "type=bind,source=$PWD,target=/repo,readonly" -e "EXPECTED=$sha" -w /fresh raspitajse-data-readiness-2715 bash -c 'set -eu; git config --global --add safe.directory /repo; git clone -q --shared /repo /fresh; test "$(git rev-parse HEAD)" = "$EXPECTED"; git diff --check 42d0204b HEAD; bash tools/account/run.sh >/tmp/reg 2>&1 || { grep  "^FAIL" /tmp/reg | cut -c1-40; exit 1; }; grep -c  "^PASS" /tmp/reg; echo PASS-account; test -z "$(git status --porcelain)"'
if ($LASTEXITCODE) { throw 'Account regression' }
```

## Measured local results

Baseline 42d0204bfaa12552fb8c0743997e96049309c8db. Integration code f6072a559de0dbfe8c12152b10ad00c6477fd80c. Each cell gives **wp_mail calls / SMTP envelope attempts / accepted messages**. Count envelopes at MAIL FROM, acceptance after DATA. A connection failure makes no envelope. All three modes passed.

| Event and intended recipient | Expected | Enabled | Disabled | Absent |
|---|---|---|---|---|
| Candidate registration → candidate | 1/1/1 | 1/1/1 | 1/1/1 | 1/1/1 |
| Employer registration → employer | 1/1/1 | 1/1/1 | 1/1/1 | 1/1/1 |
| Password recovery → candidate | 1/1/1 | 1/1/1 | 1/1/1 | 1/1/1 |
| Internal application → employer notice and candidate thanks | 2/2/2 | 2/2/2 | 2/2/2 | 2/2/2 |
| Explicit sender and reply, then default → test recipient | 2/2/2 | 2/2/2 | 2/2/2 | 2/2/2 |
| Recipient refused | 1/1/0 | 1/1/0 | 1/1/0 | 1/1/0 |
| Recovery refused | 1/1/0 | 1/1/0 | 1/1/0 | 1/1/0 |
| Closed port | 1/0/0 | 1/0/0 | 1/0/0 | 1/0/0 |
| Missing password | 1/0/0 | 1/0/0 | 1/0/0 | 1/0/0 |
| Earlier suppression | 1/0/0 | 1/0/0 | 1/0/0 | 1/0/0 |

## Ownership and failure behavior

* Enabled by the explicit transport constant. Communications captures at PHP_INT_MIN on wp_mail and restores at PHP_INT_MAX minus 100. Both sender filters run at PHP_INT_MAX. configure_phpmailer runs at 20. Explicit WPJB administrator identity survives, recovery uses the configured local system sender. The core emoji filter runs at 10.
* Disabled means plugin loaded with transport flag false. Absent means its entry point and transport class are unloaded. In both modes the child theme owns wp_mail header detection, both sender filters and phpmailer_init at 10. An explicit sender outside the legacy domain gets the legacy fallback. Recovery and plain calls use the system identity. The legacy capture filter now returns the payload, normalizes null attachments and retains only a boolean. Each mode has one SMTP initializer.
* Existing private message suppression runs at PHP_INT_MIN on pre_wp_mail when the plugin is loaded. Account privacy and the selected configuration guard run at PHP_INT_MAX. An earlier suppression is preserved. Missing or blank required settings stop delivery before the system mailer can run, signal a sanitized wp_mail_failed and return false. Previously the plugin could leave PHP mail selected and the theme referenced missing constants.
* Both SMTP refusal and a closed loopback port return false and emit wp_mail_failed. Refused recovery returns retrieve_password_email_failure. No retries, fallback deliveries or extra recipients observed. Registration and application success refer to persisted business state. The public recovery response stays generic to protect account privacy.

## Scope

The fixture uses actual WPJB registration hooks under automatic approval, core retrieve_password, a multipart upload through the internal application action, Superio child and project MU controls. It generates request nonces and selects synthetic users locally. The router derives from tools/mobile/site.php in the container, omitting only the fixture's mail stub and standalone tracking include. The sink accepts synthetic LOGIN exchanges over STARTTLS with a temporary local certificate. It validates decoded sender names and identities, Reply-To isolation, envelope and header recipient, subject, UTF-8 Serbian text, local links, private object binding, CV digest and absence of MIME attachments or raw storage paths. The two application messages have different subjects and audiences.

No transport payloads are printed. The system mail command is a denying sentinel. The PHP log check allows the existing WPJB undefined prefix warning at class-user.php line 675 and rejects fixture content. Server logs are checked for sensitive markers. No vendor edit. Account regressions include communication harnesses, private documents, log privacy and HTTP flows. The local sink does not verify provider credentials, live deliverability, SES, DNS, scheduling or monitoring.
