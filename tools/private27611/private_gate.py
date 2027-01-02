"""Staging only. Exchange same-filesystem files, never unlink a live guard."""
import base64, ctypes, hashlib, http.client, os, secrets, signal, socket, ssl, subprocess, time
from pathlib import Path

ROOT = Path('/home/u601262303/domains/raspitajse.com/public_html/public_html_stage')
D = Path('/home/u601262303/deploy-tools/27611/runtime')
HOST = 'stage.raspitajse.com'
END = 1798910700
DENY = 'de624218611dfa0133e4c6b100f4bab351a06d599d295caff168780508cbad18'
GUARD = ROOT/'.htaccess'
WP = ROOT/'wp-config.php'
RENAME = ctypes.CDLL(None,use_errno=True).renameat2


def need(ok):
    if not ok:
        raise RuntimeError('closed')


def fresh(p, data, mode=0o600):
    with p.open('xb') as f:
        f.write(data)
        f.flush()
        os.fchmod(f.fileno(),mode)
        os.fsync(f.fileno())


def sync(path):
    fd=os.open(path,os.O_RDONLY|os.O_DIRECTORY|os.O_NOFOLLOW)
    try:
        os.fsync(fd)
    finally:
        os.close(fd)


def identify(p):
    st=p.lstat()
    need(p.is_file() and not p.is_symlink() and st.st_nlink==1 and st.st_uid==os.getuid())
    return st.st_ino,hashlib.sha256(p.read_bytes()).hexdigest()


def exchange(a,b):
    need(RENAME(-100,os.fsencode(a),-100,os.fsencode(b),2)==0)
    sync(a.parent)
    sync(b.parent)


def transaction(pairs, probe, seconds, keep=False):
    original=[(identify(a),identify(b)) for a,b in pairs]
    sync(pairs[0][1].parent)
    success=False
    try:
        for (a,b),(old,new) in zip(pairs,original):
            need(identify(a)==old and identify(b)==new)
            exchange(a,b)
            need(identify(a)==new and identify(b)==old)
        pid=os.fork()
        if pid==0:
            try:
                probe()
            except BaseException as exc:
                import traceback
                print('PROBE_FAILED',type(exc).__name__,[x.lineno for x in traceback.extract_tb(exc.__traceback__)],flush=True)
                os._exit(1)
            os._exit(0)
        limit=time.monotonic()+seconds
        while True:
            child,status=os.waitpid(pid,os.WNOHANG)
            if child:
                break
            if time.monotonic()>=limit:
                os.kill(pid,signal.SIGKILL)
                os.waitpid(pid,0)
                raise TimeoutError()
            time.sleep(.15)
        need(status==0)
        for (a,b),(old,new) in zip(pairs,original):
            need(identify(a)==new and identify(b)==old)
        success=keep
    finally:
        if not success:
            for (a,b),(old,new) in reversed(list(zip(pairs,original))):
                if identify(a)!=old:
                    need(identify(b)==old)
                    exchange(a,b)
                need(identify(a)==old)
            print('RESTORED',flush=True)


def check():
    os.umask(0o077)
    need(time.time()<END-600 and Path.cwd()==ROOT and ROOT.resolve()==ROOT and ROOT.stat().st_ino==308879935)
    need(D.resolve()==D and D.stat().st_mode&0o777==0o700 and D.stat().st_uid==os.getuid())
    need(identify(GUARD)==(307355036,DENY) and identify(WP)[0]==310657758)
    for n,fd in [('owned-cron-runner',8),('runtime',9)]:
        import fcntl
        p=Path('/tmp/raspitajse-staging-'+n+'.lock')
        need(os.path.samestat(p.lstat(),os.fstat(fd)))
        fcntl.flock(fd,fcntl.LOCK_EX|fcntl.LOCK_NB)
    for sig in [signal.SIGHUP,signal.SIGINT,signal.SIGTERM]:
        signal.signal(sig,signal.SIG_IGN)


def request(path, pw=None, address=None):
    conn=http.client.HTTPSConnection(HOST,timeout=8,context=ssl.create_default_context())
    if address:
        conn._create_connection=lambda *a,**kw: socket.create_connection((address,443),8)
    headers={'User-Agent':'Private staging verification'}
    if pw:
        headers['Authorization']='Basic '+base64.b64encode(b'preview:'+pw).decode()
    conn.request('GET',path,headers=headers)
    res=conn.getresponse()
    data=res.read(2000000)
    conn.close()
    flags=('basic' in res.getheader('WWW-Authenticate','').lower(),
           'no-store' in res.getheader('Cache-Control','').lower(),
           'hit' in res.getheader('X-LiteSpeed-Cache','').lower())
    print('HTTP',res.status,*map(int,flags),flush=True)
    return res.status,flags,data


def rules(slot,allow):
    return f"""ErrorDocument 401 "Authentication required"
ErrorDocument 403 "Forbidden"
ErrorDocument 404 "Not found"
RewriteEngine On
RewriteCond %{{HTTPS}} !=on [OR]
RewriteCond %{{HTTP_HOST}} !^stage\\.raspitajse\\.com$
RewriteRule ^ - [F,L]
RewriteRule ^ - [E=Cache-Control:no-cache]
{allow}
AuthType Basic
AuthName "Private staging"
AuthUserFile {slot}/users
Require valid-user
Header always set Cache-Control "private, no-store, max-age=0"
Header always set X-Content-Type-Options "nosniff"
Header always set Referrer-Policy "no-referrer"
""".encode()


def canary():
    check()
    slot=D/('probe-'+secrets.token_hex(8))
    slot.mkdir(mode=0o700)
    password=secrets.token_hex(32).encode()
    hashed=subprocess.check_output(['openssl','passwd','-apr1','-stdin'],input=password+b'\n')
    db=Path.home()/('.rs27611-auth-'+secrets.token_hex(20))
    db.mkdir(mode=0o700)
    fresh(db/'users',b'preview:'+hashed,0o644)
    db.chmod(0o711)
    name='probe-'+secrets.token_hex(16)+'.php'
    dummy=ROOT/name
    fresh(slot/'rules',rules(db,'RewriteRule !^'+name.replace('.',r'\.')+'$ - [F,L]'),0o644)
    fresh(dummy,b"""<?php
ini_set('display_errors','0');
header('Cache-Control: private, no-store');
echo 'synthetic:',(int)(($_SERVER['REMOTE_USER']??'')==='preview'),
(int)(($_SERVER['PHP_AUTH_USER']??'')==='preview'),
(int)isset($_SERVER['PHP_AUTH_PW']),
(int)isset($_SERVER['HTTP_AUTHORIZATION']),
(int)(($_SERVER['HTTPS']??'')==='on'),
(int)(PHP_MAJOR_VERSION===8&&PHP_MINOR_VERSION===2),
(int)extension_loaded('mysqli'),
(int)is_readable('/home/u601262303/deploy-tools/27611/runtime/pages.json'),
(int)(!ini_get('auto_prepend_file')&&!ini_get('auto_append_file')&&!ini_get('session.auto_start'));
""",0o644)
    pin=identify(dummy)
    def probe():
        time.sleep(12)
        for address in [None,'2a02:4780:3f:1790:0:23d6:88df:2']:
            for key in [None,b'invalid',password,None]:
                status,flags,data=request('/'+name,key,address)
                need(not flags[2])
                if key==password:
                    import re
                    need(status==200 and re.fullmatch(rb'synthetic:[01]{9}',data) and flags[1])
                    print('PROFILE',data[-9:].decode(),flush=True)
                    need(data.endswith(b'11111') and b'1' in data[-9:-5])
                else:
                    need(status==401 and flags[0] and b'synthetic' not in data)
            need(request('/wp-includes/css/dashicons.min.css',password,address)[0]==403)
    try:
        transaction([(GUARD,slot/'rules')],probe,115)
    finally:
        need(identify(GUARD)==(307355036,DENY) and identify(dummy)==pin)
        dummy.unlink()
        sync(ROOT)
        (db/'users').unlink()
        db.rmdir()
        time.sleep(12)
        status,_,body=request('/wp-includes/css/dashicons.min.css')
        need(status==403 and b'Staging maintenance 27512' in body)
        print('27512_CONFIRMED',flush=True)
    print('CANARY_PASS',flush=True)


if __name__=='__main__':
    canary()
