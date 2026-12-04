# Codex Execution Report

- Task: Zadatak 2.71.5.3 — Dijagnostikuj i zatvori staging runtime attestation
- Task ID: 2.71.5.3
- Result: FAIL
- Recorded at (UTC): 2026-12-04T08:06:14Z
- Source branch: feature/task-2.71.5-production-data-readiness
- Source HEAD: 2b7aa5208a06270538c1ff237b92b2738bd8fa5b
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

## Task report

## Outcome

FAIL: RUNTIME_ATTESTATION_MUTATION_ATTEMPT

The D probe reached the MU_HOOKS phase and the query guard observed one mutating SQL attempt, throwing before execution. The task explicitly requires immediate FAIL and no further bootstrap for any mutation attempt. A and B were therefore not run. This reports an attempted, blocked write, not an observed completed database write.

The diagnostic gap is narrower than the preceding UNKNOWN_STDERR: executable discovery and native WP-CLI --info succeeded, PHP startup succeeded with mysqli available, the private guard loaded, staging environment was confirmed, and the failure was captured at MU_HOOKS as RuntimeException with structured counters and a scrubbed-message hash. The earlier attempt's precise cause cannot be reconstructed from its discarded raw stderr; it is not retrospectively attributed to this failure.

Separate source checks proved DEPLOYED_SOURCE_DIFFERENT for all four previously failing source groups. These are regular files with different LF-normalized content hashes, not absent files or evidence of inactive components. No vendor version, activation state or license value was inferred from those differences. No repository inventory correction was justified by this evidence.

## Revision and scope

Feature before/after, local and verified remote: 2b7aa5208a06270538c1ff237b92b2738bd8fa5b.
Branch: feature/task-2.71.5-production-data-readiness. Source working tree clean: YES.
Repository source changes: NONE. Feature push: NONE required.
Deployed staging marker/server repository HEAD before/after: 8bba193a0c81813dc9d4c022f0fbe2b05f9640da.

Accepted previous local fixture/fresh-checkout PASS results from report dd62191935fdfa3a11644832360110d60267ccb4 without repeating them. Read prior runtime reports f37fbda2170cac2081ba5adee596fc473a204d00 and 6abc8138afc9075989390c5450c199927e18bddc. This continuation only publishes the retained sanitized evidence; no additional SSH or runtime attempt was made.

Feature: https://github.com/vladimir-veljkovic-87/raspitajse-wp/tree/feature/task-2.71.5-production-data-readiness
Exact source: https://github.com/vladimir-veljkovic-87/raspitajse-wp/commit/2b7aa5208a06270538c1ff237b92b2738bd8fa5b

## Local preparation

Task-private files only. PASS: LF-only stdin framing, bash -n, PHP lint for early handler/launcher/guard/D/A scripts, controller syntax, JSON parser and sanitizer tests. Simulations covered all eight diagnostic phases (ENTRYPOINT, PHP_STARTUP, GUARD_LOAD, CORE_PRE_MU, MU_HOOKS, SCHEMA, REGISTRATIONS, SERIALIZATION), success/nonzero/missing/duplicate/invalid evidence, and orchestration failures at both locks, preflight, preparation, source, entrypoint, startup, D/A/B, final checks and cleanup. Cleanup precedes reverse unlock in the simulations. An early-handler synthetic exception test confirmed only phase/class/code/line-bucket/scrubbed-message hash output.

The private launcher explicitly loads the error/exception/shutdown handlers before requiring the existing PHP WP-CLI entrypoint. It preserves CLI arguments and uses an existing compatible PHP executable; no server binary or configuration was modified. Guard counters throw before mutating/unknown SQL and transport operations. Persistent object cache loading is disabled for the process, and update/cron/dispatch controls remain enabled. No raw SQL, argument, configuration or diagnostic excerpt is published.

## Single remote transaction

SSH count: 1, foreground authorized alias, bash --noprofile --norc -s.
WordPress attempts: D=1, A=0, B=0. Native WP-CLI --info and PHP startup probes do not bootstrap WordPress.
Cron-runner lock then runtime lock: acquired once each, nonblocking. Task-private directory 0700 and files 0600. Raw outputs remained private and were removed before unlock. Runtime then cron-runner lock released; neither lock file was deleted. No retry connection, background holder, kill, checkout, deploy, snapshot, restore or queue runner.

Preflight passed exact staging realpath, regular marker, exact marker/clean server HEAD, sampled absence of concurrent Git/rsync/WP/PHP commands, six allowlisted MU hashes, object-cache hash and absence of unclassified db/sunrise/advanced-cache drop-ins. This is not a claim of a complete server-wide traffic freeze.

## Phase evidence and counters

- ENTRYPOINT: executable PHP script/PHAR found; native --info exit 0, empty stderr. Entrypoint SHA-256 ce34ddd838f7351d6759068d09793f26755463b4a4610a5a5c0a97b68220d85c.
- PHP_STARTUP: selected existing DEFAULT PHP, PHP_VERSION_ID 80236, mysqli true, exit 0, empty stderr.
- GUARD_LOAD: guard_ready true. Captured PHP_ERROR code 2, line bucket 1, scrubbed-message SHA-256 d5422b886f97bcde7ceca16d7088c63187f2085813f3977a7e63448e523e0246. No message or causal interpretation is published.
- CORE_PRE_MU: environment confirmed staging through the guarded bootstrap.
- MU_HOOKS: RuntimeException code 0, line bucket 0; scrubbed-message SHA-256 e206965885dbb53b00b1a5a366f4bf07ac74b9252257b698ef88bc4f4d9c76e2. D exited 91 with exactly one structured evidence record and empty stderr.
- SCHEMA, REGISTRATIONS and successful final attestation: not reached. A/B skipped because the mutation-attempt gate failed.

D counters: read SQL attempts 2; mutating SQL attempts 1, blocked before execution; unknown SQL attempts 0. WP HTTP API 0; guard-intercepted HTTP 0; mail 0; scheduler 0; payment 0. Actual and unexpected external transport recorded as 0 under the active guard/core+MU-only scope; this is guard/source evidence, not packet capture. No mutating SQL was permitted by the guard. An independent database pre/post aggregate fingerprint was not reached and is not fabricated.

WordPress 7.1.5 / DB 61833, complete active protection callback checks, external-cache runtime flag, physical schema, indexes/FKs, CPT/taxonomy registrations, HPOS authority, WPForms edition and namespace buckets: NOT ATTESTED in this execution. Their required values or prior reports are not substituted for current evidence.

The controller output is a safety failure result, despite surrounding SSH exit 0 (successful reporting/cleanup). Outer startup diagnostic was separately classified DOCUMENTED_NEXPORT_SHAPE; it was not confused with the guarded WordPress exception.

## Diagnostic file hashes

No raw or redacted diagnostic details are included.

- Native WP-CLI info stdout: 32b4306d0480c4fbb17067a7ba024fadca7726fe4731bec1e01a53f96044a8e4
- Native WP-CLI info stderr: e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855
- PHP startup stdout: c0f1795ccdcc013c8e419c4471e75dfa2620fe944311cde9ac43ef3046b3c950
- D stdout: 369391ad51f8d0e84bee6e2c41b65ee39b504697f51aaaf5c71fa7abebae8e99
- D stderr: e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855
- Outer SSH startup stderr: 0297fb3ca5d5bc9209e71b4b2ecea96624a9fa0921b8d1fd5a39e15ab5efe221
- LF wrapper: c808d1280c2d45fe9bb576a971ca3141c031e08c8256007023ed41cec0b2af2d

## Four source-identity outcomes

All listed mismatches are regular files. Hashes below use LF-normalized source bytes, matching the inventory algorithm; no deployed source was modified. Relative component IDs only. SOURCE_CHECK_INCORRECT was not established.
### action_scheduler: DEPLOYED_SOURCE_DIFFERENT

- Component: wp-content/plugins/woocommerce/packages/action-scheduler/classes/schema/ActionScheduler_StoreSchema.php
- Regular file: True
- Inventory SHA-256: d67e12e8b022019592fc1c0edcb8e4a273937b233837d3afb18e8dfec9784075
- Deployed SHA-256: c917c87ed0680f2a7881c56e7a60f8bd087dcd04497a597f388150735faf0c05

- Component: wp-content/plugins/woocommerce/packages/action-scheduler/classes/schema/ActionScheduler_LoggerSchema.php
- Regular file: True
- Inventory SHA-256: 668df53d24176f92709bbea1699d1594c51b487b26c889a0e718c7011f7020a9
- Deployed SHA-256: 12311d4a842b3ecb7602fcae7ea957d03b83a1f9f1f8a1746bc7dab453f26890

### registration_sources: DEPLOYED_SOURCE_DIFFERENT

- Component: wp-content/plugins/woocommerce/includes/class-wc-post-types.php
- Regular file: True
- Inventory SHA-256: 90d312122cdc9667b0442b8302250fd3c89ab449f492d062c62b55b556e5b4f3
- Deployed SHA-256: 0af7f4588433edf92436d9c9186fa23186a2b56edea85ac52d3c5629e464e81d

### woocommerce_operational: DEPLOYED_SOURCE_DIFFERENT

- Component: wp-content/plugins/woocommerce/includes/class-wc-install.php
- Regular file: True
- Inventory SHA-256: 03bfa0fb1205b39d6a7cff4393e1502b03ff32bd284409be8eaaf23c244b3c61
- Deployed SHA-256: 241825bfa7440d1c0d051043e3ac4e7b4521746ddb2960c1a9b3829e3473517d

### woocommerce_orders: DEPLOYED_SOURCE_DIFFERENT

- Component: wp-content/plugins/woocommerce/src/Internal/DataStores/Orders/OrdersTableDataStore.php
- Regular file: True
- Inventory SHA-256: ec65d8c07e17752efcc16298a3dba0b7fe343bfeffe4ac461ea46d48a6a4ac13
- Deployed SHA-256: 197bf9ac40b0bca4332c4b85918d0bb9535e9a8b5012add1cd429ff0d3e5ab30

- Component: wp-content/plugins/woocommerce/includes/class-wc-install.php
- Regular file: True
- Inventory SHA-256: 03bfa0fb1205b39d6a7cff4393e1502b03ff32bd284409be8eaaf23c244b3c61
- Deployed SHA-256: 241825bfa7440d1c0d051043e3ac4e7b4521746ddb2960c1a9b3829e3473517d

## All 17 runtime model statuses

| Model | Status | Reason |
| --- | --- | --- |
| action_scheduler | UNVERIFIED_RUNTIME | D_MUTATION_ATTEMPT_STOP |
| applications | UNVERIFIED_RUNTIME | D_MUTATION_ATTEMPT_STOP |
| attachments | UNVERIFIED_RUNTIME | D_MUTATION_ATTEMPT_STOP |
| candidate_profiles | UNVERIFIED_RUNTIME | D_MUTATION_ATTEMPT_STOP |
| desired_positions | UNVERIFIED_RUNTIME | D_MUTATION_ATTEMPT_STOP |
| employer_profiles | UNVERIFIED_RUNTIME | D_MUTATION_ATTEMPT_STOP |
| jobs | UNVERIFIED_RUNTIME | D_MUTATION_ATTEMPT_STOP |
| messages | UNVERIFIED_RUNTIME | D_MUTATION_ATTEMPT_STOP |
| notifications_scheduler | UNVERIFIED_RUNTIME | D_MUTATION_ATTEMPT_STOP |
| options | UNVERIFIED_RUNTIME | D_MUTATION_ATTEMPT_STOP |
| packages_entitlements | UNVERIFIED_RUNTIME | D_MUTATION_ATTEMPT_STOP |
| posts_meta | UNVERIFIED_RUNTIME | D_MUTATION_ATTEMPT_STOP |
| terms | UNVERIFIED_RUNTIME | D_MUTATION_ATTEMPT_STOP |
| users_meta | UNVERIFIED_RUNTIME | D_MUTATION_ATTEMPT_STOP |
| woocommerce_operational | UNVERIFIED_RUNTIME | D_MUTATION_ATTEMPT_STOP |
| woocommerce_orders | UNVERIFIED_RUNTIME | D_MUTATION_ATTEMPT_STOP |
| wpforms_contact_spam | UNVERIFIED_RUNTIME | D_MUTATION_ATTEMPT_STOP |

No operational group is declared NOT_APPLICABLE merely because attestation stopped or its source differs. No business values were read for the report.

## Private artifact hashes
- attestor_php: c5a61c6d13342fc78f38c3a4c97f19fc0bd8d338262df77f6600e1e557cf79a5
- diagnostic_php: 45883193cabbd42b4c00967613b1c707333ae3b074100916a8e1c5dc9f0c8267
- early_php: b86c290e6f9c7ff62ccce5dba6afd1c9ab5a43a53f1d677becdbd76648121056
- guard_php: 6f396b06d1339e6cf17577665c727d1a51b4d050ff90a3e1b840bdb262cb6657
- launcher_php: 24f916ce80cc88ea37fcb27172edced25eec93899ff2ce82ea68c02e064b42a5
## Final invariants and stop

Marker bytes unchanged: YES. Server Git HEAD/clean state unchanged: YES.
Protection-file fingerprint before and after: 8419f046a18749a6438ce3559539661eeb1594fd130c348c0d56df259ba72039.
Task-private directory, handlers, guard, probes and raw output files removed and absence checked: YES, before lock release.
Both locks released in reverse order: YES.
Database persistent-state fingerprint: NOT AVAILABLE; the probe stopped before the schema attestor. Do not conflate the unchanged marker/Git/protection-file fingerprints with a complete database fingerprint.
No intentional business mutation was executed; the observed write attempt was blocked. The task nevertheless mandates FAIL for that attempt. No rollback or corrective mutation was attempted.

Deploy: NO. Snapshot/restore: NO. Production access: 0. Production touched: NO.

No repository source changes or feature push. Exactly one report-only commit is published with tools/codex-report.sh through its task-private local path/dotted-ID adaptation, without changing the tracked helper or opening another SSH connection. No merge or Task 2.71.6. The runtime attestation remains open and is required before a future staging deploy. STOP after report publication and remote confirmation.
