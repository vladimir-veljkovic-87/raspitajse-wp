"""Reproduce the audit matrix; missing runtime evidence stays UNKNOWN, never approved."""
import json
from pathlib import Path
import drift

root = Path(__file__).resolve().parents[2]
out = root / 'docs/parity'
c = drift.load(out / 'candidate.json')
e = drift.load(out / 'staging-evidence.json')
candidate = {x['id']: x for x in c['components']}
actual = {x['id']: x for x in e['inventory']['components']}
decisions = []
rows = ['# Component review — task 2.71.6', '',
        'Installed-source evidence only. Activation, runtime compatibility and commercial entitlement are not inferred from files or header declarations.', '',
        '| ID | Candidate version | Deployed version | Source parity | License evidence | Owner | Activation |',
        '| --- | --- | --- | --- | --- | --- | --- |']
for ident in sorted(set(candidate) | set(actual)):
    a, b = candidate.get(ident, {}), actual.get(ident, {})
    match = a.get('fingerprint', 'ABSENT') == b.get('fingerprint', 'ABSENT')
    header = b or a
    decision = dict(id=ident, candidate_fingerprint=a.get('fingerprint', 'ABSENT'), deployed_fingerprint=b.get('fingerprint', 'ABSENT'),
                    candidate_version=a.get('version', 'ABSENT'), deployed_version=b.get('version', 'ABSENT'),
                    owner='HOSTING_OPERATOR' if 'hostinger' in ident else 'SITE_OPERATOR', phase='BEFORE_LAUNCH',
                    status='BLOCKED_UNKNOWN', activation='UNKNOWN', risk='ACTIVATION_AND_COMPATIBILITY_UNVERIFIED',
                    action='VERIFY_CONFIGURED_ACTIVATION_AND_PIN_REVIEWED_VENDOR_VERSION',
                    source=header['source'], license=header['license'], license_evidence=header['license_evidence'],
                    maintainer=header['maintainer'], update_channel=header['support_channel'], rollback=header['rollback'],
                    requires_php=header['requires_php'], requires_wp=header['requires_wp'],
                    source_parity='MATCH' if match else 'DIFFERENCE_REQUIRES_REVIEW',
                    safety=ident.startswith('mu__raspitajse-staging-'))
    if ident == 'mu__tests':
        decision.update(action='REMOVE_NON_RUNTIME_TEST_PAYLOAD_IN_SEPARATELY_APPROVED_DEPLOY', risk='DEPLOYED_TEST_PAYLOAD')
    if ident == 'mu__hostinger-preview-domain_php':
        decision.update(action='REVIEW_HOST_PREVIEW_QUERY_CONTENT_REWRITES_BEFORE_LAUNCH', risk='HOST_PREVIEW_QUERY_AND_CONTENT_REWRITES')
    if ident == 'mu__hostinger-auto-updates_php':
        decision.update(action='PIN_HOST_COMPONENT_AND_VERIFY_UPDATE_BLOCKING_CALLBACKS', risk='HOST_AUTO_UPDATE_LIFECYCLE')
    decisions.append(decision)
    rows.append('| ' + ' | '.join([ident, decision['candidate_version'], decision['deployed_version'], decision['source_parity'],
                                  decision['license'] + ':' + decision['license_evidence'], decision['owner'], 'UNKNOWN']) + ' |')
rows += ['', 'Full SHA-256 fingerprints, header requirements, support channel, owner/action and rollback fields: `decisions.json`.',
         'A version/header match is not a runtime compatibility test. GPL declarations do not establish premium update entitlement.',
         'Action Scheduler is bundled inside WooCommerce; the WooCommerce tree fingerprint covers it. Historical per-model hashes remain in `docs/data/deployed-source-8bba.json` and are not claimed as freshly re-attested.',
         'The installed PHP runtime is 8.2.36 with mysqli/OpenSSL/cURL/mbstring present. WP-CLI is on PATH, but its entrypoint failed the regular non-symlink requirement. Web routing evidence is static `.htaccess` hash/capability flags, not an HTTP test.']
(out / 'component-matrix.md').write_text('\n'.join(rows) + '\n')
configuration = [dict(id=k, observed='NOT_OBSERVED', owner='SITE_OPERATOR', reason='SCHEMA_PROCESS_NOT_STARTED', phase='BEFORE_LAUNCH',
                      verify='ISOLATED_READ_ONLY_CONFIGURATION_COLLECTOR', rollback='NO_CHANGE_IN_THIS_TASK',
                      **{'class': 'REMEDIATE_BEFORE_LAUNCH'}) for k in sorted(drift.CONFIG_FIELDS)]
d = dict(format=1, components=decisions, configuration=configuration)
(out / 'decisions.json').write_text(json.dumps(d, sort_keys=True, indent=2) + '\n')
r = drift.compare(c, e, d)
assert r['result'] == 'FAIL', 'MISSING_EVIDENCE_MUST_NOT_PASS'
(out / 'drift-result.json').write_text(json.dumps(r, sort_keys=True, indent=2) + '\n')
(out / 'drift-result.md').write_text(drift.markdown(r))
models = drift.load(root / 'docs/data/production-data-inventory.json')['datasets']
(out / 'schema-status.md').write_text('# Current staging schema evidence\n\nNo schema process started in this task. Prior offline tests remain accepted; they do not attest staging.\n\n| Model | Status |\n| --- | --- |\n' + ''.join('| ' + m['id'] + ' | NOT_OBSERVED |\n' for m in models))
print('PASS: REVIEW_ARTIFACTS_PRESERVE_UNKNOWN_EVIDENCE')
