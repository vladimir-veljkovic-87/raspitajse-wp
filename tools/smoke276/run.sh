#!/bin/bash
# Run from the test branch root with the existing local 2715 image.
set -euo pipefail
old=8bba193a0c81813dc9d4c022f0fbe2b05f9640da
candidate=4340255ac3909ee3f3f83de864244e881c87f09c
export GIT_NO_LAZY_FETCH=1 GIT_NO_REPLACE_OBJECTS=1 MSYS_NO_PATHCONV=1
git diff --quiet "$candidate" HEAD -- . ':!tools/smoke276'
id=$(docker run --pull=never -d --network none --security-opt no-new-privileges -w /fresh raspitajse-data-readiness-2715 sleep 600)
trap 'docker rm -f "$id" >/dev/null' EXIT
[[ $(docker inspect -f '{{.HostConfig.NetworkMode}} {{len .Mounts}}' "$id") == 'none 0' ]]
git archive "$candidate" -- wp-admin wp-includes ':(top,glob)*.php' wp-content/mu-plugins \
    wp-content/themes/{superio,superio-child} \
    wp-content/plugins/{cmb2,woocommerce,wp-job-board-pro,wp-private-message,wp-job-board-pro-wc-paid-listings,raspitajse-commerce,raspitajse-communications} \
    tools/{account,mobile,data-readiness} | docker exec -i "$id" tar xf -
git archive HEAD tools/smoke276 | docker exec -i "$id" tar xf -
paths=$(git diff --name-only "$old" "$candidate" -- wp-content)
[[ $(wc -l <<<"$paths") == 22 ]]
while read -r path; do
    hash=$(git cat-file blob "$candidate:$path" | sha256sum)
    printf '%s  %s\n' "${hash%% *}" "$path"
done <<<"$paths" | docker exec -i "$id" sha256sum -c --quiet -
echo 'PASS isolated candidate 22/22'
if [[ ${1:-} == browser ]]; then
    export RS_CONTAINER=$id
    docker exec -d -e SMOKE_BROWSER=1 "$id" bash -c 'bash tools/smoke276/start.sh >/tmp/prep 2>&1'
    for i in {1..40}; do
        if docker exec "$id" test -f /tmp/browser-ready; then break; fi
        sleep 1
    done
    docker exec "$id" test -f /tmp/browser-ready
    node tools/smoke276/browser.cjs "${2:?evidence directory}"
    docker exec "$id" bash -c '! grep -Ei "PHP (Fatal|Parse|Warning)|Uncaught|database error" /tmp/server >/dev/null'
else
    docker exec "$id" bash tools/smoke276/start.sh
fi
