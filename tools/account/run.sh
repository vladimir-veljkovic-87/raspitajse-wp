#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
[[ -f /.dockerenv && $(ls /sys/class/net) == lo && ! -e /tmp/rs2715-db ]]
mkdir /tmp/rs2715-db /tmp/rs2715-content
touch /tmp/rs2715-disposable
export RS2715_DISPOSABLE=yes RS2715_DB=rs2715 WP_ENVIRONMENT_TYPE=local
mariadb-install-db --no-defaults --datadir=/tmp/rs2715-db --auth-root-authentication-method=socket >/dev/null 2>&1
mariadbd --no-defaults --user=root --datadir=/tmp/rs2715-db --socket=/tmp/rs2715-db.sock --pid-file=/tmp/rs2715-db.pid --skip-networking --log-error=/tmp/db.log &
pid=$!
trap 'kill "$pid" 2>/dev/null || true; wait "$pid" || true' EXIT
for i in {1..100}; do
    if mariadb-admin --no-defaults --socket=/tmp/rs2715-db.sock ping >/dev/null 2>&1; then break; fi
    sleep 0.1
done
mariadb --no-defaults --socket=/tmp/rs2715-db.sock -e 'CREATE DATABASE rs2715'
php tools/data-readiness/cli.php install
for role in candidate employer; do
    for case in old-role old-login old-recovery invalid missing nonce required array conflict badtype mismatch phone simple duplicate extended approval lifecycle; do
        result=$(php -d display_errors=0 -d log_errors=0 -d sendmail_path=/bin/false tools/account/check.php "$role" "$case" 2>/dev/null) || result=failed
        if [[ $result != OK ]]; then echo "FAIL $role $case"; exit 1; fi
        echo "PASS $role $case"
    done
done
# Includes the access suite and reuses its disposable linked accounts.
php -d sendmail_path=/bin/false tools/account/private.php
for op in choose_message reply_message delete_message; do
    php -d sendmail_path=/bin/false tools/account/thread.php "$op"
done
for f in tools/account/private.php tools/account/thread.php wp-content/mu-plugins/raspitajse-private.php; do php -l "$f"; done
php -n tools/parity/test-debug-privacy.php
php -n wp-content/plugins/raspitajse-communications/tests/candidate-application-tracking-harness.php
php -n wp-content/plugins/raspitajse-communications/tests/private-message-notifications-harness.php
for f in tools/account/access.php wp-content/mu-plugins/raspitajse-account-access.php tools/account/check.php wp-content/mu-plugins/raspitajse-account-auth.php; do php -l "$f"; done
bash -n tools/account/run.sh
bash tools/account/http.sh
