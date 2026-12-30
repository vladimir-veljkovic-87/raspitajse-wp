import os,socket,socketserver,select
class Bridge(socketserver.BaseRequestHandler):
    def handle(self):
        with socket.create_connection(('127.0.0.1',8080)) as web:
            while True:
                ready=select.select([web,self.request],[],[],40)[0]
                if not ready: return
                for src in ready:
                    buf=src.recv(65536)
                    if not buf: return
                    (self.request if src is web else web).sendall(buf)
path='/pipe/http'
if os.path.exists(path): os.unlink(path)
with socketserver.UnixStreamServer(path,Bridge) as server:
    server.serve_forever()
