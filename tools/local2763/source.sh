#!/bin/bash
set -euo pipefail
export MSYS_NO_PATHCONV=1 GIT_NO_LAZY_FETCH=1
cd ../..
v=4340255ac3909ee3f3f83de864244e881c87f09c
id=$(docker run -d --pull never --network none -v rs2763_site:/data -w /data/www raspitajse-data-readiness-2715 sleep 300)
trap 'docker rm -f "$id" >/dev/null' EXIT
docker exec "$id" bash -c '[[ -z $(ls -A .) && ! -e /data/keys ]]'
git archive "$v" -- wp-admin wp-includes ':(top,glob)*.php' wp-content/themes/{superio,superio-child} wp-content/plugins/{cmb2,woocommerce,wp-job-board-pro,wp-private-message,wp-job-board-pro-wc-paid-listings,raspitajse-commerce,raspitajse-communications} wp-content/mu-plugins/raspitajse-{account-access,private,private-forms,account-auth,applicant-view,account-privacy,first-contact,job-seo,team,staging-mail-safety}.php wp-content/mu-plugins/rs-private-reply.js | docker exec -i "$id" tar xf -
paths=$(git diff --name-only 8bba193a "$v" -- wp-content)
[[ $(wc -l <<<"$paths") == 22 ]]
while read -r f; do
 h=$(git cat-file blob "$v:$f" | sha256sum)
 echo "${h%% *}  $f"
done <<<"$paths" | docker exec -i "$id" bash -c 'cat >/data/manifest; sha256sum -c --quiet /data/manifest && touch /data/installed-source'
echo 'PASS 22/22'
