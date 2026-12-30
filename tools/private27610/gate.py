import base64,http.client,http.server,os,re,secrets,ssl,subprocess,time
from pathlib import Path
from common import php,sql
os.chdir('/www')
host='stage.raspitajse.com'
private=Path('/private')
opened=private/'allow'
def context_ok():
    import json
    try:
        cfg=json.loads((private/'runtime').read_text())
        return (cfg['WP_HOME']==cfg['WP_SITEURL']=='https://'+host and
                cfg['WP_ENVIRONMENT_TYPE']=='staging' and cfg['RS_PRIVATE_PREVIEW'] is True and
                cfg['DB_NAME']=='synthetic' and cfg['DB_HOST']=='localhost:/sql/mysql.sock' and
                cfg['DISALLOW_FILE_MODS'] and cfg['DISABLE_WP_CRON'] and not cfg['WP_CACHE'] and
                cfg['WP_HTTP_BLOCK_EXTERNAL'] and cfg['AUTOMATIC_UPDATER_DISABLED'])
    except (OSError,ValueError,KeyError):
        return False
required=['runtime','manifest','key','cert','gate']
(private/'gate').write_text(secrets.token_hex(30))
def snapshot():
    return sql("SELECT SHA2(option_value,256) FROM synthetic.demo_options WHERE option_name='cron'")
(private/'before').write_text(snapshot())
web=subprocess.Popen(php+['-d','display_errors=0','-d','error_log=/private/error','-d','session.save_path=/private/docs',
    '-S','127.0.0.1:8080','-t','/www'],user=33,group=33,extra_groups=[],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
class Gate(http.server.BaseHTTPRequestHandler):
    def log_message(self,*args): pass
    def end_headers(self):
        self.send_header('Cache-Control','private, no-store')
        self.send_header('Content-Security-Policy',"default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; connect-src 'self'; form-action 'self'; base-uri 'self'; frame-ancestors 'self'")
        self.send_header('Referrer-Policy','no-referrer')
        self.send_header('X-Content-Type-Options','nosniff')
        super().end_headers()
    def do_GET(self):
        if (not context_ok() or not opened.is_file() or self.headers.get('Host')!=host or not Path('wp-content/mu-plugins/guard.php').is_file() or
            any(not (private/x).is_file() for x in required) or
            any(Path('wp-content',x).exists() for x in ('object-cache.php','advanced-cache.php','db.php','sunrise.php'))):
            return self.send_error(403)
        auth='Basic '+base64.b64encode(('preview:'+(private/'gate').read_text()).encode()).decode()
        if not secrets.compare_digest(self.headers.get('Authorization',''),auth):
            self.send_response(401)
            self.send_header('WWW-Authenticate','Basic realm="Demo"')
            self.end_headers()
            return
        path=self.path.split('?')[0]
        dynamic=path in ('/','/wp-login.php','/wp-admin/','/wp-admin/index.php','/wp-admin/admin-ajax.php',
                         '/wp-admin/load-styles.php','/wp-admin/load-scripts.php')
        static=re.fullmatch(r'/wp-(admin|includes|content/plugins)/[A-Za-z0-9_./-]+\.(css|js|svg|gif|png|woff2?|ttf|ico)',path)
        if not dynamic and not static or '..' in path or (self.command=='POST' and path not in ('/wp-login.php','/wp-admin/admin-ajax.php')):
            return self.send_error(403)
        length=int(self.headers.get('Content-Length','0'))
        if length<0 or length>65536: return self.send_error(413)
        headers={k:v for k,v in self.headers.items() if k.lower() in ('host','cookie','content-type','user-agent','origin','referer')}
        with open('/private/backend','a') as log: log.write('1')
        client=http.client.HTTPConnection('127.0.0.1',8080,timeout=15)
        client.request(self.command,self.path,self.rfile.read(length),headers)
        response=client.getresponse()
        self.send_response(response.status)
        for k,v in response.getheaders():
            if k.lower() in ('set-cookie','location','content-type','x-redirect-by'):
                self.send_header(k,v)
        self.end_headers()
        self.wfile.write(response.read())
        client.close()
    do_HEAD=do_POST=do_GET
server=http.server.ThreadingHTTPServer(('127.0.0.1',8443),Gate)
ctx=ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
ctx.load_cert_chain('/private/cert','/private/key')
server.socket=ctx.wrap_socket(server.socket,server_side=True)
time.sleep(.4)
assert web.poll() is None
(private/'ready').touch()
server.serve_forever()
