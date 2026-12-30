import sys,base64,json,http.client
for line in sys.stdin:
    k,port,method,path,headers,data=json.loads(line)
    assert port in (8080,8025)
    c=http.client.HTTPConnection('127.0.0.1',port,timeout=65)
    try:
        c.request(method,path,base64.b64decode(data),headers)
        r=c.getresponse()
        print(json.dumps([k,r.status,r.getheaders(),base64.b64encode(r.read()).decode()]),flush=True)
    except OSError:
        print(json.dumps([k,503,[],""]),flush=True)
    finally:
        c.close()
