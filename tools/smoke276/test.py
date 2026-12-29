from urllib.request import build_opener, HTTPCookieProcessor, ProxyHandler
from urllib.parse import urlencode
from urllib.error import HTTPError
import re,html,json
base='http://127.0.0.1:18731'
clients=[build_opener(ProxyHandler({}),HTTPCookieProcessor()) for i in range(4)]
def get(i,path,data=None,expected=200):
    try:
        r=clients[i].open(base+path,None if data is None else urlencode(data).encode(),timeout=12)
    except HTTPError as e: r=e
    body=r.read().decode(errors='replace')
    print(i,path.split('?')[0],r.status,r.url.split('?')[0],len(body),flush=True)
    assert r.status==expected
    return body

def form(body,key):
    f=next(f for f in re.findall(r'<form\b.*?</form>',body,re.S|re.I) if key in f)
    d={}
    for tag in re.findall('<(?:input|button|textarea|select)\\b[^>]*>',f,re.I):
        a={k:html.unescape(v) for k,_,v in re.findall(r"""(\w+)=("|')(.*?)\2""",tag)}
        if 'name' in a: d[a['name']]=a.get('value','')
    return d
submit='/?pagename=submit'

import subprocess
from pathlib import Path

def query(statement):
    return subprocess.check_output(['mariadb','--no-defaults','--socket=/tmp/rs2715-db.sock','-N','rs2715','-e',statement]).strip()

def state():
    return (query("""SELECT ID,post_parent,post_status,MD5(post_content) FROM rs2715_posts WHERE post_type='private_message' ORDER BY ID;
    SELECT MD5(option_value) FROM rs2715_options WHERE option_name='cron';
    SELECT action_id,status FROM rs2715_actionscheduler_actions ORDER BY action_id;
    SELECT meta_id, MD5(meta_value) FROM rs2715_postmeta WHERE meta_key LIKE '%notifications' ORDER BY meta_id"""),
    Path('/tmp/mail-count').read_bytes() if Path('/tmp/mail-count').exists() else b'')

get(0,'/setup')
for i in range(4):
    get(i,'/session?actor='+str(i))
assert 'Smoke276' in get(0,'/')
admin=get(3,'/wp-admin/')
if 'Dashboard' not in admin or 'wpadminbar' not in admin or 'id="dashboard-widgets' not in admin:
    admin=get(3,'/wp-admin/')
assert 'Dashboard' in admin and 'wpadminbar' in admin and 'id="dashboard-widgets' in admin
print('PASS home and authenticated dashboard')
assert query("SELECT COUNT(*) FROM rs2715_posts WHERE post_type IN ('job_listing','job_applicant','private_message')")==b'0'
b=get(0,submit)
d=form(b,'submit-cmb-job_listing')
assert all(k in d for k in ['_job_title','_job_category','_job_apply_type','_job_description','_raspitajse_workers_needed'])
d.update(_job_title='Test276',_job_description='Local276',_job_apply_type='internal',_job_category=open('/tmp/position').read(),_raspitajse_workers_needed='1')
b=get(0,submit,d)
d=form(b,'continue-submit-job')
job=d['job_id']
assert job.isdigit()
d.pop('continue-edit-job')
get(0,submit,d)
users=json.loads(Path('/tmp/mobile-users').read_text())
owner,candidate,other=[users[i][0] for i in [0,1,3]]
assert query(f"SELECT COUNT(*) FROM rs2715_posts WHERE ID={job} AND post_author={owner} AND post_status='publish' AND post_type='job_listing'")==b'1'
print('PASS employer submit preview publish')
b=get(1,'/?post_type=job_listing&p='+job)
assert 'Local276' in b and 'Test276' in b
d=form(b,'job-apply-internal-form')
assert d.pop('cv_file')=='' and d['job_id']==job
d['message']='Apply276'
from urllib.request import Request
payload=''.join(f'--local276\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n' for k,v in d.items())
payload+='--local276\r\nContent-Disposition: form-data; name="cv_file"; filename="test.pdf"\r\nContent-Type: application/pdf\r\n\r\n%PDF-1.4\n% fixture\n%%EOF\n\r\n--local276--\r\n'
r=clients[1].open(Request(base+'/?wjbp-ajax='+d['action'],payload.encode(),{'Content-Type':'multipart/form-data; boundary=local276'}),timeout=12)
result=json.load(r)
print('apply',result.get('status'))
assert result['status']
ajax='/wp-admin/admin-ajax.php'
d=form(get(0,'/?pagename=prijave'),'rs_application')
d.update(subject='Subject276',message='Message276')
app=d['rs_application']
assert app.isdigit() and int(d['recipient'])==candidate
assert query(f"""SELECT COUNT(*) FROM rs2715_posts p JOIN rs2715_postmeta m ON m.post_id=p.ID
 WHERE p.ID={app} AND p.post_author={candidate} AND p.post_type='job_applicant'
 AND m.meta_key='_applicant_job_id' AND m.meta_value='{job}'""")==b'1'
print('PASS job page and application bound to candidate and job')
import os
if os.getenv('SMOKE_BROWSER') == '1':
    query("DELETE FROM rs2715_usermeta WHERE meta_key='session_tokens'")
    assert query("SELECT COUNT(*) FROM rs2715_usermeta WHERE meta_key='session_tokens'")==b'0'
    assert query("SELECT COUNT(*) FROM rs2715_posts WHERE post_type='private_message'")==b'0'
    raise SystemExit(0)
assert 'rs_application' not in get(2,'/?pagename=prijave&job_id='+job)
assert query(f"SELECT COUNT(*) FROM rs2715_posts WHERE post_type='job_listing' AND post_author={other}")==b'0'
# Same application, with fresh tokens belonging to the other account.
bad=d.copy()
bad.update(json.loads(get(2,'/tokens?app='+app+'&to='+str(candidate))))
before=state()
get(2,ajax,bad,403)
assert state()==before
print('PASS unauthorized send unchanged messages, notices, cron, actions and mail')
assert json.loads(get(0,ajax,d))['status']
inbox=get(1,'/?pagename=poruke')
assert 'Message276' in inbox and 'Subject276' in inbox
mid=form(inbox,'wp-private-message-reply-message-nonce')['parent']
assert mid.isdigit() and query("SELECT ID FROM rs2715_posts WHERE post_type='private_message'")==mid.encode()
print('PASS recipient inbox')
before=state()
foreign=get(2,'/?pagename=poruke&id='+mid)
assert 'Message276' not in foreign and 'Subject276' not in foreign
get(2,ajax,dict(action='wp_private_message_choose_message',message_id=mid),403)
assert before==state()
assert not re.search('Fatal error|Parse error|Uncaught|database error',Path('/tmp/server').read_text(),re.I)
print('PASS unauthorized thread access denied, state unchanged, no fatal errors')
