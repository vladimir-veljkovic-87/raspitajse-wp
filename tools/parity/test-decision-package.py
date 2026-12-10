import copy
import importlib.util
import json
from pathlib import Path
import unittest
import drift

spec=importlib.util.spec_from_file_location('decision_package',Path(__file__).with_name('decision-package.py'))
module=importlib.util.module_from_spec(spec); spec.loader.exec_module(module)

class DecisionPackageTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.s=module.sources(); cls.p=module.build(cls.s)
    def test_three_independent_results(self):
        r=module.assess(self.p,self.s)
        self.assertEqual(r['evidence_completeness']['schema'],'PASS_17')
        self.assertEqual(r['decision_package_completeness'],'PASS')
        self.assertEqual(r['release_launch_acceptance'],'FAIL')
        self.assertEqual(len(self.p['components']),39)
        self.assertEqual(len(self.p['configuration']),len(drift.CONFIG_FIELDS))
    def test_activation_and_metadata_scope(self):
        rows={x['id']:x for x in self.p['components']}
        self.assertEqual(rows['plugin__woocommerce']['configured_activation']['value'],'CONFIGURED_ACTIVE')
        self.assertEqual(rows['plugin__woocommerce']['functional_compatibility']['value'],'NOT_TESTED')
        self.assertEqual(rows['dropin__object-cache_php']['configured_activation']['value'],'EXCLUDED_FROM_SHORTINIT')
        self.assertEqual(rows['plugin__raspitajse-commerce']['update_support_entitlement']['value'],'PROJECT_MAINTAINED_NOT_PREMIUM')
        self.assertEqual(rows['mu__hostinger-auto-updates_php']['deployment_ownership']['value'],'HOST_MANAGED')
    def test_no_gate_can_be_erased_or_approved_by_renaming(self):
        for mutation in ['delete','approve','rename','dependency','owner','rollback','component','unknown_component','field','reference','schema','activation']:
            p=copy.deepcopy(self.p)
            if mutation=='delete': p['gates'].pop()
            if mutation=='approve': p['gates'][0]['status']='APPROVED'
            if mutation=='rename': p['gates'][0]['id']='EVIDENCE_CONFIRMED_NO_CHANGE'
            if mutation=='dependency': p['gates'][0]['dependencies']=['FUNCTIONAL_RUNTIME']
            if mutation=='owner': p['gates'][0]['owner']=''
            if mutation=='rollback': p['gates'][0]['rollback']=''
            if mutation=='component': p['components'].append(copy.deepcopy(p['components'][0]))
            if mutation=='unknown_component': p['components'][0]['id']='plugin__unknown'
            if mutation=='field': p['configuration'].append({'id':'unknown'})
            if mutation=='reference': p['components'][0]['installed_source']['evidence_ref']=''
            if mutation=='schema': p['schema']['value'].popitem()
            if mutation=='activation': p['components'][0]['configured_activation']['value']='NORMAL_RUNTIME_PASS'
            with self.subTest(mutation=mutation),self.assertRaises(ValueError): module.assess(p,self.s)
    def test_tampered_stale_duplicate_evidence_rejected(self):
        for bad in [b'{}',b'{"source_commit":"stale"}',b'{"x":1,"x":1}']:
            with self.assertRaises(ValueError): module.sources({module.R3:bad})
        with self.assertRaises(ValueError): json.loads('{"a":1,"a":2}',object_pairs_hook=drift.no_duplicates)
    def test_determinism_and_sanitization(self):
        self.assertEqual(self.p,module.build(self.s))
        output=json.dumps(self.p)
        for forbidden in ['://','@','public_html','sk_live_','PRIVATE_SENTINEL']:
            self.assertNotIn(forbidden,output)
        p=copy.deepcopy(self.p);p['gates'][0]['action']='token:PRIVATE_SENTINEL'
        with self.assertRaises(ValueError): module.assess(p,self.s)
    def test_version_policy_and_coverage(self):
        ids={g['id'] for g in self.p['gates']}
        for c in self.p['components']:
            self.assertTrue(set(c['gates'])<=ids)
            self.assertEqual(c['installed_source']['value']['proposed_version_baseline'],c['installed_source']['value']['deployed_version'])
            for field in ['installed_source','configured_activation','functional_compatibility','provenance_use_rights','update_support_entitlement','release_disposition']:
                self.assertEqual(c[field]['source_commit'],module.BASE)
                self.assertTrue(c[field]['evidence_ref'] and c[field]['scope'])
    def test_prior_parent_stays_nonzero(self):
        r=drift.compare(self.s['candidate.json'],self.s['runtime-2.71.6.1-r3-derived.json'],self.s['decisions.json'])
        self.assertEqual(r['result'],'FAIL')
        self.assertNotIn('SCHEMA_GAP',r['errors'])
    def test_persisted_artifacts(self):
        self.assertEqual(drift.load(module.DOCS/'decisions-2.71.6.2.json'),self.p)
        self.assertEqual(drift.load(module.DOCS/'decision-status-2.71.6.2.json'),module.assess(self.p,self.s))

unittest.main()
