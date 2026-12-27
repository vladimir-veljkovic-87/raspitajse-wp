import http.client, socketserver, ssl, threading, json, re, sys, traceback
import subprocess
from email import policy
from email.parser import BytesParser
from pathlib import Path

assert not sys.flags.optimize and Path('/tmp/rs2715-disposable').exists()
assert [p.name for p in Path('/sys/class/net').iterdir()]==['lo']
tls=ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
tls.load_cert_chain('/tmp/mail-test/cert','/tmp/mail-test/key')
received=[]
attempts=[]
started=threading.Event()
release=threading.Event()
class Sink(socketserver.StreamRequestHandler):
    def handle(self):
        def reply(s):
            self.wfile.write((s+'\r\n').encode())
        reply('220 local')
        secure=auth=False
        recipients=[]
        while line:=self.rfile.readline():
            verb=line.split()[0].upper()
            if verb==b'EHLO':
                reply('250-local\r\n250 '+('AUTH LOGIN' if secure else 'STARTTLS'))
            elif verb==b'STARTTLS':
                reply('220 proceed')
                self.connection=tls.wrap_socket(self.connection,server_side=True)
                self.rfile=self.connection.makefile('rb')
                self.wfile=self.connection.makefile('wb',buffering=0)
                secure=True
            elif verb==b'AUTH' and secure:
                for prompt in ('VXNlcm5hbWU6','UGFzc3dvcmQ6'):
                    reply('334 '+prompt)
                    assert self.rfile.readline().strip()
                auth=True
                reply('235 ok')
            elif verb==b'MAIL' and auth:
                attempts.append(1)
                reply('250 ok')
            elif verb==b'RCPT' and auth:
                if event in ('winner','parallel'):
                    started.set()
                    assert release.wait(15)
                recipients.append(re.search(rb'<([^>]+)>',line)[1].decode())
                reply('550 rejected' if event.startswith('reject') or event=='terminal' else '250 ok')
            elif verb==b'DATA' and auth:
                reply('354 proceed')
                data=b''
                while True:
                    part=self.rfile.readline()
                    assert part
                    if part==b'.\r\n': break
                    data+=part
                received.append((recipients,BytesParser(policy=policy.default).parsebytes(data)))
                reply('250 ok')
            elif verb==b'QUIT':
                reply('221 bye')
                break
            elif verb==b'RSET': reply('250 ok')
            else: reply('500 unsupported')

def request():
    conn=http.client.HTTPConnection('127.0.0.1',18731,timeout=20)
    body=b''
    if event=='apply':
        body=b'--local\r\nContent-Disposition: form-data; name="cv_file"; filename="test.pdf"\r\nContent-Type: application/pdf\r\n\r\n%PDF-1.4\n% fixture\n%%EOF\n\r\n--local--\r\n'
    conn.request('POST','/'+mode+'/'+event,body,{'Content-Type':'multipart/form-data; boundary=local'})
    response=conn.getresponse()
    raw=response.read()
    conn.close()
    if response.status!=200: print('HTTP',response.status)
    assert response.status==200
    return json.loads(raw)

def check(index,recipient,kind):
    envelope,m=received[index]
    assert envelope==[recipient] and [a.addr_spec for a in m['To'].addresses]==envelope
    assert not m['Cc'] and not m['Bcc'] and not m.is_multipart() and not m.get_filename()
    custom=event=='sequence' and index==0
    expected='test' if custom else 'system' if event in ('sequence','recovery') else 'admin'
    sender=expected+'@example.invalid' if mode=='enabled' else (
        ('noreply-system' if expected=='system' else 'noreply')+'@stage.raspitajse.com')
    assert [a.addr_spec for a in m['From'].addresses]==[sender]
    if mode=='enabled' and expected!='system':
        assert m['From'].addresses[0].display_name==('Test' if custom else 'Čačak')
    else:
        assert 'Vaš' in m['From'].addresses[0].display_name
    assert ([a.addr_spec for a in m['Reply-To'].addresses] if m['Reply-To'] else [])==(['reply@example.invalid'] if custom else [])
    subject=str(m['Subject'])
    assert subject==kind+' čćžšđ' if kind else subject=='[Čačak] Password Reset'
    body=m.get_content()
    assert m.get_content_charset()=='utf-8' and ('Čćžšđ' in body if kind else 'action=rp' in body)
    assert not any(x in body for x in ('/tmp/','/fresh/','/uploads/','%PDF','{{'))
    assert ('rs_document=' in body)==(kind=='Prijava')
    if kind=='Prijava':
        assert 'object=' in body
    links=re.findall(r'https?://[^\s"<>]+',body)
    assert any(x.startswith('http://127.0.0.1:18731') for x in links)
    assert all(re.match(r'http://127\.0\.0\.1:18731(?:/|$)',x) or x=='http://www.w3.org/1999/xhtml' for x in links)

def run():
    global mode,event
    for mode,actor in [('enabled',1),('disabled',2),('absent',4)]:
        for event in ['hooks','candidate','employer','recovery','apply','verify','sequence','reject','reject-reset','offline','missing','suppressed']:
            received.clear()
            attempts.clear()
            path=Path('/tmp/events')
            path.write_text('')
            result=request()
            log=path.read_text().splitlines()
            print(mode,event,len(attempts),len(received),log,flush=True)
            if event=='hooks':
                owner='raspitajse-communications.php' if mode=='enabled' else 'functions.php'
                maximum=2**63-1
                assert [(p,f) for p,f,_ in result['phpmailer_init']]==[(20 if mode=='enabled' else 10,owner)]
                for key in ('wp_mail_from','wp_mail_from_name'):
                    assert [(p,f) for p,f,_ in result[key]]==[(maximum if mode=='enabled' else 10,owner)]
                assert [p for p,f,_ in result['wp_mail'] if f==owner]==([-maximum-1,maximum-100] if mode=='enabled' else [10])
                assert [f for _,f,_ in result['pre_wp_mail']]==(
                    ([] if mode=='absent' else ['class-private-message-notifications.php'])+['raspitajse-account-privacy.php',owner])
                print('PASS callbacks',owner)
                continue
            if event=='verify':
                assert result=={'count':1,'bound':True}
                continue
            if event=='reject-reset':
                assert result is True and not received and len(attempts)==1
                assert log==['attempt','smtp','wp_mail_failed']
                continue
            if event in ('reject','offline','missing','suppressed'):
                assert result is False and not received and len(attempts)==int(event=='reject')
                assert log==['attempt']+({'missing':['smtp_unconfigured'],'suppressed':[]}.get(event,['smtp','wp_mail_failed']))
                continue
            n=2 if event in ('apply','sequence') else 1
            assert len(attempts)==len(received)==n and log==['attempt','smtp','accepted']*n
            if event=='apply':
                assert result['status']
                check(0,'fixture0@example.invalid','Prijava')
                check(1,f'fixture{actor}@example.invalid','Potvrda')
            elif event=='sequence':
                assert result==[True,True]
                for i in range(2): check(i,'probe@example.invalid','Proba')
            elif event=='recovery':
                assert result is True
                check(0,mode+'candidate@example.invalid',None)
            else:
                assert result['status']
                check(0,mode+event+'@example.invalid','Nalog')
    errors=Path('/tmp/php-errors')
    if errors.exists():
        for line in errors.read_text().splitlines():
            assert 'Undefined variable $prefix' in line and 'class-user.php on line 675' in line
            assert not re.search(r'@|čć|password|action=rp|rs_document|fixture|SMTP',line,re.I)
    print('PASS SMTP matrix and log privacy')

def alerts():
    import expiry
    calls=Path("/tmp/expiry-mails")
    global event,mode
    mode='alerts'
    command=['php','tools/mail/alerts.php']
    observed=Path('/tmp/observed')
    def worker(op):
        subprocess.run(command+[op],check=True,timeout=30,stdout=subprocess.DEVNULL)
    def scenario(op,expected=(),count=None,runner=None):
        global event
        attempts.clear()
        received.clear()
        event=op
        if runner:
            calls.write_text('')
            runner()
            assert calls.read_text()=='1'*len(expected)
            print('PASS wp_mail',op,len(expected),flush=True)
        elif op=='winner':
            with subprocess.Popen(command+[op],stdout=subprocess.DEVNULL) as first:
                try:
                    assert started.wait(10)
                    worker('loser')
                finally:
                    release.set()
                assert first.wait(timeout=10)==0
        else:
            worker(op)
        assert len(attempts)==(len(expected) if count is None else count)
        assert len(received)==len(expected)
        for (envelope,m),(owner,tag,labels) in zip(received,expected):
            assert envelope==[f'fixture{owner}@example.invalid']
            assert [a.addr_spec for a in m['To'].addresses]==envelope
            assert not m['Cc'] and not m['Bcc'] and not m.is_multipart()
            for key,local in [('From','noreply-candidates'),('Reply-To','no-reply')]:
                assert [a.addr_spec for a in m[key].addresses]==[local+'@stage.raspitajse.com']
            assert str(m['Subject'])=='Čas '+tag
            body=m.get_content()
            assert m.get_content_charset()=='utf-8'
            assert re.findall(r'\b(\w+) (First|Last|Next|Edge|Deferred|Match|Draft|Expired|Old)\b',body)==[(tag,l) for l in labels]
            assert not any(x in body for x in ('fixture','example.invalid','Unrelated','/tmp/','{{','@'))
            assert body.count('http://127.0.0.1:18731/')==len(labels)
            assert len(re.findall(r'https?://',body))==len(labels)+1  # WPJB XHTML namespace
            assert re.findall(r'job_listing=([a-z0-9-]+)',body)==[(tag+'-'+label).lower() for label in labels]
        print('PASS alerts',op,len(attempts),len(received),flush=True)
    for name in ['seed','dates','batch','overlap','renewal','takeover','cron','alert','repeat']:
        runner=getattr(expiry,name,lambda:expiry.execute(name))
        scenario('expiry-'+name,[(1,'ExpiryKey',['Match'])] if name=='alert' else (),runner=runner)
    for case in ['renew','withdraw','lease','error','first']:
        scenario('write-'+case,runner=lambda:expiry.race(case))
    for frequency in ['daily','weekly','fortnightly','monthly']:
        scenario(frequency,[(1,'Alert'+frequency,labels) for labels in
                            [('First','Last'),('Next','Edge'),('Deferred',)]])
    scenario('prepare')
    scenario('winner',[(2,'Race',['Match'])])
    scenario('replay')
    scenario('reject',count=1)
    scenario('retry',[(2,'Retry',['Match'])])
    scenario('terminal',count=3)
    scenario('batch')
    scenario('main',[(1,'Batch0Key',['Match'])])
    assert observed.read_text()=='1'
    scenario('continue',[(2,'Batch20Key',['Match'])])
    assert observed.read_text()=='11'
    errors=Path('/tmp/php-errors')
    if errors.exists():
        assert not re.search(r'@|password|action=rp|rs_document|fixture|SMTP|Batch\d+Key|Alertdaily',errors.read_text(),re.I)

def notices():
    global mode,event
    import expiry
    mode='notices'
    calls=Path('/tmp/expiry-mails')
    def worker(op,bg=False):
        cmd=['php','tools/mail/alerts.php','notice-'+op]
        if bg: return subprocess.Popen(cmd,stdout=subprocess.DEVNULL)
        subprocess.run(cmd,check=True,timeout=60,stdout=subprocess.DEVNULL)
    def parallel():
        started.clear()
        release.clear()
        with worker('stale',True) as stale:
            try:
                expiry.wait_for('n-ready',stale)
                with worker('winner',True) as winner:
                    try:
                        assert started.wait(12)
                        worker('check')
                    finally:
                        release.set()
                    assert winner.wait(timeout=10)==0
            finally:
                Path('/tmp/n-release').touch()
            assert stale.wait(timeout=10)==0
        worker('replay')
    def case(name,labels=(),reject=0):
        global event
        event='reject-'+name if reject else name
        attempts.clear()
        received.clear()
        calls.write_text('')
        if name=='parallel': parallel()
        else: worker(name)
        counts=(len(calls.read_text()),len(attempts),len(received))
        print('notice',name,*counts,flush=True)
        assert counts==(len(labels)+reject,len(labels)+reject,len(labels))
        date=json.loads(Path('/tmp/n-date').read_text())
        for (envelope,m),label in zip(received,labels):
            owner='profile3' if label in ('Beta','Parallel') else 'fixture0'
            assert envelope==[owner+'@example.invalid']==[a.addr_spec for a in m['To'].addresses]
            assert not m['Cc'] and not m['Bcc'] and not m.is_multipart()
            for key,local in [('From','noreply-system'),('Reply-To','no-reply')]:
                assert [a.addr_spec for a in m[key].addresses]==[local+'@stage.raspitajse.com']
            title='Notice'+label
            assert str(m['Subject'])=='Vaš oglas „'+title+'“ ističe sutra'
            body=m.get_content()
            assert '„'+title+'“ ističe '+date+'.' in body
            assert re.findall(r'Notice\w+',body)==[title]
            assert re.findall(r'https?://[^"]+',body)==['http://127.0.0.1:18731/?job_listing='+title.lower()]
            assert not re.search(r'@|fixture|profile3|Studio|Kandidat|/tmp/',body,re.I)
    case('seed')
    case('cron',['Alpha','Beta'])
    case('repeat')
    case('later',['Alpha','Renew'])
    case('batch',['Batch'+str(i) for i in range(50)])
    case('last',['Batch50'])
    case('parallel',['Parallel'])
    case('reject',reject=1)
    case('early')
    case('recover',['Retry'])
    case('terminal',reject=3)
    case('unknown',['Unknown'])
    case('window',reject=1)
    case('outside')
    health()
    errors=Path('/tmp/php-errors')
    if errors.exists():
        assert not re.search(r'@|fixture|profile3|Notice(?:Alpha|Beta|Batch|Retry|Unknown)|SMTP|password',errors.read_text(),re.I)

def health():
    global event
    import expiry
    event='health'
    attempts.clear()
    received.clear()
    calls=Path('/tmp/expiry-mails')
    calls.write_text('')
    def run(step,bg=False):
        cmd=['php','tools/mail/alerts.php','health-'+step]
        if bg: return subprocess.Popen(cmd,stdout=subprocess.DEVNULL)
        subprocess.run(cmd,timeout=30,check=True,stdout=subprocess.DEVNULL)
    run('real')
    with run('writer',True) as writer:
        try:
            expiry.wait_for('health-ready',writer)
            run('error')
        finally:
            expiry.resume('health')
        assert writer.wait(timeout=10)==0
    run('race')
    assert not calls.read_text() and not attempts and not received
    print('PASS health admin access schedules outcomes privacy concurrency 0/0/0',flush=True)

class Server(socketserver.TCPServer):
    def handle_error(self,*args):
        print('SMTP protocol failure',flush=True)
with Server(('127.0.0.1',18732),Sink) as server:
    threading.Thread(target=server.serve_forever,daemon=True).start()
    try:
        run()
        alerts()
        notices()
    except Exception as e:
        print('FAIL',mode,event,type(e).__name__,[x.lineno for x in traceback.extract_tb(e.__traceback__) if x.filename==__file__])
        raise SystemExit(1)
