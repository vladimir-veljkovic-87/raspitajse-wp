def final_verification(payload, private, php, report, decision):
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
    wp = shutil.which('wp')
    diagnostic_ready = bool(wp and regular(wp))
    report['diagnostic_entrypoint_regular'] = diagnostic_ready
    if decision.get('diagnostic_allowed') is True and diagnostic_ready:
        report['diagnostic_count'] += 1
        result = subprocess.run(base + [private + '/diagnostic-launcher.php', wp, '--path=' + ROOT,
            '--url=https://stage.raspitajse.com', '--skip-plugins', '--skip-themes', '--require=' + private + '/diagnostic-guard.php',
            'eval', 'echo "DIAGNOSTIC_FINISHED";'], stdout=subprocess.PIPE, stderr=subprocess.PIPE, cwd=REPO)
        lines = result.stdout.decode('utf-8').strip().splitlines()
        if result.stderr or len(lines) != 1 or not lines[0].startswith('PARITY_DIAGNOSTIC='):
            raise Boundary('EVIDENCE_SANITIZATION_FAILED')
        diagnostic = json.loads(lines[0][18:])
        if not safe(diagnostic):
            raise Boundary('EVIDENCE_SANITIZATION_FAILED')
        report['write_diagnostic'] = diagnostic
        if any(diagnostic.get(k, 0) for k in ['http', 'mail', 'scheduler', 'payment', 'unknown']):
            raise Boundary('MUTATION_OR_TRANSPORT_ATTEMPT')
    else:
        report['write_diagnostic'] = dict(classification='UNRESOLVED_WRITE', reason='WPCLI_ENTRYPOINT_NOT_REGULAR' if not diagnostic_ready else 'DIAGNOSTIC_NOT_APPROVED_BY_STATIC_ANALYSIS')
    report['attestor_count'] += 1
    result = subprocess.run(base + [private + '/schema-cli.php', 'staging', private + '/manifest.json', private + '/deployed.json', private + '/core.json'],
                            stdout=subprocess.PIPE, stderr=subprocess.PIPE, cwd=REPO)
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
    report['configuration_scope'] = 'ISOLATED_PROCESS_FLAGS_CONFIGURED_ACTIVATION_AND_DB_CAPABILITIES'
    if any(schema.get('sql', {}).get(k, 0) or schema.get('parity_sql', {}).get(k, 0) for k in ['mutating', 'unknown']):
        raise Boundary('MUTATION_OR_TRANSPORT_ATTEMPT')
    if any(schema.get(k, 0) for k in ['http', 'mail', 'scheduler', 'payment']):
        raise Boundary('MUTATION_OR_TRANSPORT_ATTEMPT')
    if schema.get('attestor_isolation_match') is not True:
        raise Boundary('READ_ONLY_BOUNDARY_BREACH')
    report['reason'] = 'FINAL_EVIDENCE_CAPTURED' if schema.get('result') == 'PASS' else 'UNKNOWN_COMPONENT_REMAINS'
