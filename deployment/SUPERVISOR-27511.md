# 2.75.11 — Staging only, code rollback

Full backup and data restore rehearsal: **WAIVED_BY_OWNER**. Neither was performed.
The owner accepts the risk of irreversible database and file changes. This grants
no permission to delete data, transfer tools, deploy or change production.
The original 2758 procedure remains available with its original prerequisites.

## Owner decisions before a future window

1. Authorize installation separately. Pin the reviewed commit and SHA-256 from
   the 2.75.11 report. Install only the new raw blob as
   `$HOME/deploy-tools/2758/release-supervisor-27511.sh` without replacing anything.
   Verify canonical owner-only directories (0700), regular single-link files
   (0600), and the existing recovery and verifier hashes from 2.75.10.
2. Independently approve the isolated staging deployment without full backup.
   Specify operator, start/end in Europe/Belgrade, emergency contact and who
   keeps isolation in force after disconnect or timeout. Confirm no production
   sharing of DB, storage, queues, cache, integrations or maintenance controls.
3. Record initial settings. Pause Git/CI, updates, manual transfers, web/API/admin
   writes, WP-Cron, Action Scheduler and other workers. Keep the 15-minute runner
   entry intact and coordinate its lock. Drain existing work without starting jobs.
   Block mail, payments, webhooks and outbound integrations independently of WP.
   Keep external isolation through verification and recovery, including lock release.
4. Independently verify staging environment and dedicated DB with authorized
   read-only checks. Confirm HPOS authority, synchronization and backlog. Stop on
   uncertainty, pending migrations, required data changes or inconsistent stores.
   No WordPress startup, WP-CLI, PHP, synchronization or migrations during transfer.

## Isolated transfer and stop conditions

Verify account, canonical staging roots, clean prior branch and marker at
`8bba193a0c81813dc9d4c022f0fbe2b05f9640da`, both candidate refs at
`4340255ac3909ee3f3f83de864244e881c87f09c`, hooks, filters, collisions, space,
trusted runner inode and unused recovery slot. Approve exclusive creation of
the runtime lock only if absent. Use a clean trusted shell and absolute script
path. Only the new script accepts `--approve-isolated-staging-deploy-without-full-backup`.
The argument records an operator decision. It cannot prove external isolation.

Record the seal independently. The snapshot covers only the 22 code paths,
parent presence, marker and communications manifest. Verify 0600 on functions.php
and style.css. Automatic rollback on detected transfer failure is limited to
code and release state. Database, uploads and private files cannot be recovered
from this snapshot. No automatic recovery is guaranteed after a forced stop.

On failure verify prior Git identity, metadata, bytes, modes and absences.
Exit 70, lost connection, timeout, unexpected writes or uncertain integrity
require continued external isolation and immediate operator escalation.
Preserve evidence and the sealed snapshot. Do not retry or overwrite drift.
After confirmed integrity, check runtime and data protection separately under
specific authorization. Only the owner may authorize reopening. Restore prior
access gradually, then reviewed jobs and automation. Never release a backlog
automatically. Record any new writes after reopening.
