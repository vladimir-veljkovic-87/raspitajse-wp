"""Prepare only the disposable checkout's CLI for the relevant real DB test."""
from pathlib import Path
import os
assert Path('/.dockerenv').exists() and os.environ.get('PARITY_DISPOSABLE_CHECKOUT') == '1', 'DISPOSABLE_DOCKER_CHECKOUT_REQUIRED'
root = Path(__file__).resolve().parents[2]
cli = root / 'tools/data-readiness/schema-cli.php'
data = cli.read_text()
begin = data.index("    foreach (['SHORTINIT' => true")
end = data.index("    foreach (['enable_loading_object_cache_dropin'", begin)
data = data[:begin] + "    define('SHORTINIT', true); define('WP_DISABLE_FATAL_ERROR_HANDLER', true);\n" + data[end:]
assert data.count('    mysqli_close($db);') == 1
data = data.replace('    mysqli_close($db);', (root / 'tools/parity/collect-configuration.php').read_text()[5:] + '\n    mysqli_close($db);')
cli.write_text(data)
runner = root / 'tools/data-readiness/run-schema-offline.sh'
data = runner.read_text().replace('php tools/data-readiness/schema-test.php prepare-db', 'php tools/data-readiness/schema-test.php prepare-db\nphp tools/parity/test-configuration.php')
data = data.replace('php tools/data-readiness/schema-test.php verify-db', 'php tools/data-readiness/schema-test.php verify-db\npython3 tools/parity/test-schema-record.py')
data = data.replace('python3 tools/parity/test-schema-record.py', 'python3 tools/parity/test-schema-record.py\npython3 tools/parity/test-real-core-paths.py')
runner.write_text(data)
