"""Offline PHP token/literal analysis; only sanitized classifications leave this process."""
import hashlib
import json
import math
from pathlib import Path
import re
import subprocess
import sys

directory = Path(sys.argv[1])
evidence = json.loads((directory / 'combined-phase.json').read_text())
records = []
all_diagnostic_safe = True
for item in evidence.get('extras', []):
    ident = item['id']
    record = dict(id=ident, decision='BLOCKED_UNKNOWN', owner='SITE_OPERATOR', risk='UNCLASSIFIED_SOURCE', action='REVIEW_SOURCE_BEFORE_LAUNCH')
    path = directory / (ident + '.private')
    if not item.get('regular'):
        record.update(decision='REMEDIATE_BEFORE_LAUNCH' if ident == 'mu__tests' else 'BLOCKED_UNKNOWN', risk='NESTED_OR_NONPHP_MU_PAYLOAD', action='REVIEW_NON_RUNTIME_PAYLOAD_BEFORE_LAUNCH', literal_classes=['NOT_TOP_LEVEL_PHP'])
        if ident != 'mu__tests':
            all_diagnostic_safe = False
        records.append(record)
        continue
    if not path.is_file() or hashlib.sha256(path.read_bytes()).hexdigest() != item.get('sha256'):
        record.update(risk='PRETRANSFER_SCAN_REJECTED', action='CONTROLLED_SECRET_OR_PII_REVIEW')
        all_diagnostic_safe = False
        records.append(record)
        continue
    data = path.read_bytes()
    token_code = '$t=token_get_all(stream_get_contents(STDIN),TOKEN_PARSE);echo json_encode(array_map(static fn($x)=>is_array($x)?[token_name($x[0]),$x[1]]:["PUNCT",$x],$t),JSON_INVALID_UTF8_SUBSTITUTE);'
    p = subprocess.run(['php', '-r', token_code], input=data, capture_output=True)
    if p.returncode or p.stderr:
        raise RuntimeError('PRIVATE_TOKEN_PARSE_FAILED')
    tokens = json.loads(p.stdout)
    literals = []; classes = set(); identifiers = set(); functions = []; hooks = []; decoded_risk = False
    compact = [(kind, value) for kind, value in tokens if kind not in ['T_WHITESPACE', 'T_COMMENT', 'T_DOC_COMMENT']]
    for i, (kind, value) in enumerate(compact):
        if kind == 'T_STRING' and re.fullmatch(r'[A-Za-z_][A-Za-z0-9_]{0,127}', value):
            identifiers.add(value)
        if kind == 'T_FUNCTION' and i + 1 < len(compact) and compact[i + 1][0] == 'T_STRING':
            functions.append(compact[i + 1][1])
        if kind == 'T_STRING' and value.lower() in ['add_action', 'add_filter'] and i + 2 < len(compact):
            arg = compact[i + 2]
            if arg[0] == 'T_CONSTANT_ENCAPSED_STRING' and re.fullmatch(r'[A-Za-z_][A-Za-z0-9_]{0,127}', arg[1][1:-1]):
                hooks.append(arg[1][1:-1])
        if kind not in ['T_CONSTANT_ENCAPSED_STRING', 'T_ENCAPSED_AND_WHITESPACE']:
            continue
        raw = value[1:-1] if kind == 'T_CONSTANT_ENCAPSED_STRING' else value
        decoded = re.sub(r'\\x([0-9a-fA-F]{1,2})', lambda m: chr(int(m[1], 16)), raw)
        decoded = re.sub(r'\\u\{([0-9a-fA-F]{1,6})\}', lambda m: chr(int(m[1], 16)), decoded)
        decoded = re.sub(r'\\([0-7]{1,3})', lambda m: chr(int(m[1], 8) % 256), decoded)
        if decoded != raw:
            classes.add('REGEX_ESCAPE_LITERAL' if raw.startswith(('/', '~', '#')) else 'DECODED_ESCAPE_LITERAL')
            if any(ord(c) < 32 for c in decoded):
                classes.add('CONTROL_CHARACTER_PATTERN')
        if re.search(r'-----BEGIN .*PRIVATE KEY|[\w.+-]+@[\w.-]+\.[A-Za-z]{2,}|(?:password|secret|api_key|access_token)\s*[:=]\s*\S+', decoded, re.I):
            decoded_risk = True
        if 'public_html' in decoded and 'public_html_stage' not in decoded:
            decoded_risk = True
            classes.add('PRODUCTION_LOCATION_RISK')
        for word in re.findall(r'[A-Za-z0-9+/=_-]{32,}', decoded):
            entropy = -sum((word.count(c) / len(word)) * math.log2(word.count(c) / len(word)) for c in set(word))
            if entropy > 4.5 or re.fullmatch('[a-fA-F0-9]{32,}', word):
                decoded_risk = True
                classes.add('HIGH_ENTROPY_RISK')
        literals.append(decoded)
    danger = {'eval', 'assert', 'exec', 'system', 'shell_exec', 'passthru', 'proc_open', 'popen', 'file_put_contents', 'unlink', 'rename', 'chmod', 'curl_exec', 'fsockopen', 'mysqli_query', 'base64_decode', 'gzinflate'}
    dangerous = sorted(identifiers & danger)
    # Token constructs are not all T_STRING (e.g. eval/include).
    dynamic_code = any(k in ['T_EVAL', 'T_INCLUDE', 'T_INCLUDE_ONCE', 'T_REQUIRE', 'T_REQUIRE_ONCE'] for k, _ in compact)
    hostinger = b'hostinger' in data.lower()
    owned = b'raspitajse' in data.lower()
    record.update(sha256=item['sha256'], literal_classes=sorted(classes) or ['NO_ENCODED_LITERAL'],
                  functions=sorted(set(functions)), hooks=sorted(set(hooks)), identifiers=sorted(identifiers),
                  decoded_secret_or_production_risk=decoded_risk, dangerous_calls=dangerous, dynamic_code=dynamic_code)
    if not decoded_risk and not dangerous and not dynamic_code:
        record.update(decision='HOST_MANAGED_APPROVED' if hostinger else ('CUSTOM_EXPECTED_APPROVED' if owned else 'REMEDIATE_BEFORE_LAUNCH'),
                      risk='PROVENANCE_REVIEW' if not (hostinger or owned) else 'HOST_OR_CUSTOM_MU_LIFECYCLE',
                      owner='HOSTING_OPERATOR' if hostinger else 'SITE_OPERATOR', action='PIN_AND_REVIEW_UPDATE_CHANNEL_BEFORE_LAUNCH')
    else:
        record.update(decision='REMEDIATE_BEFORE_LAUNCH', risk='STATIC_REVIEW_REQUIRED', action='REVIEW_DECODED_SOURCE_AND_REMOVE_UNNEEDED_LOADER_BEFORE_LAUNCH')
        all_diagnostic_safe = False
    records.append(record)
result = dict(fingerprint=evidence['inventory']['fingerprint'], continue_schema=True, diagnostic_allowed=False, static_candidate=all_diagnostic_safe,
              classifications=records)
(directory / 'analysis.json').write_text(json.dumps(result, sort_keys=True, indent=2) + '\n')
print('PASS: PRIVATE_OFFLINE_LITERAL_ANALYSIS')
print('EXTRA_COMPONENT_COUNT=' + str(len(records)))
print('DIAGNOSTIC_STATIC_GATE=' + str(all_diagnostic_safe))
