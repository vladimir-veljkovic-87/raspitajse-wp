# Codex Execution Report

- Task: Zadatak 2.71.6.1 — Završi runtime parity evidence i klasifikuj remediation — REVISION 2
- Task ID: 2.71.6.1
- Result: PARTIAL
- Recorded at (UTC): 2026-12-07T17:06:15Z
- Source branch: feature/task-2.71.6-vendor-configuration-parity
- Source HEAD: ba9a2d475bd255518641c94d5492ad5b2e0cf44b
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

## Task report

# Zadatak 2.71.6.1 — REVISION 2

Result: **PARTIAL — BLOCKED: ISOLATION_CORE_SET_EXTRA**.
The authorized attempt is finished. The collector rejected 13 included core
paths absent from the accepted manifest before opening a DB connection.
The exact predicate is preserved in both schema and outer controller records.
No second attempt or remote allowlist correction was made.

Specification: `3b50ab2f5146ec7a2887729ffb65b0e1a2f248bc`.
Feature: `feature/task-2.71.6-vendor-configuration-parity`.
Accepted HEAD: `da426a1330538352b469607c368a549efec84427`.
Executed local checker/controller commit: `d445193cef8538935f69af37303fb94e455b2434`.
Wrapper SHA-256: `66146173f8ded6927068b64178d3307c9b71a4c519e79cc9e86aa2a43a2681b1`.

[Previous REVISION 1 report, unchanged](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/ac2d03df97416ed7422b763707137910e48251ba/reports/20261205T213716Z-zadatak-2_71_6_1.md).

## Local implementation and tests

Structured isolation checks now distinguish all ten required predicates, with
a compatible boolean wrapper. Unknown/config/absolute paths yield only safe
categories, counts and opaque IDs. Known manifest core IDs can carry source
hashes. The accepted 45-file manifest and exact-set policy were not changed.
Source analysis is recorded in `revision2-isolation-analysis.md`; conditional
core paths are not treated as proof of the remote cause or permission to add files.

Before SSH, local and fresh-checkout suites passed in the existing Docker image
`raspitajse-data-readiness-2715` with `--network none`. The fresh checkout was
the exact executed commit above. Validation covered git diff/show checks,
Python tests, PHP lint, bash syntax, all ten isolation predicates, missing/extra
and changed-hash cases, component/drop-in exclusion, path/identity/symlink
rejection, sanitized output, final-controller propagation, zero diagnostic
execution, single collector, lock/preflight/cleanup/TOCTOU branches, accepted
component-fingerprint drift and real local SHORTINIT/schema/config fixtures.
Real failure records proved no DB connection and SQL 0/0/0. The relevant
17-model local schema tests passed. The full fixture lifecycle suite was not
repeated and no staging fixture was created.

Docker was initially stopped; the first local command could not connect to its
named pipe. Starting the existing Docker Desktop resolved this local issue.
No system DNS, server configuration or test safety policy was changed.

## One remote attempt and precise result

SSH transactions: **1**. Direct PHP schema attempts: **1**. WP-CLI/MU diagnostic
attempts: **0**. New metadata inventory: **0**. Private source transfers: **0**.
The accepted 39-component fingerprint was revalidated before and after.

The fixed proven PHP target passed the unchanged resolver policy: HOST_PHP,
ROOT owner, regular executable, permissions 0755, zero symlinks, non-sticky.
SHA-256: `e2515b44d580fcd159b33e009cafbeaec744b25d89add2be3130f48e2928728a`.
PHP reports 8.2.36; pre/post identity checks passed. No three-candidate discovery
was repeated. Canonical WP-CLI trust and observed MU hooks are accepted only
from REVISION 1, not remeasured here. The revision-2 field
`diagnostic_entrypoint_regular=false` means skipped discovery, not a new
assertion that the WP-CLI executable is unsafe.

Schema record: PARTIAL, phase SHORTINIT, reason ISOLATION_CORE_SET_EXTRA,
category UNAPPROVED_CORE, count 13. Unknown paths are represented by opaque
component IDs in `runtime-2.71.6.1-r2.json`; no path names or file contents were
exported. This proves an included-set mismatch, not the identity, provenance,
safety or optional nature of those files. No automatic acceptance occurred.

Database connected: **false**. SQL read/mutating/unknown: **0/0/0**.
Configuration collection: **not reached**. Historical write:
**UNRESOLVED_WRITE**, diagnostic reason NOT_RUN_REVISION2.
No scheduler, queue, mail, payment, deploy or snapshot/restore was invoked.
The schema rejection does not return HTTP/mail/scheduler/payment counters;
absent counters are not claimed as measured zero or independent packet capture.
Transport APIs were disabled in the collector process; no external request was
intentionally issued. SSH transport exit code was 0; stderr was present and
was not printed or stored as raw text. The schema child stderr was empty and
its single structured evidence record passed sanitization/hash checks.

## Configuration and schema evidence limits

| Area | REVISION 2 evidence |
| --- | --- |
| Environment/core | Staging environment guard passed before isolation; accepted source 7.1.5 / DB code 61833; DB runtime option not observed |
| PHP | 8.2.36; mysqli/OpenSSL/cURL/mbstring present; normal ini display/log errors false |
| Plugin/network activation and parent/child theme | NOT_OBSERVED; no configuration SQL reached |
| DB engine/version/charset/collation/sql mode | NOT_OBSERVED; no connection |
| Cache/drop-in | Fingerprints unchanged; persistent drop-in excluded by probe; normal behavior not observed |
| Cron/Action Scheduler/mail/update hooks | Prior R1 observations retained; no new diagnostic or functional execution |
| Owned runner | File hash unchanged; CRONTAB_UNAVAILABLE; runner not invoked |
| HTTP policy/debug/monitoring/secret wiring | Normal WordPress configuration NOT_OBSERVED; no values exposed |
| Filesystem | Content/MU/uploads present, account-writable, not group/world writable |
| Web | Static .htaccess fingerprint unchanged; no HTTP/browser probe |
| HPOS/WPForms | Configured authority/storage not observed |

All 17 physical models remain NOT_OBSERVED remotely in this revision:
action_scheduler, applications, attachments, candidate_profiles,
desired_positions, employer_profiles, jobs, messages, notifications_scheduler,
options, packages_entitlements, posts_meta, terms, users_meta,
woocommerce_operational, woocommerce_orders, wpforms_contact_spam.
Local synthetic schema success is not staging schema evidence.

The actual local drift detector returned **FAIL / exit 1** for parent acceptance,
including SCHEMA_GAP and UNRESOLVED_OR_UNEXPECTED_WRITE, as archived in the
revision-2 drift JSON/Markdown. Existing missing activation/configuration and
vendor decisions were not relabeled approved. This is an acceptance failure,
not evidence of a new staging mutation. Parent parity remains PARTIAL.

## Remaining gates, owners and boundaries

1. **Core-set mismatch — SITE_OPERATOR, before collector/runtime/deploy approval.**
   Review the 13 opaque extras under a separately authorized source-identity
   contract; prove source origin/hash and the intended SHORTINIT policy before
   any manifest change. Retain the rejecting guard; do not retry this transaction.
2. **Historical MU write — SITE_OPERATOR, before normal runtime/deploy.** Keep
   the write blocked until separately approved operation/table/callsite evidence
   classifies it. No write execution/emulation is authorized.
3. **Preview-domain MU — HOSTING_OPERATOR, before launch.** Review/disable by
   approved change; rollback to pinned source. No change here.
4. **Deployed MU tests — SITE_OPERATOR, before launch.** Review/remove only via
   approved release; rollback to pinned payload. No removal here.
5. **License/update entitlement — SITE_OPERATOR/HOSTING_OPERATOR, before launch.**
   OPERATOR_CONFIRMATION_REQUIRED for every previously listed unverified vendor:
   provenance, use rights, entitlement owner and update channel, without keys.
   Keep pinned versions; any disable requires its own approved plan.
6. **Vendor/version drift — SITE_OPERATOR, before launch.** Explicit compatibility
   decisions for WooCommerce, Elementor, LiteSpeed and other recorded differences;
   rollback through a future guarded immutable-release restore.
7. **HPOS/WPForms/schema — SITE_OPERATOR, before migration or launch.** Obtain
   configured authority/edition and all 17 physical models; retain current state.
8. **Operational configuration/providers — SITE_OPERATOR/HOSTING_OPERATOR, before
   launch.** Complete remaining normal activation/cache/cron/mail/monitoring and
   runner-schedule evidence under a separate bounded contract. Prior hook
   registration does not establish normal operation or deliverability.

## Invariants and cleanup

Acquired locks: CRON then RUNTIME; released RUNTIME then CRON.
Task-private directory removed: true. Locks released: true.
Marker/server HEAD before and after: `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`.
Marker SHA-256: `9d9dc4b2dbb8673ab0b82e933bf8d3aaf21eb117fcd68540867cae67d53c09cd`.
Component fingerprint before/after:
`733bfa9fd441497e9521b11ccf326ca7fe436fe329c902d8f0f974086a9dc531`.
Clean server Git state and all ten protection hashes unchanged. No staging
file/configuration/business mutation was performed. DB fingerprints were not
obtained because the connection was refused before schema collection.

Deploy: NO. Production access: 0. **Production touched: NO**.
No remediation or additional SSH is authorized by this report. STOP after publication.

## Final Git and publication evidence

Feature remote HEAD: ba9a2d475bd255518641c94d5492ad5b2e0cf44b.
Working tree: clean. Final fresh-checkout offline suite: PASS in Docker --network none.
Origin/staging unchanged: f6093c11d71ddc175ebf83fc69453c20aaca5239.
Origin/codex-tasks unchanged: 3b50ab2f5146ec7a2887729ffb65b0e1a2f248bc.
No core/vendor file or accepted core manifest changed. Previous revision evidence is unchanged.

Changed files against accepted feature baseline:

- docs/parity/execution-2.71.6.1-r2.md
- docs/parity/revision2-isolation-analysis.md
- docs/parity/runtime-2.71.6.1-r2-drift.json
- docs/parity/runtime-2.71.6.1-r2-drift.md
- docs/parity/runtime-2.71.6.1-r2-identity.json
- docs/parity/runtime-2.71.6.1-r2.json
- tools/data-readiness/schema-cli.php
- tools/data-readiness/schema-isolation.php
- tools/data-readiness/test-schema-isolation.php
- tools/parity/final-verification.py
- tools/parity/package.py
- tools/parity/run-offline.sh
- tools/parity/test-collector.py
- tools/parity/test-isolation-revision2.py
- tools/parity/test-revision2-evidence.py
- tools/parity/test-schema-record.py
- tools/parity/transaction.py

Final fresh-checkout test log SHA-256: f26a758daa608da89cb4cb52f5c9537a6c442281b7c66f06a3eaa9eeb8dfc44b.
