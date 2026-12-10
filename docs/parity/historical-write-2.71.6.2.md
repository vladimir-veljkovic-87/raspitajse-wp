# Historical write: offline source assessment

Status: **UNRESOLVED_WRITE**. No reproduction is claimed to identify the old event.
Source anchor: a52e1e856572f88cb61eca221b90a5935aa5782e.

Reviewed repository-owned sources and guard phases:

- `raspitajse-candidate-desired-positions.php:23-26` registers save-related hooks;
  loading it does not itself invoke the profile-save flow. A synthetic save would
  not reproduce the earlier bootstrap event.
- `raspitajse-staging-cron-recovery-guard.php:148-222` can call
  `wp_clear_scheduled_hook` only from its guarded telemetry callback when an exact
  schedule exists. That callback is registered at plugins_loaded/init. This is
  a possible later cron-options mutation path, not evidence of the historical MU
  load write. No schedule values were read and the callback was not invoked.
- The Action Scheduler drop guard registers pre-scheduling rejection filters;
  registration is not queue execution. Mail-safety registration is not mail sending.
- `tools/parity/diagnostic-guard.php` stops at muplugins_loaded and throws before
  a mutating/unknown query. Accepted R1 recorded no intercepted write, so it gives
  no operation/table/callsite identity for the earlier event. R3 excludes MU code
  entirely. Its schema PASS cannot classify that event.

The available source and records do not provide the original triggering state,
statement class or callsite. No defensible event-specific disposable-DB reproducer
can be constructed from these facts; manufacturing one would prove a selected
path only. Existing query-interceptor regression remains accepted. No new DB,
WordPress bootstrap, private-source acquisition or staging probe is performed.

One future diagnostic is specified by gate HISTORICAL_WRITE: separately approved
single foreground transaction, exact stage identity/fingerprints, nonblocking
cron/runtime locks, transport denial, intercepted first write before execution,
sanitized operation/table class, source-bound callsite and normalized-statement
hash without values. Abort/cleanup/reverse unlock even on failure. No broad queue
or query emulation. A local candidate, if later reproduced, must remain
CANDIDATE_CAUSE until the actual historical/event evidence supports linkage.
