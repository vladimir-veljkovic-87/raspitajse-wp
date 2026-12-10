# Proposed remediation plan — NOT AUTHORIZED FOR EXECUTION

All approvals pending. No step was executed. Hash targets and evidence are in decisions-2.71.6.2.json.

## ENTITLEMENT

USER_ENTITLEMENT_CONFIRMATION; owner SITE_OPERATOR; dependencies: none.

Confirm provenance/use rights separately from update/support channel. Missing GPL header is not evidence of premium purchase requirement. Premium Apus/Superio/Slider package rights require purchase/account evidence without keys.

Acceptance: Every third-party row has cited use-rights basis and support/update classification; paid entitlement only where applicable.

Rollback: Keep pinned versions; do not install or enable unconfirmed packages.

## HOST_OWNERSHIP

HOSTING_PANEL_ACTION; owner HOSTING_OPERATOR; dependencies: none.

Confirm host ownership and maintenance policy for host MU files and generated object-cache drop-in; do not remove or replace until classified.

Acceptance: Named host owner confirms lifecycle, regeneration behavior and reversible controls without credentials.

Rollback: Retain host state; restore prior panel settings only within an approved change.

## VERSION_BASELINE

LOCAL_CODE; owner SITE_OPERATOR; dependencies: ENTITLEMENT, HOST_OWNERSHIP.

Propose observed deployed versions as compatibility targets, retain matching versions. Do not downgrade to older candidate. Reconcile source/custom patches only from approved public/vendor sources; host-only source stays host-owned.

Acceptance: Exact candidate commit/package hashes; Woo HPOS/checkout/no-charge entitlements, Elementor child-theme render, LiteSpeed cache/privacy and all changed vendor integration tests pass.

Rollback: Revert the isolated future feature commit; do not change runtime.

## PREVIEW_REVIEW

HOSTING_PANEL_ACTION; owner HOSTING_OPERATOR; dependencies: HOST_OWNERSHIP.

Recommend disable preview rewriting for canonical staging if host confirms no preview dependency; accepted analysis found query/content/URL rewriting. Retain only with documented requirement and bounded tests.

Acceptance: Review exact pinned host component, canonical URL/query behavior and host regeneration mechanism; obtain explicit disable/retain decision.

Rollback: Restore exact previous host setting/source through approved host workflow; no DB search-replace.

## TEST_EXPORT

LOCAL_CODE; owner SITE_OPERATOR; dependencies: none.

Propose excluding only wp-content/mu-plugins/tests/ from future deployment export. Exact observed entry: candidate-desired-positions-harness.php. Keep repository tests; no runtime deletion in this step.

Acceptance: Export manifest omits nested test payload; runtime MU entrypoints retained; rsync deletion preview contains no unexpected targets.

Rollback: Revert export-rule commit; existing runtime files remain untouched.

## HISTORICAL_WRITE

STAGING_RUNTIME_TEST; owner SITE_OPERATOR; dependencies: none.

One separately authorized foreground guarded diagnostic ending at first attempted write; intercept before DB execution; emit operation/table class, source-bound callsite ID and normalized statement hash only. No query execution/emulation, cron/queue or transport.

Acceptance: Compare actual event evidence with source path; local candidate reproduction alone never identifies historical event. Until then UNRESOLVED_WRITE.

Rollback: Abort before write; remove task-private guard and reverse-unlock; no business rollback because writes remain forbidden.

## DATA_AUTHORITY

USER_ENTITLEMENT_CONFIRMATION; owner SITE_OPERATOR; dependencies: none.

Recommend retain observed HPOS authority and WPForms Lite scope. Confirm product requirements; no authority switch, migration, retention cleanup or upgrade.

Acceptance: Owner records retain/change intent; any change becomes a separate migration contract. Existing 17 schema PASS results remain intact.

Rollback: No mutation; retain existing authority and storage.

## DEBUG_PRIVACY

LOCAL_CODE; owner SITE_OPERATOR; dependencies: none.

Review enabled WP_DEBUG/WP_DEBUG_LOG; propose production-independent staging logging with restricted access, redaction, bounded retention and no payload/credential logging. No configuration edit now.

Acceptance: Approved debug/log policy, explicit retention/access bounds and sentinel-redaction tests; no existing log contents inspected.

Rollback: Revert future isolated logging proposal; no broad log deletion.

## CONFIG_DECISIONS

USER_ENTITLEMENT_CONFIRMATION; owner SITE_OPERATOR; dependencies: DATA_AUTHORITY, DEBUG_PRIVACY.

Review functional/product implications of observed plugin/theme/constants; mechanically proven values need no manual approval. Decide only pending change/retain proposals.

Acceptance: Each proposed change has owner, acceptance test and explicit decision; no inferred blanket approvals.

Rollback: Keep observed configuration until a separately approved change.

## RELEASE_PREP

LOCAL_CODE; owner SITE_OPERATOR; dependencies: VERSION_BASELINE, TEST_EXPORT, PREVIEW_REVIEW, CONFIG_DECISIONS, HISTORICAL_WRITE.

Freeze new release commit and exact export allowlist; implement foreground wrapper with nonblocking cron then runtime locks, immutable snapshot and rollback trap; locally simulate all success/failure branches.

Acceptance: Reviewed target hashes and deletes, clean remote feature commit, offline smoke/rollback simulations; no executable command runs as part of this plan.

Rollback: Discard/revert isolated release-preparation commit; preserve evidence.

## STAGING_ACCEPTANCE

STAGING_FILE_CHANGE; owner SITE_OPERATOR; dependencies: RELEASE_PREP.

Only under a future exact authorization: revalidate staging identity/guards and baseline; snapshot-release binds previous and target commits; one approved deployment then mandatory smoke gates. Roll back on every failed gate.

Acceptance: Snapshot metadata/manifest/payload verified; publication atomic or refused; smoke success and unchanged protected business state; marker equals approved target.

Rollback: Under the same locks run restore-release for exact target/previous pair, verify payload and marker/server state, stop on failure; no production access.

## FUNCTIONAL_RUNTIME

STAGING_RUNTIME_TEST; owner SITE_OPERATOR; dependencies: STAGING_ACCEPTANCE.

Bounded normal cron/AS/mail/cache/update/monitoring/HTTPS tests with exact disposable fixtures where needed, no broad runner, no real recipients/payments; preserve safety guards.

Acceptance: Named hooks and safe functional outcomes, approved transport contract, owned-runner schedule confirmed rather than treating CRONTAB_UNAVAILABLE as disabled; all fixture cleanup verified.

Rollback: Any failure triggers exact release rollback before unlock; fixture cleanup only within its separately approved IDs.
