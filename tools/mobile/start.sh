#!/usr/bin/env bash
set -euo pipefail
[[ -f /.dockerenv && $(ls /sys/class/net) == lo && $PWD == /fresh ]]
# Reuse only the disposable schema setup, keeping the database in this shell.
sed -n '4,/^php tools\/data-readiness\/cli.php install/p' tools/account/run.sh >/tmp/setup.sh
source /tmp/setup.sh
mkdir /tmp/rs-www /tmp/rs-documents /tmp/rs2715-content/mu-plugins
ln -s /fresh/wp-content/plugins /tmp/rs2715-content/
mkdir /tmp/rs2715-content/themes
ln -s /fresh/wp-content/themes/{superio,superio-child} /tmp/rs2715-content/themes/
for f in account-access private private-forms account-auth applicant-view account-privacy first-contact job-seo; do
    cp /fresh/wp-content/mu-plugins/raspitajse-$f.php /tmp/rs2715-content/mu-plugins/
done
cp wp-content/mu-plugins/rs-private-reply.js /tmp/rs2715-content/mu-plugins/
sed -e "s/PHP_SAPI !== 'cli'/!in_array(PHP_SAPI,['cli','cli-server'],true)/" \
    -e "s@dirname(__DIR__, 2) . '/'@'/fresh/'@" \
    -e 's@http://example.invalid/content@http://127.0.0.1:18731/wp-content@g;s@http://example.invalid@http://127.0.0.1:18731@g' \
    -e '/WP_INSTALLING/d; /GLOBALS.*rs2715_transports/,$d' tools/data-readiness/bootstrap.php >/tmp/local.php
php -d display_errors=0 -d sendmail_path=/bin/false tools/mobile/site.php
php -d realpath_cache_size=0 -d opcache.enable_cli=0 -d display_errors=0 -d sendmail_path=/bin/false -S 127.0.0.1:18731 -t /tmp/rs-www /fresh/tools/mobile/site.php
