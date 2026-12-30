set -euo pipefail
for spec in wp_users:ID:3 wp_usermeta:user_id:3 wp_posts:ID:31 wp_postmeta:post_id:31 wp_term_relationships:object_id:31;do
 IFS=: read -r table col limit <<<"$spec"
 mariadb-dump --socket=/sql/mysql.sock --no-create-info --skip-comments --skip-lock-tables --order-by-primary --where="$col <= $limit" localwp "$table" | sha256sum
done
