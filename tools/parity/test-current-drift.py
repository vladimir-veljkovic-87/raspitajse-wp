import copy
import json
import subprocess
import sys
import unittest

import drift


class CurrentDrift(unittest.TestCase):
    def setUp(self):
        self.inputs = [drift.load(drift.DOCS / name) for name in drift.CURRENT]

    def test_join_by_id(self):
        candidate, derived, matrix, raw = self.inputs
        matrix['components'].reverse()
        result = drift.compare(candidate, derived, matrix)
        self.assertEqual(result['classified'], 39)
        self.assertEqual(result['unconfirmed'], 0)
        self.assertEqual(sum(row['candidate_sha256'] == 'ABSENT' for row in result['components']), 4)
        self.assertEqual(result['result'], 'FAIL')
        for row in result['components']:
            self.assertEqual((row['decision_acceptance'], row['launch']), ('PENDING', 'BLOCKED'))
        self.assertEqual(set(result['errors']), {'PENDING:' + g['id'] for g in matrix['gates']}
                         | {'UNRESOLVED_OR_UNEXPECTED_WRITE'})

    def test_incomplete_duplicate_and_modified(self):
        for index in range(4):
            for change in ('missing', 'duplicate', 'modified'):
                args = copy.deepcopy(self.inputs)
                rows = args[index].get('inventory', args[index])['components']
                if change == 'missing':
                    rows.pop()
                elif change == 'duplicate':
                    rows[-1] = rows[0]
                else:
                    rows[0]['id'] = 'unrecognized'
                with self.subTest(index=index, change=change), self.assertRaises(ValueError):
                    drift.compare_current(*args)

    def test_unbacked_claims(self):
        for field in ('installed_source', 'deployment_ownership', 'release_disposition',
                      'functional_compatibility', 'configured_activation'):
            args = copy.deepcopy(self.inputs)
            args[2]['components'][0][field]['evidence_ref'] = ''
            with self.assertRaises(ValueError):
                drift.compare_current(*args)
        args = copy.deepcopy(self.inputs)
        args[2]['gates'][0]['status'] = 'APPROVED'
        with self.assertRaises(ValueError):
            drift.compare_current(*args)

    def test_coordinated_fingerprint_change(self):
        candidate, derived, matrix, raw = self.inputs
        row = matrix['components'][0]
        row['installed_source']['value']['deployed_sha256'] = '0' * 64
        for record in (derived, raw):
            drift.indexed(record['inventory']['components'])[row['id']]['fingerprint'] = '0' * 64
        with self.assertRaises(ValueError):
            drift.compare_current(*self.inputs)

    def test_launch_exit(self):
        run = subprocess.run([sys.executable, drift.__file__, '--current'], capture_output=True)
        self.assertEqual(run.returncode, 1)
        self.assertEqual(json.loads(run.stdout), drift.compare_current(*self.inputs))


if __name__ == '__main__':
    unittest.main()
