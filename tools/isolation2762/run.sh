#!/bin/bash
set -euo pipefail
export MSYS_NO_PATHCONV=1
id=$(docker run --pull=never --network none --security-opt no-new-privileges -d -w /fresh raspitajse-data-readiness-2715 sleep 120)
trap 'docker rm -f "$id" >/dev/null' EXIT
[[ $(docker inspect -f '{{.HostConfig.NetworkMode}} {{len .Mounts}}' "$id") == 'none 0' ]]
git archive 4340255ac3909ee3f3f83de864244e881c87f09c wp-includes | docker exec -i "$id" tar xf -
docker cp tools/isolation2762 "$id":/fresh/tests
docker exec "$id" python3 tests/test.py
docker exec "$id" php -n -l tests/hooks.php
docker exec "$id" php -n tests/hooks.php
docker exec "$id" php -n -d disable_functions=mail,fsockopen,pfsockopen,stream_socket_client,curl_exec,curl_multi_exec,socket_connect,proc_open,popen,exec,system,passthru,shell_exec -d allow_url_fopen=0 tests/transport.php
