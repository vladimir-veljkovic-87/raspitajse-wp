set -euo pipefail
[[ $(ls /sys/class/net) == lo ]]
cd /data/www
sha256sum -c --quiet /data/manifest
sql(){ mariadb --socket=/sql/mysql.sock localwp -N -e "$1"; }
digest(){
 mariadb-dump --socket=/sql/mysql.sock --no-create-info --skip-comments --skip-lock-tables --order-by-primary localwp wp_users wp_usermeta wp_posts wp_postmeta wp_term_relationships wp_terms wp_termmeta | sha256sum
}
if [[ $1 == repeat ]];then
 [[ -f /tmp/trial764 ]]
 d=$(digest)
 php -d sendmail_path=/bin/false /demo/seed.php apply
 python3 /demo/flow.py
 [[ $(digest) == "$d" ]]
 echo PASS_no_repeat_writes
fi
counts=$(sql "SELECT p.post_type,COUNT(*) FROM wp_posts p JOIN wp_users u ON p.post_author=u.ID WHERE u.user_login LIKE 'rs764%' AND p.post_status='publish' AND p.post_type IN ('candidate','employer','job_listing','job_applicant','private_message') GROUP BY p.post_type ORDER BY p.post_type")
echo "$counts"
[[ $counts == $'candidate\t100\nemployer\t20\njob_applicant\t2\njob_listing\t50\nprivate_message\t4' ]]
[[ $(sql "SELECT COUNT(DISTINCT post_content) FROM wp_posts WHERE post_name LIKE 'rs764-job-%' AND post_type='job_listing'") == 50 ]]
[[ $(sql "SELECT COUNT(*) FROM wp_users WHERE user_login LIKE 'rs764%'") == 120 ]]
echo PASS_unique
