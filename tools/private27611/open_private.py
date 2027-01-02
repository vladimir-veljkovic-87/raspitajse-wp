"""Loaded together with private_gate.py over pinned SSH. No CLI destinations."""
import json, sys, re

ALLOW = r"""RewriteCond %{REQUEST_METHOD} !^(GET|HEAD|POST)$
RewriteRule ^ - [F,L]
RewriteCond %{REQUEST_METHOD} =POST
RewriteRule !^(wp-login\.php|wp-admin/admin-ajax\.php)$ - [F,L]
RewriteRule (^|/)\. - [F,L]
RewriteRule ^(index\.php|wp-login\.php|wp-admin/(index|admin-ajax|load-styles|load-scripts)\.php)?$ - [L]
RewriteRule ^wp-admin/$ - [L]
RewriteRule ^wp-(includes|admin|content/plugins)/[A-Za-z0-9_./-]+\.(css|js|svg|gif|png|woff2?|ttf|ico)$ - [L]
RewriteRule ^ - [F,L]"""
HEADERS = b"""Header always set Content-Security-Policy "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; connect-src 'self'; form-action 'self'; base-uri 'self'; frame-ancestors 'self'"
Header always set X-Frame-Options "SAMEORIGIN"
Header always set X-Robots-Tag "noindex, nofollow, noarchive"
"""


def digest(b):
    return hashlib.sha256(b).hexdigest()


def release():
    check()
    password=sys.stdin.buffer.readline().strip()
    need(re.fullmatch(rb'[a-f0-9]{64}',password))
    template=base64.b64decode(sys.stdin.buffer.readline().strip(),validate=True)
    need(digest(template)==EXPECTED_TEMPLATE)
    slot=D/('access-'+secrets.token_hex(12))
    slot.mkdir(mode=0o700)
    db=Path.home()/('.rs27611-auth-'+secrets.token_hex(20))
    db.mkdir(mode=0o700)
    hashed=subprocess.check_output(['openssl','passwd','-apr1','-stdin'],input=password+b'\n')
    fresh(db/'users',b'preview:'+hashed,0o644)
    db.chmod(0o711)
    guard=rules(db,ALLOW)+HEADERS
    pins={'SLOT':slot.name,'PIN':digest(password),'RULES':digest(guard),
          'CFG':identify(D/'runtime.json')[1],'PAGES':identify(D/'pages.json')[1],
          'MU':identify(ROOT/'wp-content/mu-plugins/guard.php')[1]}
    for k,v in pins.items():
        template=template.replace(('@'+k+'@').encode(),v.encode())
    need(b'@' not in template)
    fresh(slot/'errors',b'')
    fresh(slot/'enabled',b'1')
    fresh(slot/'config',template)
    fresh(slot/'rules',guard,0o644)
    subprocess.run(['php','-n','-l',str(slot/'config')],stdout=subprocess.DEVNULL,check=True)
    pairs=[(WP,slot/'config'),(GUARD,slot/'rules')]
    fresh(slot/'record',json.dumps({'db':str(db),'pins':[(identify(a),identify(b)) for a,b in pairs]}).encode())
    sync(slot)
    sync(D)
    def probe():
        time.sleep(12)
        paths=['/wp-includes/css/dashicons.min.css','/','/wp-login.php','/wp-admin/',
               '/wp-content/plugins/raspitajse-home/coast.svg']
        for address in [None,'2a02:4780:3f:1790:0:23d6:88df:2']:
            for p in paths:
                status,flags,_=request(p,None,address)
                need(status==401 and flags[0] and not flags[2])
            need(request('/',b'invalid',address)[0]==401)
            for p in ['/wp-config.php','/wp-cron.php','/wp-content/uploads/test.php','/.htaccess','/wp-admin/install.php']:
                need(request(p,password,address)[0]==403)
            status,flags,body=request('/',password,address)
            need(status==200 and flags[1] and not flags[2] and b'data-job' in body)
            need(request('/',None,address)[0]==401)
        print('BROWSER_READY',flush=True)
        need(sys.stdin.buffer.readline().strip()==b'PASS')
        for p in paths:
            status,flags,_=request(p)
            need(status==401 and flags[0] and not flags[2])
        issues=(slot/'errors').read_bytes().splitlines()
        unknown=[x for x in issues if not re.fullmatch(rb'\[[^]]+\] preview-denied-(mail|http)',x)]
        print('GUARD_DENIALS',len(issues)-len(unknown),'UNEXPECTED',len(unknown),flush=True)
        need(not unknown)
        for p in ['object-cache.php','db.php','advanced-cache.php','sunrise.php']:
            need(not os.path.lexists(ROOT/'wp-content'/p))
        need(time.time()<END)
    try:
        transaction(pairs,probe,360,True)
    except BaseException:
        need(identify(GUARD)==(307355036,DENY) and identify(WP)[0]==310657758)
        (slot/'enabled').unlink()
        (db/'users').unlink()
        db.rmdir()
        time.sleep(12)
        status,_,body=request('/wp-includes/css/dashicons.min.css')
        need(status==403 and b'Staging maintenance 27512' in body)
        print('27512_CONFIRMED',flush=True)
        raise
    print('PRIVATE_ACTIVE',digest(guard),flush=True)


release()
