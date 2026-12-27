"""Loopback only, no redirect following or proxy."""
import http.client,os,json,time,hashlib
from http.cookies import SimpleCookie
from pathlib import Path
from urllib.parse import urlencode,urlsplit
assert __debug__ and os.environ['PHASE']=='restore' and Path('/tmp/rs2715-disposable').exists()
def request(path,cookies='',post=None):
    conn=http.client.HTTPConnection('127.0.0.1',18731,timeout=10)
    conn.request('POST' if post else 'GET',path,post,{'Cookie':cookies,'Content-Type':'application/x-www-form-urlencoded'})
    response=conn.getresponse()
    jar=SimpleCookie()
    for k,v in response.getheaders():
        if k.lower()=='set-cookie': jar.load(v)
    body=response.read()
    conn.close()
    return response.status,body,'; '.join(k+'='+v.value for k,v in jar.items())
image,cv=json.loads(Path('/tmp/dry/urls').read_text())
image=urlsplit(image).path
cv='/?'+urlsplit(cv).query
manifest=json.loads(Path('/transfer/manifest.json').read_text())
def matches(data,group):
    return [len(data),hashlib.sha256(data).hexdigest()]==next(iter(manifest['files'][group].values()))
for i in range(50):
    try:
        status,body,_=request(image)
        break
    except ConnectionRefusedError: time.sleep(.1)
assert status==200 and matches(body,'public')
token=next(iter(manifest['files']['documents']))
for actor in [None,0,1,3]:
    cookies=''
    if actor is not None:
        status,body,cookies=request('/login',post=urlencode(dict(actor=actor,password=os.environ['RS_TEST_NONCE'])))
        assert status==200 and body==b'ok' and cookies
        assert int(request('/me',cookies)[1])>0
    status,body,_=request(cv,cookies)
    if actor in (0,1) and (status!=200 or not matches(body,'documents')):
        Path('/tmp/dry/check').write_text('authorized response '+str(status)+' bytes '+str(len(body)))
    if actor in (0,1): assert status==200 and matches(body,'documents')
    else: assert status==403 and not matches(body,'documents')
    for path in ('/'+token,'/wp-content/uploads/rs-protected/'+token):
        status,body,_=request(path,cookies)
        assert status==404 and not body
print('PASS login 3 image 1 authorized 2 denied 2 direct denied 8')
