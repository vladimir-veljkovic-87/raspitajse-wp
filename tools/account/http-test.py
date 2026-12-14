"""Only run inside the disposable server container."""
import base64, html, http.client, io, json, re, struct, time, zipfile
from pathlib import Path
from urllib.parse import urlsplit, parse_qs

assert Path('/.dockerenv').exists() and [x.name for x in Path('/sys/class/net').iterdir()] == ['lo']
base = 'http://127.0.0.1:18724'
tmp = Path('/tmp')
sessions = {}
pdf = b'%PDF-1.4\n% synthetic private content\n%%EOF\n'

def request(path, actor='candidate1', fields=None, file=None):
    conn = http.client.HTTPConnection('127.0.0.1',18724,timeout=8)
    headers = {'Cookie':sessions.get(actor,'')}
    body = b''
    if fields is not None:
        headers['Content-Type'] = 'multipart/form-data; boundary=rsBoundary'
        for name,value in fields.items():
            body += f'--rsBoundary\r\nContent-Disposition: form-data; name="{name}"\r\n\r\n{value}\r\n'.encode()
        if file:
            key,filename,mime,data = file
            body += f'--rsBoundary\r\nContent-Disposition: form-data; name="{key}"; filename="{filename}"\r\nContent-Type: {mime}\r\n\r\n'.encode()+data+b'\r\n'
        body += b'--rsBoundary--\r\n'
    conn.request('POST' if fields is not None else 'GET',path,body,headers)
    response = conn.getresponse()
    data = response.read()
    if response.status == 500:
        safe = re.search(rb'(?:Error|Exception) [a-zA-Z0-9_.-]+ [0-9]+$',data)
        raise AssertionError(safe.group() if safe else 'server error')
    return response,data

for attempt in range(50):
    try:
        request('/')
        break
    except ConnectionRefusedError:
        time.sleep(.1)
for user in ['candidate1','candidate2','employer1','employer2','admin']:
    response,_ = request('/session',fields={'fixture':user})
    sessions[user] = response.getheader('Set-Cookie').split(';')[0]

def form(path,key):
    response,body = request(path)
    assert response.status == 200, (path,response.status)
    markup = body.decode()
    assert 'multipart/form-data' in markup and f'name="{key}"' in markup
    fields = dict(re.findall(r'<input[^>]*type="hidden"[^>]*name="([^"]+)"[^>]*?value="([^"]*)"',markup))
    assert any('nonce' in x for x in fields)
    fields['message'] = 'synthetic'
    return fields

def link(path):
    body = request(path)[1].decode()
    return html.unescape(re.findall(r'href="([^"]+rs_document=[^"]+)"',body)[-1])

def verify(url,allowed,data):
    assert url.startswith(base+'/?rs_document=')
    for actor in ['candidate1','candidate2','employer1','employer2','guest']:
        r,b = request(url[len(base):],actor)
        if actor in allowed:
            assert r.status == 200 and b == data, (actor,r.status,len(b),len(data),r.getheader('Content-Type'),b.find(data))
            assert r.getheader('Content-Type') == 'application/octet-stream'
            assert r.getheader('Content-Disposition') == 'attachment; filename="document.pdf"'
            assert all(x in r.getheader('Cache-Control') for x in ['private','no-store'])
        else:
            assert r.status == 403 and data not in b and b'/tmp/' not in b and b'source.pdf' not in b, (actor,r.status)
    token = parse_qs(urlsplit(url).query)['rs_document'][0].lstrip('/')
    assert (tmp/'rs-documents'/token).read_bytes() == data
    assert not list((tmp/'rs2715-content').rglob(token))
    assert request('/content/uploads/rs-protected/'+token,'guest')[0].status == 404
    assert request('/'+token)[0].status != 200

for path,key,target in [('/cv','_candidate_cv_attachment','/wp-admin/admin-post.php'),
                         ('/apply','cv_file','/apply-submit'),('/thread','document','/wp-admin/admin-ajax.php')]:
    fields = form(path,key)
    print('PASS form',path,flush=True)
    before = set((tmp/'rs-documents').iterdir())
    mail = tmp/'rs-mails'
    sent = mail.read_bytes() if mail.exists() else b''
    for mode in ['bad','large','unavailable','nonce']:
        if mode == 'unavailable': (tmp/'rs-off').touch()
        bad = ('bad.exe','application/octet-stream',b'bad') if mode=='bad' else ('source.pdf','application/pdf',pdf*(2000 if mode=='large' else 1))
        invalid = {k:v for k,v in fields.items() if 'nonce' not in k} if mode=='nonce' else fields
        r,b = request(target,fields=invalid,file=(key,*bad))
        (tmp/'rs-off').unlink(missing_ok=True)
        assert r.status in [400,403] or (r.status==200 and json.loads(b)['status'] is False), (path,mode,r.status)
        assert set((tmp/'rs-documents').iterdir()) == before and b'/tmp/' not in b
        assert (mail.read_bytes() if mail.exists() else b'') == sent
    data = pdf+path.encode()
    r,b = request(target,fields=fields,file=(key,'source.pdf','application/pdf',data))
    if path == '/cv':
        assert r.status == 303,r.status
        cv = link(path)
        verify(cv,['candidate1'],data)
    else:
        assert r.status==200 and json.loads(b)['status'],(path,r.status)
        if path=='/apply':
            assert (tmp/'rs-mails').read_text()=='11'
            url = (tmp/'rs-issued').read_text()
            application_url = url[len(base):]
        else:
            url = link(path)
            message_url = url[len(base):]
            assert json.loads(request(target,fields=fields)[1])['status']
        assert 'object=' in url
        if path == '/thread':
            assert url in html.unescape(json.loads(b)['msg'])
        verify(url,['candidate1','employer1'],data)
        assert request(url.split('&')[0][len(base):]+'&object=999999','employer1')[0].status==403
    print('PASS multipart, rejection, binding and HTTP downloads',path,flush=True)

png = base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
r,b = request('/photo',fields={},file=('photo','photo.png','image/png',png))
assert b.startswith((base+'/content/').encode())
assert (tmp/'rs2715-content'/b.decode().split('/content/')[1]).read_bytes()==png
assert request(b.decode()[len(base):],'guest')[1] == png
assert not any(pdf in p.read_bytes() for root in [tmp/'rs2715-content',tmp/'rs-www'] for p in root.rglob('*') if p.is_file())
print('PASS public image upload')
assert request('/fixture-package','employer2',{})[1] == b'0'
for _ in range(2):
    assert request(cv[len(base):],'employer2')[1] == pdf+b'/cv'
    assert request('/fixture-package','employer2')[1] == b'1'
assert request('/fixture-package','employer2',{'expire':'yes'})[1] == b'1'
assert request(cv[len(base):],'employer2')[0].status == 403
print('PASS HTTP package access, repeat quota and expiry')

# Synthetic signatures test the upload policy, not Office rendering.
def word_container():
    # Compound file with one FAT sector, one directory and a 4096-byte WordDocument stream.
    end, free = 0xfffffffe, 0xffffffff
    header = bytearray(512)
    header[:8] = bytes.fromhex('d0cf11e0a1b11ae1')
    struct.pack_into('<5H',header,24,62,3,65534,9,6)
    struct.pack_into('<9I',header,40,0,1,1,0,4096,end,0,end,0)
    struct.pack_into('<109I',header,76,0,*([free]*108))
    fat = struct.pack('<128I',0xfffffffd,end,*range(3,10),end,*([free]*118))
    directory = bytearray(512)
    for offset,name,kind,child,start,size in [(0,'Root Entry',5,1,end,0),(128,'WordDocument',2,free,2,4096)]:
        label = (name+'\0').encode('utf-16-le')
        directory[offset:offset+len(label)] = label
        struct.pack_into('<HBBIII',directory,offset+64,len(label),kind,1,free,free,child)
        struct.pack_into('<IQ',directory,offset+116,start,size)
    directory[80:96] = bytes.fromhex('0609020000000000c000000000000046')
    return bytes(header)+fat+directory+bytes.fromhex('eca5c100')+bytes(4092)

docx = io.BytesIO()
with zipfile.ZipFile(docx,'w') as archive:
    archive.writestr('[Content_Types].xml','<Types/>')
    archive.writestr('word/document.xml','<document/>')
for ext,mime,content in [
    ('doc','application/msword',word_container()),
    ('docx','application/vnd.openxmlformats-officedocument.wordprocessingml.document',docx.getvalue())
]:
    fields = form('/cv','_candidate_cv_attachment')
    r,_ = request('/wp-admin/admin-post.php',fields=fields,file=('_candidate_cv_attachment','source.'+ext,mime,content))
    assert r.status == 303,(ext,r.status)
    url = link('/cv')
    assert url.endswith('.'+ext) and request(url[len(base):])[1] == content
    assert request(url[len(base):],'guest')[0].status==403
    print('PASS synthetic upload and download',ext)

def team_login(actor):
    response,name = request('/team-login',fields={'actor':actor})
    assert name
    sessions[actor] = next(c.split(';')[0] for c in response.headers.get_all('Set-Cookie') if c.startswith(name.decode()+'='))

def team_state(path='/team-state'):
    return json.loads(request(path,'admin')[1])

def access(actor):
    return json.loads(request('/team-access',actor)[1])

def team_test():
    first,second,owner,admin = team_state('/team-seed')
    team_login('first')
    team_login('second')
    markup = request('/team-form','employer1')[1].decode()
    assert 'btn-employer-remove-employee' not in markup
    forms = re.findall(r'<form[^>]*class="rs-team-remove".*?</form>',markup,re.S)
    assert len(forms)==2,len(forms)
    rows = [dict(re.findall(r'name="([^"]+)"[^>]*value="([^"]*)"',f)) for f in forms]
    fields = next(row for row in rows if row['employee']==str(first))
    assert fields['confirm']=='yes' and fields['action']=='rs_team_remove'
    baseline = team_state()
    assert all(access('first')) and access('second')==[True,True,True,True,False,True]
    assert request(application_url,'first')[0].status==403
    def remove(actor='employer1',**changes):
        return request('/team-remove',actor,dict(fields,**changes))[0].status
    for actor in ['guest','employer2','second','first','candidate1']:
        assert remove(actor)==403
    for changes in [dict(_wpnonce='bad'),dict(confirm='no'),dict(employee=owner),dict(employee=admin),dict(employee=second)]:
        assert remove(**changes)==403
    assert request('/team-old','employer1',{'employee_id':first})[0].status==403
    assert team_state()==baseline
    for setup,cleanup in [('conflict','resolve'),('protect','restore')]:
        denied_state = team_state('/team-'+setup)
        assert remove()==403 and team_state()==denied_state
        assert team_state('/team-'+cleanup)==baseline
    team_state('/team-ambiguous')
    assert remove()==403
    assert team_state('/team-fix')==baseline
    (tmp/'rs-break').touch()
    assert remove()==409 and (tmp/'rs-rollback').exists()
    (tmp/'rs-break').unlink()
    assert team_state()==baseline and all(access('first'))
    assert remove()==200
    revoked = [True,True,False,False,True,True]
    assert access('first')==revoked and access('second')==[True,True,True,True,False,True]
    assert request(application_url,'first')[0].status==403
    assert request(application_url,'employer1')[0].status==200
    assert team_state()==[baseline[0],[str(second)],[],baseline[3]]
    assert remove()==403
    team_login('first')
    assert access('first')==revoked
    renewed = team_state('/team-renew')
    assert remove()==403 and team_state()==renewed and all(access('first'))
    print('PASS team HTTP control, denials, rollback, existing session, login, preservation and renewed membership')

team_test()

def privacy_form(user,path='/privacy-form'):
    body = request(path,user)[1].decode()
    return dict(re.findall(r'name="([^"]+)"[^>]*?value="([^"]*)"',body))

def snapshot():
    return json.loads(request('/privacy-state','admin')[1])

assert request('/privacy-seed','admin')[1] == b'ready'
initial,job_status,unchanged = snapshot()
assert job_status=='publish' and all(row==['publish',23,1,False,True,False] for row in initial.values())
assert not privacy_form('admin')
assert request('/privacy-send','admin',{'kind':'remove_personal_data','step':'request'})[0].status==403
for endpoint in ['/privacy-legacy','/privacy-employee']:
    assert request(endpoint,fields={})[0].status==403

for actor,foreign in [('candidate1','employer1'),('employer1','candidate2')]:
    for kind in ['export_personal_data','remove_personal_data']:
        fields = privacy_form(actor)
        assert fields['action']=='rs_privacy'
        fields.update(step='request',kind=kind)
        def send(user,values):
            return request('/privacy-send',user,values)
        assert send('guest',fields)[0].status==403
        assert send(actor,dict(fields,_wpnonce='bad'))[0].status==403
        confirm = tmp/'rs-confirm'
        assert send(actor,fields)[0].status==200 and confirm.exists()
        rid,code = json.loads(confirm.read_bytes())
        confirm.unlink()
        fields.update(step='confirm',request_id=rid,code=code)
        assert send(actor,dict(fields,kind='remove_personal_data' if kind=='export_personal_data' else 'export_personal_data'))[0].status==403
        assert send(foreign,dict(fields,_wpnonce=privacy_form(foreign)['_wpnonce']))[0].status==403
        assert send(actor,dict(fields,code='invalid'))[0].status==403
        if kind=='export_personal_data':
            (tmp/'rs-expire').touch()
            assert send(actor,fields)[0].status==403
            assert send(actor,dict(fields,step='request',code=''))[0].status==200
            renewed,new_code = json.loads(confirm.read_bytes())
            confirm.unlink()
            (tmp/'rs-expire').unlink()
            assert renewed==rid and send(actor,fields)[0].status==403
            fields['code'] = new_code
            public_before = {p for p in (tmp/'rs2715-content').rglob('*') if p.is_file()}
            response,data = send(actor,fields)
            assert response.status==200 and 'no-store' in response.getheader('Cache-Control')
            assert public_before == {p for p in (tmp/'rs2715-content').rglob('*') if p.is_file()}
            items = json.loads(data)['items']
            assert len([i for i in items if i['type']=='job_alert'])==23
            assert all(i['title'].startswith(actor+'-') for i in items if i['type']=='job_alert')
            assert {'shop_order','job_package'} <= {i['type'] for i in items}
            if actor=='candidate1':
                assert {'private_message','attachment','job_applicant'} <= {i['type'] for i in items}
            else:
                assert 'job_listing' in {i['type'] for i in items}
                assert not any(i.get('text')=='synthetic' for i in items)
            assert not any(s in data for s in [b'OMIT',b'/tmp/',b'rs_document=',b'rs-protected/',b'user_pass'])
            assert send(actor,fields)[0].status==403
            print('PASS confirmed, paged, no-store export, foreign/invalid/expired/reused rejection',actor)
        else:
            assert request(application_url,actor)[0].status==200
            assert request(message_url,actor)[0].status==200
            if actor=='candidate1':
                assert request(cv[len(base):],actor)[0].status==200
            (tmp/'rs-interrupt').touch()
            assert send(actor,fields)[0].status==503
            (tmp/'rs-interrupt').unlink()
            assert send(actor,fields)[0].status==403
            assert request(cv[len(base):],actor)[0].status==403
            assert request(application_url,actor)[0].status==403
            assert request(message_url,actor)[0].status==403
            if actor=='candidate1':
                assert request(message_url,'employer1')[0].status==200
                assert request(application_url,'employer1')[0].status==200
            resume = privacy_form('admin','/privacy-admin')
            assert resume['request_id']==rid
            assert request('/privacy-resume','candidate2',resume)[0].status==403
            assert request('/privacy-resume','admin',resume)[0].status==200
            assert request('/privacy-resume','admin',resume)[0].status==403
            state,job_status,fingerprint = snapshot()
            assert state[actor]==['draft',0,0,True,False,True]
            assert fingerprint==unchanged and job_status==('draft' if actor=='employer1' else 'publish')
            print('PASS confirmed closure, interruption/resume, revocation, financial and foreign preservation',actor)
