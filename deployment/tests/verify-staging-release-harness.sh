#!/usr/bin/env bash
set -Eeuo pipefail
python3 - "$(dirname "$0")/../verify-staging-release.sh" <<'PY'
import hashlib, os, shutil, subprocess, sys, tempfile
from pathlib import Path
source = Path(sys.argv[1]).read_text()
with tempfile.TemporaryDirectory(prefix='raspitajse-verifier-') as tmp:
    base = Path(tmp)
    repo, site = base/'repo', base/'site'
    repo.mkdir(); site.mkdir()
    marker, manifest = base/'marker', base/'manifest'
    script = base/'verify.sh'
    # Rewrite only the exact target literal in the disposable test copy.
    start = source.index("    expected = '") + len("    expected = '")
    end = source.index("'", start)
    script.write_text(source[:start] + str(site) + source[end:])
    def run(*args):
        return subprocess.check_output(args, cwd=repo, stderr=subprocess.DEVNULL).decode().strip()
    def write(p, data=b'fixture'):
        p.parent.mkdir(parents=True, exist_ok=True); p.write_bytes(data)
    def git(*args): return run('git', *args)
    git('init','-q','-b','feature/test')
    git('config','user.name','Fixture'); git('config','user.email','fixture@example.invalid')
    roots='index.php license.txt readme.html wp-activate.php wp-blog-header.php wp-comments-post.php wp-cron.php wp-links-opml.php wp-load.php wp-login.php wp-mail.php wp-settings.php wp-signup.php wp-trackback.php xmlrpc.php'.split()
    comm='wp-content/plugins/raspitajse-communications'
    owned='wp-content/mu-plugins/'
    retired='wp-content/plugins/hostinger-ai-assistant'
    for rel in roots+['wp-admin/file','wp-includes/file','wp-content/plugins/wpforms-lite/file',comm+'/file',owned+'deleted',retired+'/file']:
        write(repo/rel)
    write(repo/'wp-includes/version.php',b"<?php $wp_version = '7.1.5';")
    git('add','.'); git('commit','-qm','previous'); previous=git('rev-parse','HEAD')
    (repo/owned/'deleted').unlink(); shutil.rmtree(repo/retired)
    write(repo/owned/'tests/fixture.php')
    names=['space name','tab\tname','line\nname']
    for name in names: write(repo/owned/name,b'new')
    git('add','.'); git('commit','-qm','release'); head=git('rev-parse','HEAD')
    git('update-ref','refs/remotes/origin/feature/test',head)
    for p in repo.iterdir():
        if p.name=='.git': continue
        if p.is_dir(): shutil.copytree(p,site/p.name)
        else: shutil.copy2(p,site/p.name)
    shutil.rmtree(site/owned/'tests')
    marker.write_bytes((head+'\n').encode())
    checksum=hashlib.sha256(b'fixture').hexdigest()
    tree=hashlib.sha256((checksum+'  ./file\n').encode()).hexdigest()
    valid=('format=1\ncommit='+head+'\ncommunications_sha256='+tree+'\n').encode()
    manifest.write_bytes(valid)
    def fingerprint():
        return [(str(p.relative_to(base)), 'link:'+os.readlink(p) if p.is_symlink() else hashlib.sha256(p.read_bytes()).hexdigest()) for p in sorted(base.rglob('*')) if p.is_symlink() or p.is_file()]
    def check(label, ok, prev=previous, target=site):
        before=fingerprint()
        r=subprocess.run(['bash',str(script),'feature/test',prev,head,str(repo),str(target),str(marker),str(manifest)],capture_output=True,text=True)
        assert (r.returncode==0)==ok,(label,r.stdout,r.stderr)
        assert before==fingerprint(),label+' mutated fixture'
        if ok: assert 'OWNED_CHANGED_COUNT='+('0' if prev==head else '4') in r.stdout
        print('PASS '+label)
    check('happy LF and NUL paths space/tab/newline',True)
    check('empty diff',True,prev=head)
    for label,data in [('literal newline',valid.replace(b'\n',b'\\n')),('missing final LF',valid[:-1]),('wrong format',valid.replace(b'format=1',b'format=2')),('wrong commit',valid.replace(head.encode(),b'0'*40)),('wrong hash',valid.replace(tree.encode(),b'0'*64))]:
        manifest.write_bytes(data); check(label,False); manifest.write_bytes(valid)
    old=marker.read_bytes(); marker.write_bytes(b'wrong\n'); check('wrong marker',False); marker.write_bytes(old)
    for label,p in [('marker symlink',marker),('manifest symlink',manifest)]:
        data=p.read_bytes(); p.unlink(); p.symlink_to(script); check(label,False); p.unlink(); p.write_bytes(data)
    link=base/'link'; link.symlink_to(site,target_is_directory=True); check('target symlink',False,target=link); link.unlink()
    for label,rel in [('communications mismatch',comm+'/file'),('package changed','wp-admin/file'),('core root mismatch','index.php'),('WPForms mismatch','wp-content/plugins/wpforms-lite/file'),('owned mismatch',owned+names[0]),('wrong core version','wp-includes/version.php')]:
        p=site/rel; old=p.read_bytes(); p.write_bytes(b'wrong'); check(label,False); p.write_bytes(old)
    p=site/'wp-includes/file'; old=p.read_bytes(); p.unlink(); check('package missing',False); p.write_bytes(old)
    p=site/'wp-admin/extra'; write(p); check('package extra',False); p.unlink()
    p=site/owned/'deleted'; write(p); check('deleted path present',False); p.unlink()
    p=site/retired/'file'; write(p); check('retired root',False); shutil.rmtree(site/retired)
    p=repo/'dirty'; write(p); check('dirty checkout',False); p.unlink()
    git('update-ref','refs/remotes/origin/feature/test',previous); check('wrong remote ref',False); git('update-ref','refs/remotes/origin/feature/test',head)
    git('checkout','--detach',head); check('wrong checkout branch',False); git('checkout','feature/test')
    check('final read-only fingerprint',True)
assert not base.exists()
print('PASS verifier fixture cleanup')
PY
