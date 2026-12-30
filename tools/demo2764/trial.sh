set -eu
[[ $(ls /sys/class/net) == lo ]]
mkdir /sql
chown mysql /sql
bash /kit/db.sh >/tmp/db.log 2>&1 &
pid=$!
trap 'kill "$pid";wait "$pid"' EXIT
trap 'exit' TERM
for i in {1..60}; do if mariadb-admin --socket=/sql/mysql.sock ping >/dev/null 2>&1; then break;fi;sleep 1;done
cd /data/www
sha256sum -c --quiet /data/manifest
php -d sendmail_path=/bin/false /kit/check.php
touch /tmp/trial764
runuser -u www-data -- php -d sendmail_path=/bin/false -d display_errors=0 -d memory_limit=512M -S 127.0.0.1:8080 -t /data/www /kit/paths.php >/tmp/server 2>&1 &
wait $!
