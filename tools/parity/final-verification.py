def final_verification(payload, private, php, report, decision):
    revision2 = payload.get('revision', 0) >= 2
    php_identity = wp_identity = None
    if payload.get('mode') == 'RUNTIME':
        try:
            php_identity = resolve_executable(php)
        except ResolverError as error:
            report['php_resolver_rejection'] = error.evidence
            raise Boundary('PHP_' + str(error)) from None
        php = php_identity['target']
        report['php_executable'] = php_identity['evidence']
        if revision2 and (php_identity['evidence']['path_class'] != 'HOST_PHP' or php_identity['evidence']['sha256'] != 'e2515b44d580fcd159b33e009cafbeaec744b25d89add2be3130f48e2928728a'):
            raise Boundary('PHP_IDENTITY_CHANGED')
    for name, encoded in payload['files'].items():
        if not re.fullmatch(r'[a-z-]+\.(php|json)', name):
            raise Boundary('EVIDENCE_SANITIZATION_FAILED')
        fd = os.open(private + '/' + name, os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, 0o600)
        with os.fdopen(fd, 'wb') as stream:
            stream.write(base64.b64decode(encoded))
    for name in payload['files']:
        if name.endswith('.php'):
            p = subprocess.run([php, '-l', private + '/' + name], stdout=subprocess.PIPE, stderr=subprocess.PIPE)
            if p.returncode:
                raise Boundary('READ_ONLY_BOUNDARY_BREACH')
    disabled = 'mail,fsockopen,pfsockopen,stream_socket_client,curl_init,curl_exec,curl_multi_exec,socket_create,socket_connect,exec,shell_exec,system,passthru,popen,proc_open,pcntl_exec'
    base = [php, '-d', 'display_errors=0', '-d', 'log_errors=0', '-d', 'allow_url_fopen=0', '-d', 'disable_functions=' + disabled]
    wp = None if revision2 else shutil.which('wp')
    diagnostic_ready = bool(wp and regular(wp))
    resolver_reason = 'WPCLI_ENTRYPOINT_NOT_REGULAR'
    if payload.get('mode') == 'RUNTIME' and not revision2:
        try:
            wp_identity = resolve_executable(wp)
            report['wp_cli_resolver'] = wp_identity['evidence']
            wp = wp_identity['target']
            diagnostic_ready = True
        except ResolverError as error:
            diagnostic_ready = False
            resolver_reason = str(error)
            report['wp_cli_resolver'] = error.evidence
    report['diagnostic_entrypoint_regular'] = diagnostic_ready
    if not revision2 and decision.get('diagnostic_allowed') is True and diagnostic_ready:
        if wp_identity:
            recheck_executable(wp_identity)
            recheck_executable(php_identity)
        report['diagnostic_count'] += 1
        diagnostic_env = dict(os.environ, WP_CLI_CONFIG_PATH='/dev/null', WP_CLI_CACHE_DIR=private + '/cache', WP_CLI_PACKAGES_DIR=private + '/packages')
        result = subprocess.run(base + [private + '/diagnostic-launcher.php', wp, '--path=' + ROOT,
            '--url=https://stage.raspitajse.com', '--skip-plugins', '--skip-themes', '--skip-packages', '--no-color', '--require=' + private + '/diagnostic-guard.php',
            'eval', 'echo "DIAGNOSTIC_FINISHED";'], stdout=subprocess.PIPE, stderr=subprocess.PIPE, cwd=REPO, env=diagnostic_env)
        if wp_identity:
            recheck_executable(wp_identity)
            report['wp_cli_identity_unchanged'] = True
        lines = result.stdout.decode('utf-8').strip().splitlines()
        if len(lines) != 1 or not lines[0].startswith('PARITY_DIAGNOSTIC='):
            if lines:
                raise Boundary('EVIDENCE_SANITIZATION_FAILED')
            # Unparseable output never escapes; it does not authorize further diagnostic work.
            diagnostic = dict(classification='UNRESOLVED_WRITE', reason='DIAGNOSTIC_RECORD_UNAVAILABLE', exit_code=result.returncode)
        else:
            diagnostic = json.loads(lines[0][18:])
        diagnostic['stderr_present'] = bool(result.stderr)
        if not safe(diagnostic):
            raise Boundary('EVIDENCE_SANITIZATION_FAILED')
        report['write_diagnostic'] = diagnostic
        if any(diagnostic.get(k, 0) for k in ['http', 'mail', 'scheduler', 'payment', 'unknown']):
            raise Boundary('MUTATION_OR_TRANSPORT_ATTEMPT')
    else:
        report['write_diagnostic'] = dict(classification='UNRESOLVED_WRITE', reason='NOT_RUN_REVISION2' if revision2 else (resolver_reason if not diagnostic_ready else 'DIAGNOSTIC_NOT_APPROVED_BY_STATIC_ANALYSIS'))
        if payload.get('revision') == 3:
            report['write_diagnostic']['reason'] = 'NOT_RUN_REVISION3'
    if php_identity:
        recheck_executable(php_identity)
    report['attestor_count'] += 1
    discovery_args = ['identity-only', private + '/catalog.json'] if payload.get('identity_only') else []
    result = subprocess.run(base + [private + '/schema-cli.php', 'staging', private + '/manifest.json', private + '/deployed.json', private + '/core.json'] + discovery_args,
                            stdout=subprocess.PIPE, stderr=subprocess.PIPE, cwd=REPO)
    if php_identity:
        recheck_executable(php_identity)
        report['php_identity_unchanged'] = True
    lines = result.stdout.decode('utf-8').strip().splitlines()
    if result.stderr or len(lines) != 1 or not lines[0].startswith('RS_DATA_SCHEMA='):
        raise Boundary('EVIDENCE_SANITIZATION_FAILED')
    schema = json.loads(lines[0][15:])
    expected = schema.pop('evidence_sha256', '')
    if not safe(schema) or sha(canonical(schema).encode()) != expected:
        raise Boundary('EVIDENCE_SANITIZATION_FAILED')
    schema['evidence_sha256'] = expected
    report['schema'] = schema
    report['configuration'] = schema.get('parity_configuration', {})
    report['configuration_scope'] = 'NORMAL_CONFIG_CONSTANTS_SEPARATE_FROM_ISOLATION_AND_PROBE_FLAGS' if payload.get('mode') == 'RUNTIME' else 'ISOLATED_PROCESS_FLAGS_CONFIGURED_ACTIVATION_AND_DB_CAPABILITIES'
    if any(schema.get('sql', {}).get(k, 0) or schema.get('parity_sql', {}).get(k, 0) for k in ['mutating', 'unknown']):
        raise Boundary('MUTATION_OR_TRANSPORT_ATTEMPT')
    if any(schema.get(k, 0) for k in ['http', 'mail', 'scheduler', 'payment']):
        raise Boundary('MUTATION_OR_TRANSPORT_ATTEMPT')
    if schema.get('result') == 'PASS' and schema.get('attestor_isolation_match') is not True:
        raise Boundary('READ_ONLY_BOUNDARY_BREACH')
    report['reason'] = 'FINAL_EVIDENCE_CAPTURED' if schema.get('result') == 'PASS' else schema.get('reason', 'SCHEMA_ATTESTATION_REJECTED')
    if revision2 and schema.get('result') == 'PASS':
        report['reason'] = 'COLLECTOR_PASS_PARITY_OPEN'
