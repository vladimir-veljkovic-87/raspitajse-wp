#!/usr/bin/env bash
set -Eeuo pipefail
[[ -f /.dockerenv && $(ls /sys/class/net) == lo ]] || exit 2
umask 022
old=8bba193a0c81813dc9d4c022f0fbe2b05f9640da
new=4340255ac3909ee3f3f83de864244e881c87f09c
fixture=$(mktemp -d)
trap 'rm -rf -- "$fixture"' EXIT
source_root=$(git rev-parse --show-toplevel)
repo=$fixture/repo/raspitajse-wp
site=$fixture/domains/raspitajse.com/public_html/public_html_stage
state=$fixture/deploy-state
snap=$state/recovery-$old-$new
marker=$state/raspitajse-staging.commit
manifest=$state/raspitajse-staging-communications.manifest
mkdir -p "$site" "$state" "$fixture/bin"
for cmd in bash id realpath stat git flock sha256sum cut cmp mktemp cp mv rm rmdir cat; do
    ln -s "$(command -v "$cmd")" "$fixture/bin/$cmd"
done
touch "$fixture"/raspitajse-staging-{owned-cron-runner,runtime}.lock
sed -e "s|^home=.*|home=$fixture|" -e "s|== u601262303|== $(id -un)|" \
    -e "s|/tmp/raspitajse-staging-|$fixture/raspitajse-staging-|g" \
    "$source_root/deployment/recover-changed-2754.sh" >"$fixture/helper"
invoke(){
    local PATH=$fixture/bin HOME=$fixture
    if command -v python3; then return 9; fi
    bash "$fixture/helper" "$@"
}
git clone -q --no-checkout --shared "$source_root" "$repo"
cd "$repo"
git update-ref --no-deref HEAD "$old"
roots=(wp-content/mu-plugins wp-content/themes/superio-child wp-content/plugins/raspitajse-communications)
git archive "$old" "${roots[@]}" | tar -xC "$site"
git restore --source="$new" --worktree -- "${roots[@]}"
git show "$new:deployment/deploy-staging.sh" >"$fixture/script"
# Extract only changed-mode primitives and the parity/state tail, never the live preamble.
{
    echo 'set -euo pipefail'
    echo 'fail(){ echo failure >&2; exit 1; }'
    sed -n '/^ALLOWLIST=(/,/^DEPLOY_PATHS=/p; /^VENDOR_RECONCILE_ROOTS=(/,/^TMP_CHANGED=/p; /^is_core_top_level_path()/,/^snapshot_manifest()/{ /^snapshot_manifest()/!p; }; /^changed_deploy()/,/^release_transaction()/{ /^release_transaction()/!p; }' "$fixture/script"
    echo 'changed_deploy'
    sed -n '/^COMMUNICATIONS_PATH=/,$p' "$fixture/script"
} >"$fixture/transfer"
export REPO_DIR=$repo TARGET_SITE_ROOT=$site HEAD_SHA=$new STATE_FILE=$marker MANIFEST_FILE=$manifest
export BRANCH=feature/task-2.75.2-hpos-restore TMPDIR=$fixture MODE=changed
printf '%s\n' "$old" >"$marker"
echo 'synthetic prior manifest' >"$manifest"
chmod 600 "$manifest" "$marker"
modified=$site/wp-content/mu-plugins/raspitajse-staging-mail-safety.php
echo 'local bytes' >>"$modified"
chmod 640 "$modified"
echo 'unrelated' >"$site/wp-content/mu-plugins/host-only"
inventory(){
    (cd "$site"; find . -printf '%m %y %p\n' | sort; find . -type f -print0 | sort -z | xargs -0 sha256sum)
    stat -c %a "$marker" "$manifest"
    sha256sum "$marker" "$manifest"
}
deny(){
    if invoke "$@" >"$fixture/log" 2>&1; then echo "FAIL accepted $1"; exit 1; fi
    grep -q 'FAIL recovery:' "$fixture/log"
}
inventory >"$fixture/before"
deny snapshot "$new" "$old"
deny snapshot "$old" "$new" ../outside
for name in owned-cron-runner runtime; do
    exec 7<"$fixture/raspitajse-staging-$name.lock"
    flock -xn 7
    deny snapshot "$old" "$new"
    grep -q busy "$fixture/log"
    exec 7<&-
done
seal=$(invoke snapshot "$old" "$new")
[[ $seal =~ ^[0-9a-f]{64}$ ]]
deny snapshot "$old" "$new"
restore=(restore "$old" "$new" "$seal")
# Interrupt the actual candidate loop after nine successful rsync calls.
git update-ref --no-deref HEAD "$new"
if bash -c 'n=0; rsync(){ if (( ++n == 10 )); then exit 71; fi; command rsync "$@"; }; source "$1"' _ "$fixture/transfer" >"$fixture/partial"; then exit 1; else [[ $? == 71 ]]; fi
[[ $(grep -c '^Syncing changed file:' "$fixture/partial") == 10 ]]
invoke "${restore[@]}"
inventory | cmp - "$fixture/before"
echo 'PASS partial 9/22'
bash "$fixture/transfer" >"$fixture/full"
[[ $(grep -c '^Syncing changed file:' "$fixture/full") == 22 && $(cat "$marker") == "$new" ]]
inventory >"$fixture/complete"
invoke "${restore[@]}"
inventory | cmp - "$fixture/before"
echo 'PASS direct complete 22/22'
bash "$fixture/transfer" >"$fixture/repeated"
inventory | cmp - "$fixture/complete"
touch "$snap/extra"
deny "${restore[@]}"
grep -q extra "$fixture/log"
rm "$snap/extra"
echo 'damage' >>"$snap/23"
deny "${restore[@]}"
grep -q integrity "$fixture/log"
printf '%s\n' "$old" >"$snap/23"
inventory | cmp - "$fixture/complete"
mv "$modified" "$fixture/held"
ln -s "$marker" "$modified"
deny "${restore[@]}"
rm "$modified"
echo unexpected >"$modified"
deny "${restore[@]}"
grep -q unexpected_change "$fixture/log"
mv -f "$fixture/held" "$modified"
inventory | cmp - "$fixture/complete"
chmod 600 "$modified"
deny "${restore[@]}"
chmod 644 "$modified"
mv "$site/wp-content/mu-plugins" "$fixture/elsewhere"
ln -s "$fixture/elsewhere" "$site/wp-content/mu-plugins"
deny "${restore[@]}"
grep -q parent "$fixture/log"
rm "$site/wp-content/mu-plugins"
mv "$fixture/elsewhere" "$site/wp-content/mu-plugins"
inventory | cmp - "$fixture/complete"
# A failed copy must propagate failure, never a verified success.
rm "$fixture/bin/cp"
ln -s /bin/false "$fixture/bin/cp"
if invoke "${restore[@]}" >"$fixture/log" 2>&1; then exit 1; fi
if grep -q PASS "$fixture/log"; then exit 1; fi
rm "$fixture/bin/cp"
ln -s "$(command -v cp)" "$fixture/bin/cp"
invoke "${restore[@]}"
inventory | cmp - "$fixture/before"
echo 'PASS complete 22/22 and retry after interrupted restore'
echo 'PASS pair scope locks collision corruption symlink drift and copy failure'
