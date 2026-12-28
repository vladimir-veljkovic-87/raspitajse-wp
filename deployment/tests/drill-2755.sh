#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
export LC_ALL=C
d=$PWD
[[ $d =~ ^/tmp/rs2755[.][a-zA-Z0-9]{10}$ && $(pwd -P) == "$d" && -O $d && $(stat -c %a "$d") == 700 ]]
[[ $# == 0 && -z $(find . -type l -print -quit) ]]
for p in repo site deploy-state recover verify raspitajse-staging-{owned-cron-runner,runtime}.lock; do
    [[ ! -e $p ]]
done
export HOME=$d TMPDIR=$d USER=$(id -un) GIT_CONFIG_NOSYSTEM=1 GIT_CONFIG_GLOBAL=/dev/null
export GIT_AUTHOR_NAME=Drill GIT_COMMITTER_NAME=Drill GIT_AUTHOR_EMAIL=drill@example.invalid GIT_COMMITTER_EMAIL=drill@example.invalid
export GIT_AUTHOR_DATE=2026-01-01T00:00:00Z GIT_COMMITTER_DATE=2026-01-01T00:00:00Z
old=8bba193a0c81813dc9d4c022f0fbe2b05f9640da
new=4340255ac3909ee3f3f83de864244e881c87f09c
branch=feature/task-2.75.2-hpos-restore
repo=$d/repo/raspitajse-wp
site=$d/site
state=$d/deploy-state
marker=$state/raspitajse-staging.commit
manifest=$state/raspitajse-staging-communications.manifest
comm=wp-content/plugins/raspitajse-communications
mkdir -p "$repo" "$site" "$state"
touch "$d"/raspitajse-staging-{owned-cron-runner,runtime}.lock
cd "$repo"
git init -q --template= -b "$branch"
cp -R "$d/$old/." .
git add -f .
git commit -qm before
a=$(git rev-parse HEAD)
cp -R "$d/$old/." "$site/"
cp -R "$d/$new/." .
git add -f .
git commit -qm after
b=$(git rev-parse HEAD)
git update-ref "refs/remotes/origin/$branch" "$b"
# Process substitution opens /dev/fd/N, which is absent in the hosting jail.
changed_paths=$(git diff --no-renames --name-only "$a" "$b" -- wp-content)
mapfile -t plan <<< "$changed_paths"
[[ ${#plan[@]} == 22 ]]
sed "s/^old=.*/old=$a/; s/^new=.*/new=$b/" "$d/recover-changed-2754" >"$d/recover"
sed "s/^old=.*/old=$a/; s/^new=.*/new=$b/" "$d/verify-changed-2755" >"$d/verify"
if (cd "$d" && bash "$d/recover" snapshot "$a" "$b"); then exit 1; fi
if bash "$d/verify" / >"$d/blocked" 2>&1; then exit 1; fi
echo PASS-fixed-roots
printf '%s\n' "$a" >"$marker"
echo prior >"$manifest"
echo host-only >"$site/wp-content/mu-plugins/host-only"
changed=$site/wp-content/mu-plugins/raspitajse-staging-mail-safety.php
echo prior >>"$changed"
chmod 640 "$changed"
inventory(){
    (cd "$site"; find . -printf '%y %m %p\n' | sort; find . -type f -print0 | sort -z | xargs -0 sha256sum)
    stat -c %a "$marker" "$manifest"
    sha256sum "$marker" "$manifest"
}
inventory >"$d/before"
git update-ref --no-deref HEAD "$a"
for name in owned-cron-runner runtime; do
    exec 7<"$d/raspitajse-staging-$name.lock"
    flock -xn 7
    if bash "$d/recover" snapshot "$a" "$b" 7<&- >"$d/blocked" 2>&1; then exit 1; fi
    grep -qx 'FAIL recovery: busy' "$d/blocked"
    exec 7<&-
done
echo PASS-contention
seal=$(bash "$d/recover" snapshot "$a" "$b")
[[ $seal =~ ^[0-9a-f]{64}$ ]]
git symbolic-ref HEAD "refs/heads/$branch"
restore(){
    bash "$d/recover" restore "$a" "$b" "$seal"
    inventory | cmp - "$d/before"
}
transfer(){
    local p
    for p in "${plan[@]:0:$1}"; do
        chmod 644 "$p"
        rsync -aR --no-implied-dirs --checksum --no-times --omit-dir-times -- "$p" "$site/"
    done
}
transfer 9
restore
echo PASS-partial-9
transfer 22
digest=$(cd "$comm"; find . -type f -print0 | sort -z | xargs -0 sha256sum | sha256sum | cut -d' ' -f1)
printf 'format=1\ncommit=%s\ncommunications_sha256=%s\n' "$b" "$digest" >"$manifest"
printf '%s\n' "$b" >"$marker"
chmod 644 "$manifest" "$marker"
bash "$d/verify"
echo drift >>"$changed"
inventory >"$d/drift"
if bash "$d/recover" restore "$a" "$b" "$seal" >"$d/blocked" 2>&1; then exit 1; fi
grep -qx 'FAIL recovery: unexpected_change' "$d/blocked"
inventory | cmp - "$d/drift"
cp -p "${changed#"$site/"}" "$changed"
restore
echo PASS-full-22-drift-rollback
