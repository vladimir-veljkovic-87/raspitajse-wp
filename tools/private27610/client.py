import base64,http.client,json,ssl,socket,sys,subprocess
from pathlib import Path
from common import sql
root=Path('/private')
host='stage.raspitajse.com'
ctx=ssl.create_default_context(cafile='/private/cert')
class Local(http.client.HTTPSConnection):
    def connect(self):
        self.sock=ctx.wrap_socket(socket.create_connection(('127.0.0.1',8443)),server_hostname=host)
def run(r):
    mode=r.get('mode')
    if mode=='open':
        (root/'allow').touch()
        return True
    if mode=='close':
        (root/'allow').unlink(missing_ok=True)
        return True
    if mode=='remove_gate':
        (root/'gate').rename(root/'saved')
        return True
    if mode=='restore_gate':
        (root/'saved').rename(root/'gate')
        return True
    if mode=='remove_context':
        (root/'runtime').rename(root/'held')
        return True
    if mode=='restore_context':
        (root/'held').rename(root/'runtime')
        return True
    if mode=='count':
        return (root/'backend').stat().st_size if (root/'backend').exists() else 0
    if mode=='login': return (root/'login').read_text()
    if mode=='verify':
        subprocess.run(['sha256sum','--quiet','-c','/private/manifest'],check=True,cwd='/www')
        errors=(root/'error').read_text()
        return dict(as_tables=int(sql("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='synthetic' AND TABLE_NAME LIKE '%actionscheduler%'")),queue=sql("SELECT SHA2(option_value,256) FROM synthetic.demo_options WHERE option_name='cron'")==(root/'before').read_text(),
            mail=errors.count('preview-denied-mail'),http=errors.count('preview-denied-http'),
            fatal=errors.count('Fatal error'),warnings=errors.count('PHP Warning'))
    headers=r.get('headers',{})
    headers['Host']=r.get('host',host)
    if r.get('auth') and (root/'gate').exists():headers['Authorization']='Basic '+base64.b64encode(('preview:'+(root/'gate').read_text()).encode()).decode()
    c=Local(host,8443,context=ctx)
    c.request(r.get('method','GET'),r['path'],base64.b64decode(r.get('body','')),headers)
    resp=c.getresponse()
    result=dict(status=resp.status,headers=resp.getheaders(),body=base64.b64encode(resp.read()).decode())
    c.close()
    return result
for line in sys.stdin:
    print(json.dumps(run(json.loads(line))),flush=True)
