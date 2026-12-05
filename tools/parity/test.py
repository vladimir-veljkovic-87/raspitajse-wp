import importlib.util
import json
from pathlib import Path
import subprocess
import tempfile
import unittest
import copy
import hashlib
import drift

class DriftTests(unittest.TestCase):
    def setUp(self):
        component = dict(id='plugin__sample', version='1.0', fingerprint='a' * 64)
        self.c = dict(components=[component])
        self.e = dict(inventory=dict(components=[copy.deepcopy(component)]), activation={'plugin__sample': 'ACTIVE'},
                      configuration={k: False for k in drift.CONFIG_FIELDS}, schema={'models': {str(n): {'data_readiness_status': 'DATA_READINESS_CONFIRMED'} for n in range(17)}},
                      component_fingerprint_unchanged=True, marker_git_protections_unchanged=True,
                      write_diagnostic={'classification': 'BOOTSTRAP_METADATA_WRITE'})
        self.d = dict(components=[dict(id='plugin__sample', owner='SITE_OPERATOR', risk='LOW', action='NONE', phase='PRE_LAUNCH', status='MATCH',
                      candidate_fingerprint='a' * 64, deployed_fingerprint='a' * 64, activation='ACTIVE', candidate_version='1.0', deployed_version='1.0')],
                      configuration=[dict(id=k, observed=False, owner='SITE_OPERATOR', reason='EXPECTED', phase='PRE_LAUNCH', verify='READ_ONLY_PROBE', rollback='NO_CHANGE',
                                          **{'class': 'EXPECTED_ENVIRONMENT_DIFFERENCE'}) for k in drift.CONFIG_FIELDS])
    def test_match_and_approved(self):
        self.assertEqual(drift.compare(self.c, self.e, self.d)['result'], 'PASS')
        self.e['inventory']['components'][0]['fingerprint'] = 'b' * 64
        self.d['components'][0].update(deployed_fingerprint='b' * 64, status='APPROVED_DIFFERENCE')
        self.assertEqual(drift.compare(self.c, self.e, self.d)['result'], 'PASS')
    def test_rejections(self):
        for change in ['version', 'mu', 'dropin', 'missing', 'config', 'activation', 'schema', 'toctou']:
            e = copy.deepcopy(self.e)
            if change == 'version': e['inventory']['components'][0]['version'] = '2.0'
            if change in ['mu', 'dropin']: e['inventory']['components'].append(dict(id=change + '__unknown', fingerprint='b' * 64, version='1'))
            if change == 'missing': e['inventory']['components'] = []
            if change == 'config': e['configuration']['unknown_capability'] = True
            if change == 'activation': e['activation']['plugin__sample'] = 'INACTIVE'
            if change == 'schema': e['schema']['models'] = {}
            if change == 'toctou': e['component_fingerprint_unchanged'] = False
            self.assertEqual(drift.compare(self.c, e, self.d)['result'], 'FAIL', change)
    def test_secret_duplicate_malformed(self):
        e = copy.deepcopy(self.e); e['password'] = 'private'
        with self.assertRaises(ValueError): drift.compare(self.c, e, self.d)
        with self.assertRaises(ValueError): json.loads('{"a":1,"a":2}', object_pairs_hook=drift.no_duplicates)
        with self.assertRaises(ValueError): json.loads('{bad', object_pairs_hook=drift.no_duplicates)
    def test_safety_not_vendor(self):
        self.d['components'][0]['safety'] = True
        self.e['inventory']['components'][0]['fingerprint'] = 'b' * 64
        self.d['components'][0].update(deployed_fingerprint='b' * 64, status='APPROVED_DIFFERENCE')
        self.assertEqual(drift.compare(self.c, self.e, self.d)['result'], 'FAIL')

HERE = Path(__file__).parent
class ScannerTests(unittest.TestCase):
    def scan(self, source):
        p = subprocess.run(['php', str(HERE / 'source-scan.php')], input=source.encode(), capture_output=True)
        self.assertEqual(p.returncode, 0)
        self.assertFalse(p.stderr)
        return json.loads(p.stdout)
    def test_literal_not_executed(self):
        e = self.scan("<?php function x(){return '\\x41';} exit(99);")
        self.assertTrue(e['safe'])
        self.assertEqual(e['encoded_token_count'], 1)
    def test_secrets_and_pii(self):
        for source in ["<?php $password='secret';", "<?php // person@example.invalid", "<?php // -----BEGIN RSA PRIVATE KEY-----"]:
            self.assertFalse(self.scan(source)['safe'])
    def test_invalid(self):
        self.assertFalse(self.scan('<?php ???')['safe'])
    def test_output_identifiers_only(self):
        e = self.scan("<?php add_filter('test_hook', 'test_function');")
        self.assertTrue(e['safe'])
        self.assertNotIn('test_hook', json.dumps(e))

class OfflineLiteralTests(unittest.TestCase):
    def test_decoding_rescan_and_no_execution(self):
        for encoded_risk in [False, True]:
            with tempfile.TemporaryDirectory() as directory:
                p = Path(directory)
                ident = 'mu__synthetic_php'
                source = b"<?php /* raspitajse */ function example(){return '\\x41';} exit(99);"
                if encoded_risk:
                    source = b"<?php function example(){return 'person\\x40example.invalid';} exit(99);"
                (p / (ident + '.private')).write_bytes(source)
                (p / 'combined-phase.json').write_text(json.dumps(dict(inventory={'fingerprint': 'a' * 64}, extras=[dict(id=ident, regular=True, sha256=hashlib.sha256(source).hexdigest())])))
                result = subprocess.run(['python3', str(HERE / 'analyze-private.py'), directory], capture_output=True)
                self.assertEqual(result.returncode, 0)
                analysis = json.loads((p / 'analysis.json').read_text())
                self.assertFalse(analysis['diagnostic_allowed'])
                self.assertEqual(analysis['classifications'][0]['decoded_secret_or_production_risk'], encoded_risk)
                self.assertNotIn('person', json.dumps(analysis))
                self.assertNotIn('example.invalid', json.dumps(analysis))

if __name__ == '__main__':
    unittest.main()
