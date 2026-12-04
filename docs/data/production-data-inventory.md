# Production-data readiness inventory

Task 2.71.5.1; source baseline `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`.
Task 2.71.5.4 adds separate candidate/deployed source identities, physical schema
attestation and independent data/parity gates; see [schema-attestation.md](schema-attestation.md).
This is a code-derived data model, not a production database export or a migration authorization.
Production was not accessed. No staging fixtures, deployment or business reads are needed.

The authoritative, versioned inventory is [production-data-inventory.json](production-data-inventory.json).
Its 17 sorted datasets record physical storage, owning component, keys/logical relationships,
lifecycle/source of truth, classification, retention/anonymization requirements, necessity,
synthetic eligibility, cleanup order, orphan risk and source anchors with LF-normalized SHA-256 hashes
(source files are never modified; normalization makes the evidence portable across checkout line endings).
`tools/data-readiness/inventory.py` regenerates it deterministically and rejects source/hash/order drift.
Table names omit the site-specific prefix. Most WordPress relations are logical, not SQL foreign keys.

| Dataset | Classification | Fixture policy |
| --- | --- | --- |
| Users/usermeta | PII, SECRET | Synthetic disabled-login accounts only; no credentials exported |
| Candidate/CV | PII, SENSITIVE | Fictional profiles; CV omitted |
| Desired positions | PII | Owned preference array with real parent/child taxonomy terms |
| Employer/company | PUBLIC, PII | Fictional profiles and account reverse links |
| Jobs | PUBLIC, PII | Draft, pending, publish, expired; employer and package links |
| Applications | PII, SENSITIVE | All six owned statuses; candidate/job joins |
| Private messages | PII, SENSITIVE | Root participants and alternating-author replies |
| Packages/entitlements | INTERNAL, PII, SENSITIVE | Manual zero-payment grant; no checkout/order transport |
| Attachments | PUBLIC, PII, SENSITIVE | Explicit no-file row; no upload or copied media |
| Posts/postmeta | PUBLIC, PII, SENSITIVE | Only marked objects and their hashed children |
| Terms/relationships/meta | PUBLIC, INTERNAL | Exclusive task dictionary; shared terms never deleted |
| Options | INTERNAL, PII, SECRET | One transactional task ledger; no configuration export |
| Notifications/scheduler | PII, SENSITIVE | Inventory only; no schedule or delivery |
| WooCommerce orders | PII, SENSITIVE | Inventory only; HPOS/legacy authority requires separate evidence |
| Woo operational tables | INTERNAL, PII, SECRET | Inventory only; no session/payment token or webhook fixtures |
| WPForms/contact/spam | PII, SENSITIVE | Inventory only; edition-dependent entry storage not assumed |
| Action Scheduler | INTERNAL, SENSITIVE | Operational inventory only; never a business fixture |

## Evidence and retention boundaries

The manifest links actual schema creation, CPT registration, reader/writer code and owned status logic.
WP Private Message stores both roots and replies as `private_message` posts: `post_parent=0` identifies
a root, root `_sender`/`_recipient` identify participants and reply `post_author` identifies its sender.
Candidate/employer profiles have both usermeta reverse links and postmeta user IDs. Jobs belong to an
employer user through `post_author`. Applications point to candidate profile and job IDs, not user IDs.
The owned six-state application workflow supersedes legacy blank/approved/rejected interpretation;
legacy mapping is documented, not used to invent extra states.

Paid Listings uses a `job_package` post with product/user/order references and usage/limit metadata.
The fixture uses `order_id=0` deliberately: it represents a manual no-payment entitlement, not a completed
WooCommerce order or successful purchase. Product is a structural zero-price record; WooCommerce checkout,
HPOS synchronization and subscription/payment adapters are not loaded or tested by this import harness.
Their source models are inventoried and existing owned product regressions run separately.

No legal retention period is invented. Recruiting, messages, financial records, credentials and operational
logs need different approved policies. Erasure must reconcile linked records/files before identity removal.
Secret-purpose option names/values and real account data are intentionally absent.

Every manifest entry starts `UNVERIFIED_RUNTIME`: source verification alone cannot prove installed storage,
active HPOS mode, plugin registration, meta population or values. The final task report records the bounded
staging schema attestation separately. Existence of tables does not prove business-row or plugin behavior.
Regular plugins/themes remain skipped during that probe; no business/meta/option values are inspected by it.

## Reproducible disposable harness

Build only the test image (network may be used for official PHP/Debian dependencies):

```sh
docker build -t raspitajse-data-readiness -f tools/data-readiness/Dockerfile .
docker run --rm --network none --mount type=bind,src="$PWD",dst=/repo,readonly \
  raspitajse-data-readiness bash /repo/tools/data-readiness/run-offline.sh
```

Run from a clean checkout of the exact reviewed commit. On Windows, use an absolute native bind path.
The container must expose only loopback; the runner refuses any other network interface. MariaDB listens
only on a Unix socket, with a newly initialized InnoDB database. Core comes from the checkout; no WordPress
download or `wp-config.php` is read. The dedicated PHP bootstrap points to a fresh empty content directory,
registers the source-derived storage model and loads actual owned desired-position/application readers.
It does not activate vendor plugins or claim full vendor integration. Schema/default installation happens
before measurement. The test-only removal of `wp_maybe_update_user_counts` and suspended cache invalidation
keep derived global counters unchanged; no application file is altered. No external persistent cache is used.

Inside that prepared disposable container the stable interface is:

```sh
php tools/data-readiness/cli.php plan rs2715
php tools/data-readiness/cli.php import rs2715
php tools/data-readiness/cli.php verify rs2715
php tools/data-readiness/cli.php cleanup rs2715
```

Only explicit `local`, exact database/socket/prefix and disposable capability marker are accepted.
There is no database/path override and no staging mutation mode. Production, staging, development, missing
environment, wrong namespace and concurrent CLI use fail closed. These are accidental-misuse guards, not
a security boundary against an attacker who controls the PHP process/container.

## Dataset and checks

Dataset `rs2715:v1`, seed `2715`, deterministic graph/natural keys:

| Entity | Count |
| --- | ---: |
| Users | 11 (8 candidate, 3 employer) |
| Profiles | 8 candidate, 3 employer |
| Terms | 5 (one parent, four selectable children) |
| Jobs | 18 (3 draft, 3 pending, 9 publish, 3 expired) |
| Applications | 48 (8 per owned status; distinct candidate/job pairs) |
| Messages | 32 (8 roots, 24 replies; both roles) |
| Product/package | 1 zero-price product, 3 manual entitlements |
| Attachment | 1 explicit no-file record |

All emails use `example.invalid`. Names/content are fictional; Unicode long text is intentional.
Phone/address/CV optional fields are absent. Accounts get a disabled `*` password field; generated transient
password input is neither exported nor usable. Numeric IDs and database AUTO_INCREMENT allocation are not
the deterministic contract: stable natural keys and relationships are. Sequence counters can advance across
rollback/cleanup; row fingerprints cover every table's rows/primary keys/hashes, not allocation counters.

Import is one InnoDB transaction. The ownership ledger commits atomically with the graph; interruption before
commit rolls back and a retry builds it anew. An existing ledger causes verify-only idempotency, never silent
repair of corrupt records. Every object has `_rs2715_owner` plus `_rs2715_key` and its namespace-bearing
login/slug. Child/meta rows are bound through exact parent IDs plus immutable row hashes in that ledger;
they do not receive fake marker columns. Cleanup revalidates the graph, every marker, natural key, child
ownership, row hash and non-task fingerprint before deleting exact primary keys in dependency order.
Unexpected rows or any changed non-task row reject cleanup. There is no LIKE/prefix deletion.

Two complete in-process rounds plus separate CLI plan/import/verify/cleanup prove the interface across
bootstraps. Tests inject an interrupted import, corrupt owner/relationship/ledger IDs, attempt non-task
cleanup and preserve a sentinel. Hashes before import and after cleanup must match exactly. Files are
read-only-mounted and attachment mode is no-file, so fixture file creation/deletion is zero.
The linter scans fixture source and generated display/meta exports for IPs, non-reserved emails/URLs,
authorization/key/provider/payment patterns and unexpected absolute paths; tests contain explicit forbidden
examples solely to prove rejection. Only `example.invalid` is an allowed network-style identity.

HTTP/mail/scheduler attempts throw before transport. No payment plugin is loaded. Container networking is
disabled throughout fixture operations; actual external transport is zero by network isolation, not inferred
only from API counters. Product regression harnesses execute as separate offline PHP processes.

This foundation is not a production import tool, staging fixture authorization, full vendor activation test,
or a production-readiness declaration. Deploy: NO. Production touched: NO.
