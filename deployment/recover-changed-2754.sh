#!/usr/bin/env bash
# Explicit, single-pair recovery only. Never sourced by deploy-staging.sh.
set -eEuo pipefail
export LC_ALL=C GIT_OPTIONAL_LOCKS=0 GIT_NO_REPLACE_OBJECTS=1
unset GIT_DIR GIT_WORK_TREE GIT_INDEX_FILE GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES
umask 077
old=8bba193a0c81813dc9d4c022f0fbe2b05f9640da
new=4340255ac3909ee3f3f83de864244e881c87f09c
home=/home/u601262303
site=$home/domains/raspitajse.com/public_html/public_html_stage
state=$home/deploy-state
repo=$home/repo/raspitajse-wp
marker=$state/raspitajse-staging.commit
manifest=$state/raspitajse-staging-communications.manifest
snap=$state/recovery-$old-$new
fail(){ echo "FAIL recovery: $1" >&2; exit 1; }
[[ $(id -un) == u601262303 && $HOME == "$home" ]] || fail identity
[[ ${2:-} == "$old" && ${3:-} == "$new" ]] || fail pair
[[ ( $1 == snapshot && $# == 3 ) || ( $1 == restore && $# == 4 && $4 =~ ^[0-9a-f]{64}$ ) ||
   ( $1 == check-locks && $# == 3 && ${RECOVERY_MODE:-} == inherited ) ]] || fail arguments
for root in "$site" "$state" "$repo" "$repo/.git"; do
    [[ -d $root && $(realpath -e "$root") == "$root" ]] || fail root
done

# Only regular, single-link files are eligible. Never create or unlink locks.
regular(){
    [[ -f $1 && ! -L $1 && -O $1 && $(stat -c %h "$1") == 1 ]] || fail file
}
lock(){
    local path=$1 fd=$2
    regular "$path"
    if [[ ${RECOVERY_MODE:-standalone} == inherited ]]; then
        # fdinfo is per open file description. A competing lock on the
        # same inode, an unlocked duplicate open or a read lock cannot pass.
        [[ /proc/self/fd/$fd -ef $path ]] || fail descriptor
        local tag seq kind advisory access pid object start end extra
        while read -r tag seq kind advisory access pid object start end extra; do
            if [[ $tag == lock: && $kind == FLOCK && $advisory == ADVISORY &&
                  $access == WRITE && $start == 0 && $end == EOF && -z $extra &&
                  ${object##*:} == "$(stat -c %i "$path")" ]]; then
                regular "$path"
                [[ /proc/self/fd/$fd -ef $path ]] || fail descriptor
                return
            fi
        done <"/proc/self/fdinfo/$fd"
        fail unlocked
    fi
    [[ ${RECOVERY_MODE:-standalone} == standalone ]] || fail mode
    if [[ $fd == 8 ]]; then exec 8<"$path"; else exec 9<"$path"; fi
    [[ /dev/fd/$fd -ef $path || /proc/self/fd/$fd -ef $path ]] || fail descriptor
    flock -xn "$fd" || fail busy
}
lock /tmp/raspitajse-staging-owned-cron-runner.lock 8
lock /tmp/raspitajse-staging-runtime.lock 9
if [[ $1 == check-locks ]]; then exit 0; fi
cd "$repo"
head=$(git rev-parse --verify HEAD)
[[ $head == "$old" || $head == "$new" ]] || fail head
git cat-file -e "$old^{commit}"
git cat-file -e "$new^{commit}"
regular "$marker"
hash(){ sha256sum | cut -d' ' -f1; }
fingerprint(){
    [[ ! -L $1 ]] || fail symlink
    if [[ ! -e $1 ]]; then echo absent; return; fi
    regular "$1"
    local digest mode
    digest=$(hash <"$1")
    mode=$(stat -c %a "$1")
    [[ $mode =~ ^[0-7]{3}$ ]] || fail permissions
    echo "$mode:$digest"
}
# Build the plan solely from immutable Git objects, never from snapshot input.
plan=$(git diff --name-only --no-renames "$old" "$new" -- wp-content)
mapfile -t paths <<< "$plan"
[[ ${#paths[@]} == 22 ]] || fail scope
declare -a files expected parents
declare -A seen
for p in "${paths[@]}"; do
    case "$p" in
        wp-content/mu-plugins/*|wp-content/themes/superio-child/*|wp-content/plugins/raspitajse-communications/*) ;;
        *) fail scope ;;
    esac
    [[ $p =~ ^[a-zA-Z0-9_./-]+$ && $p != *..* && $p != */tests/* ]] || fail path
    d=$site
    IFS=/ read -ra parts <<< "${p%/*}"
    for part in "${parts[@]}"; do
        d=$d/$part
        [[ ! -L $d && ( ! -e $d || ( -d $d && -x $d ) ) ]] || fail parent
        if [[ ! ${seen[$d]+yes} ]]; then parents+=("$d"); seen[$d]=1; fi
    done
    files+=("$site/$p")
    blob=$(git show "$new:$p" | hash)
    mode=644
    if [[ ${RECOVERY_MODE:-} == inherited && ${RECOVERY_PROFILE:-} == report2757 && ( $p == wp-content/themes/superio-child/functions.php || $p == wp-content/themes/superio-child/style.css ) ]]; then
        mode=600
    fi
    expected+=("$mode:$blob")
done
comm=wp-content/plugins/raspitajse-communications
tree=$(git ls-tree -r --name-only "$new" -- "$comm")
commhash=$(while read -r p; do
    digest=$(git show "$new:$p" | hash) || exit 1
    printf '%s  ./%s\n' "$digest" "${p#"$comm"/}"
done <<< "$tree" | hash)
files+=("$manifest" "$marker")
expected+=("644:$(printf 'format=1\ncommit=%s\ncommunications_sha256=%s\n' "$new" "$commhash" | hash)" "644:$(printf '%s\n' "$new" | hash)")
tmp=
scratch=
cleanup(){
    if [[ -n $scratch ]]; then rm -f -- "$scratch"; fi
    if [[ -n $tmp && $tmp == "$state"/.recovery.* ]]; then rm -rf -- "$tmp"; fi
}
trap cleanup EXIT
trap 'exit 1' HUP INT TERM

# No untrusted path is ever parsed. One fixed slot per target, plus directory flags.
ledger(){
    local dir=$1 i entry
    shopt -s dotglob nullglob
    for entry in "$dir"/*; do
        [[ ${entry##*/} =~ ^(dirs|[0-9]|1[0-9]|2[0-3])$ ]] || fail extra
    done
    printf '%s\n%s\n%s\n' "$old" "$new" "$plan"
    for i in "${!files[@]}"; do fingerprint "$dir/$i" || exit 1; done
    regular "$dir/dirs"
    hash <"$dir/dirs"
}
if [[ $1 == snapshot ]]; then
    [[ $head == "$old" && ! -e $snap && ! -L $snap ]] || fail baseline
    printf '%s\n' "$old" | cmp -s - "$marker" || fail marker
    tmp=$(mktemp -d "$state/.recovery.XXXXXXXX")
    for d in "${parents[@]}"; do
        if [[ -d $d ]]; then echo present; else echo absent; fi
    done >"$tmp/dirs"
    for i in "${!files[@]}"; do
        f=${files[i]}
        before=$(fingerprint "$f")
        if [[ $before != absent ]]; then cp -p -- "$f" "$tmp/$i"; fi
        copied=$(fingerprint "$tmp/$i")
        [[ $before == "$copied" ]] || fail copy
    done
    seal=$(ledger "$tmp" | hash)
    for i in "${!files[@]}"; do
        live=$(fingerprint "${files[i]}")
        saved=$(fingerprint "$tmp/$i")
        [[ $live == "$saved" ]] || fail snapshot_drift
    done
    mv -Tn -- "$tmp" "$snap"
    [[ ! -e $tmp ]] || fail publication
    tmp=
    published=$(ledger "$snap" | hash)
    [[ $published == "$seal" ]] || fail publication
    echo "$seal"
    exit 0
fi

[[ -d $snap && ! -L $snap && -O $snap && $(stat -c %a "$snap") == 700 ]] || fail snapshot
seal=$(ledger "$snap" | hash)
[[ $seal == "$4" ]] || fail integrity
mapfile -t flags <"$snap/dirs"
[[ ${#flags[@]} == ${#parents[@]} ]] || fail directory_count
for i in "${!parents[@]}"; do
    [[ ${flags[i]} == absent || -d ${parents[i]} ]] || fail missing_parent
done
# Validate every slot before any overwrite, then check again immediately before it.
declare -a original observed
for i in "${!files[@]}"; do
    original[i]=$(fingerprint "$snap/$i")
    observed[i]=$(fingerprint "${files[i]}")
    [[ ${observed[i]} == "${original[i]}" || ${observed[i]} == "${expected[i]}" ]] || fail unexpected_change
done
for i in "${!files[@]}"; do
    if (( i == 22 )); then
        for ((j=${#parents[@]}-1;j>=0;j--)); do
            d=${parents[j]}
            if [[ ${flags[j]} == absent && -d $d ]]; then rmdir -- "$d"; fi
        done
    fi
    f=${files[i]}
    now=$(fingerprint "$f")
    [[ $now == "${observed[i]}" ]] || fail concurrent_change
    if [[ $now != "${original[i]}" ]]; then
        if [[ ${original[i]} == absent ]]; then
            rm -- "$f"
        else
            scratch=$(mktemp "${f%/*}/.restore.XXXXXXXX")
            cp -p -- "$snap/$i" "$scratch"
            mv -T -- "$scratch" "$f"
            scratch=
        fi
    fi
    restored=$(fingerprint "$f")
    [[ $restored == "${original[i]}" ]] || fail verification
done
for i in "${!files[@]}"; do
    restored=$(fingerprint "${files[i]}")
    [[ $restored == "${original[i]}" ]] || fail final
done
echo 'PASS verified changed rollback'
