import tempfile,os,signal,time
from pathlib import Path
from private_gate import fresh,transaction,need


def fail():
    raise RuntimeError()


def crash():
    os.kill(os.getpid(),signal.SIGKILL)


with tempfile.TemporaryDirectory() as tmp:
    base=Path(tmp)
    pairs=[(base/'cfg',base/'nextcfg'),(base/'deny',base/'nextdeny')]
    for a,b in pairs:
        fresh(a,b'original')
        fresh(b,b'candidate')
    for probe in [fail,crash,lambda:time.sleep(4),lambda:None]:
        try:
            transaction(pairs,probe,1)
            need(probe.__name__=='<lambda>')
        except (RuntimeError,TimeoutError):
            pass
        need(all(a.read_bytes()==b'original' and b.read_bytes()==b'candidate' for a,b in pairs))
    transaction(pairs,lambda:None,1,True)
    need(all(a.read_bytes()==b'candidate' and b.read_bytes()==b'original' for a,b in pairs))
    print('PASS rollback and commit')
