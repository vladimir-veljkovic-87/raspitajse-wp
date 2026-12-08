"""Two real local SHORTINIT paths, same core bytes and isolated MariaDB."""
import json
from pathlib import Path
import subprocess

assert Path('/.dockerenv').exists() and Path('/tmp/rs27154/disposable').exists()
policy = json.loads(Path('docs/data/shortinit-policy-r3.json').read_text())
for native in [True, False]:
    args = ['php'] if native else ['php', '-n', '-d', 'extension=mysqli']
    args += ['-d', 'display_errors=0', '-d', 'log_errors=0', '-d', 'allow_url_fopen=0', '-d', 'disable_functions=mail,fsockopen,pfsockopen,stream_socket_client,curl_init,curl_exec,curl_multi_exec,socket_create,socket_connect,exec,shell_exec,system,passthru,popen,proc_open,pcntl_exec']
    p = subprocess.run(args + ['tools/data-readiness/schema-cli.php', 'local-test', 'docs/data/production-data-inventory.json', '/tmp/rs27154/deployed.json', 'docs/data/shortinit-policy-r3.json'], capture_output=True, text=True)
    assert p.returncode == 0 and not p.stderr, (native, p.returncode, p.stdout)
    e = json.loads(p.stdout.removeprefix('RS_DATA_SCHEMA='))
    assert e['result'] == 'PASS' and e['attestor_isolation_match'], e
    assert len(e['models']) == 17
    assert e['sql']['mutating'] == e['sql']['unknown'] == 0
    actual = json.loads(Path('/tmp/rs27154/core.json').read_text())
    expected = policy['required'] if native else policy['required'] | policy['conditional']
    assert actual == expected, (native, sorted(set(actual) ^ set(expected)))
print('PASS: REAL_NATIVE_AND_NO_SODIUM_PATHS_45_58_CORE_FILES_MARIADB_ALL17')
