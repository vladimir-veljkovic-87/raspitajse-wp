#!/usr/bin/env bash
set -euo pipefail
[[ -f /.dockerenv && $PWD == /fresh && $(ls /sys/class/net) == lo ]]
echo 'f63c08ba94be27631c5615ed3cfdbb39b27c3393a445a56954cd442d428703f9  /input/drill.tgz' | sha256sum -c -
base=49af0d8bee627ca42b4603b9a6421f376674b068
git diff --exit-code "$base" HEAD -- deployment/tests/{package,drill}-2755.sh deployment/verify-changed-2755.sh
bash deployment/tests/package-2755.sh
t=$(mktemp -d)
trap 'rm -rf -- "$t"' EXIT
mkdir "$t"/{old,new}
tar -xzf /input/drill.tgz -C "$t/old"
tar -xzf /out/drill.tgz -C "$t/new"
diff -qr --exclude=recover-changed-2754 "$t/old" "$t/new"
# Only adapt the anchored sandbox location for the nested directories.
for variant in old new; do
    cd "$t/$variant"
    for f in drill recover-changed-2754 verify-changed-2755; do
        sed -i "s|rs2755\\[.\\]\\[a-zA-Z0-9\\]{10}|rs2756[.][a-zA-Z0-9]{10}/$variant|g" "$f"
        grep -Fq "rs2756[.][a-zA-Z0-9]{10}/$variant" "$f"
    done
done
{
    sed '/^seal=/,$d' drill
    echo 'run_phases(){'
    sed -n '/^seal=/,$p' drill | sed '/^\[\[ \$seal/a\    contend
/^transfer [0-9]/a\    contend
/^restore$/a\    contend
/^bash "\$d\/verify"$/a\    contend'
    echo '}'
    cat /fresh/deployment/tests/supervise-2756.sh
} >combined
mv combined drill
bash -n drill
if grep -En '[<>]\(' drill; then exit 3; fi
cd "$t"
chmod 700 old new
tar -czf /out/both.tgz old new
sha256sum /out/both.tgz
