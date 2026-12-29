#!/usr/bin/env bash
set -euo pipefail
[[ $PWD == /fresh && -f /.dockerenv && $(ls /sys/class/net) == lo && ! -e /dev/fd ]]
case ${1:-original} in
    original) supervisor=release-supervisor-2758; flag=--execute-isolated-backed-up-approved;;
    staging-only) supervisor=release-supervisor-27511; flag=--approve-isolated-staging-deploy-without-full-backup;;
    *) exit 2;;
esac
d=$(mktemp -d)
trap 'rm -rf -- "$d"' EXIT
old=8bba193a0c81813dc9d4c022f0fbe2b05f9640da
new=4340255ac3909ee3f3f83de864244e881c87f09c
branch=feature/task-2.75.2-hpos-restore
repo=$d/repo/raspitajse-wp
site=$d/domains/raspitajse.com/public_html/public_html_stage
state=$d/deploy-state
tools=$d/deploy-tools/2758
mkdir -p "$site" "$tools" "$state" "$d/bin"
git clone -q --shared --no-checkout . "$repo"
for f in "$supervisor" recover-changed-2754 verify-changed-2755; do
    sed "s|^home=.*|home=$d|;s|== u601262303|== $(id -un)|;s|/tmp/raspitajse-staging-|$d/raspitajse-staging-|g;s|/tmp/.rs-runtime|$d/.rs-runtime|" "deployment/$f.sh" >"$tools/$f.sh"
done
cd "$repo"
git branch "$branch" "$new"
git update-ref "refs/remotes/origin/$branch" "$new"
git checkout -qb feature/prior "$old"
git archive "$old" wp-admin wp-includes wp-content/plugins/wpforms-lite wp-content/plugins/raspitajse-communications index.php license.txt readme.html wp-activate.php wp-blog-header.php wp-comments-post.php wp-cron.php wp-links-opml.php wp-load.php wp-login.php wp-mail.php wp-settings.php wp-signup.php wp-trackback.php xmlrpc.php | tar -xC "$site"
mkdir -p "$site/wp-content/themes/superio-child/assets/js"
find "$site" -type d -exec chmod 755 {} +
find "$site" -type f -exec chmod 644 {} +
plan=$(git diff --name-only "$old" "$new" -- wp-content)
mapfile -t paths <<< "$plan"
for p in "${paths[@]}"; do if [[ -f $p ]]; then cp --parents "$p" "$site"; fi; done
chmod 600 "$site"/wp-content/themes/superio-child/{functions.php,style.css}
echo "$old" >"$state/raspitajse-staging.commit"
prior_manifest(){
    local digest
    digest=$(cd wp-content/plugins/raspitajse-communications; find . -type f -print0 | sort -z | xargs -0 sha256sum | sha256sum | cut -c1-64)
    printf 'format=1\ncommit=%s\ncommunications_sha256=%s\n' "$old" "$digest" >"$state/raspitajse-staging-communications.manifest"
}
prior_manifest
runner_lock=$d/raspitajse-staging-owned-cron-runner.lock
echo sentinel >"$runner_lock"
runner_stamp(){
    stat -c %d:%i:%a:%h:%y:%z "$runner_lock"
    sha256sum "$runner_lock"
}
export -f runner_stamp
export runner_lock
# Execute the real lock path with inert dependencies. Pause immediately
# after successful acquisition, before the watchdog or any job can start.
mkdir "$d/tools"
runner=$d/tools/runner
touch "$d/tools/raspitajse-staging-owned-cron-guard.php"
printf '#!/bin/bash\ntouch "%s/wp-called"\nexit 99\n' "$d" >"$d/bin/wp"
chmod +x "$d/bin/wp"
sed -e "s|/home/u601262303/|$d/|g;s|/tmp/raspitajse-staging-owned-cron-runner.lock|$runner_lock|;s|/usr/local/bin/wp|$d/bin/wp|;s|/usr/bin/php|/bin/true|" \
    /fresh/tools/raspitajse-staging-owned-cron-runner.sh | awk '
    {print}
    /^check_lock_identity$/ && ++hits == 2 {
        print "echo ready >\"$HOME/ready\"; read -r reply <\"$HOME/release\"; FINISHED=1; exit 0"
    }' >"$runner"
bash -n "$runner"
grep -q '^echo ready' "$runner"
external=${2:-no}
if [[ $external == external ]]; then
    mkdir -m700 "$d/deploy-tools/27512"
    runner=$d/deploy-tools/27512/owned-cron-27512.sh
    sed -e "s|/home/u601262303|$d|g;s|== u601262303|== $(id -un)|;s|/tmp/raspitajse-staging-owned-cron-runner.lock|$runner_lock|;s|/usr/local/bin/wp|$d/bin/wp|;s|/usr/bin/php|/bin/true|" \
        /fresh/deployment/owned-cron-27512.sh | awk '
        {print}
        /^check_lock_identity$/ && ++hits == 2 {
            print "if [[ ${PAUSE_TEST:-} == yes ]]; then echo ready >\"$HOME/ready\"; read -r reply <\"$HOME/release\"; FINISHED=1; exit 0; fi"
        }' >"$runner"
    chmod 600 "$runner"
    cat >"$d/bin/wp" <<'STUB'
#!/bin/bash
set -eu
[[ $PWD == "$HOME/repo/raspitajse-wp" &&
   $1 == "--path=$HOME/domains/raspitajse.com/public_html/public_html_stage" &&
   $3 == "--require=$PWD/tools/raspitajse-staging-owned-cron-guard.php" && $4 == eval ]] || exit 98
touch "$HOME/wp-called"
exit 99
STUB
fi
export TEST_RUNNER_PATH="$runner"
export HOME=$d PATH="$d/bin:$PATH" TARGET="$site"
probe_external(){
    [[ $external == external ]] || return 0
    [[ $(git rev-parse HEAD) == "$1" ]]
    if (cd /; bash "$runner") >"$d/result"; then exit 1; fi
    grep -q normal_mode_requires_staging_branch "$d/result"
    [[ ! -e $d/wp-called ]]
    if (cd /; bash "$runner" --check-only) >"$d/result"; then exit 1; fi
    grep -q snapshot_failed "$d/result"
    [[ -f $d/wp-called ]]
    unlink "$d/wp-called"
    echo "PASS-external-refs-$2"
}
cat >"$d/bin/rsync" <<'END'
#!/usr/bin/env bash
set -eu
n=$(cat "$HOME/count")
echo $((n+1)) >"$HOME/count"
for lock in "$HOME"/raspitajse-staging-*.lock; do
    rc=0
    flock -sn -E 71 "$lock" true 8<&- 9<&- || rc=$?
    [[ $rc == 71 ]] || exit 88
done
case "$CASE:$n" in
    success:0|success:9|success:21|interrupt:9)
        initial=$(runner_stamp)
        bash "$TEST_RUNNER_PATH" 8<&- 9<&- >"$HOME/result"
        grep -q '"result":"LOCKED"' "$HOME/result"
        grep -q '"executed_hooks":0' "$HOME/result"
        grep -q '"wordpress_bootstraps":0' "$HOME/result"
        [[ ! -e $HOME/wp-called && $(runner_stamp) == "$initial" ]]
        echo "$CASE:$n" >>"$HOME/contention"
        ;;
esac
case "$CASE:$n" in
    interrupt:9) exit 89;;
    drift:9) echo drift >>"$TARGET/wp-content/mu-plugins/raspitajse-account-auth.php"; exit 89;;
    inode:0) mv "$HOME/raspitajse-staging-runtime.lock" "$HOME/saved"; touch "$HOME/raspitajse-staging-runtime.lock"; exit 89;;
    mode:0) chmod 644 wp-content/themes/superio-child/functions.php;;
    verify:21) touch "$TARGET/wp-admin/extra";;
esac
exec /usr/bin/rsync "$@"
END
chmod +x "$d/bin/rsync"
inventory(){
    (cd "$site"; find . -printf '%y %m %p\n' | sort; find . -type f -print0 | sort -z | xargs -0 sha256sum)
    stat -c %a "$state"/raspitajse-*
    sha256sum "$state"/raspitajse-*
    git rev-parse HEAD "refs/remotes/origin/$branch"
    git symbolic-ref HEAD
}
inventory >"$d/prior"
run(){
    export CASE=$1
    echo 0 >"$d/count"
    rc=0
    bash "$tools/$supervisor.sh" "${@:2}" >"$d/log" 2>&1 || rc=$?
    tail -5 "$d/log"
    for l in "$d"/raspitajse-staging-*.lock; do flock -xn "$l" true; done
}
run default
[[ $rc == 2 && ! -e $d/raspitajse-staging-runtime.lock ]]
for bad in absent symlink hardlink; do
    mv "$runner_lock" "$d/saved-lock"
    case $bad in
        symlink) ln -s "$d/saved-lock" "$runner_lock";;
        hardlink) ln "$d/saved-lock" "$runner_lock";;
    esac
    if bash "$runner" >"$d/result"; then exit 1; fi
    grep -q '"reason":"lock_file_invalid"' "$d/result"
    if [[ $bad == absent ]]; then [[ ! -e $runner_lock ]]; else unlink "$runner_lock"; fi
    mv "$d/saved-lock" "$runner_lock"
done
initial=$(runner_stamp)
if [[ $external == external ]]; then
    guard=$repo/tools/raspitajse-staging-owned-cron-guard.php
    mv "$guard" "$d/original"
    echo invalid >"$guard"
    if bash "$runner" --check-only >"$d/result"; then exit 1; fi
    grep -q guard_identity "$d/result"
    mv "$d/original" "$guard"
    echo PASS-guard-rejection
fi
probe_external "$old" baseline
mkfifo "$d/ready" "$d/release"
PAUSE_TEST=yes timeout 20 bash "$runner" >"$d/result" &
pid=$!
timeout 10 grep -qx ready "$d/ready"
rc=0
bash "$tools/$supervisor.sh" "$flag" >"$d/log" 2>&1 || rc=$?
# Original uses flock's default conflict status. The staging-only variant
# explicitly reserves 71 for contention.
if [[ $supervisor == release-supervisor-27511 ]]; then
    [[ $rc == 71 ]]
else
    [[ $rc == 1 ]]
fi
[[ ! -e $state/recovery-$old-$new && ! -e $d/raspitajse-staging-runtime.lock ]]
timeout 5 bash -c 'echo done >"$HOME/release"'
wait "$pid"
flock -xn "$runner_lock" true
[[ $(runner_stamp) == "$initial" && ! -e $d/wp-called ]]
echo PASS-runner-first
if [[ $supervisor == release-supervisor-27511 ]]; then
    run legacy --execute-isolated-backed-up-approved
    [[ $rc == 2 && ! -e $d/raspitajse-staging-runtime.lock ]]
    echo PASS-default-and-legacy-denied
    mv "$site" "$d/alternate"
    ln -s "$d/alternate" "$site"
    run wrong-target "$flag"
    [[ $rc != 0 && ! -e $d/raspitajse-staging-runtime.lock ]]
    unlink "$site"
    mv "$d/alternate" "$site"
    echo PASS-wrong-target
    for name in owned-cron-runner runtime; do
        lock=$d/raspitajse-staging-$name.lock
        [[ -e $lock ]] || touch "$lock"
        exec 7<"$lock"
        flock -xn 7
        rc=0
        bash "$tools/$supervisor.sh" "$flag" 7<&- >"$d/log" 2>&1 || rc=$?
        [[ $rc == 71 && ! -e $state/recovery-$old-$new ]]
        exec 7<&-
        flock -xn "$lock" true
        echo "PASS-busy-$name"
    done
    git update-ref "refs/remotes/origin/$branch" "$old" "$new"
    run wrong-sha "$flag"
    [[ $rc == 73 && ! -e $state/recovery-$old-$new && $(cat "$d/count") == 0 ]]
    git update-ref "refs/remotes/origin/$branch" "$new" "$old"
    inventory | cmp - "$d/prior"
    echo PASS-wrong-sha
fi
echo collision >"$site/${paths[0]}"
run collision "$flag"
[[ $rc != 0 && $(cat "$site/${paths[0]}") == collision && $(cat "$d/count") == 0 ]]
unlink "$site/${paths[0]}"
for c in interrupt mode verify success inode drift; do
    run "$c" "$flag"
    case $c in
        success)
            [[ $rc == 0 && $(cat "$d/count") == 22 ]]
            grep -q 'VERIFIED 22/22' "$d/log"
            probe_external "$new" deployed
            git switch -q feature/prior
            for p in "${paths[@]}"; do
                if [[ -f $p ]]; then cp -p "$p" "$site/$p"; else unlink "$site/$p"; fi
            done
            chmod 600 "$site"/wp-content/themes/superio-child/{functions.php,style.css}
            rmdir "$site"/wp-content/themes/superio-child/{template-jobs/employees-styles,template-jobs,wp-private-message}
            echo "$old" >"$state/raspitajse-staging.commit"
            prior_manifest;;
        inode)
            [[ $rc == 70 ]]
            grep -q 'INTERVENTION REQUIRED' "$d/log"
            mv "$d/saved" "$d/raspitajse-staging-runtime.lock"
            git switch -q feature/prior;;
        drift)
            [[ $rc == 70 ]]
            grep -q 'INTERVENTION REQUIRED' "$d/log"
            grep -qx drift "$site/${paths[1]}"
            [[ $(runner_stamp) == "$initial" && ! -e $d/wp-called ]]
            printf '%s\n' interrupt:9 success:0 success:9 success:21 | cmp - "$d/contention"
            echo PASS-supervisor-first
            echo PASS-drift; break;;
        *)
            [[ $rc != 0 ]]
            grep -q 'ROLLBACK VERIFIED' "$d/log"
            probe_external "$old" "rollback-$c"
            case $c in
                interrupt) [[ $(cat "$d/count") == 10 ]];;
                mode) [[ $(cat "$d/count") == 17 ]];;
                verify) grep -q 'FAIL verify: parity' "$d/log"; unlink "$site/wp-admin/extra";;
            esac;;
    esac
    inventory | cmp - "$d/prior"
    mv "$state/recovery-$old-$new" "$d/$c"
    echo "PASS-$c"
done
