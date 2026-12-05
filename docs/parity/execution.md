# Zadatak 2.71.6 — Vendor pluginovi i configuration parity

Outcome: **BLOCKED: UNKNOWN_COMPONENT_REMAINS**. This is not `PARTIAL: CLASSIFIED_REMEDIATION_REQUIRED`: activation, configuration, the previous write and live schema evidence remain unresolved. The task is not closed as PASS.

## Accepted parent closeout

`ACCEPTED: PRODUCTION_DATA_READINESS_IMPLEMENTED_PARITY_ITEMS_TRANSFERRED`

Task 2.71.5 local inventory, lifecycle/retention, synthetic fixtures, isolated WordPress/MariaDB verification, rollback/resume/cleanup, sanitizer and schema-contract tests at `9945a782e73c412cd9424d232b02edcda52abfea` remain accepted. This administrative closeout does not attest the current staging schema. No new 2.71.5.x task was created.

## Exact execution boundary

Specification: `codex-tasks` commit `20cd373dd1b1ad064c409ec15a1f8f4ba17ca667`.
Feature base: `9945a782e73c412cd9424d232b02edcda52abfea`.
Feature: `feature/task-2.71.6-vendor-configuration-parity`.
Expected and observed staging server HEAD: `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`.
Expected origin/staging: `f6093c11d71ddc175ebf83fc69453c20aaca5239`.

Exactly two foreground SSH connections were used. The first stopped at the runtime-lock regular-file predicate after acquiring the cron lock. It did not distinguish absence from an unsafe file. The local controller was corrected to use `O_CREAT|O_NOFOLLOW`, fstat/inode checks and nonblocking flock; absent/unsafe/busy cases were tested locally. Existing lock files were never removed.

The second acquired cron then runtime locks, confirmed realpath/marker/server HEAD/clean tree and pinned protection hashes, and collected 40 installed component records. It transferred one scanned private source for offline token/literal analysis. `hostinger-auto-updates.php` was already in the pinned protection allowlist; the additional preview PHP file and nested `tests` directory were separately identified. The complete component inventory was identical before and after local analysis.

The second then stopped in `final-verification.py` at `not wp or not regular(wp)`. `wp_cli_present=true` and the absence of `wp_cli_sha256` bind the failed condition to the regular non-symlink entrypoint check. The exact underlying file type/target was not recorded; it must not be invented. There was no diagnostic or schema bootstrap (`diagnostic_count=0`, `attestor_count=0`). The controller incorrectly coupled this diagnostic gate to the independent schema process. This local implementation defect prevented remaining runtime evidence collection; it is not evidence of a WordPress failure.

No third connection or retry was opened. The committed controller separates the two processes and records the predicate, with local regression coverage. This correction was **not rerun on staging**. The executed wrapper hash and collected evidence are preserved independently; committed code must not be represented as the remotely executed version.

## MU findings and unresolved write

- `mu__hostinger-preview-domain_php`, version 1.4.0, raw SHA-256 `ccedfe9be0bce8e941274a519bfea4ca686a7cc0a1f0cedccdbb39384d8764f4`: regular, untracked, <=32 KiB, permissions equivalent to pinned mail protection, not group/world writable. Server pretransfer and offline decoded secret/production-location/entropy checks passed. One encoded token was classified as `DECODED_ESCAPE_LITERAL` / `CONTROL_CHARACTER_PATTERN`. Query/content/URL/meta filter identifiers are in `mu-analysis.json`; no literal or source is published. Decision: `REMEDIATE_BEFORE_LAUNCH`; hosting operator must review and disable unnecessary preview rewriting through a separately approved change. Static identification is not proof that callbacks are currently active.
- `mu__hostinger-auto-updates_php`, version 1.0.10, raw SHA-256 `675bbe629bf844ca4d27e3793406a12cf95802c1f36e150fd87dff5cf83b9b8b`: pinned protection hash matched pre/post. Host-managed inventory provenance is recorded, but current callback activation/update blocking was not attested. Hosting operator must verify that lifecycle before launch; no update was run.
- `mu__tests`: nested non-top-level payload, one file covered by its tree fingerprint. It is not an automatically loaded top-level MU entrypoint. Site operator must review/remove this deployed test payload in a separately approved deployment. No removal occurred here.
- Earlier blocked MU write remains `UNRESOLVED_WRITE`. No operation/table/callsite is guessed from the preview plugin's identifiers. No diagnostic query was attempted or allowed to execute.

Private raw source was deleted locally after analysis, before the final decision was sent. The original raw source and decoded literals are not committed or included in reports.

## Parity and compatibility limits

`candidate.json`, `staging-evidence.json`, `decisions.json` and `component-matrix.md` enumerate candidate/deployed versions, deterministic normalized-source tree hashes, owner, header license evidence, source/support channel, compatibility requirements, action and rollback policy. Tree hashes normalize CRLF to LF; they are not raw package-byte verification. Safety-file SHA-256 values remain separate, raw pinned hashes.

The deployed core source reports WordPress 7.1.5, DB code version 61833, 3,337 files. This is source evidence, not a database version query. PHP 8.2.36 and mysqli/OpenSSL/cURL/mbstring capabilities were observed without WordPress. Installed vendor differences include WooCommerce 9.5.4 → 11.1.0, Elementor 3.25.11 → 4.2.4 and LiteSpeed Cache 7.8.1 → 7.9.1. No vendor package was fetched or replaced. Action Scheduler source is covered by the WooCommerce tree; historical per-model deployed hashes were not newly attested.

Headers do not prove license entitlement, support subscriptions, PHP/WP runtime compatibility, or active status. Those remain explicit operator-owned launch gates. There is no automatic approval merely because a component is present or a version string matches.

The configuration manifest retains all required fields as unobserved instead of fabricating values. Static `.htaccess` routing/header booleans and filesystem capabilities are in the evidence; no HTTP request was made. DB engine/charset/collation/SQL-mode, active/network plugins, active theme, HPOS authority, WPForms configured edition, normal runtime cache/cron/mail/HTTP/logging/secret wiring were not collected. Future probe-forced flags must be distinguished from normal runtime configuration.

All 17 current staging schema models are `NOT_OBSERVED` in `schema-status.md`. Prior local fixture/schema success does not fill this gap. The closed-world drift detector returns nonzero for the actual package: unknown activation/configuration, unresolved write, schema gap and absent terminal whole-component postcheck. This expected rejection is an acceptance failure, not a test-suite failure.

## Safety and cleanup

Both transactions confirmed lock release and task-private cleanup. Second release order: runtime then cron. Marker SHA-256 before/after: `9d9dc4b2dbb8673ab0b82e933bf8d3aaf21eb117fcd68540867cae67d53c09cd`. Server HEAD, clean-tree predicate and ten pinned protection hashes were unchanged at terminal cleanup. Whole-component equality was checked after local analysis; the executed controller did not reach its terminal component scan. No stronger terminal component claim is made.

SQL/HTTP/mail/scheduler/payment runtime counters are **NOT_EXECUTED**, not measured zero attestation values. No WordPress process, diagnostic or schema query was started. Only software inventory, PHP capability/lint/scanner operations and task-private/lock housekeeping occurred. SSH exited 0; nonempty SSH stderr was detected but not retained or printed.

Deploy: NO. Snapshot/restore: NO. Staging application/configuration/business mutation: NO. Production access: 0. **Production touched: NO**.

## Required closure work

Only a separately authorized bounded execution can close the remaining gates: verify the canonical WP-CLI entrypoint without weakening its guard; collect the independent isolated schema/configuration evidence; classify the prior write; bind actual activation and complete postchecks; review vendor/license/compatibility and environment differences; rerun drift detection. No such new execution or deployment is performed by this report. No 2.71.7 task is started.
