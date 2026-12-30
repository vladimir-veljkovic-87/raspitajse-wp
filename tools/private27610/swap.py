"""Disposable local filesystem and database rehearsal, never a deploy tool."""
import hashlib,os,shutil,subprocess
from pathlib import Path
from common import sql
assert __file__=='/kit/swap.py' and os.listdir('/sys/class/net')==['lo']
assert not Path('/private/allow').exists()
base=Path('/private/rehearsal')
base.mkdir()
parent=base/'web'
parent.mkdir()
(parent/'untouched').write_text('parent')
root=parent/'public_html_stage'
root.mkdir()
(root/'deny').write_text('27512-synthetic')
(root/'old-only').write_text('old')
vault=base/'vault'
vault.mkdir(mode=0o700)
old=vault/'original'
new=vault/'candidate'
shutil.copytree('/www',new)
def digest(tree):
    return {str(p.relative_to(tree)):hashlib.sha256(p.read_bytes()).digest()
            for p in tree.rglob('*') if p.is_file()}
original=digest(root)
candidate=digest(new)
shutil.copytree(root,vault/'backup')
shutil.copytree(vault/'backup',vault/'restore')
assert digest(vault/'restore')==original
sql("CREATE DATABASE prior_copy; CREATE TABLE prior_copy.probe(id int); INSERT INTO prior_copy.probe VALUES (71); CREATE DATABASE restored_copy;")
dump=vault/'db.sql'
with dump.open('xb') as stream:
    subprocess.run(['mariadb-dump','--socket=/sql/mysql.sock','prior_copy'],stdout=stream,check=True)
with dump.open('rb') as stream:
    subprocess.run(['mariadb','--socket=/sql/mysql.sock','restored_copy'],stdin=stream,check=True)
assert sql('SELECT id FROM restored_copy.probe')=='71'
assert sql("SELECT COUNT(*) FROM information_schema.SCHEMA_PRIVILEGES WHERE GRANTEE LIKE '%reader%' AND TABLE_SCHEMA!='synthetic'")=='0'
def closed():
    assert not Path('/private/allow').exists()
    assert (parent/'untouched').read_text()=='parent'
    assert sql('SELECT id FROM prior_copy.probe')=='71'
for stop in (0,1,2,3,4):
    closed()
    child=os.fork()
    if child==0:
        for n,(src,dst) in enumerate([(root,old),(new,root),(root,new),(old,root)],1):
            assert not dst.exists() and not src.is_symlink()
            src.rename(dst)
            if stop==n: os._exit(91)
        os._exit(0)
    assert os.waitstatus_to_exitcode(os.waitpid(child,0)[1])==(91 if stop else 0)
    closed()
    if old.exists():
        if root.exists():
            assert digest(root)==candidate and not new.exists()
            root.rename(new)
        assert digest(old)==original
        old.rename(root)
    assert digest(root)==original and digest(new)==candidate
    closed()
print('PASS synthetic backup restore + normal return + 4 interrupted transitions under deny')
