# Codex Execution Report

- Task: Zadatak 2.71.6.1 — REVISION 3
- Task ID: 2.71.6.1
- Result: PARTIAL
- Recorded at (UTC): 2026-12-08T09:25:32Z
- Source branch: feature/task-2.71.6-vendor-configuration-parity
- Source HEAD: a52e1e856572f88cb61eca221b90a5935aa5782e
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

## Task report

# Zadatak 2.71.6.1 — REVISION 3

**PARTIAL: COLLECTOR_PASS_PARITY_OPEN.** Discovery, source verification and the
final collector completed in that order. The prior 13-extra isolation blocker
is resolved with source/hash/include-path proof. All 17 physical schema models
pass the existing data-readiness contract. This does not close parent vendor,
license, historical-write or operational acceptance.

Specification: `7aa02c79ecf56f10822c9c0547c79302af900da4`.
Feature: `feature/task-2.71.6-vendor-configuration-parity`.
Accepted baseline: `ba9a2d475bd255518641c94d5492ad5b2e0cf44b`.
[Previous REVISION 2 report, unchanged](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/48990453e819b1f1d463e412216332eeaffdb091/reports/20261207T170615Z-zadatak-2_71_6_1.md).

## Execution identities and budgets

| Transaction | Executed source commit | Package SHA-256 | Attempts / result |
| --- | --- | --- | --- |
| A: identity-only | d7c02b93fd67b55622b03953a241ee6777534ae0 | ab24c393797ab627150bc025931126bb7a069f58351a39067bd88e865121b9fc | 1 / CORE_IDENTITY_DISCOVERY_ONLY |
| B: final collector | 56ed62378ddf0f13d3176c25996adb823c30b0d2 | 32a0e9870f10c7a13a022e2e60c5949a583b8f1d973f077fd3c6829f2f4462fa | 1 / COLLECTOR_PASS_PARITY_OPEN |

Total foreground SSH invocations: **2**. Identity-only bootstrap: **1**.
Final direct-PHP bootstrap: **1**. WP-CLI/MU diagnostics: **0**. No retry,
background lock holder, fresh 39-component inventory, private source transfer,
archive download or server-side policy correction occurred.

Each transaction revalidated the previously proven HOST_PHP executable, ROOT
owner, regular 0755 target, zero symlinks and unchanged identity before/after.
SHA-256: `e2515b44d580fcd159b33e009cafbeaec744b25d89add2be3130f48e2928728a`.
No candidate scan or trust-policy change. Canonical WP-CLI and MU hook evidence
remain accepted from REVISION 1; they were not rerun.

## Discovery and source proof

A emitted exactly 13 known catalog identities, all regular/non-symlink, with
matching raw and LF SHA-256 values; no missing required core file. DB connection:
false. SQL read/mutating/unknown: **0/0/0**. Discovery explicitly reports neither
isolation PASS nor schema PASS.

`core-identity-catalog-r3.json` is deterministically generated from the accepted
Git commit's 3,337 core blobs, version 7.1.5. Only exact catalog membership allows
a relative name to leave discovery; unknown/config/outside paths remain opaque.
The complete catalog is never promoted into the execution allowlist.

For every extra, `core-source-proof-r3.json` and `core-source-proof-r3.md` record
the accepted raw/LF hashes, include parent, source line and condition. The chain
is `wp-settings.php` -> `compat.php` -> `sodium_compat/autoload.php`, before the
SHORTINIT return. The source condition is absence of `sodium_crypto_box`.
All 13 files are the reviewed compatibility closure, not a plugin/drop-in/theme
or post-boundary include. `require_once` recursion returns to already included
files; declarations/autoload registration do not invoke crypto operations.

Both real local paths were reproduced against unchanged core bytes in Docker:
native Sodium loads **45** files; PHP without the Sodium extension loads **58**,
including precisely these 13. Each path completed the isolated MariaDB schema
and configuration tests. This supports the specific PHP process fallback;
it is not an audit of every installed server package or arbitrary PHP version.

## Manifest policy change

The original 45-file manifest is preserved unchanged. New
`docs/data/shortinit-policy-r3.json` separates:

- 45 required core IDs/hashes;
- exactly 13 source-proven conditional IDs/hashes;
- the native-Sodium condition captured before bootstrap, restricted to the
  proven PHP 8.2/8.3 family.

With native Sodium present, conditional files must be absent. Without native
Sodium, all 13 are required. Missing required/conditional files, unexpected
extras, changed bytes, symlinks, forbidden components and lifecycle violations
remain rejected. Unknown conditions/versions fail closed. No core/vendor bytes
or staging configuration were changed.

B required marker/Git/protection state and the full component fingerprint to
match A before its collector. Both predicates passed. The final isolated process
verified all **58** included core hashes and the required set before connecting.

## Actual collector evidence

Schema result: **PASS**. Environment: **staging**. No MU/plugin/theme/drop-in
loaded in the collector. Source-defined physical schema, columns, indexes,
relations and coarse namespace buckets are archived in the raw B record.

All 17 model statuses are **DATA_READINESS_CONFIRMED**:

| Model | Result |
| --- | --- |
| action_scheduler | PASS |
| applications | PASS |
| attachments | PASS |
| candidate_profiles | PASS |
| desired_positions | PASS |
| employer_profiles | PASS |
| jobs | PASS |
| messages | PASS |
| notifications_scheduler | PASS |
| options | PASS |
| packages_entitlements | PASS |
| posts_meta | PASS |
| terms | PASS |
| users_meta | PASS |
| woocommerce_operational | PASS |
| woocommerce_orders | PASS |
| wpforms_contact_spam | PASS |

Schema SQL: **144 read / 0 mutating / 0 unknown**. Configuration SQL:
**9 read / 0 mutating / 0 unknown**. Queries are the accepted fixed read-only
schema/configuration set; no business row contents, SQL text, option values,
credentials or PII are emitted.

Before/after coarse DB bucket fingerprint:
`ec9626b548786271114b459f251e4f115114c391e6e1bea4d60c237e075c16a4`.
Buckets unchanged: true. This is not byte-level equality of all DB contents,
nor proof of normal business lifecycle behavior or data quality.

Collector HTTP/mail/scheduler/payment fields: **0/0/0/0**. These describe the
restricted collector, not a global server audit or independent packet capture.
Direct transports/process launch are disabled, URL fopen is disabled, component
execution is excluded and no provider/queue operation is invoked. The record
does not supply independent WP HTTP API/interception/network packet counters;
none are invented. No HTTP/browser probe was made.

## Safely observed configuration and limits

| Area | Observed value / boundary |
| --- | --- |
| WordPress / DB version | 7.1.5 / code 61833 / DB option 61833 |
| PHP | 8.2.36; mysqli/OpenSSL/cURL/mbstring available |
| DB | 12.3.4-MariaDB-log, utf8mb4, utf8mb4_unicode_ci |
| SQL mode | NO_AUTO_CREATE_USER, NO_ENGINE_SUBSTITUTION |
| Configured plugins | 25 active entry IDs, no network entries; exact safe IDs in B evidence |
| Configured theme | stylesheet superio-child; template superio |
| HPOS | HPOS_CONFIGURED; physical schema contract passed, no migration performed |
| WPForms | LITE_ACTIVE; Lite storage classification from accepted source contract and observed activation/schema |
| Cache | WP_CACHE enabled; drop-in deliberately excluded; external_cache_loaded=false is probe scope |
| Debug | WP_DEBUG and WP_DEBUG_LOG enabled in SHORTINIT configuration |
| Cron/HTTP/updater constants | DISABLE_WP_CRON, WP_HTTP_BLOCK_EXTERNAL, AUTOMATIC_UPDATER_DISABLED, WP_ACCESSIBLE_HOSTS not defined at this boundary; WP_AUTO_UPDATE_CORE enabled |
| Database secret wiring | Presence boolean true; no secret value emitted |
| URL configuration | HTTPS-configured boolean true; site/home hashes equal; no URL output or reachability probe |
| Filesystem | uploads writable; content/MU/uploads not group/world writable |
| PHP logging/display | Both false in this process; probe also disables them |
| Owned runner | File fingerprint retained; CRONTAB_UNAVAILABLE; no runner execution |
| Mail/provider/monitoring/HTTPS reachability | Not verified by this collector |

These constants are observed before MU protection execution. In particular,
undefined cron/HTTP/updater constants here do **not** prove that normal staging
runtime guards are absent. Previously observed MU registrations remain separate.
Configured activation does not prove regular-plugin callbacks, mail delivery,
normal object cache, cron/queue behavior, payment providers or update entitlement.

## Drift and open parent gates

Raw A/B evidence remains unchanged. A derived package adds an explicit
CONFIGURED_ONLY_NOT_NORMAL_RUNTIME activation map from the observed entry IDs;
MU/drop-in components remain EXCLUDED_FROM_SHORTINIT. The local drift sanitizer
now accepts activation-map keys only when they exactly match known component
IDs, including hyphens. Unknown keys/secret-bearing fields remain rejected.

Drift acceptance remains **FAIL**: 39 BLOCKED_UNKNOWN decision records,
39 activation-decision mismatches, 31 configuration decision mismatches,
5 unclassified configuration fields and UNRESOLVED_OR_UNEXPECTED_WRITE.
These are unchanged/unapproved parent decisions, not a claim that newly observed
configured activation is missing. **SCHEMA_GAP is closed.** Existing decisions
were not rewritten as approvals merely to make the detector pass.

1. **Historical write — SITE_OPERATOR, before normal runtime/deploy.** Still
   UNRESOLVED_WRITE. Separate bounded classification required; do not execute it.
2. **Premium/vendor entitlement — SITE_OPERATOR/HOSTING_OPERATOR, before launch.**
   OPERATOR_CONFIRMATION_REQUIRED for provenance/use rights/update channel and
   owner; no license values. Keep pinned versions until approved.
3. **Vendor version/source differences — SITE_OPERATOR, before launch.** Confirm
   supported versions and compatibility for WooCommerce, Elementor, LiteSpeed
   and other recorded differences. Future approved change requires guarded rollback.
4. **Preview-domain MU — HOSTING_OPERATOR, before launch.** Review/disable through
   a separate approved change; rollback to pinned source.
5. **Deployed MU test payload — SITE_OPERATOR, before launch.** Review/remove via
   a separate approved release; preserve pinned rollback payload.
6. **Operational providers and protection lifecycle — SITE_OPERATOR/HOSTING_OPERATOR,
   before launch.** Validate normal cron/AS, mail, cache/update, monitoring and
   runner schedule. Prior hook registration and SHORTINIT configuration are not
   functional execution evidence. Do not run broad queues.
7. **Configuration/activation decisions — SITE_OPERATOR, before launch.** Review
   the newly observed 25-plugin/theme, HPOS/WPForms and constant configuration
   against the existing decision matrix. No migration, retention or business-state
   change is authorized. Keep current state pending an explicit decision.

## Validation, invariants and cleanup

Local and fresh-checkout relevant suites passed in Docker `--network none`
before A and B. Coverage: discovery sanitization and unknown paths, known but
unapproved IDs, hash/symlink/component/lifecycle failures, all prior isolation
predicates, required/conditional presence and absence, both real Sodium paths,
SQL guards, all 17 local schema models, independent process outcomes, trust
resolver, cleanup/reverse unlock, A-to-B state drift and deterministic source
generation. PHP lint, bash syntax and ordinary Git diff checks passed.
The entire fixture lifecycle suite and component metadata inventory were not
repeated. No staging fixtures were created.

Both transactions acquired CRON then RUNTIME nonblocking, cleaned their own
private 0700/0600 directory, then released RUNTIME followed by CRON. Both cleanup
and unlock confirmations are true; lock files were not removed. No lock was
held during local analysis. Both SSH transports exited 0; stderr-present was
true, raw stderr was neither printed nor archived. Both PHP evidence records
had empty stderr and passed hash/sanitization checks.

Pre/post/A-to-B server HEAD and marker: `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`.
Marker SHA-256: `9d9dc4b2dbb8673ab0b82e933bf8d3aaf21eb117fcd68540867cae67d53c09cd`.
Component fingerprint: `733bfa9fd441497e9521b11ccf326ca7fe436fe329c902d8f0f974086a9dc531`.
Server clean tree, ten protection hashes and PHP identity unchanged throughout.
No staging business/configuration mutation, deploy, snapshot/restore, update,
mail, payment or queue run occurred.

**Deploy: NO. Production access: 0. Production touched: NO.**
No further SSH, remediation or deployment follows this report. STOP after publication.

## Final Git and validation evidence

Feature remote HEAD: a52e1e856572f88cb61eca221b90a5935aa5782e.
Source working tree: CLEAN.
Final fresh-checkout relevant suite: PASS in Docker --network none.
Actual drift CLI exit: 1 (parent acceptance remains open; SCHEMA_GAP absent).
Origin/staging unchanged: f6093c11d71ddc175ebf83fc69453c20aaca5239.
Origin/codex-tasks: 7aa02c79ecf56f10822c9c0547c79302af900da4.
Core/vendor bytes, original minimal manifest and prior revision evidence unchanged.

Changed files against accepted baseline:

- docs/data/shortinit-policy-r3.json
- docs/parity/core-identity-catalog-r3.json
- docs/parity/core-source-proof-r3.json
- docs/parity/core-source-proof-r3.md
- docs/parity/execution-2.71.6.1-r3.md
- docs/parity/runtime-2.71.6.1-r3-a-identity.json
- docs/parity/runtime-2.71.6.1-r3-a.json
- docs/parity/runtime-2.71.6.1-r3-b-identity.json
- docs/parity/runtime-2.71.6.1-r3-b.json
- docs/parity/runtime-2.71.6.1-r3-derived.json
- docs/parity/runtime-2.71.6.1-r3-drift.json
- docs/parity/runtime-2.71.6.1-r3-drift.md
- tools/data-readiness/schema-attestor.php
- tools/data-readiness/schema-cli.php
- tools/data-readiness/schema-isolation.php
- tools/parity/core-catalog.py
- tools/parity/core-policy-r3.py
- tools/parity/drift.py
- tools/parity/final-verification.py
- tools/parity/package.py
- tools/parity/revision3-evidence.py
- tools/parity/run-offline.sh
- tools/parity/test-collector.py
- tools/parity/test-core-discovery.php
- tools/parity/test-core-policy.php
- tools/parity/test-real-core-paths.py
- tools/parity/test-revision3-evidence.py
- tools/parity/test-schema-record.py
- tools/parity/test-transaction.py
- tools/parity/transaction.py

Final fresh-checkout log SHA-256: cf0a03b3db722b2e8f3794f7d8f363dc4c4c9079ca02289891704e56c4d556f6.

## Per-file accepted source evidence

# REVISION 3: source proof and policy

All 13 discovery identities match raw and LF hashes of accepted Git source ba9a2d475bd255518641c94d5492ad5b2e0cf44b.
The include chain is wp-settings.php -> compat.php -> sodium_compat/autoload.php, before the SHORTINIT return.
The fallback is entered when sodium_crypto_box is absent. Native extension status is captured before bootstrap for the final policy.
No claim about absence of a system package follows from this PHP process observation.

Policy: retain all 45 required files. Permit only the 13 reviewed conditional files, with exact hashes.
For PHP 8.2/8.3 with native Sodium absent, all 13 are required. With native Sodium present, all 13 must be absent.
Other PHP versions/conditions are rejected. Partial fallback sets and extra autoloaded classes are rejected.
The complete 3,337-file catalog is identity-only and is not the execution allowlist.
Compatibility files declare functions/classes/constants and autoloaders; crypto functions are not invoked by the inspected bootstrap edges.
Recursive require_once edges return to the already included autoload file. No plugin, theme, drop-in or post-SHORTINIT include is approved.

| Core relative ID | Include parent:line | Condition | Raw/LF SHA-256 |
| --- | --- | --- | --- |
| wp-includes/sodium_compat/autoload-php7.php | wp-includes/sodium_compat/autoload.php:41 | PHP >= 7 | 1578b1c6f97fe3bd1417e6b493c4f55b1666659b1e6dafa3b22d7730f90f1144 |
| wp-includes/sodium_compat/autoload.php | wp-includes/compat.php:451 | sodium_crypto_box absent | 6d07afe8f71a5cd49d55261a1d18467d1b5fbb9aff1ddfe71dae92a1a04f6731 |
| wp-includes/sodium_compat/lib/constants.php | wp-includes/sodium_compat/lib/sodium_compat.php:998 | Sodium namespace CRYPTO_AUTH_BYTES absent | e211d55b064f9f8c6994e16efc6d3308ef943ebf1845c8d224e694f2660c10c3 |
| wp-includes/sodium_compat/lib/namespaced.php | wp-includes/sodium_compat/autoload.php:55 | PHP >= 5.3 | 476eb188ce7b66400c21748efb5accfc282ea02474a793042594452ee582392a |
| wp-includes/sodium_compat/lib/php72compat.php | wp-includes/sodium_compat/autoload.php:72,75 | Sodium extension absent | 45369eb57707c4b2b43333e57a018a3f2bc8372c35524189c70aa44e36592b74 |
| wp-includes/sodium_compat/lib/php72compat_const.php | wp-includes/sodium_compat/autoload.php:65 | Sodium extension and SCALARMULT_BYTES absent | 040aaf18aa07506264d40a64e83e8dc8e60a0c704bc5685f9301ec00fc527f07 |
| wp-includes/sodium_compat/lib/php84compat.php | wp-includes/sodium_compat/autoload.php:78 | PHP < 8.4 or Sodium extension absent | 153ca2d911ca75988264abc5be241fd0331bbd5d2580fe502ec6e6f89361d388 |
| wp-includes/sodium_compat/lib/php84compat_const.php | wp-includes/sodium_compat/autoload.php:58 | SODIUM_CRYPTO_AEAD_AEGIS128L_KEYBYTES absent | 5164dd202126ef19dfdb7303347bb3c6977f9ef45c6b117c02fde01d3ab499d6 |
| wp-includes/sodium_compat/lib/ristretto255.php | wp-includes/sodium_compat/autoload.php:81 | unconditional in compatibility autoload | 02ec4fdd5a82cc16b00f186a34e0595d41e93d154b09847f1bf4a021068d81df |
| wp-includes/sodium_compat/lib/sodium_compat.php | wp-includes/sodium_compat/autoload.php:56 | PHP >= 5.3 | f5674de460faa89c032b8c62e885a16b6e60e04a71e953b8a0d8b82f389aae50 |
| wp-includes/sodium_compat/lib/stream-xchacha20.php | wp-includes/sodium_compat/autoload.php:80 | unconditional in compatibility autoload | 2e1269a2d5bb91448bea51525d76c6eb33a70acf69eb412d8425ba04b8aaa28b |
| wp-includes/sodium_compat/src/Compat.php | wp-includes/sodium_compat/autoload.php:46 | Compat class absent | 139362e4612380a35df023885794cf1b9de903fa661f059ff7b6389bea198bc8 |
| wp-includes/sodium_compat/src/SodiumException.php | wp-includes/sodium_compat/autoload.php:50 | SodiumException class absent | 4dc4b39dfd4ec7932aa9680ee915ec5c407e3bf6699f3f694102b292543e8b04 |
