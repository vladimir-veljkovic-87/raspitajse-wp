#!/usr/bin/env bash
# Fixed pair only. Read-only, no fetch and no path arguments.
set -eEuo pipefail
export LC_ALL=C GIT_OPTIONAL_LOCKS=0 GIT_NO_REPLACE_OBJECTS=1 GIT_NO_LAZY_FETCH=1
unset GIT_DIR GIT_WORK_TREE GIT_INDEX_FILE GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES
old=8bba193a0c81813dc9d4c022f0fbe2b05f9640da
new=4340255ac3909ee3f3f83de864244e881c87f09c
branch=feature/task-2.75.2-hpos-restore
home=/home/u601262303
site=$home/domains/raspitajse.com/public_html/public_html_stage
repo=$home/repo/raspitajse-wp
state=$home/deploy-state
marker=$state/raspitajse-staging.commit
manifest=$state/raspitajse-staging-communications.manifest
fail(){ echo "FAIL verify: $1" >&2; exit 1; }
[[ $# == 0 && $(id -un) == u601262303 && $HOME == "$home" ]] || fail identity
for d in "$repo" "$repo/.git" "$site" "$state"; do
    [[ -d $d && $(realpath -e "$d") == "$d" ]] || fail root
done
cd "$repo"
git_state(){
    local dirty
    [[ $(git rev-parse --verify HEAD) == "$new" && $(git symbolic-ref HEAD) == refs/heads/$branch ]] || fail head
    [[ $(git rev-parse --verify "refs/remotes/origin/$branch") == "$new" ]] || fail reference
    git cat-file -e "$old^{commit}"
    dirty=$(git status --porcelain=v1 --untracked-files=all)
    [[ -z $dirty ]] || fail dirty
}
git_state
comm=wp-content/plugins/raspitajse-communications
packages=(wp-admin wp-includes wp-content/plugins/wpforms-lite "$comm")
roots=(index.php license.txt readme.html wp-activate.php wp-blog-header.php wp-comments-post.php wp-cron.php wp-links-opml.php wp-load.php wp-login.php wp-mail.php wp-settings.php wp-signup.php wp-trackback.php xmlrpc.php)
retired=(wp-content/plugins/{hostinger-ai-assistant,hostinger-easy-onboarding,google-analytics-for-wordpress})
plan=$(git diff --name-only --no-renames "$old" "$new" -- wp-content)
mapfile -t changed <<< "$plan"
[[ ${#changed[@]} == 22 ]] || fail scope
files=("${roots[@]}")
for p in "${changed[@]}"; do
    [[ $p =~ ^wp-content/(mu-plugins|themes/superio-child|plugins/raspitajse-communications)/[a-zA-Z0-9_./-]+$ && $p != *..* && $p != */tests/* ]] || fail path
    [[ $p == "$comm/"* ]] || files+=("$p")
done
sha(){ sha256sum | cut -d' ' -f1; }
regular(){ [[ -f $1 && ! -L $1 && $(realpath -e "$1") == "$1" ]] || fail file; }
tree(){
    local p
    for p in "$@"; do
        [[ -d $p && ! -L $p && $(realpath -e "$p") == "$PWD/$p" ]] || fail directory
    done
    find "$@" ! -type f ! -type d -print0 | { if IFS= read -r -d '' p; then fail special; fi; }
    find "$@" -type d -print0 | sort -z
    find "$@" -type f -print0 | sort -z | xargs -0 -r sha256sum --
}
inventory(){
    cd "$1"
    local p
    for p in "${files[@]}"; do regular "$PWD/$p"; done
    sha256sum -- "${files[@]}"
    tree "${packages[@]}"
}
fingerprint(){
    local base p
    regular "$marker"; regular "$manifest"
    sha256sum "$marker" "$manifest"
    for base in "$repo" "$site"; do
        ( inventory "$base" )
        for p in "${retired[@]}"; do
            [[ ! -L $base/$p && ! -e $base/$p ]] || fail retired
        done
    done
}
before=$(fingerprint | sha)
printf '%s\n' "$new" | cmp -s - "$marker" || fail marker
# Compare actual raw bytes (even ignored entries) to Git objects without filters.
scope=("${packages[@]}" "${files[@]}")
tracked=$(git ls-tree -r "$new" -- "${scope[@]}" | awk '$1 !~ /^100(644|755)$/ || $2!="blob" || NF!=4 {exit 1} {print $4}' | sort)
actual=$(find "${scope[@]}" -type f -print | sort)
[[ $tracked == "$actual" ]] || fail inventory
expected=$(git ls-tree -r "$new" -- "${scope[@]}" | awk '{print $3}' | sha)
observed=$(git ls-tree -r --name-only "$new" -- "${scope[@]}" | git hash-object --no-filters --stdin-paths | sha)
[[ $expected == "$observed" ]] || fail blobs
source_hash=$(inventory "$repo" | sha)
target_hash=$(inventory "$site" | sha)
[[ $source_hash == "$target_hash" ]] || fail parity
grep -Eq "\\$""wp_version[[:space:]]*=[[:space:]]*'7[.]1[.]5'[[:space:]]*;" wp-includes/version.php || fail version
digest=$(cd "$comm"; find . -type f -print0 | sort -z | xargs -0 sha256sum | sha)
printf 'format=1\ncommit=%s\ncommunications_sha256=%s\n' "$new" "$digest" | cmp -s - "$manifest" || fail manifest
after=$(fingerprint | sha)
[[ $before == "$after" ]] || fail mutation
git_state
echo 'PASS verify changed 22'
