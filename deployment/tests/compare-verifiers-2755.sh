#!/usr/bin/env bash
set -Eeuo pipefail
[[ -f /.dockerenv && $PWD == /fresh && $(ls /sys/class/net) == lo ]]
old=8bba193a0c81813dc9d4c022f0fbe2b05f9640da
new=4340255ac3909ee3f3f83de864244e881c87f09c
branch=feature/task-2.75.2-hpos-restore
d=$(mktemp -d)
trap 'rm -rf -- "$d"' EXIT
site=$d/domains/raspitajse.com/public_html/public_html_stage
repo=$d/repo/raspitajse-wp
marker=$d/deploy-state/raspitajse-staging.commit
manifest=$d/deploy-state/raspitajse-staging-communications.manifest
mkdir -p "$site" "$d/deploy-state"
git clone -q --shared --no-checkout . "$repo"
sed "s|/home/u601262303|$d|g" deployment/verify-staging-release.sh >"$d/python"
sed "s|^home=.*|home=$d|;s|== u601262303|== $(id -un)|" deployment/verify-changed-2755.sh >"$d/bash"
cd "$repo"
git checkout -qb "$branch" "$new"
git update-ref "refs/remotes/origin/$branch" "$new"
comm=wp-content/plugins/raspitajse-communications
mapfile -t delta < <(git diff --name-only "$old" "$new" -- wp-content)
cp -a --parents wp-admin wp-includes wp-content/plugins/wpforms-lite "$comm" "${delta[@]}" \
    index.php license.txt readme.html wp-activate.php wp-blog-header.php wp-comments-post.php wp-cron.php wp-links-opml.php wp-load.php wp-login.php wp-mail.php wp-settings.php wp-signup.php wp-trackback.php xmlrpc.php "$site/"
printf '%s\n' "$new" >"$marker"
digest=$(cd "$comm"; find . -type f -print0 | sort -z | xargs -0 sha256sum | sha256sum | cut -d' ' -f1)
printf 'format=1\ncommit=%s\ncommunications_sha256=%s\n' "$new" "$digest" >"$manifest"
compare(){
    local p=reject b=reject
    if bash "$d/python" "$branch" "$old" "$new" "$repo" "$site" "$marker" "$manifest" >"$d/log" 2>&1; then p=accept; fi
    if HOME=$d bash "$d/bash" >>"$d/log" 2>&1; then b=accept; fi
    if [[ $p != "$1" || $b != "$1" ]]; then echo "FAIL $2 $p $b"; tail -5 "$d/log"; exit 1; fi
    echo "PASS both $2 $p"
}
compare accept clean
git update-ref "refs/remotes/origin/$branch" "$old"
compare reject reference
git update-ref "refs/remotes/origin/$branch" "$new"
git checkout -q --detach
compare reject branch
git checkout -q "$branch"
echo invalid >>"$marker"
compare reject marker
printf '%s\n' "$new" >"$marker"
cp -p "$manifest" "$d/prior"
echo invalid >>"$manifest"
compare reject manifest
cp -p "$d/prior" "$manifest"
echo drift >>"$site/${delta[0]}"
compare reject changed
cp -p "${delta[0]}" "$site/${delta[0]}"
mv "$site/wp-admin" "$d/admin"
ln -s "$d/admin" "$site/wp-admin"
compare reject symlink
rm "$site/wp-admin"
mv "$d/admin" "$site/wp-admin"
touch "$site/wp-content/plugins/wpforms-lite/extra"
compare reject vendor
echo '/wp-admin/local-extra' >>.git/info/exclude
touch wp-admin/local-extra
rm "$site/wp-content/plugins/wpforms-lite/extra"
compare reject ignored
rm wp-admin/local-extra
echo modified >>wp-includes/version.php
compare reject dirty
