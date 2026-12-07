# Task 2.71.6.1 REVISION 2: local isolation analysis

Task contract: `3b50ab2f5146ec7a2887729ffb65b0e1a2f248bc`.
Accepted feature baseline: `da426a1330538352b469607c368a549efec84427`.

The accepted `docs/data/minimal-bootstrap-source.json` is an exact map of
45 files observed in a local SHORTINIT execution. It does not represent two
separate sets of source-allowed files and files mandatory on every possible
SHORTINIT path. The local instrumentation in `schema-cli.php` records actual
included files; it does not replace the supplied accepted manifest.

Source review of `wp-settings.php` through its SHORTINIT return confirms the
early core includes and conditional multisite branch. `wp-includes/compat.php`
conditionally includes sodium compatibility autoloading when the native
function is absent. This establishes that conditional paths exist, but does
not establish the cause of the previous remote boolean rejection. No manifest
entry, core byte, component exclusion or exact-set policy is changed here.
Unknown remote core paths remain rejected and are represented only by opaque IDs.

The checker now returns a structured result and keeps the boolean wrapper.
Known core identities may carry normalized source hashes; config, task mismatch,
absolute and unknown paths yield category/count/opaque IDs without path text.
All ten required predicates have isolated tests. Real local SHORTINIT tests
exercise missing, extra and changed-hash evidence through the schema envelope
before DB connection. Controller tests verify propagation of every predicate,
exactly one collector and zero diagnostic execution even if mistakenly requested.

REVISION 2 packaging pins the previously accepted HOST_PHP executable hash,
omits diagnostic payloads and uses a distinct private directory prefix. It
reuses accepted component fingerprints rather than discovering a new inventory.
Historical write classification remains UNRESOLVED_WRITE. Parent parity is not
made PASS by collector completion alone.
