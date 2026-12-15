#!/usr/bin/env bash
set -euo pipefail
[[ -f /.dockerenv && -f /tmp/rs2715-disposable && $(ls /sys/class/net) == lo && $PWD == /fresh ]]
base=8768939fa959820dad569b43b379658eff6be800
child=wp-content/themes/superio-child
link=/tmp/rs2715-content/themes/superio-child
[[ -L $link ]]
git diff --exit-code --quiet "$base" HEAD -- wp-content ":(exclude)$child"
case "$1" in
    before)
        mkdir /tmp/baseline
        git archive "$base" "$child" | tar -x -C /tmp/baseline
        ln -sfn "/tmp/baseline/$child" "$link"
        ;;
    after)
        ln -sfn "/fresh/$child" "$link"
        ;;
    *) exit 1 ;;
esac
cmp "$link/style.css" <(git show "$([[ $1 == before ]] && echo "$base" || echo HEAD):$child/style.css")
cmp "$link/functions.php" <(git show "$([[ $1 == before ]] && echo "$base" || echo HEAD):$child/functions.php")
curl -fsS http://127.0.0.1:18731/wp-content/themes/superio-child/style.css | cmp "$link/style.css" -
