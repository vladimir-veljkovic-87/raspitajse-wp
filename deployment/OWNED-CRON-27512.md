# External staging runner · 2.75.12

Local preparation only. Installation and scheduling require separate approval.
The existing instruction to preserve the cron entry still applies.

## Package

Use the raw Git blob `61a0dc6bd7e2eb233b509b6308191f381a8c8fa4:deployment/owned-cron-27512.sh`.
SHA-256 `5f8b932d7bb336d636827c51f34a4c8a2b91bd39ae349d495e4ea01e3e109ec3`.
Validate the digest locally and again on the destination. Never copy the helper branch as a release.

1. Verify the staging SSH host key, account, canonical roots, unchanged Git state,
   marker and manifest. Require an existing trusted runner lock, as below.
2. With umask 077, install only that blob in the private directory
   `$HOME/deploy-tools/27512` outside web and Git. Require owned 0700 directories
   without links, a regular single-link owned 0600 script, and no overwrites.
   Verify Bash, Linux procfs, util-linux flock with -E, and expected dependency paths.
   Use only syntax and metadata checks during installation. No WP-CLI, Run now or
   --check-only (the latter can bootstrap WordPress).
3. The repository remains `$HOME/repo/raspitajse-wp`. Its tracked
   `tools/raspitajse-staging-owned-cron-guard.php` must resolve without links
   and match SHA-256 `b86801f0de4eb86c9ceec4a346fa1591587e14e4ac5fc7418a89e0ba31c9c9b6`.
   No second guard or environment path overrides are required.

## Cron schedule

Hostinger Custom command, separate from the unchanged 15-minute schedule
(`*/15 * * * *` UTC if aligned to quarter hours). Verify the current offset first.

```sh
/bin/bash /home/u601262303/deploy-tools/27512/owned-cron-27512.sh
```

Record the original schedule and command privately. Request an in-place replacement
from Hostinger first. If unavailable, obtain explicit permission for a controlled
create/delete replacement. Do not start while jobs or deployment are running.
Use an isolated interval between ticks, confirm the new entry and retire the old
one before either can run. Never leave two triggers active. If replacement cannot
be completed safely, stop and coordinate with the operator. Do not run the old
truncating entry during supervision. Reverting the schedule also reintroduces that risk.

## Behavior and recovery

The active source and candidate are feature branches. The normal run must refuse
both with `normal_mode_requires_staging_branch` when the lock is free. This applies
after rollback as well. A busy lock gives LOCKED with zero hooks and bootstraps.
Never pass --check-only as a scheduled workaround. Normal operation requires
separately approved alignment to a clean staging branch, matching release metadata,
verified runtime protections and authorization to resume jobs.

If /tmp is cleared, a missing lock fails closed with lock_file_invalid.
The runner never recreates it. After a restart independently verify the host and
absence of existing holders, deployment and workers. Only under separate approval
and external isolation provision an absent lock by exclusive creation with umask
077, validate a regular owned 0600 single-link file and record its device/inode.
Never unlink, truncate, replace or repair a conflicting file automatically.
Recheck the release state and protections before resuming the schedule.

For the [one-time 2.75.12 transfer](SUPERVISOR-27511.md#one-time-owner-exception-for-27512),
keep the single normal entry unchanged. Its branch check must continue to
refuse the source and target after lock release, including rollback. The
exception cannot authorize running jobs or switching to the staging branch.
