# Codex Execution Report

- Task: Zadatak 2.71.5.6 — Klasifikuj dodatni MU plugin i završi izolovani schema attestation
- Task ID: 2.71.5.6
- Result: PARTIAL
- Recorded at (UTC): 2026-12-04T15:46:46Z
- Source branch: feature/task-2.71.5-production-data-readiness
- Source HEAD: 1cc54f8f4786923a132391c15ce60f433ca6f46e
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

## Task report

## Outcome

PARTIAL — BLOCKED: PREFLIGHT_ATTESTOR_ISOLATION_CONTRACT.

The task has a locally demonstrable conflict between its mandatory isolation condition and its instruction to reuse the accepted minimal attestor. It requires that the schema process include no wp-settings.php, while the accepted SHORTINIT attestor uses that core bootstrap file. SHORTINIT stops execution inside wp-settings.php before the MU/plugin/theme loader; it does not prevent including wp-settings.php itself.

No SSH connection was opened: the required local isolation PASS cannot be established for the existing attestor under the literal new requirement. This is not a remote MU classification result, not a vendor-parity blocker, and not an assertion that the existing component-free SHORTINIT implementation is unsafe. It is an unmet task-specific prerequisite. No unknown MU was inspected, loaded, changed, accepted as runtime-safe or added to the protection allowlist.

The repository rules require stopping for review when the exact safety contract cannot be preserved. The restriction was not silently relaxed and configuration loading was not replaced by an improvised parser, copied configuration or alternate credentials interface.

## Exact local evidence

At feature HEAD 1cc54f8f4786923a132391c15ce60f433ca6f46e:

- tools/data-readiness/schema-cli.php:66 explicitly requires core wp-settings.php in its local-test branch.
- The staging branch requires the exact staging configuration internally and expects the same SHORTINIT core initialization; no staging configuration was read, displayed or copied in this task.
- The accepted locally generated docs/data/minimal-bootstrap-source.json includes wp-settings.php. This manifest was produced by get_included_files() during the accepted real local bootstrap, not guessed from a filename.
- Its LF-normalized SHA-256 is 2e3185ee44bcdd9d9c4bef8ce4891827711dec2b5d5d4c08c951738ccef51f8d. Recomputed locally and matched in this task.
- The current CLI inclusion guard rejects component files but does not reject core wp-settings.php, consistently with the earlier accepted contract.
- New task prerequisite: no wp-settings.php included. Existing attestor satisfies that prerequisite: false.

The existing fixture/schema/parser tests accepted from 2.71.5.4/2.71.5.5 cannot prove this newly added and incompatible exclusion. Removing wp-settings.php from the inclusion manifest or merely reporting isolation=true would falsify the evidence and was not done.

## Required contract clarification

Resolve one of these before a new runtime attempt:

1. Permit the core wp-settings.php SHORTINIT segment while continuing to forbid all MU/plugin/theme/drop-in loading and all disallowed SQL/transports; or
2. Specify a distinct configuration/database bootstrap that never includes wp-settings.php, including the permitted method for obtaining staging connection configuration without exposing or copying it, and require new isolated validation for that bootstrap.

No choice was assumed or executed. The pending extra-MU classification and all its regular-file/ownership/permission/size/token/privacy/TOCTOU checks remain required under a consistent task contract. This report does not waive them.

## Git and scope

- Task branch revision: codex-tasks 62fd7a7889d4fd605438efdfb2ee9ecbb6328358.
- Active task: tasks/current.md, 2.71.5.6.
- Feature: feature/task-2.71.5-production-data-readiness.
- Feature HEAD before/after, local and remote: 1cc54f8f4786923a132391c15ce60f433ca6f46e.
- Working tree clean: YES.
- Source changed files: NONE. Source commits/pushes: NONE.
- Remote staging ref: f6093c11d71ddc175ebf83fc69453c20aaca5239, read-only confirmation only.
- Expected deployed marker/server HEAD remains 8bba193a0c81813dc9d4c022f0fbe2b05f9640da; it was not remotely rechecked in this task.
- Main, staging, baseline and recovery refs were not changed.

## Tests and accepted reports

- PASS: local source/accepted inclusion-manifest inspection and SHA-256 equality for wp-settings.php.
- PASS: ordinary git diff --check, clean source tree, expected local/remote feature HEAD.
- BLOCKED: new attestor isolation contract before any remote operation.
- SKIPPED: new classifier implementation and classifier/isolation/cleanup/fresh-checkout test suite, because the bootstrap contract requires review first; no source changes were made that would need a new regression run.
- Not repeated: full fixture/regression suite, as directed by this task.

Accepted earlier local results remain historical PASS, not a PASS for the new isolation requirement: 2.71.5.1 dd62191935fdfa3a11644832360110d60267ccb4; 2.71.5.4 e3178ccfd4d36ad20c3e8bef8430220b8f3c20ae; 2.71.5.5 e5af546f14bc45d9ed57329dad0d92e9daf7505d. Other retained references: 2.71.5.3 350efb87a0b6dc2e2d6782aebb8c180bfcf7d2d3; conditional runtime reference 2.71.4.1 6abc8138afc9075989390c5450c199927e18bddc. No old runtime result is represented as a new observation.

## Preflight/isolation and transaction status

| Status | This execution |
| --- | --- |
| local accepted bootstrap excludes wp-settings.php | false |
| attestor_isolation_match under new contract | false, local prerequisite |
| staging_realpath_match | NOT_EVALUATED |
| marker_regular / marker_match | NOT_EVALUATED |
| server_head_match / server_tree_clean | NOT_EVALUATED |
| concurrent_process_absent | NOT_EVALUATED |
| mu_known_inventory_match | NOT_EVALUATED |
| mu_extra_count | NOT_OBSERVED |
| mu_extra_classification | NOT_PERFORMED |
| protection/drop-in/source fingerprint match | NOT_EVALUATED |
| mu_inventory_unchanged | NOT_EVALUATED |
| SSH count | 0 |
| attestor count | 0 |
| valid remote schema evidence records | 0 |
| remote task-private directory created | false |
| locks acquired | 0 |

Required lock order would be cron-runner then runtime, release runtime then cron-runner; no lock was opened or held in this execution, so no release or remote cleanup was needed. No remote file was created. Marker/Git/MU/protection/DB pre/post invariants were not remeasured, and no claim of current runtime equality is made.

Task-issued staging SQL reads/mutations/unknown queries: 0/0/0 because no connection or bootstrap occurred; these are operation counts, not a measured WordPress SQL trace. Task staging HTTP/mail/scheduler/payment calls: 0/0/0/0. No business counts, namespace buckets, schema relations or DB fingerprints were obtained.

## All 17 model dispositions

All current schema/data results remain unverified. Candidate source and lifecycle/retention/anonymization/cleanup retain accepted local evidence. Historical parity values below require current binding; they are not fresh remote verification. No model receives NOT_APPLICABLE merely because attestation was not run.

| Model | Candidate source | Current deployed source | Physical table/column/index/relation observation | Data readiness | Historical parity disposition |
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

## Handoff and safety

Known Action Scheduler/WooCommerce operational/orders/registration differences remain DIFFERENT_HANDOFF_2_71_6. HPOS authority and WPForms edition remain PARITY_HANDOFF_2_71_6. The prior blocked MU write remains UNRESOLVED_WRITE_ATTEMPT; it was not repeated or emulated. Extra MU identity/content/risk classification is unknown in this task; the earlier inventory mismatch is not permission to guess its name or purpose. UNKNOWN_MU_HANDOFF_2_71_6 cannot yet be awarded because its static classification and new isolation criteria have not passed.

Deploy: NO.
Runtime business mutation: 0.
Production access: 0.
Production touched: NO.

No SSH, staging/config/DB access, WordPress bootstrap, deploy, snapshot/restore, queue runner, fixture operation, mail/payment or production operation. No rollback required. Runtime activation of staging protections is not newly confirmed and remains a prerequisite for future staging deployment.

Exactly one report-only commit is published through tools/codex-report.sh using the existing task-private local helper adaptation (Windows repository root and dotted task-ID parsing only). Tracked helper/source remain unchanged. Exact remote report commit/public availability and unchanged clean feature HEAD are verified after publication.

STOP after publication and remote confirmation. 2.71.5 remains open; 2.71.6 is not executed or authorized by this result.
