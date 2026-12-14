"""Forward only to the isolated PHP loopback server, over docker exec stdin/stdout."""
import base64, http.client, json, sys
for line in sys.stdin:
    k,method,path,headers,body=json.loads(line)
    conn=http.client.HTTPConnection("127.0.0.1",18731,timeout=15)
    conn.request(method,path,base64.b64decode(body),headers)
    r=conn.getresponse()
    print(json.dumps([k,r.status,r.getheaders(),base64.b64encode(r.read()).decode()]),flush=True)
    conn.close()
