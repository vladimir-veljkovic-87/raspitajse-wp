# Codex Execution Report

- Task: Zadatak 2.71.6.1 — Završi runtime parity evidence i klasifikuj remediation — REVISION 1
- Task ID: 2.71.6.1
- Result: PARTIAL
- Recorded at (UTC): 2026-12-05T21:37:16Z
- Source branch: feature/task-2.71.6-vendor-configuration-parity
- Source HEAD: da426a1330538352b469607c368a549efec84427
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

## Task report

# Zadatak 2.71.6.1 — REVISION 1

**Result: PARTIAL.** The PHP trust gate is resolved and specific MU runtime hooks are observed. The independent schema record is **FAIL: ATTESTOR_ISOLATION_BREACH**, before its first SQL query. The historical write remains **UNRESOLVED_WRITE**. This is neither `VENDOR_CONFIGURATION_PARITY_READY` nor a claim that all technical evidence is complete merely because remediation items are listed.

Specification: `b03fb11f0840e692b0ec63fd9f3812b29306035d`.
Accepted feature HEAD before revision: `e54227f697c55c76a6d3e4d66fe06df00de45fb6`.
Executed resolver/controller source: `26790f08d203c3baae460a106f1148633740b8f4`.
Feature: `feature/task-2.71.6-vendor-configuration-parity`.

[Previous PARTIAL report, preserved unchanged](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/01dba82b97da66521c0e204b4fdb86dbcefc18d4/reports/20261205T163146Z-zadatak-2_71_6_1.md).

## Precise executable discovery

Exactly one new foreground SSH transaction was used. No rejected candidate was executed, including capability probes. Metadata discovery considered exactly three distinct existing standard candidates; the third passed the unchanged final-target allowlist and root-owner policy. Neither CURRENT_ACCOUNT nor OTHER was added to trusted owners. No executable, symlink or permission was changed. Writable sticky parents are explicitly rejected; sticky alone is not a trust exception.

| Candidate | Predicate | Path class | Component index | Owner class | Type | Permissions | Sticky | Links |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | PARENT_OWNER_NOT_ALLOWED | OUTSIDE_ALLOWLIST | 2 | CURRENT_ACCOUNT | DIRECTORY | 0755 | false | 1 |
| 2 | PATH_UNAVAILABLE | LOCAL_SYSTEM_BIN | 4 | unavailable | UNAVAILABLE | unavailable | false | 0 |
| 3 | PASS | HOST_PHP | 6 | ROOT | REGULAR | 0755 | false | 0 |

Candidate 2's raw record has `metadata_available=false`; its OTHER/0000 placeholders are not observations of an owner or mode. Candidate 3 SHA-256: `e2515b44d580fcd159b33e009cafbeaec744b25d89add2be3130f48e2928728a`. Selected PHP reports 8.2.36. PHP descriptor/chain/hash identity remained unchanged before/after use.

Canonical WP-CLI also passed: path class LOCAL_SYSTEM_BIN, one symlink, component index 4, root-owned regular executable, mode 0755, non-sticky. Final target SHA-256: `ce34ddd838f7351d6759068d09793f26755463b4a4610a5a5c0a97b68220d85c`. Pre/post identity equality: true. No absolute executable path or numeric UID/GID is published.

Executed wrapper SHA-256: `e1c6a8a65af4fd7c2b2efa148a407e515a461287487a65a9ab859da383a40184`.

## Independent diagnostic and schema records

The diagnostic ran once with regular plugins/themes/packages skipped, preload guards and direct transport functions disabled. It deliberately stops at the guarded MU-load boundary, before normal lifecycle callbacks/queues. Seven MU basenames were observed as included: elementor-safe-mode, hostinger-auto-updates, hostinger-preview-domain, raspitajse-candidate-desired-positions, raspitajse-staging-action-scheduler-drop-guard, raspitajse-staging-cron-recovery-guard and raspitajse-staging-mail-safety.

The cron-recovery, AS-drop and mail-safety indicator functions all existed. The following registrations were actually observed at that guarded stop:

| Hook | Source/callback evidence | Observed priority |
| --- | --- | --- |
| pre_wp_mail | closure from pinned mail-safety MU file | 9223372036854775807 |
| wp_mail | closure from pinned mail-safety MU file | 9223372036854775807 |
| phpmailer_init | closure from pinned mail-safety MU file | 9223372036854775807 |
| pre_as_enqueue_async_action | raspitajse_staging_as_drop_guard_pre_async | 9223372036854775807 |
| pre_as_schedule_single_action | raspitajse_staging_as_drop_guard_pre_single | 9223372036854775807 |
| shutdown | raspitajse_staging_disable_action_scheduler_async_dispatch | -9223372036854775808 |

This proves these registrations and included files, not normal callback execution, every possible hook, provider deliverability, regular-plugin activation or a functioning queue. Hostinger auto-updates was included, but none of the six specifically inspected update-filter registrations was observed; its complete lifecycle/wiring is not attested.

Diagnostic wpdb query-filter counts: read=1, mutating=0, unknown=0. The query guard validates staging environment/realpath before accepting that read; this is a guard-scoped staging observation, not a complete normal-configuration export. Instrumented WP HTTP/mail/scheduler/payment attempts: 0 each. No write was intercepted in this run, so there is no operation/table/callsite/normalized-SQL hash to report for the historical write. **UNRESOLVED_WRITE remains unresolved**; a shorter safe diagnostic stop does not prove the old write disappeared.

The independent direct-PHP schema/config process ran exactly once after the diagnostic. It returned `result=FAIL`, `reason=ATTESTOR_ISOLATION_BREACH`, `phase=SHORTINIT`, `error_class=RuntimeException`, SQL read/mutating/unknown=0/0/0. Its accepted deferred DB connects only after isolation succeeds; this process did not reach database connection or configuration SQL collection.

Local source review shows that this gate compares SHORTINIT/lifecycle state, task/config/core inclusion boundaries, file identities/hashes and the exact included-core set. The returned record does not identify which individual check or file differed. No claim is made that an unexpected plugin loaded, that PHP version caused the mismatch, or that a particular core file is missing. The core allowlist and staging configuration were not changed to bypass it.

The raw controller envelope retains `UNKNOWN_COMPONENT_REMAINS`; the nested schema record above is the precise observed reason. A local follow-up change now preserves the nested schema reason in future controller envelopes. It was tested locally and was not rerun on staging. The original collected record remains immutable.

## Evidence layers and configuration matrix

The accepted 39-component inventory and its metadata were not regenerated. Existing source fingerprints were revalidated before/after. Source identity, configured activation and observed runtime registration remain separate:

| Area | Source/configured evidence | Observed runtime evidence / remaining gate |
| --- | --- | --- |
| MU components | Accepted source fingerprints unchanged | Seven included files and the exact hooks above observed at guarded stop |
| Regular/network plugins and active parent/child theme | Installed source only | Configured activation NOT_OBSERVED; collector stopped before SQL |
| WordPress/core DB version | Accepted core source 7.1.5 / code DB version 61833 | Database option/runtime version NOT_OBSERVED |
| Staging environment | Guard accepts a staging-scoped read | Normal configuration matrix not collected |
| PHP | Safe target 8.2.36; mysqli/OpenSSL/cURL/mbstring present | Normal ini display_errors=false, log_errors=false |
| DB engine/charset/collation/sql mode | No new schema/config query | NOT_OBSERVED due isolation rejection |
| Cache/drop-in | Pinned source hashes unchanged | Probe excludes persistent cache; normal external-cache operation NOT_OBSERVED |
| Cron/AS | Pinned recovery/drop guards; owned runner file hash unchanged | Named AS hooks observed; normal scheduler/runner execution not tested |
| Owned runner schedule | Regular runner file SHA-256 `b5b6924a4e6042282323eabbf5d9c3b68447b00c7ad0eab6f568578eac9b6101` | CRONTAB_UNAVAILABLE; no runner executed |
| Mail | Pinned source and three hook registrations observed | Recipient/provider/deliverability configuration not read or tested |
| Outbound HTTP | Probe blocks transport; instrumented attempts 0 | Normal HTTP allowlist/policy NOT_OBSERVED |
| Storage | content/MU/uploads directories present, account-writable, not group/world writable | No content read or fixture/file change |
| Web | Regular .htaccess, rewrite directives present; HTTPS/header directives absent in that file | No HTTP/browser request; this does not prove hosting-level HTTPS/headers absent |
| Logging/monitoring | Two normal PHP ini booleans above | WordPress logging/retention/monitoring wiring NOT_OBSERVED |
| Secrets wiring | No credential/configuration contents emitted | Presence/wiring booleans NOT_OBSERVED because collector did not reach them |
| HPOS/WPForms | Accepted installed-source evidence only | Configured authority/storage edition NOT_OBSERVED |

Probe-forced flags do not substitute for normal runtime flags. There was no independent packet capture or database-wide audit. Reported transport/query counters are scoped to the described guards; no broader measured counter or DB-content equality is invented. The schema failure returned no HTTP/mail/scheduler/payment counters, so absent fields are not represented as measured zero.

All 17 physical models remain **NOT_OBSERVED in this revision**: action_scheduler, applications, attachments, candidate_profiles, desired_positions, employer_profiles, jobs, messages, notifications_scheduler, options, packages_entitlements, posts_meta, terms, users_meta, woocommerce_operational, woocommerce_orders, wpforms_contact_spam. No database fingerprint, columns/indexes/relations or data-readiness success is claimed from this failed schema record.

## Numbered remaining gates

1. **Schema isolation — SITE_OPERATOR, before any runtime/deploy approval.** Preserve the current guard and manifest. A separately authorized diagnostic must identify the specific rejected inclusion/lifecycle/hash/set predicate using only safe relative core IDs and hashes before any manifest correction is considered. Never expand the allowlist merely to obtain PASS. Then the independent collector must attest all 17 models. No DB change/rollback is authorized by this gate.
2. **Historical MU write — SITE_OPERATOR, before normal runtime/deploy.** Keep the write blocked; a separately approved narrowly bounded diagnostic/source review must identify its operation/table/callsite/hash. The observed MU-load boundary did not reproduce it. No query execution/emulation and no assumption that it is harmless. Retain the current safeguards pending resolution.
3. **Preview-domain MU — HOSTING_OPERATOR, before launch.** Accepted REMEDIATE_BEFORE_LAUNCH: review/disable unnecessary preview query/content/URL rewrites through a separately approved change. Rollback: exact pinned source restore under guarded deployment.
4. **Deployed MU test payload — SITE_OPERATOR, before launch.** Review/remove only the accepted nested test payload through a separately approved deployment. Rollback: its existing pinned source. No removal occurred here.
5. **License/update/support entitlement — SITE_OPERATOR or HOSTING_OPERATOR for host-managed components, OPERATOR_CONFIRMATION_REQUIRED before launch.** Every accepted manifest record without verified license/update/support evidence requires confirmation of provenance, license/use rights, entitlement owner and update channel without keys. This includes premium Superio/Apus-related components and Slider Revolution; GPL headers alone do not prove premium support entitlement. Keep pinned versions until confirmed; disable nonessential components only by approved change.
6. **Vendor version/source differences — SITE_OPERATOR, before launch.** Decide and test supported candidate/deployed versions for WooCommerce, Elementor, LiteSpeed and all other already enumerated source/version differences. Do not infer compatibility from a matching header. Rollback for a future approved change: guarded immutable-release restore; no vendor change in this revision.
7. **HPOS/WPForms — SITE_OPERATOR, before launch.** Obtain configured authority/edition plus the failed physical-schema evidence before approving migration, retention or cleanup decisions. Retain current configuration; no migration is authorized.
8. **Remaining normal runtime/provider/configuration wiring — SITE_OPERATOR/HOSTING_OPERATOR, before launch.** Complete the explicitly missing configuration fields above, normal cron/AS/update/cache wiring, owned-runner schedule and mail/provider/monitoring evidence within a separately approved bounded contract. Observed guarded hooks are retained as evidence, not upgraded to normal operation. Then rerun closed-world drift acceptance. No deploy or remediation execution begins here.

These gates describe remaining work; they do not turn missing evidence into a completed `CLASSIFIED_REMEDIATION_REQUIRED` result. The revision's specific PHP trust remediation is complete. No further trust-policy broadening is needed for the selected PHP target.

## Validation, invariants and cleanup

Before SSH, a fresh checkout of the executed commit passed the relevant offline suite in Docker with `--network none`. Tests cover every structured predicate and its final sanitized transaction record, root-safe/current-account/other-owner/writable/sticky parents, direct/multiple/relative symlinks, loop/outside/nonregular/TOCTOU targets, a rejected first candidate followed by an exclusively used safe second candidate, the three-candidate cap, independent diagnostic/schema outcomes, parser/sanitizer, cleanup/reverse unlock, accepted-fingerprint drift, PHP lint, bash syntax and isolated local SHORTINIT/configuration/schema tests. The accepted full fixture suite and metadata inventory were not repeated.

The new revision evidence test verifies all hashes and confirms that prior PARTIAL evidence remains unchanged, the runtime-hook observations are retained, and the absent schema/configuration cannot become a false PASS. Actual drift detector returns nonzero/FAIL acceptance: missing configured activation/configuration/schema and unresolved historical write. Old decisions are not silently relabeled approved. The raw runtime registrations above are reported separately from that configured-activation acceptance failure.

SSH count for revision 1: **1**. Acquisition order: cron-runner, runtime; release: runtime, cron. No retry or additional connection. Private task directory removed: true; locks released: true. No private MU source was transferred.

Pre/post server HEAD: `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`.
Pre/post marker SHA-256: `9d9dc4b2dbb8673ab0b82e933bf8d3aaf21eb117fcd68540867cae67d53c09cd`.
Pre/post complete component fingerprint: `733bfa9fd441497e9521b11ccf326ca7fe436fe329c902d8f0f974086a9dc531`.
Server clean-tree predicate and all ten pinned protection hashes unchanged. PHP/WP-CLI identities unchanged. No task-authorized business mutation or transport was executed; no scheduler/action queue, mail, payment, snapshot/restore or deployment was invoked. Schema DB read-only fingerprints were not obtained because isolation blocked the connection.

Deploy: NO. Production access: 0. **Production touched: NO**.

This revision supplements the prior report; it does not rewrite it. STOP after publication. No remediation, additional SSH, new task or deploy starts here.

## Final publication and validation

REVISION 1 of Task 2.71.6.1. Feature HEAD before: `e54227f697c55c76a6d3e4d66fe06df00de45fb6`. Feature HEAD after: `da426a1330538352b469607c368a549efec84427`. Push and exact remote HEAD verified; primary source working tree clean. Previous feature remains `9945a782e73c412cd9424d232b02edcda52abfea` and origin/staging remains `f6093c11d71ddc175ebf83fc69453c20aaca5239`.

Fresh-checkout relevant suite: PASS both before SSH on executed code `26790f08d203c3baae460a106f1148633740b8f4` and on final HEAD `da426a1330538352b469607c368a549efec84427`. Docker networking: none. Image raspitajse-data-readiness-2715 (sha256:c07fba030730d8cd085683d74a2b69afe551bb12ad8b652a5b7ab40a90b1d532). Ordinary/staged diff --check, exact commit show --check, PHP lint and bash syntax passed. The full accepted fixture suite and metadata inventory were not repeated. Disposable MariaDB emitted a MAC-discovery warning under network isolation; tests and cleanup passed.

Actual revised evidence drift exit: 1, FAIL acceptance. Successful local tests do not override the live schema record FAIL or historical write UNRESOLVED_WRITE. Report result remains PARTIAL, not a false PASS or a completed technical-remediation acceptance claim.

The helper runs as a task-private local copy adapting only repository location and dotted task-ID parsing; tracked helper remains unchanged. Its local staging header is unavailable by design. No helper WordPress call or SSH is made; the collected evidence above is authoritative.

## Exact changed files from revision baseline

- docs/parity/execution-2.71.6.1-r1.md
- docs/parity/runtime-2.71.6.1-r1-drift.json
- docs/parity/runtime-2.71.6.1-r1-drift.md
- docs/parity/runtime-2.71.6.1-r1-identity.json
- docs/parity/runtime-2.71.6.1-r1.json
- tools/parity/final-verification.py
- tools/parity/package.py
- tools/parity/resolver.py
- tools/parity/run-offline.sh
- tools/parity/test-resolver-diagnostics.py
- tools/parity/test-resolver.py
- tools/parity/test-revision-evidence.py
- tools/parity/transaction.py

## Immutable revision artifacts

- [Collected evidence](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/da426a1330538352b469607c368a549efec84427/docs/parity/runtime-2.71.6.1-r1.json)
- [Executed wrapper and source identity](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/da426a1330538352b469607c368a549efec84427/docs/parity/runtime-2.71.6.1-r1-identity.json)
- [Drift rejection](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/da426a1330538352b469607c368a549efec84427/docs/parity/runtime-2.71.6.1-r1-drift.json)
- [Evidence layers and numbered remaining gates](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/da426a1330538352b469607c368a549efec84427/docs/parity/execution-2.71.6.1-r1.md)

Previous report and historical evidence are preserved; no force-push or rewriting. Deploy: NO. Production access: 0. Production touched: NO. STOP after remote report verification.
