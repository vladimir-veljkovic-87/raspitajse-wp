#!/bin/bash
set -euo pipefail
[[ $PWD == /fresh && -f /.dockerenv && $(ls /sys/class/net) == lo && ! -e wp-config.php && ! -e /tmp/rs2715-db ]]
umask 077
export LC_ALL=C
hash=$(cd wp-content/plugins/raspitajse-communications; find . -type f -print0 | sort -z | xargs -0 sha256sum | sha256sum)
[[ ${hash%% *} == 2202c43389ed53fb9708f7e9bdd5dfb31998246c40dd32ffe65137edc152fa7f ]]
echo 'sendmail_path=/bin/false' >/tmp/offline.ini
export PHP_INI_SCAN_DIR=:/tmp
# Existing disposable schema and synthetic users. Skip prebuilt listings.
sed '/^php -d display_errors/,$d' tools/mobile/start.sh >/tmp/init
source /tmp/init
sed -i '/^define(.*ABSPATH/d' /tmp/local.php
sed -e 's/for ($i=0;$i<10;$i++)/for ($i=0;$i<0;$i++)/' \
    -e "s/\$pages=\[/\$pages=['submit'=>'wp_job_board_pro_submission',/" \
    -e '/file_put_contents(.*mobile-users/i\    $admin=wp_create_user("localadmin",wp_generate_password(),"admin@example.invalid"); (new WP_User($admin))->set_role("administrator"); file_put_contents("/tmp/admin",$admin); update_option("db_version",$GLOBALS["wp_db_version"]); update_option("blogname","Smoke276");' tools/mobile/site.php >/tmp/seed.php
echo '<?php define("ABSPATH","/fresh/");' >/tmp/define.php
php -d auto_prepend_file=/tmp/define.php /tmp/seed.php
cp wp-content/mu-plugins/raspitajse-team.php /tmp/rs2715-content/mu-plugins/
for f in /tmp/rs2715-content/mu-plugins/*; do cmp "$f" "wp-content/mu-plugins/${f##*/}"; done
for f in tools/smoke276/*.php; do php -l "$f"; done
cp tools/smoke276/config.php wp-config.php
php -d display_errors=0 -S 127.0.0.1:18731 -t /fresh tools/smoke276/router.php >/tmp/server 2>&1 &
server=$!
trap 'kill "$server" "$pid" 2>/dev/null || true; wait || true' EXIT
sleep 1
python3 tools/smoke276/test.py
if [[ ${SMOKE_BROWSER:-} == 1 ]]; then
    touch /tmp/browser-ready
    wait "$server"
fi
