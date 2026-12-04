# Codex Execution Report

- Task: Zadatak 2.71.5.4 — Zatvori data-readiness bez mutirajućeg WordPress bootstrap-a
- Task ID: 2.71.5.4
- Result: PARTIAL
- Recorded at (UTC): 2026-12-04T08:48:47Z
- Source branch: feature/task-2.71.5-production-data-readiness
- Source HEAD: 7d036ed1f27e5f28dc2cf412940e564814e075e8
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

## Task report

## Outcome

PARTIAL — BLOCKED: SERVER_PREFLIGHT_MISMATCH.

Local implementation and offline/fresh-checkout validation PASS. The single authorized SSH transaction stopped during preflight, before creating a task-private directory or invoking the schema attestor. Attestor count is 0. No new staging physical-schema evidence exists; all 17 current data-readiness statuses remain UNVERIFIED_DATA_READINESS. This does not close 2.71.5 and does not authorize starting 2.71.6.

The controller emitted the prescribed SERVER_PREFLIGHT_MISMATCH reason but did not emit the individual failing predicate. The exact lower-level mismatch (server HEAD/clean-state, concurrent process, MU/drop-in inventory or file identity) cannot be distinguished from the retained evidence. No second SSH connection was opened to investigate. No unsupported claim of a specific changed component is made.

## Git and scope

- Task contract: origin/codex-tasks 01570c86c873ded1bf16c080198fac33340a536d, tasks/current.md = 2.71.5.4.
- Feature branch: feature/task-2.71.5-production-data-readiness.
- Feature HEAD before: 2b7aa5208a06270538c1ff237b92b2738bd8fa5b.
- Feature HEAD after / verified remote HEAD: 7d036ed1f27e5f28dc2cf412940e564814e075e8.
- Commit: data: attest physical schema without component bootstrap.
- Working tree clean: YES before report publication; exact HEAD checked before push.
- origin/staging before/after: f6093c11d71ddc175ebf83fc69453c20aaca5239.
- Expected deployed marker/server HEAD: 8bba193a0c81813dc9d4c022f0fbe2b05f9640da.
- Only docs/data/ and tools/data-readiness/ changed. No vendor/core/protection files changed. No merge, staging/main/baseline/recovery push or deploy.

Exact changed files:
- docs/data/deployed-source-8bba.json
- docs/data/minimal-bootstrap-source.json
- docs/data/production-data-inventory.json
- docs/data/production-data-inventory.md
- docs/data/schema-attestation.md
- tools/data-readiness/inventory.py
- tools/data-readiness/run-schema-offline.sh
- tools/data-readiness/schema-attestor.php
- tools/data-readiness/schema-cli.php
- tools/data-readiness/schema-contract.php
- tools/data-readiness/schema-package.py
- tools/data-readiness/schema-test.php
- tools/data-readiness/schema-transaction.py

## Implementation and local validation

The generated manifest independently records candidate_source_hash, deployed_source_hash, runtime_schema_observation, parity_status and data_readiness_status. Historical deployed source identities are bound to report 2.71.5.3 and must be revalidated before use. Byte mismatch proves neither activation nor incompatibility.

The new schema CLI uses SHORTINIT with a deferred wpdb object; the parent constructor and its implicit SET queries are never invoked. Persistent/advanced cache is disabled, content directory is pinned, multisite/drop-ins/maintenance are rejected, and no MU/plugin/theme is loaded. Only after environment validation does mysqli connect without init SQL. Exact generated read-only statement membership is checked before execution. No config contents, connection values, SQL, table prefix, business values or exact business counts are output. These properties were exercised in the local disposable DB; the CLI was not invoked on staging.

- PASS: ordinary git diff --check, staged diff check, and fresh-checkout git diff --check HEAD^ HEAD.
- PASS: PHP lint of all new PHP files; existing suite also linted all data-readiness PHP.
- PASS: bash syntax for the new suite and generated foreground wrapper.
- PASS: source-anchored deterministic generator/inventory check.
- PASS: all 17 complete-schema contracts; missing required table, column and primary index for each model; unique constraint rejection; compound primary key checking; duplicate model rejection.
- PASS: mismatched and absent source handoff independently preserve data readiness where schema is complete.
- PASS: exact SQL allowlist and write/multistatement/comment/unknown-read rejection before execution.
- PASS: PII/secret sanitizer, deterministic JSON, missing/malformed/duplicate/tampered evidence rejection.
- PASS: all injected controller success/failure cleanup branches; nonblocking busy-lock rejection using real local flock handles; reverse unlock even when runtime-unlock simulation fails.
- PASS: real isolated MariaDB schema, minimal SHORTINIT connection, all 17 model results, zero mutating/unknown SQL, bucket stability and synthetic-value non-disclosure.
- PASS: task-private local DB/process/file cleanup.
- PASS: full existing fixture suite rerun, including two import/idempotency/cleanup rounds, interrupted import rollback, wrong namespace/owner, non-task cleanup rejection, sentinel preservation, corrupt relation/non-task drift and generated-export privacy rejection.
- PASS: offline product regressions for candidate desired positions, employer job posting, candidate application tracking and private-message notifications.
- PASS: clean fresh local Linux checkout of exact commit 7d036ed1f27e5f28dc2cf412940e564814e075e8 repeated the new suite with the same disabled PHP transport functions; checkout remained clean.
- PASS: remote structured-evidence SHA-256 verified offline after SSH.

All DB/fixture/schema/product tests executed in Docker with --network none. The suites also require only the loopback network interface. Existing image: raspitajse-data-readiness-2715, image ID sha256:c07fba030730d8cd085683d74a2b69afe551bb12ad8b652a5b7ab40a90b1d532; PHP 8.3.37 / MariaDB 10.11.19. An isolated MariaDB startup emitted its benign MAC-address lookup warning; no test failed. No packages were downloaded for these runs.

The foreground wrapper was generated from the exact tested commit, checked LF-only and bash -n checked. It was supplied as bytes to one foreground SSH invocation; no follow-up SSH or browser request occurred.

## Single remote transaction and cleanup

- SSH count: 1, ssh raspitajse-hostinger 'bash --noprofile --norc -s'.
- Nonblocking lock order: CRON, RUNTIME. Both acquired once; no waiting or lock deletion.
- Release order: RUNTIME, CRON. locks_released: true.
- Attestor count: 0; no PHP/WordPress bootstrap, DB connection or schema query was started by this task on staging.
- Marker pre/post bytes unchanged: true. Control flow reached the Git check only after exact expected marker validation.
- Git HEAD/state unchanged: true; the postcheck requires clean status. Exact expected server-HEAD binding was not emitted/fully attested because preflight failed.
- Protection/source/core pre/post fingerprint: NOT ESTABLISHED; preflight did not complete fingerprint collection. Do not treat historical protection hashes as newly validated.
- Reuse of 2.71.4.1 environment/WP 7.1.5/DB 61833/active-protection evidence: NOT ACCEPTED for this execution because the required full marker/HEAD/hash binding did not complete.
- Task-private directory: not created; task_private_removed: true. No cleanup omission and no remote temporary artifacts.
- SQL counters: schema attestor not reached; task-issued read/mutating/unknown SQL = 0/0/0 by invocation count, not a new runtime SQL trace.
- Task HTTP/mail/scheduler/payment calls = 0/0/0/0. No business or fixture mutation, queue runner, snapshot, restore or update.
- DB read-only fingerprint: NOT REACHED. No database state-equivalence claim.
- Outer SSH stderr matched only the previously documented nexport startup-warning shape; no raw stderr or configuration was displayed. SHA-256 0297fb3ca5d5bc9209e71b4b2ecea96624a9fa0921b8d1fd5a39e15ab5efe221.

## All 17 data/source/parity statuses

Candidate source hashes: locally verified for every model. Deployed column below is historical 2.71.5.3 evidence only, not current remote revalidation. Lifecycle, retention, anonymization and cleanup status for every row: ACCEPTED_LOCAL_2_71_5_1; relevant full fixture regression also rerun locally. Physical table/column/index/relation observations: NOT REACHED for every row. No row receives NOT_APPLICABLE merely because the observation failed.

| Model | Candidate source | Historical deployed parity | Current physical schema | Current data readiness | Parity disposition |
| --- | --- | --- | --- | --- | --- |
| action_scheduler | VERIFIED_LOCAL | DIFFERENT_HANDOFF_2_71_6 | NOT_REACHED | UNVERIFIED_DATA_READINESS | DIFFERENT_HANDOFF_2_71_6; current binding pending |
| applications | VERIFIED_LOCAL | MATCH | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH; current binding pending |
| attachments | VERIFIED_LOCAL | MATCH | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH; current binding pending |
| candidate_profiles | VERIFIED_LOCAL | MATCH | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH; current binding pending |
| desired_positions | VERIFIED_LOCAL | MATCH | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH; current binding pending |
| employer_profiles | VERIFIED_LOCAL | MATCH | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH; current binding pending |
| jobs | VERIFIED_LOCAL | MATCH | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH; current binding pending |
| messages | VERIFIED_LOCAL | MATCH | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH; current binding pending |
| notifications_scheduler | VERIFIED_LOCAL | MATCH | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH; current binding pending |
| options | VERIFIED_LOCAL | MATCH | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH; current binding pending |
| packages_entitlements | VERIFIED_LOCAL | MATCH | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH; current binding pending |
| posts_meta | VERIFIED_LOCAL | MATCH | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH; current binding pending |
| terms | VERIFIED_LOCAL | MATCH | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH; current binding pending |
| users_meta | VERIFIED_LOCAL | MATCH | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH; current binding pending |
| woocommerce_operational | VERIFIED_LOCAL | DIFFERENT_HANDOFF_2_71_6 | NOT_REACHED | UNVERIFIED_DATA_READINESS | DIFFERENT_HANDOFF_2_71_6; current binding pending |
| woocommerce_orders | VERIFIED_LOCAL | DIFFERENT_HANDOFF_2_71_6 | NOT_REACHED | UNVERIFIED_DATA_READINESS | DIFFERENT_HANDOFF_2_71_6; current binding pending |
| wpforms_contact_spam | VERIFIED_LOCAL | MATCH | NOT_REACHED | UNVERIFIED_DATA_READINESS | MATCH; current binding pending |

Required physical tables/relationships remain specified in schema-contract.php and the inventory. No live counts, indices, foreign-key relations or namespace buckets were obtained in this execution. HPOS authoritative storage and WPForms edition remain PARITY_HANDOFF_2_71_6; neither is inferred from source or table existence.

## Required source and blocked-write handoff

Four known source groups remain DIFFERENT_HANDOFF_2_71_6: Action Scheduler, WooCommerce operational storage, WooCommerce orders and WooCommerce registrations. Historical per-file identities follow; all must be revalidated before any claim of current binding. They are not vendor/configuration parity PASS.

| Relative component ID | Candidate LF-normalized SHA-256 | Historical deployed LF-normalized SHA-256 |
| --- | --- | --- |
| wp-content/plugins/woocommerce/packages/action-scheduler/classes/schema/ActionScheduler_StoreSchema.php | d67e12e8b022019592fc1c0edcb8e4a273937b233837d3afb18e8dfec9784075 | c917c87ed0680f2a7881c56e7a60f8bd087dcd04497a597f388150735faf0c05 |
| wp-content/plugins/woocommerce/packages/action-scheduler/classes/schema/ActionScheduler_LoggerSchema.php | 668df53d24176f92709bbea1699d1594c51b487b26c889a0e718c7011f7020a9 | 12311d4a842b3ecb7602fcae7ea957d03b83a1f9f1f8a1746bc7dab453f26890 |
| wp-content/plugins/woocommerce/includes/class-wc-install.php | 03bfa0fb1205b39d6a7cff4393e1502b03ff32bd284409be8eaaf23c244b3c61 | 241825bfa7440d1c0d051043e3ac4e7b4521746ddb2960c1a9b3829e3473517d |
| wp-content/plugins/woocommerce/src/Internal/DataStores/Orders/OrdersTableDataStore.php | ec65d8c07e17752efcc16298a3dba0b7fe343bfeffe4ac461ea46d48a6a4ac13 | 197bf9ac40b0bca4332c4b85918d0bb9535e9a8b5012add1cd429ff0d3e5ab30 |
| wp-content/plugins/woocommerce/includes/class-wc-post-types.php | 90d312122cdc9667b0442b8302250fd3c89ab449f492d062c62b55b556e5b4f3 | 0af7f4588433edf92436d9c9186fa23186a2b56edea85ac52d3c5629e464e81d |

Blocked prior MU write classification: UNRESOLVED_WRITE_ATTEMPT. Report 2.71.5.3 records MU_HOOKS, one mutation rejected before execution and no retained statement/caller identity. Static source contains potential metadata/cron paths but cannot identify which caused that recorded attempt. It was not re-executed, emulated or allowed. This remains mandatory handoff, not evidence of a completed vendor migration or business write.

Accepted reports: 2.71.5.1 dd62191935fdfa3a11644832360110d60267ccb4; 2.71.5.2 f37fbda2170cac2081ba5adee596fc473a204d00; 2.71.5.3 350efb87a0b6dc2e2d6782aebb8c180bfcf7d2d3. Conditional runtime reference only: 2.71.4.1 6abc8138afc9075989390c5450c199927e18bddc.

## Evidence and publication

Sanitized controller record (one record, hash verified):

```json
{"attestor_count":0,"blocked_mu_write_classification":"UNRESOLVED_WRITE_ATTEMPT","deploy":0,"evidence_sha256":"44f922ea2eafb2dada44bffaf496be093689c53968234a157eea9d77b8175aa6","git_unchanged":true,"lock_order":["CRON","RUNTIME"],"locks_released":true,"marker_unchanged":true,"production_access":0,"reason":"SERVER_PREFLIGHT_MISMATCH","release_order":["RUNTIME","CRON"],"ssh_count":1,"task_private_removed":true}
```

Local artifact SHA-256:
- local-schema.log: 624df9f5c28d751146d327a33d1b4bc9f0753d53029ef8e496c1cdd73deca85b
- local-regression.log: c737f4b38e603846cfefaa762bea778ba4f73f311bc56bd85b17b20ff5afe0b9
- precommit-fresh.log: 0249dfbb3986e0221a0073c2a6d3b0775836d800a51dac5e0b16f88dcfec39e1
- exact-commit-fresh.log: e4d36818ecd1317c902843746244254f82573ecee42325bf51dd33b094495e36
- wrapper.sh: 82ea0468071822a9fb6b15d117a8a1f52686ce61dbb05a1d5ebbd0b084e266fd
- safe-evidence.log: d438f8eb11114be9574e841df5aebc805d428880ae8acd7c1da2165edd74aeac

Published using a temporary local copy of tools/codex-report.sh: only repository-root adaptation for Windows Git Bash and dotted task-ID filename parsing were changed. The tracked helper is unchanged; source worktree is not checked out to codex-reports. Local helper runtime fields are unavailable because it runs locally; the bounded SSH evidence above is authoritative. One report-only commit is published, then its exact remote commit/public raw URL and source cleanliness are checked. No second SSH is used for publication.

## Safety and stop

Deploy: NO.
Runtime business mutation: 0.
Production access: 0.
Production touched: NO.

No staging application/config/DB mutation, deployment, snapshot/restore, mail/payment/queue operation or production access occurred. Only the prescribed lock handles were acquired/released. No rollback was needed because attestation never started and no deployment/mutation occurred. Recovery refs and release branches were not deleted or rewritten. Staging active-protection runtime confirmation is not newly established and remains a prerequisite for future staging deployment.

STOP after report publication and remote verification. 2.71.5 remains open; do not execute 2.71.6 from this result.
