set -euo pipefail
[[ $(ls /sys/class/net) == lo && ! -e /database && ! -e /www ]]
umask 077
mkdir /www /sql /database /private /private/docs
mkdir /input
tar -xf /core.tar -C /input
cd /www
cp -r /input/wp-includes /input/wp-admin /input/{index,wp-settings,wp-load,wp-blog-header,wp-login}.php .
mkdir -p wp-content/{plugins,mu-plugins,themes/demo}
mkdir wp-content/plugins/{raspitajse-home,raspitajse-job-search}
cp /input/wp-content/plugins/raspitajse-home/{coast.svg,home.css,raspitajse-home.php,screen.php} wp-content/plugins/raspitajse-home/
cp /input/wp-content/plugins/raspitajse-job-search/{Preview.php,Search.php,WordPressReader.php,jobs.css,raspitajse-job-search.php,view.php} wp-content/plugins/raspitajse-job-search/
cp /input/wp-content/mu-plugins/raspitajse-job-seo.php wp-content/mu-plugins/raspitajse-job-seo.php
cp /kit/guard.php wp-content/mu-plugins/guard.php
cp /kit/detail.php wp-content/themes/demo/index.php
printf '/*\nTheme Name: Private Demo\nVersion: 1.0\n*/\n' >wp-content/themes/demo/style.css
cp /kit/settings.inc wp-config.php
for f in /kit/*.php wp-config.php wp-content/plugins/*/*.php wp-content/mu-plugins/*.php; do php -l "$f" >/dev/null; done
find . -type f -print0 | sort -z | xargs -0 sha256sum >/private/manifest
sha256sum /private/manifest
sha256sum --check /kit/release.sha256
wc -l /private/manifest
php -v | head -1
grep '^\$wp_version =' wp-includes/version.php
bash /db.sh >/private/db.log 2>&1 &
for i in {1..60}; do mariadb-admin --socket=/sql/mysql.sock ping >/dev/null 2>&1 && break; sleep 1; done
python3 /kit/init.py
python3 /kit/swap.py
openssl req -x509 -newkey rsa:2048 -nodes -days 1 -keyout /private/key -out /private/cert -subj /CN=stage.raspitajse.com -addext subjectAltName=DNS:stage.raspitajse.com 2>/dev/null
exec python3 /kit/gate.py
