"""Isolated Apache regression. All identities, routes and responses are synthetic."""
from pathlib import Path
import base64, http.client, os, secrets, ssl, subprocess, sys, time

base = Path('/lab')
root = base/'parent/public_html_stage'
host = 'stage.raspitajse.com'
key = base/'key'
pw = base/'password'
log = base/'calls'
auth = root/'.htaccess'
deny = 'RewriteEngine On\nRewriteRule ^ - [F,L]\nErrorDocument 403 "Closed"\n'


def prepare():
    root.mkdir(parents=True)
    (root/'wp-content/uploads').mkdir(parents=True)
    (root/'wp-content/uploads/p.png').write_text('synthetic')
    (root/'home.css').write_text('synthetic')
    for name in ['index.php', 'wp-login.php', 'wp-config.php', 'wp-cron.php',
                 'wp-content/uploads/test.php']:
        f = root/name
        f.write_text("#!/bin/sh\necho hit >>/lab/calls\nprintf 'Content-Type: text/plain\\r\\n\\r\\nhandler'\n")
        f.chmod(0o755)
    log.touch()
    log.chmod(0o622)
    (root.parent/'index.php').write_text('parent fallback')
    (root.parent/'.htaccess').write_text(
        'RewriteEngine On\nRewriteCond %{REQUEST_FILENAME} !-f\n'
        'RewriteCond %{REQUEST_FILENAME} !-d\nRewriteRule . /index.php [L]\n')
    auth.write_text(deny)
    pw.write_text(secrets.token_hex(24))
    pw.chmod(0o600)
    subprocess.run(['openssl','req','-x509','-newkey','rsa:2048','-nodes','-days','1',
                    '-keyout',str(key),'-out','/lab/cert','-subj','/CN='+host,
                    '-addext','subjectAltName=DNS:'+host+',DNS:parent.invalid,DNS:other.invalid,DNS:early.invalid,DNS:guarded.invalid'],check=True,stderr=subprocess.DEVNULL)


def install(text):
    tmp=base/'pending'
    tmp.write_text(text)
    os.replace(tmp,auth)


def request(path, status, user='', hostname=host, tls=True, hit=False):
    before=log.stat().st_size
    if tls:
        ctx=ssl.create_default_context(cafile='/lab/cert')
        c=http.client.HTTPSConnection(hostname,8443,context=ctx,timeout=4)
        c._create_connection=lambda addr,*a,**kw: __import__('socket').create_connection(('127.0.0.1',8443),4)
    else:
        c=http.client.HTTPConnection('127.0.0.1',8080,timeout=4)
    h={'Host':hostname}
    if user:
        h['Authorization']='Basic '+base64.b64encode(('preview:'+user).encode()).decode()
    c.request('GET',path,headers=h)
    r=c.getresponse()
    body=r.read()
    c.close()
    assert r.status==status,(path,status,r.status)
    assert (log.stat().st_size>before)==hit,path
    if hit:
        assert body==b'handler'
    if hostname==host and status in [200,401]:
        assert 'no-store' in r.getheader('Cache-Control','')
    return body


def run():
    import socket
    for _ in range(50):
        try:
            socket.create_connection(('127.0.0.1',8443),1).close()
            break
        except OSError:
            time.sleep(.1)
    valid=pw.read_text()
    paths=['/','/wp-login.php','/home.css','/wp-content/uploads/p.png','/missing']
    for p in paths:
        request(p,403)
    # A parent fallback can execute even while the child is closed.
    request('/public_html_stage/missing',403,hostname='parent.invalid')
    assert request('/public_html_stage/missing',200,hostname='early.invalid')==b'parent fallback'
    request('/public_html_stage/home.css',403,hostname='parent.invalid')
    print('PARENT_HTACCESS_403_EARLY_VHOST_FALLBACK_200')
    template=Path('/kit/private-access.conf.in').read_text().replace('@PASSWORD_FILE@','/lab/users')
    try:
        install(template)
        for p in paths:
            for u in ['', 'wrong']:
                request(p,401,u)
            request(p,200,valid,hit=p in ['/','/wp-login.php','/missing'])
            request(p,401)
            request(p,403,valid,hostname='other.invalid')
            request(p,403,valid,tls=False)
        for p in ['/wp-config.php','/wp-cron.php','/wp-content/uploads/test.php','/.htaccess']:
            request(p,403,valid)
        request('/public_html_stage/home.css',403,valid,hostname='parent.invalid')
        request('/public_html_stage/missing',403,hostname='parent.invalid')
        assert request('/public_html_stage/missing',200,hostname='early.invalid')==b'parent fallback'
        for path in ['/public_html_stage','/public_html_stage/','/public_html_stage/missing',
                     '/public_html_stage/wp-login.php','/public_html_stage/wp-content/uploads/p.png']:
            for u in ['', valid]:
                request(path,403,u,hostname='guarded.invalid')
        assert request('/index.php',200,hostname='guarded.invalid')==b'parent fallback'
        print('PASS guarded model: parent prefix denied, unrelated path unchanged')
        print('PASS synthetic TLS, auth before CGI, wrong host, HTTP, files, no-store')
    finally:
        install(deny)
        for p in paths:
            request(p,403,valid)
        print('PASS closed again')


if __name__=='__main__':
    assert set(os.listdir('/sys/class/net'))=={'lo'}
    prepare() if sys.argv[1]=='prepare' else run()
