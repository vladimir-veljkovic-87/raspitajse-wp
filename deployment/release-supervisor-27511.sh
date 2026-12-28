#!/usr/bin/env bash
set -Eeuo pipefail
[[ $# == 1 && $1 == --approve-isolated-staging-deploy-without-full-backup ]] || { echo 'NO ACTION: explicit isolated staging deploy approval without full backup required'; exit 2; }
umask 077
echo 'WAIVED_BY_OWNER: full backup and data restore drill. Code rollback only.'
export LC_ALL=C GIT_OPTIONAL_LOCKS=0 GIT_NO_LAZY_FETCH=1 GIT_NO_REPLACE_OBJECTS=1
unset GIT_DIR GIT_WORK_TREE GIT_INDEX_FILE GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES
home=/home/u601262303
tools=$home/deploy-tools/2758
repo=$home/repo/raspitajse-wp
site=$home/domains/raspitajse.com/public_html/public_html_stage
state=$home/deploy-state
marker=$state/raspitajse-staging.commit
manifest=$state/raspitajse-staging-communications.manifest
old=8bba193a0c81813dc9d4c022f0fbe2b05f9640da
new=4340255ac3909ee3f3f83de864244e881c87f09c
branch=feature/task-2.75.2-hpos-restore
runner=/tmp/raspitajse-staging-owned-cron-runner.lock
runtime=/tmp/raspitajse-staging-runtime.lock
[[ $(id -un) == u601262303 && $HOME == "$home" && $0 == "$tools/release-supervisor-27511.sh" ]]
for d in "$tools" "$repo" "$repo/.git" "$site" "$state"; do
    [[ -d $d && -O $d && $(realpath -e "$d") == "$d" ]]
done
cd "$repo"
regular(){ [[ ! -L $1 && -f $1 && -O $1 && $(stat -c %h "$1") == 1 ]]; }
sha(){ sha256sum | cut -c1-64; }
stamp(){
    regular "$1" || exit 41
    stat -c %d:%i:%a:%y:%z "$1"
    sha <"$1"
}
for f in "$tools"/{release-supervisor-27511,recover-changed-2754,verify-changed-2755}.sh; do regular "$f"; done
export RECOVERY_MODE=inherited RECOVERY_PROFILE=report2757
recover(){ bash "$tools/recover-changed-2754.sh" "$1" "$old" "$new" "${@:2}"; }
locks(){
    recover check-locks
    [[ $(stamp "$runner") == "$r0" && $(stamp "$runtime") == "$t0" ]]
}
identity(){
    local dirty
    dirty=$(git status --porcelain --untracked-files=all --ignore-submodules=none)
    [[ -z $dirty && $(git rev-parse HEAD) == "$1" &&
       $(git symbolic-ref HEAD) == "refs/heads/$2" &&
       $(git rev-parse "refs/remotes/origin/$branch") == "$new" &&
       $(git rev-parse "refs/heads/$branch") == "$new" ]]
}
parents(){
    local p=$1 dir=$site part
    while [[ $p == */* ]]; do
        part=${p%%/*}
        p=${p#*/}
        dir=$dir/$part
        [[ ! -L $dir ]]
        if [[ $2 == before && $dir == "$site/wp-content/themes/superio-child/"@(template-jobs|wp-private-message) ]]; then
            [[ ! -e $dir ]]
            return
        fi
        [[ -d $dir && $(stat -c %a "$dir") == 755 ]]
    done
}
check(){
    local f=$1
    if [[ $2 == absent ]]; then [[ ! -L $f && ! -e $f ]]; return; fi
    regular "$f"
    [[ $(stat -c %a "$f") == "$3" && $(sha <"$f") == "$2" ]]
}
baseline(){
    identity "$old" "$prior"
    for i in "${!paths[@]}"; do
        parents "${paths[i]}" before
        check "$site/${paths[i]}" "${before[i]}" "${mode[i]}"
    done
    printf '%s\n' "$old" | cmp - "$marker"
    [[ $(metadata) == "$initial" ]]
}
metadata(){
    for file in "$marker" "$manifest"; do
        if [[ ! -e $file && ! -L $file ]]; then echo absent; else regular "$file" || exit 42; stat -c %a "$file"; sha <"$file"; fi
    done
}
rollback(){
    locks
    # Never let restore mistake an untouched slot collision for our write.
    local j
    for ((j=started; j<22; j++)); do
        check "$site/${paths[j]}" "${before[j]}" "${mode[j]}"
    done
    recover restore "$seal"
    if [[ $(git rev-parse HEAD) == "$new" ]]; then
        identity "$new" "$branch"
        git -c core.hooksPath=/dev/null switch --no-overwrite-ignore "$prior"
    fi
    baseline
    locks
    echo 'ROLLBACK VERIFIED: code only'
}
armed=no
src=
finish(){
    rc=$?
    trap - EXIT
    trap '' INT TERM HUP
    if [[ $armed == yes ]]; then
        set +e
        ( set -e; rollback )
        result=$?
        set -e
        if (( result != 0 )); then echo 'INTERVENTION REQUIRED: KEEP EXTERNAL ISOLATION' >&2; rc=70; fi
    fi
    exec 9<&-
    exec 8<&-
    if [[ -n $src && $src == "$state"/.source.* && -O $src && ! -L $src ]]; then rm -rf -- "$src"; fi
    exit "$rc"
}
trap finish EXIT
trap 'exit 72' INT TERM HUP
r0=$(stamp "$runner")
exec 8<"$runner"
flock -xn -E 71 8
if [[ ! -e $runtime ]]; then
    [[ ! -L $runtime ]]
    private=$(mktemp /tmp/.rs-runtime.XXXXXXXXXX)
    if ! ln -T "$private" "$runtime"; then unlink "$private"; exit 43; fi
    unlink "$private"
fi
t0=$(stamp "$runtime")
exec 9<"$runtime"
flock -xn -E 71 9
locks
prior=$(git symbolic-ref --short HEAD)
[[ $prior == feature/* || $prior == staging ]]
[[ $(git rev-parse "refs/remotes/origin/$branch") == "$new" ]] || exit 73
identity "$old" "$prior"
initial=$(metadata)
plan=$(git diff --no-renames --name-only "$old" "$new" -- wp-content)
mapfile -t paths <<< "$plan"
[[ ${#paths[@]} == 22 ]]
src=$(mktemp -d "$state/.source.XXXXXXXXXX")
for i in "${!paths[@]}"; do
    p=${paths[i]}
    [[ $p =~ ^wp-content/(mu-plugins|themes/superio-child|plugins/raspitajse-communications)/[a-zA-Z0-9_./-]+$ && $p != *..* && $p != */tests/* ]]
    mode[i]=644
    case "$p" in wp-content/themes/superio-child/functions.php|wp-content/themes/superio-child/style.css) mode[i]=600;; esac
    before[i]=absent
    if git cat-file -e "$old:$p" 2>/dev/null; then before[i]=$(git cat-file blob "$old:$p" | sha); fi
    mkdir -p "$src/${p%/*}"
    git cat-file blob "$new:$p" >"$src/$p"
    chmod "${mode[i]}" "$src/$p"
    after[i]=$(sha <"$src/$p")
    printf '%s %s %s %s\n' "$p" "${before[i]}" "${after[i]}" "${mode[i]}" >>"$src/plan"
done
# SHA-256 of path, old SHA or absent, new SHA, mode from report 6dc4b895.
[[ $(sha <"$src/plan") == 8a353d7976999924a9a205172b63eac41ea48bf491e05ebcb4518c0d33030726 ]]
baseline
seal=$(recover snapshot)
[[ $seal =~ ^[0-9a-f]{64}$ ]]
echo "SNAPSHOT $seal"
baseline
locks
started=0
armed=yes
git -c core.hooksPath=/dev/null switch --no-overwrite-ignore "$branch"
identity "$new" "$branch"
for i in "${!paths[@]}"; do
    p=${paths[i]}
    locks
    check "$src/$p" "${after[i]}" "${mode[i]}"
    case "$i" in
        19) mkdir -m755 "$site/wp-content/themes/superio-child/template-jobs"
            mkdir -m755 "$site/wp-content/themes/superio-child/template-jobs/employees-styles";;
        20) mkdir -m755 "$site/wp-content/themes/superio-child/wp-private-message";;
    esac
    parents "$p" after
    check "$site/$p" "${before[i]}" "${mode[i]}"
    started=$((i+1))
    (cd "$src"; rsync -a --checksum --no-times -- "$p" "$site/$p")
    check "$site/$p" "${after[i]}" "${mode[i]}"
    echo "TRANSFER $((i+1))"
done
comm=wp-content/plugins/raspitajse-communications
digest=$(cd "$comm"; find . -type f -print0 | sort -z | xargs -0 sha256sum | sha)
printf 'format=1\ncommit=%s\ncommunications_sha256=%s\n' "$new" "$digest" >"$src/manifest"
printf '%s\n' "$new" >"$src/marker"
chmod 644 "$src/manifest" "$src/marker"
locks
identity "$new" "$branch"
[[ $(metadata) == "$initial" ]]
mv -T "$src/manifest" "$manifest"
mv -T "$src/marker" "$marker"
bash "$tools/verify-changed-2755.sh"
for i in "${!paths[@]}"; do check "$site/${paths[i]}" "${after[i]}" "${mode[i]}"; done
locks
armed=no
echo 'VERIFIED 22/22: keep isolation for data and runtime gates'
