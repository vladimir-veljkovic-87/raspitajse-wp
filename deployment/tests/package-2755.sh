#!/usr/bin/env bash
# Run only in the disposable offline build container, from a clean checkout.
set -euo pipefail
[[ -f /.dockerenv && $PWD == /fresh && $(ls /sys/class/net) == lo ]]
old=8bba193a0c81813dc9d4c022f0fbe2b05f9640da
new=4340255ac3909ee3f3f83de864244e881c87f09c
d=$(mktemp -d)
trap 'rm -rf -- "$d"' EXIT
roots=(index.php license.txt readme.html wp-activate.php wp-blog-header.php wp-comments-post.php wp-cron.php wp-links-opml.php wp-load.php wp-login.php wp-mail.php wp-settings.php wp-signup.php wp-trackback.php xmlrpc.php)
mapfile -t delta < <(git diff --name-only --no-renames "$old" "$new" -- wp-content)
[[ ${#delta[@]} == 22 ]]
for rev in "$old" "$new"; do
    list=(wp-content/plugins/raspitajse-communications)
    for p in "${delta[@]}"; do
        if git cat-file -e "$rev:$p" 2>/dev/null; then list+=("$p"); fi
    done
    if [[ $rev == "$old" ]]; then
        list+=("${roots[@]}" wp-admin/about.php wp-includes/version.php wp-content/plugins/wpforms-lite/readme.txt)
    fi
    mkdir "$d/$rev"
    git archive "$rev" -- "${list[@]}" | tar -xC "$d/$rev"
done
# No live defaults in the package, even if a template is executed directly.
for file in recover-changed-2754 verify-changed-2755; do
    {
        echo '[[ $PWD =~ ^/tmp/rs2755[.][a-zA-Z0-9]{10}/repo/raspitajse-wp$ && $(pwd -P) == "$PWD" ]] || exit 91'
        echo 'drill=${PWD%/repo/raspitajse-wp}'
        echo '[[ -O $drill && $(stat -c %a "$drill") == 700 && $HOME == "$drill" ]] || exit 92'
        sed -e 's|^home=.*|home=$drill|' -e 's|== u601262303|== "$USER"|' \
            -e 's|/tmp/raspitajse-staging-|"$drill"/raspitajse-staging-|g' \
            -e 's|domains/raspitajse.com/public_html/public_html_stage|site|g' \
            "deployment/$file.sh"
    } >"$d/$file"
    if grep -Eq 'u601262303|/home/|public_html|/tmp/raspitajse-staging-' "$d/$file"; then exit 2; fi
done
cp deployment/tests/drill-2755.sh "$d/drill"
if grep -En '[<>]\(' "$d"/{drill,recover-changed-2754,verify-changed-2755}; then exit 3; fi
for script in "$d"/{drill,recover-changed-2754,verify-changed-2755}; do bash -n "$script"; done
[[ $(du -sk "$d" | cut -f1) -lt 8192 ]]
[[ -z $(find "$d" ! -type d ! -type f -print -quit) ]]
[[ -z $(find "$d" \( -name wp-config.php -o -name .env -o -name .git \) -print -quit) ]]
tar -C "$d" -czf /out/drill.tgz -- "$old" "$new" recover-changed-2754 verify-changed-2755 drill
sha256sum /out/drill.tgz
