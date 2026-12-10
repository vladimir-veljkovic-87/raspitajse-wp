"""Task 2.71.6.2: offline, version-bound decisions; no runtime or network operations."""
import copy
import hashlib
import json
from pathlib import Path
import subprocess
import sys
import drift

BASE = 'a52e1e856572f88cb61eca221b90a5935aa5782e'
ROOT = Path(__file__).resolve().parents[2]
DOCS = ROOT / 'docs/parity'
INPUTS = ['candidate.json', 'decisions.json', 'runtime-2.71.6.1-r1.json',
          'runtime-2.71.6.1-r3-b.json', 'runtime-2.71.6.1-r3-derived.json',
          'core-source-proof-r3.json', 'mu-analysis.json']
R3 = 'runtime-2.71.6.1-r3-b.json'
R1 = 'runtime-2.71.6.1-r1.json'
DISPOSITIONS = {'EVIDENCE_CONFIRMED_NO_CHANGE', 'EXPECTED_ENVIRONMENT_DIFFERENCE',
 'OPERATOR_DECISION_PENDING', 'COMPATIBILITY_TEST_REQUIRED', 'STAGING_CHANGE_PROPOSED',
 'FUNCTIONAL_RUNTIME_VERIFICATION_REQUIRED'}

def sources(overrides=None):
    result = {}
    for name in INPUTS:
        expected = subprocess.check_output(['git', 'show', BASE+':docs/parity/'+name], cwd=ROOT).replace(b'\r\n', b'\n')
        data = (overrides or {}).get(name, (DOCS/name).read_bytes()).replace(b'\r\n', b'\n')
        if data != expected:
            raise ValueError('STALE_OR_TAMPERED_EVIDENCE:'+name)
        result[name] = json.loads(data, object_pairs_hook=drift.no_duplicates)
    return result

def fact(value, ref, scope='SOURCE_IDENTITY_ONLY'):
    return dict(value=value, evidence_ref='docs/parity/'+ref, scope=scope,
                source_commit=BASE, freshness='ACCEPTED_ARCHIVED_EVIDENCE_NOT_NEW_RUNTIME')

def build(s):
    e = s[R3]; candidate = {c['id']: c for c in s['candidate.json']['components']}
    components = e['inventory']['components']; by_id = {c['id']: c for c in components}
    assert len(by_id) == len(components) == 39
    assert set(e['configuration']) == drift.CONFIG_FIELDS
    assert len(e['schema']['models']) == 17 and all(m['data_readiness_status']=='DATA_READINESS_CONFIRMED' for m in e['schema']['models'].values())
    all_ids = sorted(by_id)
    owned = [c['id'] for c in components if c['source']=='REPOSITORY_CUSTOM' or c['id']=='mu__tests']
    host = [i for i in all_ids if i in {'mu__hostinger-auto-updates_php','mu__hostinger-preview-domain_php','dropin__object-cache_php'}]
    third_party = [i for i in all_ids if i not in owned]
    changed = [i for i in all_ids if candidate.get(i,{}).get('fingerprint') != by_id[i]['fingerprint']]
    gates = []
    def gate(ident, kind, owner, ids, deps, action, acceptance, rollback, risk='BOUNDED_REVIEW'):
        gates.append(dict(id=ident, type=kind, owner=owner, status='PENDING', needed_approval='EXPLICIT_TASK_APPROVAL_BEFORE_EXECUTION',
            dependencies=deps, targets=[dict(component_id=i, deployed_sha256=by_id[i]['fingerprint'], candidate_sha256=candidate.get(i,{}).get('fingerprint','ABSENT')) for i in sorted(ids)],
            evidence=fact('TARGETS_PINNED', R3+'#inventory'), action=action, acceptance_check=acceptance, rollback=rollback, risk=risk))
    gate('ENTITLEMENT','USER_ENTITLEMENT_CONFIRMATION','SITE_OPERATOR',third_party,[],
         'Confirm provenance/use rights separately from update/support channel. Missing GPL header is not evidence of premium purchase requirement. Premium Apus/Superio/Slider package rights require purchase/account evidence without keys.',
         'Every third-party row has cited use-rights basis and support/update classification; paid entitlement only where applicable.',
         'Keep pinned versions; do not install or enable unconfirmed packages.')
    gate('HOST_OWNERSHIP','HOSTING_PANEL_ACTION','HOSTING_OPERATOR',host,[],
         'Confirm host ownership and maintenance policy for host MU files and generated object-cache drop-in; do not remove or replace until classified.',
         'Named host owner confirms lifecycle, regeneration behavior and reversible controls without credentials.',
         'Retain host state; restore prior panel settings only within an approved change.')
    gate('VERSION_BASELINE','LOCAL_CODE','SITE_OPERATOR',changed,['ENTITLEMENT','HOST_OWNERSHIP'],
         'Propose observed deployed versions as compatibility targets, retain matching versions. Do not downgrade to older candidate. Reconcile source/custom patches only from approved public/vendor sources; host-only source stays host-owned.',
         'Exact candidate commit/package hashes; Woo HPOS/checkout/no-charge entitlements, Elementor child-theme render, LiteSpeed cache/privacy and all changed vendor integration tests pass.',
         'Revert the isolated future feature commit; do not change runtime.')
    gate('PREVIEW_REVIEW','HOSTING_PANEL_ACTION','HOSTING_OPERATOR',['mu__hostinger-preview-domain_php'],['HOST_OWNERSHIP'],
         'Recommend disable preview rewriting for canonical staging if host confirms no preview dependency; accepted analysis found query/content/URL rewriting. Retain only with documented requirement and bounded tests.',
         'Review exact pinned host component, canonical URL/query behavior and host regeneration mechanism; obtain explicit disable/retain decision.',
         'Restore exact previous host setting/source through approved host workflow; no DB search-replace.')
    gate('TEST_EXPORT','LOCAL_CODE','SITE_OPERATOR',['mu__tests'],[],
         'Propose excluding only wp-content/mu-plugins/tests/ from future deployment export. Exact observed entry: candidate-desired-positions-harness.php. Keep repository tests; no runtime deletion in this step.',
         'Export manifest omits nested test payload; runtime MU entrypoints retained; rsync deletion preview contains no unexpected targets.',
         'Revert export-rule commit; existing runtime files remain untouched.')
    gate('HISTORICAL_WRITE','STAGING_RUNTIME_TEST','SITE_OPERATOR',owned,[],
         'One separately authorized foreground guarded diagnostic ending at first attempted write; intercept before DB execution; emit operation/table class, source-bound callsite ID and normalized statement hash only. No query execution/emulation, cron/queue or transport.',
         'Compare actual event evidence with source path; local candidate reproduction alone never identifies historical event. Until then UNRESOLVED_WRITE.',
         'Abort before write; remove task-private guard and reverse-unlock; no business rollback because writes remain forbidden.', 'UNKNOWN_WRITE_BLOCKED')
    gate('DATA_AUTHORITY','USER_ENTITLEMENT_CONFIRMATION','SITE_OPERATOR',['plugin__woocommerce','plugin__wpforms-lite'],[],
         'Recommend retain observed HPOS authority and WPForms Lite scope. Confirm product requirements; no authority switch, migration, retention cleanup or upgrade.',
         'Owner records retain/change intent; any change becomes a separate migration contract. Existing 17 schema PASS results remain intact.',
         'No mutation; retain existing authority and storage.')
    gate('DEBUG_PRIVACY','LOCAL_CODE','SITE_OPERATOR',all_ids,[],
         'Review enabled WP_DEBUG/WP_DEBUG_LOG; propose production-independent staging logging with restricted access, redaction, bounded retention and no payload/credential logging. No configuration edit now.',
         'Approved debug/log policy, explicit retention/access bounds and sentinel-redaction tests; no existing log contents inspected.',
         'Revert future isolated logging proposal; no broad log deletion.')
    gate('CONFIG_DECISIONS','USER_ENTITLEMENT_CONFIRMATION','SITE_OPERATOR',all_ids,['DATA_AUTHORITY','DEBUG_PRIVACY'],
         'Review functional/product implications of observed plugin/theme/constants; mechanically proven values need no manual approval. Decide only pending change/retain proposals.',
         'Each proposed change has owner, acceptance test and explicit decision; no inferred blanket approvals.',
         'Keep observed configuration until a separately approved change.')
    gate('RELEASE_PREP','LOCAL_CODE','SITE_OPERATOR',all_ids,['VERSION_BASELINE','TEST_EXPORT','PREVIEW_REVIEW','CONFIG_DECISIONS','HISTORICAL_WRITE'],
         'Freeze new release commit and exact export allowlist; implement foreground wrapper with nonblocking cron then runtime locks, immutable snapshot and rollback trap; locally simulate all success/failure branches.',
         'Reviewed target hashes and deletes, clean remote feature commit, offline smoke/rollback simulations; no executable command runs as part of this plan.',
         'Discard/revert isolated release-preparation commit; preserve evidence.')
    gate('STAGING_ACCEPTANCE','STAGING_FILE_CHANGE','SITE_OPERATOR',all_ids,['RELEASE_PREP'],
         'Only under a future exact authorization: revalidate staging identity/guards and baseline; snapshot-release binds previous and target commits; one approved deployment then mandatory smoke gates. Roll back on every failed gate.',
         'Snapshot metadata/manifest/payload verified; publication atomic or refused; smoke success and unchanged protected business state; marker equals approved target.',
         'Under the same locks run restore-release for exact target/previous pair, verify payload and marker/server state, stop on failure; no production access.', 'CODE_RELEASE_REQUIRES_APPROVAL')
    gate('FUNCTIONAL_RUNTIME','STAGING_RUNTIME_TEST','SITE_OPERATOR',all_ids,['STAGING_ACCEPTANCE'],
         'Bounded normal cron/AS/mail/cache/update/monitoring/HTTPS tests with exact disposable fixtures where needed, no broad runner, no real recipients/payments; preserve safety guards.',
         'Named hooks and safe functional outcomes, approved transport contract, owned-runner schedule confirmed rather than treating CRONTAB_UNAVAILABLE as disabled; all fixture cleanup verified.',
         'Any failure triggers exact release rollback before unlock; fixture cleanup only within its separately approved IDs.', 'FUNCTIONAL_SIDE_EFFECTS_REQUIRE_CONTRACT')
    matrix = []
    r1 = s[R1]['write_diagnostic']
    for c in components:
        i = c['id']; old = candidate.get(i,{})
        custom = i in owned
        refs = [g['id'] for g in gates if i in [t['component_id'] for t in g['targets']]]
        disposition = 'STAGING_CHANGE_PROPOSED' if i in ['mu__tests','mu__hostinger-preview-domain_php'] else ('COMPATIBILITY_TEST_REQUIRED' if i in changed else ('EVIDENCE_CONFIRMED_NO_CHANGE' if i=='wordpress_core' else 'FUNCTIONAL_RUNTIME_VERIFICATION_REQUIRED'))
        registration = dict(included_at_r1_mu_boundary=i.removeprefix('mu__') in r1['mu_loaded'], normal_function_execution='NOT_TESTED')
        if i in ['mu__raspitajse-staging-mail-safety_php','mu__raspitajse-staging-action-scheduler-drop-guard_php','mu__raspitajse-staging-cron-recovery-guard_php']:
            registration['evidence_detail'] = 'SEE_EXACT_R1_REGISTERED_PROTECTION_CALLBACKS_NOT_ALL_HOOKS'
        if i=='mu__hostinger-auto-updates_php': registration['evidence_detail']='INCLUDED_BUT_INSPECTED_UPDATE_CALLBACKS_NOT_OBSERVED'
        matrix.append(dict(id=i,
            installed_source=fact(dict(candidate_version=old.get('version','ABSENT'), deployed_version=c['version'],candidate_sha256=old.get('fingerprint','ABSENT'),deployed_sha256=c['fingerprint'],difference='MATCH' if i not in changed else 'SOURCE_DIFFERENCE',proposed_version_baseline=c['version']),R3+'#inventory'),
            configured_activation=fact(s['runtime-2.71.6.1-r3-derived.json']['activation'][i], 'runtime-2.71.6.1-r3-derived.json#activation','CONFIGURED_ONLY_MU_DROPIN_EXCLUDED_NOT_INACTIVE'),
            observed_runtime_registration=fact(registration,R1+'#write_diagnostic','HISTORICAL_GUARDED_MU_BOUNDARY_ONLY'),
            functional_compatibility=fact('NOT_TESTED',R3+'#schema','NORMAL_FUNCTIONAL_COMPATIBILITY_NOT_SCHEMA_TEST'),
            provenance_use_rights=fact('REPOSITORY_OWNED_SOURCE_NO_PREMIUM_INFERENCE' if custom else ('LICENSE_HEADER_DECLARED_PROVENANCE_REVIEW_PENDING' if c['license']!='NOT_DECLARED' else 'THIRD_PARTY_PROVENANCE_USE_RIGHTS_PENDING'), 'candidate.json#components','SOURCE_NOT_LEGAL_OR_PURCHASE_APPROVAL'),
            license_metadata=fact(dict(header=c['license'],gap='HEADER_METADATA_ONLY' if custom and c['license']=='NOT_DECLARED' else 'REVIEW_DECLARATION'),R3+'#inventory'),
            update_support_entitlement=fact('PROJECT_MAINTAINED_NOT_PREMIUM' if custom else ('HOST_CONFIRMATION_PENDING' if i in host else 'CHANNEL_REVIEW_PENDING_PAID_SUPPORT_NOT_ASSUMED'),R3+'#inventory','SEPARATE_FROM_USE_RIGHTS'),
            deployment_ownership=fact('HOST_MANAGED' if i in host else 'SITE',R3+'#inventory','HOST_CONFIRMATION_PENDING_FOR_HOST_COMPONENTS'),
            release_disposition=fact(disposition,R3+'#inventory','NO_LAUNCH_APPROVAL'),gates=refs))
    configuration = []
    forced = {'external_cache_loaded','log_errors','display_errors','probe_isolation'}
    unverified = {'web_https_verified','owned_runner_wiring_verified','mail_wiring_verified','monitoring_verified'}
    premu = {'cron_disabled','updates_disabled','http_blocked','normal_constant_configuration','debug','debug_log','cache_configuration'}
    for name, value in sorted(e['configuration'].items()):
        scope = 'PROCESS_FORCED_ISOLATION' if name in forced else ('FUNCTIONAL_NOT_VERIFIED' if name in unverified else ('PRE_MU_CONFIG_NOT_EFFECTIVE_NORMAL_RUNTIME' if name in premu else 'OBSERVED_CONFIGURED_VALUE'))
        if name == 'wpforms_storage': scope = 'SOURCE_CONTRACT_AND_LITE_ACTIVATION_NOT_PRO_RUNTIME_TEST'
        configuration.append(dict(id=name, observed=fact(value,R3+'#configuration/'+name,scope), value_type=type(value).__name__,
            disposition='FUNCTIONAL_RUNTIME_VERIFICATION_REQUIRED' if name in unverified|forced|premu else 'EVIDENCE_CONFIRMED_NO_CHANGE',
            gates=['DEBUG_PRIVACY','CONFIG_DECISIONS'] if name in {'debug','debug_log','log_errors','display_errors'} else (['FUNCTIONAL_RUNTIME'] if name in forced|unverified|premu else ['CONFIG_DECISIONS'])))
    return dict(format=2, task='2.71.6.2', source_commit=BASE, components=matrix, configuration=configuration,
        schema=fact({i:m['data_readiness_status'] for i,m in e['schema']['models'].items()},R3+'#schema','PHYSICAL_SCHEMA_ONLY_17_MODELS'),
        historical_write=fact('UNRESOLVED_WRITE',R1+'#write_diagnostic','NO_HISTORICAL_EVENT_IDENTITY_FROM_LOCAL_REPRODUCTION'),
        owned_runner=fact(e['owned_runner']['schedule_status'],R3+'#owned_runner','UNAVAILABLE_IS_NOT_DISABLED'), gates=gates,
        release_protocol=dict(status='PROPOSED_NOT_EXECUTED', observed_previous_sha=e['state_after']['head'], target_sha='FUTURE_APPROVED_RELEASE_COMMIT_REQUIRED',
            lock_order=['/tmp/raspitajse-staging-owned-cron-runner.lock','/tmp/raspitajse-staging-runtime.lock'],
            lock_rules='NONBLOCKING_REGULAR_NO_SYMLINK_HOLD_THROUGH_DEPLOY_FUNCTIONAL_GATES_AND_ROLLBACK_NO_BACKGROUND',
            preflight='Revalidate exact staging realpath/environment, marker regular/hash, previous server SHA and clean tree, approved remote release SHA, process absence, component/protection/PHP identities; any drift stops before writes.',
            snapshot_tool='deployment/deploy-staging.sh snapshot-release <approved-feature> <verified-previous-sha>',
            snapshot_identity='previous--target; metadata.json binds previous/head/manifest SHA; manifest inventories exact targets and absent-parent ledger; payload validated before publication; existing snapshot refused; only own temporary directory cleaned.',
            deploy_tool='deployment/deploy-staging.sh changed <approved-feature>',
            deploy_scope='Exact reviewed export plan; dry-run deletion review required. Full reconciliation requires new explicit approval; never manual-copy around a failed guard.',
            failure_trap='Arm before first mutation; any command/smoke/functional gate failure restores exact snapshot in the same foreground transaction under both locks; report rollback failure and stop, never fix forward.',
            restore_tool='deployment/deploy-staging.sh restore-release <approved-feature> <verified-previous-sha>',
            restore_acceptance='Verify all payload entries and absent-parent ledger; content verified before state files; previous marker/server state restored and safety checks pass.',
            finish='Remove only task-private files, release runtime then cron lock, preserve snapshot and report exact commit identities. No business/data migration or broad queue processing.',
            source_ref='deployment/deploy-staging.sh',source_commit=BASE),
        execution=dict(ssh=0, staging_access=0, deploy=False, production_access=0))

def assess(package, trusted):
    expected = build(trusted)
    # Exact reconstruction rejects unknown fields, omissions, renamed approvals and dependency drift.
    if package != expected:
        raise ValueError('DECISION_PACKAGE_NOT_EVIDENCE_BACKED')
    ids = {g['id'] for g in package['gates']}
    assert len(ids) == len(package['gates'])
    done=set()
    for g in package['gates']:
        assert set(g['dependencies']) <= done and g['owner'] and g['rollback'] and g['acceptance_check']
        assert g['status']=='PENDING'
        done.add(g['id'])
    return dict(evidence_completeness=dict(mechanical='PASS', schema='PASS_17', functional_and_operator='EXPLICIT_GAPS'),
        decision_package_completeness='PASS', result='PASS_PARITY_DECISION_PACKAGE_COMPLETE_LAUNCH_GATES_OPEN',
        release_launch_acceptance='FAIL', parent='PARTIAL', launch_blockers=sorted(ids),
        gate_counts_by_type={k:sum(g['type']==k for g in package['gates']) for k in sorted({g['type'] for g in package['gates']})},
        gate_counts_by_owner={k:sum(g['owner']==k for g in package['gates']) for k in sorted({g['owner'] for g in package['gates']})})

def generate():
    s=sources(); p=build(s); result=assess(p,s)
    for name,obj in [('decisions-2.71.6.2.json',p),('decision-status-2.71.6.2.json',result)]:
        (DOCS/name).write_text(json.dumps(obj,sort_keys=True,indent=2)+'\n')
    rows=['# Evidence-backed decision matrix 2.71.6.2','','Archived baseline: '+BASE+'. No new runtime observation.','','| Component | Candidate -> deployed / proposed baseline | Configured activation | Provenance/use rights | Ownership | Disposition |','| --- | --- | --- | --- | --- | --- |']
    for c in p['components']:
        v=c['installed_source']['value']; rows.append('| '+' | '.join([c['id'],v['candidate_version']+' -> '+v['deployed_version'],c['configured_activation']['value'],c['provenance_use_rights']['value'],c['deployment_ownership']['value'],c['release_disposition']['value']])+' |')
    rows += ['','All normal functional compatibility: NOT_TESTED in this collector; prior local regression results remain accepted, not reclassified as runtime success.','Each field has its exact archived reference, scope and baseline commit in the JSON. MU/drop-in exclusion is not inactivity.','', '## Configuration scope','','| Field | Type | Scope | Gates |','| --- | --- | --- | --- |']
    rows += ['| '+c['id']+' | '+c['value_type']+' | '+c['observed']['scope']+' | '+', '.join(c['gates'])+' |' for c in p['configuration']]
    (DOCS/'decision-matrix-2.71.6.2.md').write_text('\n'.join(rows)+'\n')
    rows=['# Proposed remediation plan — NOT AUTHORIZED FOR EXECUTION','','All approvals pending. No step was executed. Hash targets and evidence are in decisions-2.71.6.2.json.']
    for g in p['gates']:
        rows += ['', '## '+g['id'], '',g['type']+'; owner '+g['owner']+'; dependencies: '+(', '.join(g['dependencies']) or 'none')+'.', '', g['action'], '', 'Acceptance: '+g['acceptance_check'], '', 'Rollback: '+g['rollback']]
    (DOCS/'release-plan-2.71.6.2.md').write_text('\n'.join(rows)+'\n')
    print(json.dumps(result,sort_keys=True))
    return result

if __name__=='__main__':
    result=generate()
    sys.exit(1 if '--launch' in sys.argv else 0)
