# Codex Execution Report

- Task: Zadatak 2.71.5.1 — Implementiraj i završi Production-data readiness
- Task ID: 2.71.5.1
- Result: PARTIAL
- Recorded at (UTC): 2026-12-01T17:38:20Z
- Source branch: feature/task-2.71.5-production-data-readiness
- Source HEAD: 2b7aa5208a06270538c1ff237b92b2738bd8fa5b
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

## Task report

## Outcome

PARTIAL: SOURCE_INVENTORY_COMPLETE_RUNTIME_GAP_DOCUMENTED

Task 2.71.5.1 implements the complete local scope of parent Task 2.71.5. Source inventory, deterministic fixtures, real WordPress/MariaDB import/verify/cleanup, negative tests and fresh-checkout validation are complete. The sole staging transaction did not produce the required sanitized runtime schema evidence: controller reason UNVERIFIED_RUNTIME_BOOTSTRAP. Consequently all staging model/schema activation and runtime SQL/transport counters remain UNVERIFIED_RUNTIME. This is not a PASS or a staging release authorization.

## Revisions and publication

- Task revision: codex-tasks 2c980cecc7ce8c9ef017fb7e6d1a25399b3175fd.
- Base: 8bba193a0c81813dc9d4c022f0fbe2b05f9640da.
- Feature: feature/task-2.71.5-production-data-readiness.
- Final local and verified remote HEAD: 2b7aa5208a06270538c1ff237b92b2738bd8fa5b.
- Source working tree clean: YES, including after fresh-checkout tests and before push.
- Remote staging before/after: f6093c11d71ddc175ebf83fc69453c20aaca5239.
- Previous release feature before/after: 8bba193a0c81813dc9d4c022f0fbe2b05f9640da.
- Only the new feature branch was pushed for code. No merge, previous feature modification, recovery push, staging/main/baseline update or deploy.
- Feature: https://github.com/vladimir-veljkovic-87/raspitajse-wp/tree/feature/task-2.71.5-production-data-readiness
- Exact code: https://github.com/vladimir-veljkovic-87/raspitajse-wp/commit/2b7aa5208a06270538c1ff237b92b2738bd8fa5b

## Exact changed files

All 11 files are new; no core/vendor/theme/application behavior was changed.

- docs/data/production-data-inventory.json
- docs/data/production-data-inventory.md
- tools/data-readiness/Dockerfile
- tools/data-readiness/bootstrap.php
- tools/data-readiness/cli.php
- tools/data-readiness/dataset.php
- tools/data-readiness/fixture.php
- tools/data-readiness/inventory.py
- tools/data-readiness/privacy.php
- tools/data-readiness/run-offline.sh
- tools/data-readiness/test.php

## Inventory and interface

17 sorted, source-anchored datasets: action_scheduler; applications; attachments; candidate_profiles; desired_positions; employer_profiles; jobs; messages; notifications_scheduler; options; packages_entitlements; posts_meta; terms; users_meta; woocommerce_operational; woocommerce_orders; wpforms_contact_spam.

Every entry includes physical storage, owner, keys/logical relations, lifecycle/source of truth, PUBLIC/INTERNAL/PII/SENSITIVE/SECRET classification as applicable, retention/anonymization requirements, necessity/regenerability, synthetic eligibility, cleanup order and orphan risk. Evidence identifies source paths/anchors with LF-normalized SHA-256 hashes; source bytes were not changed. The generator validates the exact JSON shape/content/order and current source anchors. Retention requirements are purpose-based, with no invented statutory duration. Secret option names/values and real data are absent.

Stable CLI: php tools/data-readiness/cli.php plan|import|verify|cleanup rs2715, only inside the explicitly prepared disposable local runtime. Fixed local socket/database/prefix, capability marker, strict namespace and nonblocking CLI lock. Production, staging, development and missing environment are rejected. No external wp-config.php is read. InnoDB transaction covers graph plus ownership ledger; interrupted uncommitted imports roll back. Existing imports are verified, not silently repaired. Cleanup checks exact marker+natural key+namespace, parent ownership, immutable child row hashes and non-task fingerprint before exact-primary-key deletion. No broad prefix deletion.

## Dataset

Dataset rs2715:v1, seed 2715. Natural graph keys are deterministic; DB sequence allocation is not asserted deterministic.

- 11 users: 8 candidates, 3 employers; disabled login password fields, no credentials exported.
- 8 candidate profiles and 3 employer profiles, reciprocal user/profile links.
- 5 taxonomy terms: one parent plus four selectable children; multiple 1-3 desired-position combinations.
- 18 jobs: 3 draft, 3 pending, 9 publish, 3 expired.
- 48 applications: 8 each submitted, under_review, shortlisted, interview, hired, rejected; distinct candidate/job pairs.
- 32 private-message posts: 8 thread roots and 24 replies, both participant roles.
- 1 zero-price structural product and 3 manual no-payment entitlements, explicit order_id=0.
- 1 attachment with explicit no-file mode; no copied/uploaded media.
- Fictional Unicode/long content, absent optional phone/address/CV fields, only example.invalid emails/URLs.

The harness uses actual WordPress data APIs and MariaDB, not solely stubs. It registers the source-derived storage types without activating vendor plugins and loads actual owned desired-position and application readers. No Woo checkout, paid order, subscription, vendor queue or full vendor activation is claimed. Existing owned behavioral regressions run independently. Action Scheduler, notifications, WPForms entries and Woo financial data are inventoried but never generated as business fixtures.

## Local verification

PASS: git diff --check HEAD^ HEAD, clean final source checkout, PHP lint for every new PHP file, Bash syntax, JSON parsing/stable manifest regeneration/source-anchor checks.
PASS: two full real WordPress/MariaDB rounds, each including injected import failure, rollback fingerprint equality, successful import+verify, second import idempotency, wrong-owner rejection, corrupted application relation rejection, non-task cleanup rejection, sentinel preservation, non-task drift rejection, generated-export PII rejection, cleanup and pre/post fingerprint equality.
PASS: separate CLI plan/import/verify/cleanup across independent PHP bootstraps.
PASS: explicit wrong namespace and production/staging/development/missing-environment rejection.
PASS: PII linter positive/negative cases, including public/private IPs, IPv6, non-reserved email/URL, authorization/key/payment patterns and absolute paths; fixture source plus generated display/meta exports checked.
PASS: candidate desired positions, employer job posting, candidate application tracking and private-message notification regression harnesses.
PASS: complete final suite repeated from fresh detached checkout of exact commit 2b7aa5208a06270538c1ff237b92b2738bd8fa5b, clean before and after.

Fresh-checkout pre-import and both post-cleanup row fingerprints:
e498c3c6769c15d6291835ce80df5f5585145430286a47d786d7ffbdd52677a0

Fingerprints cover all disposable database rows using primary keys and row hashes, including unrelated sentinel state. AUTO_INCREMENT counters can advance after rollback/cleanup and are explicitly excluded from the row-state contract. Fixture filesystem mutations: 0 (no-file mode and readonly source mount); DB installation/test fixtures exist only in the disposable container.

Docker image built from the committed Dockerfile using pinned official PHP base sha256:ab657f49471efd8ec265ce14ee20a855e19aee3f3ed3c55910528dab9fa3ffd8 and official Debian packages. Final built image manifest sha256:c07fba030730d8cd085683d74a2b69afe551bb12ad8b652a5b7ab40a90b1d532. MariaDB uses Unix socket only with skip-networking. Every fixture/regression run used Docker --network none; runner asserts loopback-only interfaces. Local HTTP/mail/scheduler/payment attempt counters: 0. Local actual and unexpected external transport: 0 by network isolation. Dependency downloads happened only during image preparation. MariaDB's missing-MAC warning is expected in this network-isolated environment.

## Single staging transaction and runtime limitation

Exactly one foreground SSH invocation through the authorized alias, binary LF stdin framing, one controller, no additional SSH or retry. Controller wrapper SHA-256 d75743af1e8f3320d861e975294f4c48a135d4a04a68a718edd96cdae4aece9c. Local PHP/Bash/Python syntax checks passed before connection.

Preflight confirmed exact staging realpath, regular non-symlink marker, marker value 8bba193a0c81813dc9d4c022f0fbe2b05f9640da, clean server repository at that release HEAD, no sampled concurrent Git/rsync/WP/PHP process, exact allowlisted MU inventory/hashes and no unclassified db/sunrise/advanced-cache drop-in. No production path/database was accessed.

MU SHA-256 evidence:
- elementor-safe-mode.php: cd9d7895d440e7105c476080d0c671ba52016f35bc5ec953dd8781f03029eaa9
- hostinger-auto-updates.php: 675bbe629bf844ca4d27e3793406a12cf95802c1f36e150fd87dff5cf83b9b8b
- raspitajse-candidate-desired-positions.php: 65a225ce0fee2b5e72f1e35fb339fba847f9b022059445591db939b8c5f8b493
- raspitajse-staging-action-scheduler-drop-guard.php: d2aa95755a299df70fc7d3c95af50bb252551be83c8ec440a7b70b49292e23a7
- raspitajse-staging-cron-recovery-guard.php: 521b79ebb60ef4dc2b5f33a41e6b3c654fd80d5aa91c787536ffd51b8d7fa6ec
- raspitajse-staging-mail-safety.php: cf1acae6dbbeb69adb5d3bb3a06bb14d7f45631d543d8d1df49f36088290d5c0

Cron-runner lock then runtime lock acquired nonblocking (2); held for the probe attempt; runtime then cron-runner released (2). Task-private guard SHA-256 d9c7d899ea9fd927c21e975395f3b1b7543745efbbfb28ea962d68ae3d77c0be passed server PHP lint. Its task-private directory was removed and absence confirmed.

One guarded WP-CLI bootstrap command was attempted, scoped to staging URL/path with regular plugins/themes skipped. Guard design disables persistent object-cache drop-in before loading, disables automatic updates/WP-Cron/external HTTP, substitutes an empty in-memory cron view, throws before SQL writes/unknown SQL or mail/HTTP/scheduler/payment operations, and only permits schema/type identifiers in output. No fixture command, update, cron runner, snapshot, restore, browser request or deploy was issued.

Controller returned UNVERIFIED_RUNTIME_BOOTSTRAP: WP-CLI did not yield exactly one successful sanitized evidence record (the controller treats a nonzero exit or missing/multiple records this way). Raw output/error details were not retained or published, so a more specific cause is not asserted. The surrounding SSH/controller completed with exit 0; this means cleanup completed, NOT that the WordPress runtime probe passed. SSH stderr was present and not displayed. No second connection was opened to investigate.

Runtime staging environment, table/column/index/type/taxonomy observations: UNVERIFIED_RUNTIME; none claimed confirmed. Runtime mutating/unknown SQL counts, WP HTTP API/interception/actual transport, mail/scheduler/payment counters: UNCONFIRMED because the evidence record is absent. No intentional staging DB/cache/business-file mutation command was issued, but measured runtime zero is not attested. In-memory bootstrap state is distinct from persistent cache writes. Do not read the local zero counters as staging measurements.

Final independently confirmed controller evidence: marker bytes unchanged; server Git HEAD and clean state unchanged; both locks released; task-private guard directory absent; deploy 0; production access 0. All 17 manifest entries retain UNVERIFIED_RUNTIME for semantic runtime confirmation, including HPOS authority, plugin CPT registration, meta population and edition-dependent WPForms storage. Source evidence and local tests remain complete.

## Safety and next boundary

Deploy: NO. Snapshot/restore: NO. Production access: 0. Production touched: NO.
Staging business mutations: none intentionally executed; aggregate runtime zero remains UNCONFIRMED, not fabricated.
No merge or Task 2.71.6 execution. Runtime activation of staging protections and the missing bounded schema attestation require separate successful evidence before any future staging deployment.

Report publication uses tools/codex-report.sh through a task-private local copy adapted only for the Windows repository mapping and full dotted task-ID parsing; tracked helper unchanged. This avoids extra SSH or a report-helper WordPress bootstrap. The report is a codex-reports-only commit and must never be merged into application branches.
