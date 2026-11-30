# Codex Execution Report

- Task: Zadatak 2.71.3.2 — Dodaj ripgrep u offline test sliku i završi release 2.71.3
- Task ID: 2.71.3.2
- Result: PASS
- Recorded at (UTC): 2026-11-30T07:24:57Z
- Source branch: feature/task-2.71.3-wp-7.1.5-postdeploy-verifier
- Source HEAD: 8bba193a0c81813dc9d4c022f0fbe2b05f9640da
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

## Task report

PASS: WP_7_1_5_RELEASE_AND_POSTDEPLOY_VERIFIER_READY

Task revision codex-tasks 86e4087dfabf68f0271d16ee70090fb701423be7.
Feature branch feature/task-2.71.3-wp-7.1.5-postdeploy-verifier.
Exact local and confirmed remote HEAD 8bba193a0c81813dc9d4c022f0fbe2b05f9640da.
Base 2c0c70123af61fc539f61d3349fff369fe1cd9d5 is an ancestor; working tree clean. Remote staging preflight f6093c11d71ddc175ebf83fc69453c20aaca5239. Only the requested feature branch pushed; no merge or updates to staging, main, prior release branches or codex-tasks.

Official source https://wordpress.org/wordpress-7.1.5.zip. Official checksums from https://wordpress.org/wordpress-7.1.5.zip.md5 and https://wordpress.org/wordpress-7.1.5.zip.sha1.
Computed MD5 b3cd3d168311b48027527aacdee447fe matched official checksum.
Computed SHA-1 d7d004a092a4e8f2b28dc8f4089a11fea9a38807 matched official checksum.
Computed SHA-256 cd44160a3fcce179fe170331132fcfc05e84e2f9284e2aad38df2aea6edaeab1.
Archive structure and unique safe entry names verified. Official content confirms WordPress 7.1.5 and DB version 61833, matching the historical staging DB option evidence in 2.71.2. No live DB check.

Canonical inventory 3337 files: complete wp-admin, wp-includes and 15 declared root files. Archive = working tree = index blob bytes = exact commit blobs = fresh Linux checkout; zero missing/extra/content differences. Raw object hashes checked for the full inventory. Existing three path-specific CRLF attributes preserve official bytes; .gitattributes unchanged. Core delta 0 added, 82 modified, 0 deleted; exact inventory below. Two new executable deployment files. All files outside allowed scope identical to base; product, protections, vendor code, deploy/restore semantics and snapshot format unchanged.

Verifier interface:
bash deployment/verify-staging-release.sh <release-branch> <PREVIOUS_SHA> <HEAD_SHA> <repo-root> <target-root> <marker> <communications-manifest>
Read-only, no WordPress bootstrap, DB/cache/snapshot access or network. Remote parity uses the already-fetched origin ref; callers must refresh it before a future authorized deployment. Checks exact target realpath/no symlink components, clean exact checkout/origin ref, marker, source raw blobs/inventory, all package trees and root files, version 7.1.5, Communications parity and exact three LF-terminated manifest lines, NUL-safe changed/deleted owned paths, retired-plugin rules and before/after fingerprints. Stable success: PASS verify-staging-release PREVIOUS_SHA--HEAD_SHA.

Offline validation PASS, repeated from a fresh checkout of the exact final commit:
- Verifier harness twice: actual LF accepted; literal backslash-n and missing terminal LF rejected; wrong format/commit/hash; exact nonzero changed count 4 with space/tab/newline paths and deletion; empty diff count 0.
- Negative tests: wrong marker; target/marker/manifest symlinks; Communications mismatch; package changed/missing/extra; root mismatch; wrong version; WPForms/owned mismatch; deleted path present; retired root; dirty checkout; wrong origin ref/checkout branch. Pre/post fixture fingerprints identical for every invocation and cleanup PASS.
- Immutable package snapshot harness twice: deterministic parallel publication one winner/one safe loser, duplicate rejection, two keys, restore, corruption/missing/extra/symlink cases and failure cleanup.
- Transactional rollback harness twice: exact pairs, aggregate restore, state/absence/parent restoration, vendor and retired roots, injected failure, parallel publication and cleanup.
- Stacked product journey twice; focused candidate desired positions, employer job posting, application tracking and private-message notification regressions PASS.
- PHP lint 1336 files covering imported core and owned product/MU PHP PASS.
- Ordinary diff, staged diff and exact commit checks PASS in clean Linux checkout. bash -n both new scripts PASS. shellcheck not installed: SKIPPED as permitted.
- Archive/working-tree/index/commit/fresh-checkout parity all PASS for 3337 files. Scope and base ancestry PASS.

Dependencies:
Official base docker.io/library/php@sha256:ab657f49471efd8ec265ce14ee20a855e19aee3f3ed3c55910528dab9fa3ffd8.
Derived image ID sha256:157ebc7f2cd38ee8de89a5f5a21acf1126fa6778a8a42d802ff2ae6be247ed47; image config digest sha256:188aa3fed2be3a32841347ad93fb01537bc0fb752d000d9f9129bd123b1ada4c.
Debian Bookworm, only explicit git/rsync/python3/unzip/ca-certificates/ripgrep plus apt dependencies from standard deb.debian.org repositories.
PHP 8.3.37 CLI; Git 2.39.5; rsync 3.5.0 protocol 32; Python 3.11.2; ripgrep 13.0.0.
Package versions: git 1:2.39.5-0+deb12u3; rsync 3.5.0+ds1-0+deb12u1; python3 3.11.2-1+b1; unzip 6.0-28+deb12u1; ca-certificates 20250419~deb12u2; ripgrep 13.0.0-4+b2.
All authoritative lint, harness, parity, commit and fresh-checkout gates ran with --network none. No default route; controlled DNS/HTTP probes failed. Host package manager/PHP/PATH/Docker daemon configuration unchanged.

Resolved operational issue: Linux Git over Windows bind mount reported false broad differences in untouched vendor files. No commit was made there. Its read-only process was stopped; its own zero-length stale index.lock removed after proving no active Git/test container. Native Git confirmed exactly 84 staged paths, no unstaged changes. All final gates/commit repeated in a clean Linux clone with the exact staged patch and again in a fresh Linux clone. Local bundle transfer was checked against the native index before advancing the new feature ref. No whitespace/autocrlf workaround or official-byte conversion used.

All test containers removed; disposable Linux checkouts removed with containers. Local archive/build/log/bundle directory retained through report publication and removed after remote verification. Derived image may remain only as cache. Report publication initially did not execute because automatic approval review hit a usage limit; resumed after user instruction and remote state verification. No duplicate report was published.
Report uses a task-private local copy of tools/codex-report.sh with local repo mapping and dotted task-ID parsing only; tracked helper unchanged. No server bootstrap during reporting.

SSH invocations: 0. WordPress bootstraps: 0. Live snapshot/deploy/restore: 0/0/0. Harness operations used disposable local fixtures only. Staging filesystem/DB/cache changes: 0. Existing staging snapshot untouched and uninspected.
Deploy: NO.
Production access: 0.
Production touched: NO.

Recommended only: Zadatak 2.71.4 — Fresh-key single-process transactional staging deploy. Must use exact new HEAD, new immutable previous/head key, one uninterrupted remote process holding both locks through transaction, this verifier, and rollback on any failed gate. Not executed.

Exact delta relative to base follows (A added, M modified; no deletions):
A	deployment/tests/verify-staging-release-harness.sh
A	deployment/verify-staging-release.sh
M	wp-admin/about.php
M	wp-admin/includes/ajax-actions.php
M	wp-admin/includes/class-wp-ms-users-list-table.php
M	wp-admin/includes/class-wp-privacy-data-export-requests-list-table.php
M	wp-admin/includes/class-wp-privacy-data-removal-requests-list-table.php
M	wp-admin/includes/class-wp-privacy-requests-table.php
M	wp-admin/includes/class-wp-upgrader.php
M	wp-admin/includes/class-wp-users-list-table.php
M	wp-admin/includes/comment.php
M	wp-admin/includes/export.php
M	wp-admin/includes/image.php
M	wp-admin/includes/ms.php
M	wp-admin/includes/update-core.php
M	wp-admin/js/common.js
M	wp-admin/js/common.min.js
M	wp-admin/user-edit.php
M	wp-admin/users.php
M	wp-includes/admin-bar.php
M	wp-includes/assets/script-loader-packages.php
M	wp-includes/assets/script-modules-packages.php
M	wp-includes/blocks/categories.php
M	wp-includes/blocks/comment-date.php
M	wp-includes/blocks/comments-pagination-next.php
M	wp-includes/blocks/comments-pagination-previous.php
M	wp-includes/blocks/image.php
M	wp-includes/blocks/playlist.php
M	wp-includes/blocks/post-navigation-link.php
M	wp-includes/build/routes/connectors-home/content.js
M	wp-includes/build/routes/connectors-home/content.min.asset.php
M	wp-includes/build/routes/connectors-home/content.min.js
M	wp-includes/certificates/ca-bundle.crt
M	wp-includes/class-wp-block-parser.php
M	wp-includes/class-wp-customize-manager.php
M	wp-includes/class-wp-customize-nav-menus.php
M	wp-includes/class-wp-customize-setting.php
M	wp-includes/class-wp-http.php
M	wp-includes/class-wp-meta-query.php
M	wp-includes/class-wp-oembed-controller.php
M	wp-includes/class-wp-oembed.php
M	wp-includes/class-wp-query.php
M	wp-includes/class-wp-xmlrpc-server.php
M	wp-includes/css/admin-bar-rtl.css
M	wp-includes/css/admin-bar-rtl.min.css
M	wp-includes/css/admin-bar.css
M	wp-includes/css/admin-bar.min.css
M	wp-includes/formatting.php
M	wp-includes/interactivity-api/class-wp-interactivity-api.php
M	wp-includes/interactivity-api/interactivity-api.php
M	wp-includes/js/customize-preview-widgets.js
M	wp-includes/js/customize-preview-widgets.min.js
M	wp-includes/js/customize-selective-refresh.js
M	wp-includes/js/customize-selective-refresh.min.js
M	wp-includes/js/dist/block-library.js
M	wp-includes/js/dist/block-library.min.js
M	wp-includes/js/dist/block-serialization-default-parser.js
M	wp-includes/js/dist/block-serialization-default-parser.min.js
M	wp-includes/js/dist/block-serialization-spec-parser.js
M	wp-includes/js/dist/block-serialization-spec-parser.min.js
M	wp-includes/js/dist/core-data.js
M	wp-includes/js/dist/core-data.min.js
M	wp-includes/js/dist/editor.js
M	wp-includes/js/dist/editor.min.js
M	wp-includes/js/dist/script-modules/block-library/image/view.js
M	wp-includes/js/dist/script-modules/block-library/image/view.min.asset.php
M	wp-includes/js/dist/script-modules/block-library/image/view.min.js
M	wp-includes/js/dist/script-modules/interactivity-router/index.js
M	wp-includes/js/dist/script-modules/interactivity-router/index.min.asset.php
M	wp-includes/js/dist/script-modules/interactivity-router/index.min.js
M	wp-includes/js/dist/script-modules/interactivity/index.js
M	wp-includes/js/dist/script-modules/interactivity/index.min.asset.php
M	wp-includes/js/dist/script-modules/interactivity/index.min.js
M	wp-includes/kses.php
M	wp-includes/load.php
M	wp-includes/post.php
M	wp-includes/rest-api.php
M	wp-includes/rest-api/endpoints/class-wp-rest-comments-controller.php
M	wp-includes/rest-api/endpoints/class-wp-rest-posts-controller.php
M	wp-includes/rest-api/endpoints/class-wp-rest-templates-controller.php
M	wp-includes/rest-api/search/class-wp-rest-term-search-handler.php
M	wp-includes/shortcodes.php
M	wp-includes/version.php
M	wp-signup.php
