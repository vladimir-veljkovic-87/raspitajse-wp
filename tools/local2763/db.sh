set -eu
if [[ ! -d /database/mysql ]]; then
  [[ -z $(ls -A /database) ]]
  mariadb-install-db --no-defaults --user=mysql --datadir=/database --auth-root-authentication-method=socket >/dev/null
fi
chown mysql /sql
exec mariadbd --no-defaults --user=mysql --skip-networking --skip-log-bin --datadir=/database --socket=/sql/mysql.sock --pid-file=/sql/db.pid --event-scheduler=OFF --local-infile=0
