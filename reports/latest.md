# Codex Execution Report

- Task: Zadatak 2.71.6.3 — Nastavak: offline pre-driver SQL granica
- Task ID: 2.71.6.3
- Result: PARTIAL
- Recorded at (UTC): 2026-12-11T19:44:54Z
- Source branch: feature/task-2.71.6-vendor-configuration-parity
- Source HEAD: c30e58280170e166fb4fe1c41d122c44715ec07e
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

## Task report

# 2.71.6.3 continuation — offline pre-driver boundary

Local implementation and fake-driver regression: completed; **runtime BLOCKED**.
No task-level runtime PASS. Runtime counters remain **NOT_MEASURED**.

Start: existing feature/task-2.71.6-vendor-configuration-parity at
`41e4d0c0f63f579c2e09819c9f0e5f0dd5ef02c9`, clean working tree, commit present
and preserved as ancestor. Refreshed codex-tasks still points to
`44dcc76f5aead68da20ad2fa6ad8c59c0bebb8e0`. The user's newer continuation
explicitly prohibits runtime, overriding the older task's SSH permission.
No pre-existing edits needed preservation; no reset/rebase/amend was used.

## Source coverage and implementation

The unchanged LF-normalized wpdb source hash is
`e15403e90032dd0508811301505e491d4212de5152581a98f51b744a1a3903bd`.
`wpdb-driver-calls.json` records all 30 concrete driver calls, owning methods,
line numbers and categories. Token-based instrumentation requires both this
exact source hash and equality of the entire expected callsite map. It rewrites
only an in-memory offline copy; core/vendor files are unchanged. Tests evaluate
only this class declaration, never WordPress settings/config/bootstrap.

| SQL sink | Source method / line | Treatment |
| --- | --- | --- |
| Charset SQL | set_charset / 935 | SET NAMES rejected before fake driver |
| Session read | set_sql_mode / 951 | Exact reviewed read only |
| Session write | set_sql_mode / 985 | SET SESSION rejected before fake driver |
| Connection check | check_connection / 2126 | DO rejected before fake driver |
| Ordinary/retry SQL | _do_query / 2353 | Exact reviewed read only; all other SQL rejected |

The first four bypass the ordinary WordPress query filter. The fifth remains
guarded even when callers use the regular query path or retry it. Constructor
772 calls db_connect; connection initialization 1968 and real-connect sites
1990/1993 are intercepted separately. Reconnect 2147 returns through that same
db_connect implementation. Connect operations are not classified as SQL text.
Charset API 927, database selection 1197, pending result advancement 1940,
and close 4054 are separate driver/session effects, also denied. Escape and
handle/result helpers are inventoried separately. Only finite fake inspection
helpers needed by the tests return fixed synthetic values; no native adapter
or actual connection exists. A fake read result is never used to emulate a write.

The permitted grammar is solely SELECT @@SESSION.sql_mode, with ASCII SQL
whitespace and case variation, at the reviewed session-read and generic-query
sinks. This read is source-defined at line 951. No tables/options/business rows
are authorized. No semicolon, comment, quoting, identifier substitution, CTE,
union, function expression or arbitrary SELECT is accepted. Session SET/DO
are not silently relabeled read-only. A real normal wpdb connection would stop
under this policy; readiness is deliberately refused, not fixed by widening it.

## Rejection record and latch

Only the first rejection is retained, with six fields: operation class from
a closed enum, table class UNKNOWN, known component ID/hash, fixed relative
source ID and reviewed source line. An unknown/mismatched frame is redacted to
UNKNOWN/UNAVAILABLE/REDACTED/0. No SQL text, literal, DB prefix, value, raw stack,
credential, absolute path or query-derived hash is emitted. UNKNOWN table class
does not imply business mutation. This continuation intentionally does not
implement a general SQL parser, statement hash or historical classification.

The terminal latch is private static state with no reset API. After rejection,
even caught exceptions, new callers, all 30 driver sites and a real registered
PHP shutdown callback cannot reach this adapter's fake driver. The first record
is unchanged. The test deliberately calls exit and observes PHP shutdown running:
**exit does not suppress shutdown callbacks**. Exception argument capture is
disabled for the offline instrumented process; tests catch errors and emit only
bounded records. This is not an output sandbox for arbitrary other code.

## Proven limits and remaining holes

Coverage is complete for the 30 static driver callsites in this exact offline
wpdb copy, not for uninstrumented/native wpdb, other PHP files or processes.
There is no runtime installer or launcher. No claim is made for direct mysqli/
PDO calls in unknown MU/vendor code, dynamic dispatch outside the pinned source,
another process, or malicious code modifying/interfering with the guard itself.
The offline entry refuses a loaded mysqli extension; tests use a fake handle.

The SQL latch does not stop arbitrary PHP shutdown code, file writes, network,
mail, queue callbacks, native extensions or process creation. These require
independent reviewed process/network/filesystem restrictions and a bounded
source closure. Instrumentation is not that isolation mechanism. Host-managed
MU source review remains missing; existing historical guards/launcher/package
are neither changed nor connected to this implementation.

The source-boundary manifest now binds the boundary, child tests, Python tests,
callsite audit/manifest, readiness implementation/tests and runner, in addition
to the existing sources. Matching all 14 source hashes still returns exit 1,
runtime BLOCKED, NOT_PERFORMED and NOT_MEASURED. Tests reject missing, stale,
duplicate, tampered and symlinked evidence and cannot enable runtime with a
fabricated approval field. Source hash matching is not a task PASS.

## Validation and next prerequisite

Relevant Docker --network none tests use no DB/cache connection and no WordPress
bootstrap. They exercise the ordinary allowed read, direct SQL and connection
paths, constructor, first-stop latch, actual PHP shutdown, unknown frame,
source tampering, 38 rejected SQL/input forms, existing readiness and archived
decision/evidence regressions. Fresh exact-commit checkout, deterministic
callsite regeneration, syntax and ordinary Git diff checks are required before
push. Final results and exact SHA are attached to the publication report.

Next concrete prerequisite: obtain/review the pinned host-managed source under
a separately scoped source-only contract, then design a separately reviewed
runtime integration that places the boundary before any native driver use and
proves independent process/network/filesystem isolation. Explicitly resolve
required connection/session behavior without silently approving SET or broadening
the read grammar. No such acquisition/integration/runtime action is authorized
or executed in this continuation.

Historical linkage: NOT_ESTABLISHED. Parent gates remain open. SSH: 0;
staging access/bootstrap/collector: 0; deploy: NO; production access: 0.
Production touched: NO. No lock opened, no remote temporary file, no runtime
pre/post counter or complete DB equality claim. Stop after report verification.

## Final completed validation and publication

Result: PARTIAL — local pre-driver implementation proved; overall runtime BLOCKED.
Final local/tested/remote feature HEAD: c30e58280170e166fb4fe1c41d122c44715ec07e.
Working tree: CLEAN. Commit 41e4d0c0f63f579c2e09819c9f0e5f0dd5ef02c9 preserved as ancestor.
Task pointer remains 44dcc76f5aead68da20ad2fa6ad8c59c0bebb8e0; origin/staging remains f6093c11d71ddc175ebf83fc69453c20aaca5239.

PASS: fresh exact-commit checkout in Docker --network none, no real DB/cache and no WordPress bootstrap.
PASS: 8 readiness tests, 4 pre-driver test methods (including 38 adversarial inputs and 12 direct/connection/latch scenarios), 8 decision tests, 9 drift tests.
PASS: archived R3 evidence, mocked transaction/resolver/final-controller regressions; these are simulations, not collector or runtime execution.
PASS: PHP lint, Python/bash syntax, ordinary baseline Git diff --check, deterministic callsite manifest equality, clean fresh checkout.
Readiness CLI exit: 1, runtime BLOCKED, counters NOT_MEASURED.
Offline boundary LF SHA-256: 234e06a7489b56e43446371a790befbff952268646a56c4660055dc1692af327.
Fresh-checkout test log SHA-256: ba1a6f907380350664a8831e9636fadfb614b35cb4424ef6bc4464a78bd2a11e.
Remote package hash and executed runtime SHA: NOT_CREATED / NOT_EXECUTED.

Changed files:

docs/parity/pre-driver-continuation-2.71.6.3.md
docs/parity/source-boundary-2.71.6.3.json
docs/parity/wpdb-driver-calls.json
tools/parity/audit-wpdb-driver.php
tools/parity/local-readiness.py
tools/parity/pre-driver-boundary.php
tools/parity/pre-driver-test-child.php
tools/parity/run-local-readiness-offline.sh
tools/parity/test-local-readiness.py
tools/parity/test-pre-driver.py

Report published through a task-private local-path/dotted-ID adaptation of tools/codex-report.sh; tracked helper unchanged. Prior reports preserved. No SSH, launcher, host-component change, deploy or production access. Runtime counters remain NOT_MEASURED.
