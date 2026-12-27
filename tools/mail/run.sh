#!/usr/bin/env bash
set -euo pipefail
[[ $PWD == /fresh && -f /.dockerenv && $(ls /sys/class/net) == lo && ! -e /tmp/rs2715-db ]]
umask 077
mkdir /tmp/mail-test
cd /tmp/mail-test
openssl req -new -x509 -nodes -newkey rsa:2048 -keyout key -out cert -days 1 -subj /CN=127.0.0.1 -addext subjectAltName=IP:127.0.0.1 >/dev/null 2>&1
printf '#!/bin/sh\ntouch /tmp/system-attempt\nexit 1\n' >deny
chmod 700 deny
printf 'sendmail_path=/tmp/mail-test/deny\ndisplay_errors=0\nlog_errors=1\nerror_log=/tmp/php-errors\nopenssl.cafile=/tmp/mail-test/cert\n' >mail.ini
export PHP_INI_SCAN_DIR=:/tmp/mail-test
php -r 'exit(ini_get("sendmail_path")==="/tmp/mail-test/deny" ? 0 : 1);'
cd /fresh
# Reuse the offline site builder, including its bootstrap and private storage.
sed '/^php -d realpath_cache_size/,$d' tools/mobile/start.sh >/tmp/setup-site.sh
source /tmp/setup-site.sh
# Exercise the sender-policy branch on the disposable database only.
sed "s/define('WP_ENVIRONMENT_TYPE', 'local');/define('WP_ENVIRONMENT_TYPE', 'staging');/" /tmp/local.php >/tmp/alert-local.php
sed -e "/^fixture_filter('pre_wp_mail'/d" \
    -e '/^require_once .*class-candidate-application-tracking.php/d' \
    -e "/^fixture_filter('pre_option_active_plugins'/i require '/fresh/tools/mail/config.php';" \
    -e "s/active_plugins',fn()=>\\[/active_plugins',fn()=>[...\\\$extra,/" \
    -e "s/get_settings',fn()=>\\[/get_settings',fn()=>[...\\\$templates,/" \
    -e '/^\$users = json_decode/a require "/fresh/tools/mail/events.php";' tools/mobile/site.php >/tmp/router.php
php -l /tmp/router.php
php -S 127.0.0.1:18731 -t /tmp/rs-www /tmp/router.php >/tmp/mail-test/server-log 2>&1 &
server=$!
trap 'kill "$server" "$pid" 2>/dev/null || true; wait || true' EXIT
python3 -B tools/mail/test.py
if grep -Eqi 'example\.invalid|action=rp|rs_document|čć|password|SMTP_PASS|fixture|%PDF' /tmp/mail-test/server-log; then exit 1; fi
[[ ! -e /tmp/system-attempt && ! -s /tmp/fatal ]]
echo 'PASS no system delivery or fatal errors'
