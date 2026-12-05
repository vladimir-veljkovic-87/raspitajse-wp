"""Exercise the real bash heredoc/FD3 protocol without SSH or WordPress."""
import json
import subprocess

wrapper = '''set -euo pipefail
exec 3<&0
python3 - <<'RS2716_PY'
import os,json
print('PARITY_PHASE='+json.dumps({'fingerprint':'test'}),flush=True)
with os.fdopen(3) as channel:
    decision=json.loads(channel.readline())
assert decision == {'fingerprint':'test','continue_schema':True}
print('PARITY_RESULT='+json.dumps({'cleanup':True}),flush=True)
RS2716_PY
'''
process = subprocess.Popen(['bash'], stdin=subprocess.PIPE, stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True)
process.stdin.write(wrapper)
process.stdin.flush()
assert process.stdout.readline().startswith('PARITY_PHASE=')
process.stdin.write(json.dumps(dict(fingerprint='test', continue_schema=True))+'\n')
process.stdin.flush()
assert json.loads(process.stdout.readline().split('=',1)[1]) == {'cleanup':True}
process.stdin.close()
assert process.wait(timeout=10) == 0 and not process.stderr.read()
print('PASS: FOREGROUND_HEREDOC_DECISION_HANDSHAKE')
