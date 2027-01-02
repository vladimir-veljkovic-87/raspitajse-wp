set -euo pipefail
source /stage/test-install.sh
cd /www
cp /kit/settings.inc wp-config.php
python3 - <<'PY'
import json,pathlib
p=pathlib.Path('/private')
cfg=json.loads((p/'runtime.json').read_text())
cfg.update(json.loads((p/'pages.json').read_text()))
(p/'runtime').write_text(json.dumps(cfg))
PY
touch /private/error
chgrp 33 /private/runtime /private/error /private/docs
chmod 640 /private/runtime
chmod 660 /private/error
chmod 770 /private/docs
chmod 711 /private
chmod 755 /sql
find /www -type d -exec chmod 555 {} +
find /www -type f -exec chmod 444 {} +
sha256sum --quiet -c /private/manifest
sed -n '/^openssl req/,$p' /kit/run.sh >/start
exec bash /start
