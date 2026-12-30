set -eu
[[ $(ls /sys/class/net) == lo ]]
mkdir /sql
chown mysql /sql
bash /kit/db.sh >/tmp/db.log 2>&1 &
pid=$!
trap 'kill "$pid"; wait "$pid"' EXIT
for i in {1..60}; do if mariadb-admin --socket=/sql/mysql.sock ping >/dev/null 2>&1; then break;fi;sleep 1;done
cd /data/www
sha256sum -c --quiet /data/manifest
php -d sendmail_path=/bin/false /kit/check.php
