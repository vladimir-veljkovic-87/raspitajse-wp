import hashlib,hmac,json,re,html,subprocess,sys
from urllib.request import Request,build_opener,HTTPCookieProcessor,ProxyHandler
from urllib.parse import urlencode
from pathlib import Path
if not __debug__ or list(Path('/sys/class/net').iterdir())!=[Path('/sys/class/net/lo')]: sys.exit(1)
base='http://127.0.0.1:8080'
ajax='/wp-admin/admin-ajax.php'
secret=json.loads(Path('/data/rs764.json').read_text())['key'].encode()
def get(i,path,data=None):
    r=clients[i].open(base+path,None if data is None else urlencode(data).encode(),timeout=30)
    assert r.status==200
    return r.read().decode()

def form(body,key):
    f=next(f for f in re.findall(r'<form\b.*?</form>',body,re.S|re.I) if key in f)
    d={}
    for tag in re.findall('<(?:input|button|textarea|select)\\b[^>]*>',f,re.I):
        a={k:html.unescape(v) for k,_,v in re.findall(r"""(\w+)=("|')(.*?)\2""",tag)}
        if 'name' in a: d[a['name']]=a.get('value','')
    return d

def pdf(n):
    text=f'BT /F1 12 Tf 40 730 Td (Demo CV 764-{n} | seasonal work | available for two months) Tj ET'
    objs=['<</Type/Catalog/Pages 2 0 R>>','<</Type/Pages/Kids[3 0 R]/Count 1>>','<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]/Contents 4 0 R/Resources<</Font<</F1 5 0 R>>>>>>',f'<</Length {len(text)}>>\nstream\n{text}\nendstream','<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>']
    data='%PDF-1.4\n'
    table='xref\n0 6\n0000000000 65535 f \n'
    for i,obj in enumerate(objs,1):
        table+=f'{len(data):010} 00000 n \n'
        data+=f'{i} 0 obj\n{obj}\nendobj\n'
    return data+table+f'trailer\n<</Size 6/Root 1 0 R>>\nstartxref\n{len(data)}\n%%EOF'
def run(n,job,stage):
    global clients
    if stage==3: return
    clients=[build_opener(ProxyHandler({}),HTTPCookieProcessor()) for _ in range(2)]
    for i,name in enumerate([f'rs764e{n:02}',f'rs764c{n:03}']):
        get(i,'/wp-login.php')
        pw=hmac.new(secret,name.encode(),hashlib.sha256).hexdigest()
        assert 'logged-in' in get(i,'/wp-login.php',dict(log=name,pwd=pw,redirect_to=base+'/',testcookie='1'))
    if stage==0:
        b=get(1,'/?post_type=job_listing&p='+job)
        assert 'Demonstracioni oglas' in b
        d=form(b,'job-apply-internal-form')
        assert d.pop('cv_file')=='' and d['job_id']==job
        d['message']=f'Dostupan sam tokom cele sezone. Demo prijava 764-{n}.'
        from urllib.request import Request
        payload=''.join(f'--local276\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n' for k,v in d.items())
        payload+='--local276\r\nContent-Disposition: form-data; name="cv_file"; filename="test.pdf"\r\nContent-Type: application/pdf\r\n\r\n'+pdf(n)+'\r\n--local276--\r\n'
        r=clients[1].open(Request(base+'/?wjbp-ajax='+d['action'],payload.encode(),{'Content-Type':'multipart/form-data; boundary=local276'}),timeout=12)
        result=json.load(r)
        print('apply',result.get('status'))
        assert result['status']
    if stage<2:
        d=form(get(0,'/?pagename=prijave&job_id='+job),'rs_application')
        d.update(subject=f'Dogovor o sezoni {n}',message='Hvala na prijavi. Da li vam odgovara razgovor u utorak pre podne?')
        assert json.loads(get(0,ajax,d))['status']
        print('PASS contact')
    inbox=get(1,'/?pagename=poruke')
    assert f'Dogovor o sezoni {n}' in inbox
    d=form(inbox,'wp-private-message-reply-message-nonce')
    d.pop('document',None)
    d['message']='Odgovara mi utorak u deset. Hvala na pozivu.'
    get(1,ajax,d)
    assert d['message'] in get(0,'/?pagename=poruke')
    print('PASS reply',n)
def seed(mode):
    return subprocess.check_output(['php','-d','sendmail_path=/bin/false',str(Path(__file__).with_name('seed.php')),mode],text=True)
try:
    rows=re.findall(r'FLOW (\d+) (\d+) (\d+)',seed('check'))
    assert len(rows)==2
    for n,job,stage in rows:run(int(n),job,int(stage))
    print(seed('finish'))
except Exception as e:
    import traceback
    print('STOP',type(e).__name__,[f.lineno for f in traceback.extract_tb(e.__traceback__) if f.filename==__file__])
    sys.exit(1)
