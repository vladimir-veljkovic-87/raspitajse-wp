# Task 2.71.6 — vendor and configuration parity

Administrative closeout: `ACCEPTED: PRODUCTION_DATA_READINESS_IMPLEMENTED_PARITY_ITEMS_TRANSFERRED`.
The accepted base is `9945a782e73c412cd9424d232b02edcda52abfea`. This accepts the 17-model
inventory/lifecycle/privacy/fixture/schema-tooling implementation and its offline evidence;
it does not assert the current staging physical schema. Extra MU classification, vendor source
differences, HPOS/WPForms authority, the blocked bootstrap write and live schema binding belong
to this task. No additional 2.71.5.x task is created.

Only documentation, inventory/drift tools and tests change on the new feature branch.
No staging deploy, vendor update, license mutation, production access or queue processing is
authorized. Two foreground SSH transactions are the maximum: inventory/classification, then
final verification if local analysis is necessary. Each holds cron then runtime locks,
checks exact marker/server HEAD and fingerprints, and cleans private files before reverse unlock.

Component fingerprints normalize CRLF to LF for software comparison. They are source identity,
not proof of activation, entitlement, support or runtime compatibility. Header license/version
claims are distinguished from verified commercial entitlement. No credentials or license keys
are inspected or reported.

This execution is blocked; see `execution.md` for the exact entrypoint predicate and
uncollected runtime evidence. `drift-result.json` intentionally rejects this package.
Do not interpret passing tool tests as passing staging parity.

Run `tools/parity/run-offline.sh` only in a disposable Linux checkout inside Docker
with networking disabled and `PARITY_DISPOSABLE_CHECKOUT=1`. The real database test
temporarily instruments that disposable checkout's accepted schema CLI; do not run
it in the primary worktree. `build-review.py` deterministically reproduces the review
artifacts without approving missing evidence. `drift.py candidate.json evidence.json
decisions.json output-prefix` returns nonzero when acceptance evidence is incomplete.

The offline literal analyzer always leaves `diagnostic_allowed=false`; a separate
explicit review of its sanitized call identifiers and risks must bind any diagnostic
decision to the same inventory fingerprint. Component names are not trust evidence.
