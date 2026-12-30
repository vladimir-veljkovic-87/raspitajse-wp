set -euo pipefail
[[ $(ls /sys/class/net) == lo && ! -e /database && ! -e /www ]]
mkdir /www /sql /database /out
tar -xf /core.tar -C /www
mkdir -p /www/wp-content/{plugins,mu-plugins,themes}
cp -r /home-module /www/wp-content/plugins/raspitajse-home
cp -r /jobs-module /www/wp-content/plugins/raspitajse-job-search
cp /seo.php /www/wp-content/mu-plugins/raspitajse-job-seo.php
bash /db.sh >/tmp/database.log 2>&1 &
pid=$!
trap 'kill "$pid"; wait "$pid"' EXIT
for i in {1..40}; do mariadb-admin --socket=/sql/mysql.sock ping >/dev/null 2>&1 && break; sleep 1; done
mariadb --socket=/sql/mysql.sock -e 'CREATE DATABASE synthetic CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
php -v | head -1
for f in /kit/*.php /home-module/*.php /jobs-module/*.php; do php -l "$f" >/dev/null; done
ln -s /www/wp-content /wp-content
php /tests/pure.php
php -d sendmail_path=/bin/false /kit/wp.php install
python3 /kit/build.py
