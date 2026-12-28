# Fixed-pair verification drill

The helper branch is never a release candidate. The separate read-only Bash verifier takes no arguments. It requires the canonical staging paths and account, checkout and already fetched remote tracking ref for feature/task-2.75.2-hpos-restore, exact 8bba193a → 4340255a objects, clean Git state, package and changed file inventories, raw blobs, version, state and communications hash. It rejects any retired root for this pair. No automatic switch or deployment hook was added. The recovery helper also recognizes Linux procfs descriptors, using the same inode comparison as /dev/fd.

## Offline test

Use a fresh checkout at /fresh in a disposable Linux container with networking disabled. With an empty private output directory mounted at /out run the following.

```bash
set -eu
git diff --check d6469862 HEAD
for f in deployment/*.sh deployment/tests/*.sh; do bash -n "$f"; done
bash deployment/tests/compare-verifiers-2755.sh
bash deployment/tests/changed-recovery-2754.sh
for f in deployment/tests/*harness.sh; do bash "$f"; done
bash deployment/tests/package-2755.sh
d=$(mktemp -d /tmp/rs2755.XXXXXXXXXX)
(cd "$d" && tar -xzf /out/drill.tgz && bash drill)
```

The comparison uses real Git objects and full release roots locally, with only the fixed account and roots substituted. The transport package contains selected public blobs, all communications files, the version file, root files and representative admin and WPForms files. It contains no original Git history. Two new local commits and a synthetic tracking ref simulate the pair. The reduced inventory cannot establish parity of the live installation. No PHP or actual deployment script runs. The substituted helpers require the canonical private test root, reject path arguments and use only private locks. Verify the independently recorded package digest before extraction. Discard the test directory after checking its owner and device/inode.

## Rollback and future isolation

Keep independently pinned, reviewed copies of both helpers outside the checkout. Save the snapshot seal separately. Verify the returned code against the sealed prior bytes, modes, absent paths and both state files, including intentional local differences. Check unrelated file fingerprints and prior marker. Separately verify Git HEAD, branch, clean tree and prior release reference after a separately authorized checkout rollback. The forward-only verifier cannot certify an older target. Code recovery does not restore Git, database or documents.

Before any separately approved live operation confirm Hostinger push triggers and branch mapping, manual transfers, external CI, maintenance, plugin updaters and queue workers. Arrange continuous writer isolation. Validate the existing runner lock without replacing it. If absent, provision the runtime lock exclusively under controlled ownership with no symlink following and verify type, owner, link count and inode. Use one foreground supervisor holding both nonblocking locks in runner then runtime order, releasing in reverse only after final validation or verified rollback. The current standalone helper reopens locks and would conflict with that supervisor. Before live use implement and test an inherited-descriptor integration that verifies ownership, path and inode and reuses the same open file descriptions without reopening or unlocking them. Do not bypass locks. Also require both objects locally, state and storage checks, runtime guards and a coordinated data backup. No live procedure is authorized here.
