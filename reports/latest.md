# Codex Execution Report

- Task: Zadatak 2.71.5.5 — Razreši preflight i izvrši završni read-only schema attestation
- Task ID: 2.71.5.5
- Result: PARTIAL
- Recorded at (UTC): 2026-12-04T15:25:56Z
- Source branch: feature/task-2.71.5-production-data-readiness
- Source HEAD: 1cc54f8f4786923a132391c15ce60f433ca6f46e
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

## Task report

## Outcome

PARTIAL — BLOCKED: PREFLIGHT_MU_INVENTORY_MATCH.

The single authorized transaction established the specific safety blocker that was not identified in 2.71.5.4: mu_inventory_match=false and unknown_component_absent=false. The observed top-level PHP MU inventory contains at least one name outside the accepted allowlist. The evidence does not identify that name or its contents, and no claim about its purpose or safety is made. This is not a candidate/deployed WooCommerce or Action Scheduler byte-parity failure. No unknown MU was loaded or modified.

Attestor started: false. Attestor count: 0. The controller correctly stopped before PHP/WordPress/config/DB bootstrap or task-private directory creation. A second SSH connection was not opened. Physical schema and current data readiness remain unverified for all 17 models; 2.71.5 is not closed and 2.71.6 is not authorized by this outcome.

## Source and task identity

- Task contract: codex-tasks cc6f5d8462cda8b72941b45b2c5cd8e252ae3d7b; tasks/current.md = 2.71.5.5.
- Feature branch: feature/task-2.71.5-production-data-readiness.
- HEAD before: 7d036ed1f27e5f28dc2cf412940e564814e075e8.
- HEAD after / verified remote HEAD: 1cc54f8f4786923a132391c15ce60f433ca6f46e.
- Exact changed file: tools/data-readiness/schema-transaction.py.
- Commit: data: expose individual schema preflight predicates.
- Clean source working tree: YES before push and report publication.
- origin/staging before/after: f6093c11d71ddc175ebf83fc69453c20aaca5239.
- Expected and observed server HEAD/marker: 8bba193a0c81813dc9d4c022f0fbe2b05f9640da; server tree clean.
- No attestor, inventory, fixture, core, vendor, protection or staging code was changed.

## Minimal correction and accepted evidence

The repo-owned controller had a real diagnostic defect: distinct preflight failures collapsed into SERVER_PREFLIGHT_MISMATCH. It now records each predicate separately, uses NOT_EVALUATED for checks skipped after an earlier blocker, emits an exact failing predicate, and records safe component/hash diagnostics when a file-hash check fails. Unhandled operational failures have phase-specific codes. The private-directory task ID was advanced and deployed-manifest file permissions are explicitly 0600.

The parser now classifies invalid UTF-8/non-object JSON safely. The controller independently validates all 17 model statuses, explicit zero mutation/unknown/transport counters and available DB bucket invariants before accepting a PASS record. These changes do not alter the accepted schema attestor.

Known vendor differences were not previously compared against candidate vendor hashes: historical deployed hashes are revalidated separately. That boundary is preserved; no safety hash is replaced with an unverified value. Known vendor parity mismatch is permitted in the model parity disposition and tested as compatible with a complete data-readiness result. Unknown MU inventory remains a mandatory stop.

Accepted without rerunning the full suite: 2.71.5.1 report dd62191935fdfa3a11644832360110d60267ccb4 and 2.71.5.4 report e3178ccfd4d36ad20c3e8bef8430220b8f3c20ae (inventory, 17 contracts, SQL guard, privacy, isolated real MariaDB, fixture regressions and clean fresh checkout). Read 2.71.5.3 report 350efb87a0b6dc2e2d6782aebb8c180bfcf7d2d3 and conditional runtime reference 2.71.4.1 report 6abc8138afc9075989390c5450c199927e18bddc.

## Relevant offline verification

- PASS: Python syntax/AST check, ordinary git diff --check and commit diff check.
- PASS: every named predicate in success, false and exception cases; exact failing predicate/reason is preserved without exception text.
- PASS: each predicate failure through orchestration prevents attestor execution and still reaches cleanup/reverse unlock.
- PASS: success and failures at both locks, preflight, private preparation, attestor, postcheck, cleanup and unlock; real local nonblocking flock-busy/release test.
- PASS: JSON/parser success, empty/malformed/invalid-UTF8/non-object/duplicate/tampered evidence and stderr rejection.
- PASS: all-17 semantic PASS with DIFFERENT_HANDOFF_2_71_6; incomplete evidence/nonzero exit/mutating SQL/transport and changed DB bucket state rejected appropriately.
- PASS: generated wrapper bash -n and LF-only byte check.
- PASS: relevant checks repeated from fresh clean Linux checkout of exact commit 1cc54f8f4786923a132391c15ce60f433ca6f46e; working tree remained clean.
- PASS: single remote structured evidence SHA-256 verified offline after SSH.

All new tests used the existing Docker image raspitajse-data-readiness-2715 with --network none. No new DB fixture run or full regression suite was repeated. No dependency download, local configuration change or staging test mutation was required.

## Individual remote predicates

NOT_EVALUATED means the controller stopped at the earlier safety blocker; it is not a false assertion or a PASS.

| Predicate/status | Observed result |
| --- | --- |
| staging_realpath_match | True |
| marker_regular | True |
| marker_match | True |
| server_head_match | True |
| server_tree_clean | True |
| concurrent_process_absent | True |
| mu_inventory_match | False |
| dropin_inventory_match | NOT_EVALUATED |
| protection_fingerprint_match | NOT_EVALUATED |
| known_deployed_source_revalidated | NOT_EVALUATED |
| unknown_component_absent | False |
| core_fingerprint_match | NOT_EVALUATED |
| locks_acquired | True |
| attestor_started | False |
| attestor_count | 0 |
| task_private_removed | True |
| locks_released | True |

## Transaction counters and invariants

- SSH count: exactly 1; foreground authorized alias and bash --noprofile --norc -s. No retry, extra SSH, background lock holder or browser request.
- Lock acquisition: CRON then RUNTIME, each once nonblocking. Release: RUNTIME then CRON. Lock files were not removed.
- Marker: exact expected value checked, regular/non-symlink; pre/post bytes unchanged=true.
- Server Git: exact expected HEAD and clean tree checked; pre/post unchanged=true.
- No sampled concurrent Git/rsync/WP/PHP process at preflight.
- MU inventory mismatch and unknown MU presence are established. Drop-in/protection/source/core hash binding was not reached; no new protection/source fingerprint is claimed.
- The 2.71.4.1 runtime environment/WP 7.1.5/DB 61833/protection evidence cannot be newly bound because the complete safety preflight did not pass.
- Task-private directory was never created; task_private_removed=true. Both locks released=true.
- Valid sanitized controller records: exactly 1; valid schema records: 0 because attestor never started.
- SQL: task-issued read/mutating/unknown queries 0/0/0 by attestor invocation count; not a measured WordPress SQL trace.
- Task HTTP/mail/scheduler/payment calls: 0/0/0/0. No PHP or WordPress bootstrap was started remotely by the task.
- DB read-only fingerprint and namespace buckets: NOT_REACHED; no database row-state equivalence claim.
- Existing shell startup warning matched DOCUMENTED_NEXPORT_SHAPE. Stderr SHA-256 0297fb3ca5d5bc9209e71b4b2ecea96624a9fa0921b8d1fd5a39e15ab5efe221. No raw process arguments/configuration/SQL/PII/secret values were displayed or reported.

## All 17 model statuses

Candidate source status is accepted from the unchanged 2.71.5.4 inventory. Current deployed source binding and physical table/column/index/relation observations were not reached. Lifecycle/retention/anonymization/cleanup evidence remains ACCEPTED_LOCAL_2_71_5_1. No model is declared NOT_APPLICABLE because the safety gate failed.

| Model | Candidate source | Current deployed source | Physical schema/relations | Data readiness | Known parity disposition, pending current binding |
| --- | --- | --- | --- | --- | --- |
| action_scheduler | ACCEPTED_LOCAL | NOT_REVALIDATED | NOT_REACHED | UNVERIFIED_DATA_READINESS | DIFFERENT_HANDOFF_2_71_6 |
| applications | ACCEPTED_LOCAL | NOT_REVALIDATED | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH |
| attachments | ACCEPTED_LOCAL | NOT_REVALIDATED | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH |
| candidate_profiles | ACCEPTED_LOCAL | NOT_REVALIDATED | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH |
| desired_positions | ACCEPTED_LOCAL | NOT_REVALIDATED | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH |
| employer_profiles | ACCEPTED_LOCAL | NOT_REVALIDATED | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH |
| jobs | ACCEPTED_LOCAL | NOT_REVALIDATED | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH |
| messages | ACCEPTED_LOCAL | NOT_REVALIDATED | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH |
| notifications_scheduler | ACCEPTED_LOCAL | NOT_REVALIDATED | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH |
| options | ACCEPTED_LOCAL | NOT_REVALIDATED | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH |
| packages_entitlements | ACCEPTED_LOCAL | NOT_REVALIDATED | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH |
| posts_meta | ACCEPTED_LOCAL | NOT_REVALIDATED | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH |
| terms | ACCEPTED_LOCAL | NOT_REVALIDATED | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH |
| users_meta | ACCEPTED_LOCAL | NOT_REVALIDATED | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH |
| woocommerce_operational | ACCEPTED_LOCAL | NOT_REVALIDATED | NOT_REACHED | UNVERIFIED_DATA_READINESS | DIFFERENT_HANDOFF_2_71_6 |
| woocommerce_orders | ACCEPTED_LOCAL | NOT_REVALIDATED | NOT_REACHED | UNVERIFIED_DATA_READINESS | DIFFERENT_HANDOFF_2_71_6 |
| wpforms_contact_spam | ACCEPTED_LOCAL | NOT_REVALIDATED | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH |

## Parity and diagnostic handoff

- Action Scheduler, WooCommerce operational, WooCommerce orders and WooCommerce registrations retain known DIFFERENT_HANDOFF_2_71_6 source differences; those were not the safety blocker. Exact historical hashes remain in the unchanged deployed-source manifest and accepted 2.71.5.3/2.71.5.4 reports.
- HPOS authority and WPForms edition remain PARITY_HANDOFF_2_71_6; no activation/configuration state is invented.
- Prior blocked MU write remains UNRESOLVED_WRITE_ATTEMPT. The earlier record proves one rejected mutation at MU_HOOKS, but does not identify its statement/caller. It was not repeated, allowed or emulated.
- The newly identified MU inventory discrepancy must be classified against the accepted allowlist in a separately authorized task before another attestation. This execution neither reads unknown MU contents nor authorizes removal, activation or bypass.

## Sanitized evidence

```json
{"attestor_count":0,"attestor_started":false,"blocked_mu_write_classification":"UNRESOLVED_WRITE_ATTEMPT","concurrent_process_absent":true,"core_fingerprint_match":"NOT_EVALUATED","deploy":0,"dropin_inventory_match":"NOT_EVALUATED","evidence_sha256":"9dd2c9021fc95e81412b881e1439a0e68cea7c30eb3e40601aac745b4aaec625","failing_predicate":"MU_INVENTORY_MATCH","git_unchanged":true,"known_deployed_source_revalidated":"NOT_EVALUATED","lock_order":["CRON","RUNTIME"],"locks_acquired":true,"locks_released":true,"marker_before":"8bba193a0c81813dc9d4c022f0fbe2b05f9640da","marker_match":true,"marker_regular":true,"marker_unchanged":true,"mu_inventory_match":false,"production_access":0,"protection_fingerprint_match":"NOT_EVALUATED","reason":"PREFLIGHT_MU_INVENTORY_MATCH","release_order":["RUNTIME","CRON"],"server_head_before":"8bba193a0c81813dc9d4c022f0fbe2b05f9640da","server_head_match":true,"server_tree_clean":true,"ssh_count":1,"staging_realpath_match":true,"task_private_removed":true,"unknown_component_absent":false}
```

Artifact SHA-256:
- precommit-tests.log: 3c2511aaeecba8ea9bfe74c9268c6005fa47ca177ba932bcd1f1fec31b45eb46
- fresh-tests.log: 20be91c239faccf22e6694fb7c7d0f6ec5d82fd32d493e83a2387ec549908157
- wrapper.sh: 0f799a96ae03a034f88a029f8e4c1c64550204dcc6a92e9ad941801585e58819
- safe-evidence.log: cf8ad6bee6242823a11aaea9e27be315d14de0ec93727f2927b388aa5b14cbc9

## Publication, safety and stop

Exactly one report is published to codex-reports through tools/codex-report.sh using its task-private local copy with only Windows repository mapping and dotted task-ID parsing adapted. The tracked helper is unchanged; it does not connect to staging or perform a WordPress bootstrap locally. Exact remote report/source commits, public report availability and clean source worktree are verified after publication.

Deploy: NO.
Runtime business mutation: 0.
Production access: 0.
Production touched: NO.

No deploy, snapshot/restore, checkout, update, cron/queue runner, fixture import/cleanup, mail/payment or production operation occurred. No staging application/config/DB mutation, unknown MU modification or safety-guard bypass. No rollback needed. Main, staging, immutable baselines and recovery refs remain untouched. Runtime confirmation of staging protections is not newly established and remains required before a future staging deploy.

STOP after report publication and remote confirmation. This BLOCKED outcome does not close 2.71.5 and does not permit execution of 2.71.6.
