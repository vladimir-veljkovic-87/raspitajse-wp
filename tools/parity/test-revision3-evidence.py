import importlib.util
from pathlib import Path
import drift
path = Path(__file__).with_name('revision3-evidence.py')
spec = importlib.util.spec_from_file_location('revision3', path)
module = importlib.util.module_from_spec(spec); spec.loader.exec_module(module)
derived, result = module.build()
assert derived == drift.load(module.docs / 'runtime-2.71.6.1-r3-derived.json')
assert result == drift.load(module.docs / 'runtime-2.71.6.1-r3-drift.json')
assert drift.safe({'activation': {'plugin__wp-job-board-pro': 'CONFIGURED_ACTIVE'}}, activation_ids={'plugin__wp-job-board-pro'})
assert not drift.safe({'activation': {'plugin__unapproved': 'CONFIGURED_ACTIVE'}}, activation_ids={'plugin__wp-job-board-pro'})
assert not drift.safe({'activation': {'private_key': 'hidden'}}, activation_ids={'plugin__wp-job-board-pro'})
print('PASS: REVISION3_IMMUTABLE_DISCOVERY_COLLECTOR_AND_DERIVED_DRIFT')
