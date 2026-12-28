#!/usr/bin/env bash
# Inserted into the private drill after standalone contention tests.
[[ $d =~ ^/tmp/rs2756[.][a-zA-Z0-9]{10}/new$ && $PWD == "$d/repo/raspitajse-wp" ]]
runner=$d/raspitajse-staging-owned-cron-runner.lock
runtime=$d/raspitajse-staging-runtime.lock
original=$(stat -c %d:%i "$runner")
safe_lock(){
    [[ -f $1 && -O $1 && ! -L $1 && $(stat -c %h "$1") == 1 ]]
}
acquire(){
    safe_lock "$runner" && [[ $(stat -c %d:%i "$runner") == "$original" ]] || exit 61
    exec 8<"$runner"
    [[ /proc/self/fd/8 -ef $runner ]]
    flock -xn 8
    trap 'exec 9<&-; exec 8<&-' EXIT
    trap 'exit 62' HUP INT TERM
    if [[ ! -e $runtime ]]; then
        [[ ! -L $runtime ]] || exit 63
        (set -C; : >"$runtime")
    fi
    safe_lock "$runtime" || exit 64
    exec 9<"$runtime"
    [[ /proc/self/fd/9 -ef $runtime ]]
    flock -xn 9
    export RECOVERY_MODE=inherited
}
contend(){
    local f rc
    for f in "$runner" "$runtime"; do
        safe_lock "$f"
        rc=0
        flock -E 71 -sn "$f" true 8<&- 9<&- || rc=$?
        [[ $rc == 71 ]]
    done
}
reenter(){
    [[ $(stat -c %d:%i "$runner") == "$original" ]]
    flock -xn "$runner" true
    flock -xn "$runtime" true
}
reject(){
    local rc=0
    bash "$d/recover" snapshot "$a" "$b" >"$d/rejected" 2>&1 || rc=$?
    [[ $rc == 1 ]]
    grep -qx "FAIL recovery: $1" "$d/rejected"
}
# Discard only the empty standalone fixture, before any supervisor starts.
safe_lock "$runtime"
unlink "$runtime"
set +e
( set -e; acquire; contend; exit 73 )
rc=$?
set -e
[[ $rc == 73 ]]
reenter
(
    acquire
    contend
    reject descriptor 8<&-
    reject descriptor 9<&8
    reject descriptor 7<&8 8<&9 9<&7
    reject unlocked 8<"$runner"
    mv "$runtime" "$runtime.saved"
    ln -s "$runtime.saved" "$runtime"
    reject file
    unlink "$runtime"
    touch "$runtime"
    reject descriptor
    mv -f "$runtime.saved" "$runtime"
    contend
)
reenter
echo PASS-descriptors
(
    acquire
    contend
    run_phases
    contend
)
reenter
echo PASS-continuous
