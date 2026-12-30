import http.client, http.server, socket, threading, html, json, pathlib
class Local(http.client.HTTPConnection):
    def connect(self):
        self.sock=socket.socket(socket.AF_UNIX)
        self.sock.settimeout(60)
        self.sock.connect('/pipe/http')
class Handler(http.server.BaseHTTPRequestHandler):
    def log_message(self,*args): pass
    def do_GET(self):
        port=self.server.server_port
        host=f'127.0.0.1:{port}'
        if self.headers.get('Host')!=host or not self.path.startswith('/') or self.path.startswith('//') or self.headers.get('Sec-Fetch-Site')=='cross-site':
            return self.send_error(403)
        if self.headers.get('Origin','http://'+host)!='http://'+host: return self.send_error(403)
        if port==8025:
            if self.path!='/' or self.command!='GET': return self.send_error(404)
            page='<meta charset=utf-8><title>Raspitajse · Pošta</title><h1>Lokalna pošta</h1>'
            for f in sorted(pathlib.Path('/box').glob('*.json'),reverse=True)[:100]:
                m=json.loads(f.read_text())
                page+='<hr><h3>'+html.escape(str(m['subject']))+'</h3><pre style="white-space:pre-wrap">'+html.escape(str(m['message']))+'</pre>'
            self.send_response(200)
            self.send_header('Content-Type','text/html; charset=utf-8')
            self.send_header('Content-Security-Policy',"default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'none'")
            self.send_header('Cache-Control','no-store')
            self.end_headers()
            self.wfile.write(page.encode())
            return
        n=int(self.headers.get('Content-Length',0))
        if not 0<=n<=19000000 or 'Transfer-Encoding' in self.headers: return self.send_error(413)
        conn=Local(host)
        try:
            fields={k:v for k,v in self.headers.items() if k.lower() in ('cookie','content-type','referer','user-agent','accept','x-requested-with','x-wp-nonce','authorization')}
            conn.request(self.command,self.path,self.rfile.read(n),fields)
            r=conn.getresponse()
            if r.getheader('Location'):
                from urllib.parse import urljoin,urlsplit
                u=urlsplit(urljoin('http://'+host+'/',r.getheader('Location')))
                if u.netloc!=host or u.scheme!='http': return self.send_error(403)
            self.send_response(r.status)
            for k,v in r.getheaders():
                if k.lower() in ('content-type','set-cookie','location','content-disposition','x-wp-total','x-wp-totalpages','x-wp-nonce'): self.send_header(k,v)
            self.send_header('Cache-Control','no-store')
            self.send_header('Referrer-Policy','same-origin')
            self.send_header('Content-Security-Policy',"default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' blob:; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; frame-ancestors 'self'; form-action 'self'; object-src 'none'; base-uri 'self'; worker-src 'self' blob:")
            self.end_headers()
            if self.command!='HEAD': self.wfile.write(r.read())
        except OSError: self.send_error(503)
        finally: conn.close()
    do_HEAD=do_POST=do_GET
mail=http.server.ThreadingHTTPServer(('127.0.0.1',8025),Handler)
threading.Thread(target=mail.serve_forever,daemon=True).start()
http.server.ThreadingHTTPServer(('127.0.0.1',8080),Handler).serve_forever()
