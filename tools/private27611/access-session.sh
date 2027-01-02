set -euo pipefail
exec 2>/dev/null
umask 077
test "$(date +%s)" -lt 1798910100
test "$HOME" = /home/u601262303
r="$HOME/domains/raspitajse.com/public_html/public_html_stage"
test "$(realpath -e "$r")" = "$r"
cd "$r"
test "$(cat "$HOME/deploy-state/raspitajse-staging.commit")" = 4340255ac3909ee3f3f83de864244e881c87f09c
ps -u "$(id -u)" -o pid=,ppid=,args= | awk -v me="$$" -v r="$r" '($1!=me && $2!=me && $0 !~ /awk -v me=/){if(index($0,"owned-cron-27512.sh") || index($0,"staging-owned-cron") || index($0,r)||index($0,"deploy-staging")||index($0,"supervisor-27511")||index($0,"raspitajse-staging")) x++} END{if(x)exit 2}'
for l in /tmp/raspitajse-staging-owned-cron-runner.lock /tmp/raspitajse-staging-runtime.lock;do test -f "$l" && test ! -L "$l" && test -O "$l" && test "$(stat -c %h "$l")" = 1 || exit 15;done
exec 8</tmp/raspitajse-staging-owned-cron-runner.lock
flock -n 8 || exit 16
exec 9</tmp/raspitajse-staging-runtime.lock
flock -n 9 || exit 17
trap 'flock -u 9;flock -u 8;echo RELEASED' EXIT
test -z "$(find . -xdev ! -type d ! \( -type f -links 1 \) -print -quit)"
test "$(find . -type f ! -path ./.htaccess -print0 | LC_ALL=C sort -z | xargs -0 sha256sum | sha256sum | cut -d' ' -f1)" = fb1bc2984633978ab0c035457c8da4c5c846db1c7702fe1c99a32a07a5a37cd3
echo VERIFIED
/opt/alt/python311/bin/python3 -IB -c 'import sys,base64;exec(compile(base64.b64decode(sys.stdin.buffer.readline(),validate=False),"gate","exec"))'
