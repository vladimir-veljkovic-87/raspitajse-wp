"""Synthetic source fixtures only. No WordPress, server, database or services."""
import copy
import hashlib
import importlib.util
import json
from pathlib import Path
import tempfile
import unittest

spec = importlib.util.spec_from_file_location('local_readiness', Path(__file__).with_name('local-readiness.py'))
module = importlib.util.module_from_spec(spec)
spec.loader.exec_module(module)


class ReadinessTests(unittest.TestCase):
    def setUp(self):
        self.private = tempfile.TemporaryDirectory()
        self.addCleanup(self.private.cleanup)
        self.root = Path(self.private.name)
        self.evidence = dict(task='2.71.6.3', baseline=module.BASELINE,
                             hash_scope='LF_NORMALIZED_LOCAL_REVIEWED_SOURCE', sources={})
        for relative in module.SOURCE_PATHS:
            path = self.root / relative
            path.parent.mkdir(parents=True, exist_ok=True)
            path.write_bytes(b'fixture\n')
            self.evidence['sources'][relative] = hashlib.sha256(b'fixture\n').hexdigest()

    def test_matching_sources_still_refuse_runtime(self):
        result = module.inspect_sources(self.root, self.evidence)
        self.assertEqual(result['local_source_identity'], 'PASS')
        self.assertEqual(result['runtime'], 'BLOCKED')
        self.assertEqual(result['runtime_counters'], 'NOT_MEASURED')
        self.assertIn('PRE_DRIVER_RUNTIME_INTEGRATION_NOT_ESTABLISHED', result['blockers'])
        self.assertEqual(result, module.inspect_sources(self.root, self.evidence))

    def test_crlf_matches_declared_normalized_scope(self):
        (self.root / module.SOURCE_PATHS[0]).write_bytes(b'fixture\r\n')
        self.assertEqual(module.inspect_sources(self.root, self.evidence)['local_source_identity'], 'PASS')

    def test_missing_changed_and_directory_sources(self):
        path = self.root / module.SOURCE_PATHS[0]
        path.write_bytes(b'changed')
        with self.assertRaises(ValueError):
            module.inspect_sources(self.root, self.evidence)
        path.unlink()
        with self.assertRaises(ValueError):
            module.inspect_sources(self.root, self.evidence)
        path.mkdir()
        with self.assertRaises(ValueError):
            module.inspect_sources(self.root, self.evidence)

    def test_symlinked_file_and_parent(self):
        path = self.root / module.SOURCE_PATHS[0]
        path.unlink()
        target = self.root / 'sentinel'
        target.write_bytes(b'fixture\n')
        path.symlink_to(target)
        with self.assertRaises(ValueError):
            module.inspect_sources(self.root, self.evidence)
        path.unlink()
        path.parent.rmdir()
        path.parent.symlink_to(self.root, target_is_directory=True)
        with self.assertRaises(ValueError):
            module.inspect_sources(self.root, self.evidence)
        self.assertEqual(target.read_bytes(), b'fixture\n')

    def test_untrusted_paths_never_read(self):
        for path in ['wp-config.php', '../wp-config.php', '/private/secret']:
            evidence = copy.deepcopy(self.evidence)
            evidence['sources'][path] = 'a' * 64
            with self.subTest(path=path), self.assertRaises(ValueError):
                module.inspect_sources(self.root, evidence)

    def test_invalid_missing_stale_fields(self):
        for field in ['task', 'baseline', 'hash_scope', 'sources']:
            evidence = copy.deepcopy(self.evidence)
            evidence.pop(field)
            with self.subTest(field=field), self.assertRaises(ValueError):
                module.inspect_sources(self.root, evidence)
        for bad in ['stale', None, {}]:
            evidence = copy.deepcopy(self.evidence)
            evidence['sources'][module.SOURCE_PATHS[0]] = bad
            with self.assertRaises(ValueError):
                module.inspect_sources(self.root, evidence)

    def test_duplicate_and_malformed_json(self):
        for data in ['{"a":1,"a":2}', '{bad']:
            with self.assertRaises(ValueError):
                json.loads(data, object_pairs_hook=module.no_duplicates)

    def test_fabricated_approval_does_not_enable_runtime(self):
        self.evidence.update(runtime='PASS', diagnostic_allowed=True, host_preview_source_retained=True)
        result = module.inspect_sources(self.root, self.evidence)
        self.assertEqual(result['runtime'], 'BLOCKED')
        self.assertNotIn('diagnostic_allowed', result)


if __name__ == '__main__':
    unittest.main()
