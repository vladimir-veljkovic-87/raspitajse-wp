#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
[[ -f /.dockerenv && $(ls /sys/class/net) == lo && ! -e /tmp/rs27154 ]] || exit 1
mkdir /tmp/rs27154 /tmp/rs27154/db
touch /tmp/rs27154/disposable
db_pid=''
cleanup() {
    if [[ -n $db_pid ]]; then kill "$db_pid" 2>/dev/null || true; wait "$db_pid" 2>/dev/null || true; fi
    [[ -d /tmp/rs27154 && ! -L /tmp/rs27154 ]] || return 1
    rm -r -- /tmp/rs27154
    [[ ! -e /tmp/rs27154 ]] && echo 'PASS: PRIVATE_LOCAL_CLEANUP'
}
trap cleanup EXIT
for file in tools/data-readiness/schema*.php; do php -l "$file"; done
bash -n tools/data-readiness/run-schema-offline.sh
python3 tools/data-readiness/inventory.py
python3 tools/data-readiness/schema-transaction.py --self-test
python3 tools/data-readiness/schema-package.py /tmp/rs27154/controller.sh
bash -n /tmp/rs27154/controller.sh
php tools/data-readiness/schema-test.php
mariadb-install-db --no-defaults --datadir=/tmp/rs27154/db --auth-root-authentication-method=socket >/tmp/rs27154/install.log 2>&1
mariadbd --no-defaults --user=root --datadir=/tmp/rs27154/db --socket=/tmp/rs27154/db.sock --pid-file=/tmp/rs27154/db.pid --skip-networking --log-error=/tmp/rs27154/db.log &
db_pid=$!
for ((i=0;i<100;i++)); do
    if mariadb-admin --no-defaults --socket=/tmp/rs27154/db.sock ping >/dev/null 2>&1; then break; fi
    sleep 0.1
done
mariadb --no-defaults --socket=/tmp/rs27154/db.sock -e 'CREATE DATABASE rs27154'
cat > /tmp/rs27154/config.php <<'PHP'
<?php
define('DB_NAME', 'rs27154'); define('DB_USER', 'root'); define('DB_PASSWORD', '');
define('DB_HOST', 'localhost:/tmp/rs27154/db.sock'); define('DB_CHARSET', 'utf8mb4'); define('DB_COLLATE', '');
define('WP_ENVIRONMENT_TYPE', 'local'); $table_prefix = 'rs27154_';
PHP
php tools/data-readiness/schema-test.php prepare-db
php -d display_errors=0 -d log_errors=0 -d allow_url_fopen=0 \
    -d disable_functions=mail,fsockopen,pfsockopen,stream_socket_client,curl_init,curl_exec,curl_multi_exec,socket_create,socket_connect,exec,shell_exec,system,passthru,popen,proc_open,pcntl_exec \
    tools/data-readiness/schema-cli.php local-test docs/data/production-data-inventory.json /tmp/rs27154/deployed.json docs/data/minimal-bootstrap-source.json > /tmp/rs27154/evidence
php tools/data-readiness/schema-test.php verify-db
if [[ -d /artifacts ]]; then cp /tmp/rs27154/core.json /artifacts/bootstrap-core.json; fi
echo 'PASS: OFFLINE_SCHEMA_SUITE'
