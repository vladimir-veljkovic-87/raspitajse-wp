#!/usr/bin/env bash
set -euo pipefail
umask 077
[[ -f /.dockerenv && $PWD == /fresh && $(ls /sys/class/net) == lo && ! -e /tmp/rs2715-db ]]
[[ $ORDER_MODE == hpos || $ORDER_MODE == posts ]]
[[ $PHASE == capture || $PHASE == restore ]]
mountpoint -q /transfer
[[ ! -e /tmp/rs2715-db.sock && ! -e /tmp/rs2715-disposable && ! -e /tmp/rs2715-content && ! -e /tmp/rs-documents ]]
[[ -n $RS_TEST_NONCE && -z ${PYTHONOPTIMIZE:-} ]]
git config --global --add safe.directory /repo
git clone -q --shared /repo /fresh
[[ $(git rev-parse HEAD) == "$EXPECTED" && -z $(git status --porcelain) ]]
git diff --check 56b082e7 HEAD
bash -n tools/restore/start.sh
for f in tools/restore/*.php; do php -l "$f" >/dev/null; done
stage=setup
trap 'echo "FAIL $stage" >&2' ERR
exec 3>&2
mkdir /tmp/dry
exec 2>/tmp/dry/errors
trap 'grep -Eo "line [0-9]+|[A-Za-z]+Error:" /tmp/dry/errors | tail -6 >&3 || true; echo "FAIL $stage $(cat /tmp/dry/check 2>/dev/null || true)" >&3; grep -Eo "on line [0-9]+" /tmp/dry/php.log 2>/dev/null | tail -2 >&3 || true' ERR
sed -n '4,/^mariadb --no-defaults .*CREATE DATABASE/p' tools/account/run.sh >/tmp/dry/init.sh
source /tmp/dry/init.sh
mkdir /tmp/rs-www /tmp/rs-documents /tmp/rs2715-content/mu-plugins
sed -n '/^ln -s /,/^php -d display_errors/{ /^php -d display_errors/!p; }' tools/mobile/start.sh >/tmp/dry/files.sh
source /tmp/dry/files.sh
printf 'display_errors=0\nlog_errors=1\nerror_log=/tmp/dry/php.log\nsendmail_path=/bin/false\n' >/tmp/dry/guard.ini
export PHP_INI_SCAN_DIR=:/tmp/dry
python3 tools/restore/config.py
if [[ $PHASE == capture ]]; then
    stage=schema
    php tools/restore/install.php install >/dev/null
    stage=fixtures
    php /tmp/dry/site.php >/dev/null
    stage=capture
    python3 tools/restore/copy.py
else
    stage=restore
    python3 tools/restore/copy.py
    stage=application
    php /tmp/dry/site.php >/dev/null
    php -S 127.0.0.1:18731 -t /tmp/rs-www /tmp/dry/site.php >/dev/null 2>&1 &
    server=$!
    trap 'kill "$server" "$pid" 2>/dev/null || true; wait || true' EXIT
    stage=http
    python3 tools/restore/http-check.py
    kill "$server"
    wait "$server" || true
    trap 'kill "$pid" 2>/dev/null || true; wait || true' EXIT
fi
[[ ! -s /tmp/dry/blocked && ! -s /tmp/fatal && -z $(git status --porcelain) ]]
echo "PASS mail 0 payment 0 background 0"
echo "PASS $PHASE"
