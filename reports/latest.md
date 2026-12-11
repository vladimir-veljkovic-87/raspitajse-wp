# Codex Execution Report

- Task: Zadatak 2.71.6.3 — Ograničena dijagnostika prvog bootstrap SQL upisa
- Task ID: 2.71.6.3
- Result: PARTIAL
- Recorded at (UTC): 2026-12-11T15:18:29Z
- Source branch: feature/task-2.71.6-vendor-configuration-parity
- Source HEAD: 3247532e7422b83a15d72d99fd94ac63e064a7aa
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

## Task report

# Zadatak 2.71.6.3 — Ograničena dijagnostika prvog bootstrap SQL upisa

**BLOCKED: SOURCE_PATH_NOT_SAFE_FOR_BOUNDED_DIAGNOSTIC.**
Report-helper result: PARTIAL (the helper has no BLOCKED enum).
This is a local preflight stop, not a runtime safety incident or a successful diagnostic.

Specification: `44dcc76f5aead68da20ad2fa6ad8c59c0bebb8e0`.
Accepted feature baseline: `b0e3201cdde0fc83c733ad2ca6703f3fbf7b3332`.
Branch: `feature/task-2.71.6-vendor-configuration-parity`.
No executable remote package was finalized or run; package hash: NOT_CREATED.
Executed remote source SHA: NOT_EXECUTED. Final local SHA is supplied in the report.

## Concrete source-review blockers

1. The host-managed `mu__hostinger-preview-domain_php` source required for this
   core+MU path is absent from the repository and its original task-private
   source location. The prior task required deletion after private analysis.
   Its accepted raw SHA-256 is
   `ccedfe9be0bce8e941274a519bfea4ca686a7cc0a1f0cedccdbb39384d8764f4`.
   `mu-analysis.json` retains identifiers/hooks and that hash, not callback bodies,
   line mapping, exact read-query allowlist or the complete top-level call path.
   In particular, it lists `get_site_url_from_db`, `get_var`, `query`, `init`,
   `setup_hooks` and `initialize_domains`. Those names alone cannot prove the
   bounded read/transport behavior of their implementations. Prior source scan
   approval is accepted for its historical scope; it is not promoted into the
   stricter new source-bound callback review. No source was reacquired by SSH,
   reconstructed, skipped or silently replaced to bypass this prerequisite.
2. The existing query-filter guard is not coverage of every driver call.
   In accepted local `wp-includes/class-wpdb.php`, constructor line 772 calls
   `db_connect`; lines 2040/2043 call charset/SQL-mode setup. Direct driver calls
   occur at 935, 951 and 985; the `query` filter is at 2230 in a different method.
   `test-bootstrap-query-boundary.php` invokes the unmodified class's
   `set_sql_mode` using a subclass with an empty constructor and fake driver
   functions under `php -n`: two stub driver calls, zero query-filter calls.
   No DB connection, credentials, WordPress bootstrap or actual SQL execution.
   Session setup is not claimed to be a persistent business write or the old
   event. It proves why the old filter alone cannot meet the requirement for a
   guard before every issued query. A complete replacement DB boundary has not
   been established; disabling a driver function alone would abort before the
   useful MU boundary rather than supply the missing source proof.

The requested maximum stop is at the end of the reviewed `muplugins_loaded`
hook, never `plugins_loaded`, `init` or `wp_loaded`. No new reviewed executable
path to that maximum could be finalized with the missing source. The existing
R1 early stop at minimum priority was not removed. The task explicitly requires
a local blocker and unused SSH budget in this situation.

## Prior guard comparison and evidence limitations

The retained 2.71.5.3 private guard exists and its raw SHA-256 matches the
published original: `6f396b06d1339e6cf17577665c727d1a51b4d050ff90a3e1b840bdb262cb6657`.
It was inspected as text only, never executed, copied to Git or printed.
Its source contains cron and Elementor pre-option overrides and object-cache
exclusion, as does the R1 guard. Mere presence does not establish equivalent
phase/callback behavior. The historical D record reached MU_HOOKS with two
guard-visible reads and one intercepted write; its complete launcher/probe and
event callsite are not reconstructed from that retained guard.

R1's available `diagnostic-guard.php` explicitly throws at `muplugins_loaded`
at minimum priority, suppresses the cron/Elementor option paths and excludes
persistent caches. Its broad SELECT/SHOW/DESCRIBE acceptance, regex-based
literal removal, unbounded/unhashed frames, SQL-substring classification and
OTHER-as-business rule do not satisfy this new contract. It is preserved as
historical code, not reused as an approved new guard. The old launcher/package/
resolver/transaction/tests were reviewed; their existing combined path would
also run a schema collector, so it was not packaged or executed for this task.
R3 uses SHORTINIT without MU code and cannot reproduce the historical MU event.

## Counters, safety and parent status

- SSH count: **0**; diagnostic bootstrap count: **0**; collector count: **0**.
- Staging SQL read/write/unknown, WP HTTP API, intercepted/actual/unexpected
  transport counters: **NOT_MEASURED**, not fabricated zero measurements.
- Operation/table class/callsite/statement-shape hash: **NOT_OBSERVED**;
  no SQL statement was captured. Historical linkage: **NOT_ESTABLISHED**.
- Lock order would be CRON then RUNTIME, cleanup then reverse unlock.
  Neither lock was opened/acquired; no remote private files exist from this task.
  Remote cleanup/unlock: NOT_APPLICABLE, not a claim of measured execution.
- Expected marker/server SHA `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`
  remains archived evidence only; no fresh server pre/post state was measured.
- All 17 schema results, Sodium closure, 39-component evidence and the local
  decision package remain accepted and unchanged. HISTORICAL_WRITE and all
  other parent gates remain open. This narrow approval changes no entitlement,
  version, preview, tests-payload, hosting or log-policy decision.
- No claim of complete database equality follows from source fingerprints.
- Deploy: **NO**. Staging access: **0**. Production access: **0**.
  **Production touched: NO.**

## Validation and next recommendation

Run the focused driver-boundary proof and PHP lint in Docker `--network none`,
plus the existing offline decision/evidence suite and exact fresh-checkout
repeat. No full fixture suite, collector, inventory or provider tests.
Runtime guard normalization/callsite/shutdown and remote wrapper/lock failure
tests are NOT_RUN: no new executable diagnostic package passed the source gate.
Local regression PASS must not be reported as diagnostic PASS.

Next recommendation: a separately scoped source-only review of the exact pinned
host-managed MU source through the existing sanitized private-source handling
policy, followed by a design/test of the complete pre-driver SQL interception
boundary and exact read allowlist. No bootstrap/deploy/DB write in that source
review. Only after those local proofs should a new explicit diagnostic contract
permit execution. No extra SSH is attempted within this task. Stop after report
publication and remote confirmation.

## Final Git and test evidence

Final local and remote feature SHA: 3247532e7422b83a15d72d99fd94ac63e064a7aa.
Working tree CLEAN. origin/staging remains f6093c11d71ddc175ebf83fc69453c20aaca5239.
Changed files: docs/parity/execution-2.71.6.3.md; docs/parity/source-boundary-2.71.6.3.json; tools/parity/test-bootstrap-query-boundary.php.

Fresh exact-commit Docker --network none checkout: PASS. Focused driver proof/PHP lint: PASS; decision tests 8 PASS; drift tests 9 PASS; archived R3 evidence test PASS; Python/bash syntax and ordinary baseline diff --check PASS; deterministic regeneration and clean fresh tree PASS. Launch CLI remained exit 1, as required.
Fresh test log SHA-256: 8b7101c6e42cf757cd623a6358c782784e1ee9b0367e897445fc8d3b6fccf877.
Initial local test harness wrongly counted its own declared driver stub as an installed function; that test precondition was corrected to check the mysqli extension. No DB/runtime was reached; the corrected proof and fresh suite passed.

Source identities are in source-boundary-2.71.6.3.json; these are local LF-normalized hashes, not new staging identity attestations. Existing raw evidence and guard code unchanged.
Publication uses a task-private copy of tools/codex-report.sh with local repository path and dotted-ID naming; tracked helper unchanged, no SSH or runtime call.
