#!/usr/bin/env bash
set -euo pipefail
[[ -f /.dockerenv && $(ls /sys/class/net) == lo && -f /tmp/rs-http.json && ( $PWD == /fresh || $PWD == /repo ) ]]
umask 077
mkdir /tmp/rs-www
# Only adapt the disposable loader inside this ephemeral, networkless container.
sed -e "s/PHP_SAPI !== 'cli'/PHP_SAPI !== 'cli-server'/" \
    -e "s@dirname(__DIR__, 2) . '/'@'$PWD/'@" \
    -e 's@http://example.invalid@http://127.0.0.1:18724@g' tools/data-readiness/bootstrap.php >/tmp/rs-http-bootstrap.php
for f in tools/account/http.php wp-content/mu-plugins/raspitajse-private-forms.php wp-content/themes/superio-child/wp-private-message/reply-*.php; do php -l "$f"; done
php -d display_errors=0 -d log_errors=0 -d sendmail_path=/bin/false -S 127.0.0.1:18724 -t /tmp/rs-www "$PWD/tools/account/http.php" >/dev/null 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null || true; wait "$server" || true' EXIT
python3 tools/account/http-test.py
php -l tools/account/team-http.php
php -l wp-content/mu-plugins/raspitajse-team.php
php -l wp-content/themes/superio-child/template-jobs/employees-styles/inner-list-team.php
php -l tools/account/privacy-http.php
php -l wp-content/mu-plugins/raspitajse-account-privacy.php
