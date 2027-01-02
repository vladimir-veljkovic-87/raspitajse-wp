set -euo pipefail
test "$(ls /sys/class/net)" = lo
sed '/^python3 /,$d' /kit/run.sh >/setup
source /setup
mkdir /d
cp /stage/verify.php /stage/initialize.php /d/
cp /demo-data.php /d/data.php
php -l /d/initialize.php
printf '<?php\nhttp_response_code(403);\nexit;\n' >wp-config.php
find . -type f -print0 | sort -z | xargs -0 sha256sum >/private/closed
test "$(sha256sum /private/closed | cut -d' ' -f1)" = fb1bc2984633978ab0c035457c8da4c5c846db1c7702fe1c99a32a07a5a37cd3
mariadb --socket=/sql/mysql.sock -e "create database synthetic; create user 'synthetic'@'localhost' identified by 'offline_test';grant SELECT,INSERT,UPDATE,DELETE,CREATE,ALTER,INDEX on synthetic.* to 'synthetic'@'localhost';"
echo '{"database":"synthetic","password":"offline_test"}' | php -d sendmail_path=/bin/false -d allow_url_fopen=0 -d disable_functions=mail,fsockopen,pfsockopen,stream_socket_client,curl_exec,curl_multi_exec,socket_connect,socket_sendto,stream_socket_sendto,exec,system,passthru,shell_exec,proc_open,popen -d memory_limit=512M -d display_errors=0 -d opcache.enable_cli=0 -d auto_prepend_file= -d auto_append_file= -d session.auto_start=0 -d error_log=/private/error -d session.save_path=/private -d open_basedir=/www:/private:/d:/sys:/sql /d/initialize.php
mariadb --socket=/sql/mysql.sock -e "REVOKE CREATE, ALTER, INDEX ON synthetic.* FROM 'synthetic'@'localhost';"
php -d sendmail_path=/bin/false -d allow_url_fopen=0 -d disable_functions=mail,fsockopen,pfsockopen,stream_socket_client,curl_exec,curl_multi_exec,socket_connect,socket_sendto,stream_socket_sendto,exec,system,passthru,shell_exec,proc_open,popen -d memory_limit=512M -d display_errors=0 -d opcache.enable_cli=0 -d auto_prepend_file= -d auto_append_file= -d session.auto_start=0 -d error_log=/private/error -d session.save_path=/private -d open_basedir=/www:/private:/d:/sys:/sql /d/verify.php
sha256sum --quiet -c /private/closed
echo CLOSED_UNCHANGED
