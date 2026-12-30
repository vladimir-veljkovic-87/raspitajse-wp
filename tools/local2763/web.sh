set -euo pipefail
[[ $(ls /sys/class/net) == lo ]]
cd /data
db=(mariadb --no-defaults --socket=/sql/mysql.sock -N)
for i in {1..90}; do if "${db[@]}" -e 'SELECT 1' >/dev/null 2>&1; then break; fi; sleep 1; done
if [[ ! -e ready ]]; then
  [[ -f installed-source && ! -e keys && $("${db[@]}" -e "SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='localwp'") == 0 ]]
  umask 077
  php -r 'file_put_contents("keys",json_encode(array_map(fn()=>bin2hex(random_bytes(40)),range(1,9))));'
  php -r 'file_put_contents("accounts",json_encode(array_map(fn()=>bin2hex(random_bytes(16)),range(1,3))));'
  php -r 'echo "CREATE DATABASE localwp; CREATE USER localwp@localhost IDENTIFIED BY ".chr(39).json_decode(file_get_contents("keys"))[8].chr(39)."; GRANT ALL ON localwp.* TO localwp@localhost;";' | "${db[@]}"
  mkdir private www/wp-content/uploads
  chown www-data private www/wp-content/uploads keys /box
  cp /kit/settings.php wp-config.php
  chmod 644 wp-config.php
  php -d sendmail_path=/bin/false /kit/seed.php
  php -d sendmail_path=/bin/false /kit/fixtures.php
  chown -R www-data www/wp-content/uploads
  touch ready
fi
[[ $("${db[@]}" localwp -e 'SELECT COUNT(*) FROM wp_users') -ge 3 ]]
umask 022
python3 /kit/bridge.py 2>/dev/null & relay=$!
sleep 1
kill -0 "$relay"
exec runuser -u www-data -- php -d sendmail_path=/bin/false -d display_errors=0 -d expose_php=0 -d memory_limit=512M -d upload_max_filesize=16M -d post_max_size=18M -S 127.0.0.1:8080 -t /data/www /kit/paths.php
