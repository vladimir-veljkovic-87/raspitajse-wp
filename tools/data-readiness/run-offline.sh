#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
[[ -f /.dockerenv && $(ls /sys/class/net) == lo ]] || { echo 'FAIL: NETWORK_ISOLATION_REQUIRED'; exit 1; }
[[ ! -e /tmp/rs2715-disposable && ! -e /tmp/rs2715-db ]] || { echo 'FAIL: FRESH_CONTAINER_REQUIRED'; exit 1; }
mkdir /tmp/rs2715-db /tmp/rs2715-content
touch /tmp/rs2715-disposable
export RS2715_DISPOSABLE=yes RS2715_DB=rs2715 WP_ENVIRONMENT_TYPE=local
mariadb-install-db --no-defaults --datadir=/tmp/rs2715-db --auth-root-authentication-method=socket >/tmp/rs2715-install.log 2>&1
mariadbd --no-defaults --user=root --datadir=/tmp/rs2715-db --socket=/tmp/rs2715-db.sock --pid-file=/tmp/rs2715-db.pid --skip-networking --log-error=/tmp/rs2715-db.log &
db_pid=$!
trap 'kill "$db_pid" 2>/dev/null || true; wait "$db_pid" 2>/dev/null || true' EXIT
for ((i=0;i<100;i++)); do
    if mariadb-admin --no-defaults --socket=/tmp/rs2715-db.sock ping >/dev/null 2>&1; then break; fi
    sleep 0.1
done
mariadb --no-defaults --socket=/tmp/rs2715-db.sock -e 'CREATE DATABASE rs2715 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
for file in tools/data-readiness/*.php; do php -l "$file"; done
bash -n tools/data-readiness/run-offline.sh
python3 tools/data-readiness/inventory.py
php tools/data-readiness/cli.php install
for env in production staging development ''; do
    if WP_ENVIRONMENT_TYPE="$env" php tools/data-readiness/cli.php import rs2715 >/dev/null 2>&1; then
        echo 'FAIL: ENVIRONMENT_NEGATIVE'; exit 1
    fi
done
echo 'PASS: ENVIRONMENT_NEGATIVES'
php tools/data-readiness/test.php
php tools/data-readiness/cli.php plan rs2715
php tools/data-readiness/cli.php import rs2715
php tools/data-readiness/cli.php verify rs2715
php tools/data-readiness/cli.php cleanup rs2715
php wp-content/mu-plugins/tests/candidate-desired-positions-harness.php
php wp-content/plugins/raspitajse-commerce/tests/employer-job-posting-harness.php
php wp-content/plugins/raspitajse-communications/tests/candidate-application-tracking-harness.php
php wp-content/plugins/raspitajse-communications/tests/private-message-notifications-harness.php
echo 'PASS: OFFLINE_DATA_READINESS_SUITE'
