import subprocess, json
def render(mode, args=None):
    cmd = ['php','-d','sendmail_path=/bin/false','/kit/wp.php',mode]
    if args is not None:
        cmd += ['list',json.dumps(args)]
    result=subprocess.run(cmd,stdout=subprocess.PIPE)
    if result.returncode:
        raise RuntimeError(mode)
    return result.stdout.decode()
for mode in ['wrong','wrongsite','stringflag','host','http','production','missing','disabled','badfront','badjobs','missingid','swapped','slug','protected','nohome','nojobs']:
    for arg in [None, {'RS_PRIVATE_PREVIEW':'1'}]:
        assert render(mode,arg).strip() == 'NO_PREVIEW', mode
    print('PASS',mode)
for mode in ['local','staging']:
    for args,n in [(None,6),({},10),({'strana':'2'},2),({'naslov':'Recepcioner'},2),({'grad':'split'},3),({'grad':'split','naslov':'recepcioner'},1)]:
        html=render(mode,args)
        expected = 'https://example.invalid/' if mode=='local' else 'https://stage.raspitajse.com/'
        assert 'action="'+expected+'"' in html and 'name="page_id"' in html
        assert 'name="naslov"' in html and 'name="grad"' in html
        assert html.count('data-job=')==n, (mode,args)
    print('PASS',mode)

from pathlib import Path
from html import escape, unescape
from html.parser import HTMLParser
import re, hashlib

out=Path('/out')
origin='https://stage.raspitajse.com/'
jobs=origin+'?page_id='+str(json.loads(Path('/tmp/pages').read_text())[1])
demo=json.loads(Path('/tmp/demo').read_text())
assert len(demo)==12
home=render('staging')
first=render('staging',{})
second=render('staging',{'strana':'2'})
def part(tag,html):
    return re.search(r'<'+tag+r'\b.*?</'+tag+'>',html,re.S)[0]

header=part('header',home)
def cards(html):
    return re.findall(r'<article\b.*?</article>',html,re.S)

ordered=cards(first)+cards(second)
assert cards(home)==ordered[:6] and len(ordered)==12
files={'index.html','poslovi.html','home.css','coast.svg','filter.js'}
routes={origin:'index.html',jobs:'poslovi.html'}
details={}
for i,card in enumerate(ordered,1):
    key=re.search(r'data-job="(\d+)"',card)[1]
    title,city,body=demo[key]
    assert escape(title+' – '+city) in card
    filename=f'oglas-{i}.html'
    files.add(filename)
    routes[origin+'?post_type=job_listing&p='+key]=filename
    details[filename]=(title,city,body,part('time',card))

def rewrite(match):
    return 'href="'+routes[unescape(match[1])]+'"'

def build(file,title,content):
    html=header+content
    html=re.sub('href="([^"]+)"',rewrite,html)
    html=re.sub(r' data-job="(\d+)"',lambda m:' data-city="'+demo[m[1]][1].lower()+'"',html)
    html=html.replace('action="'+origin+'"','action="poslovi.html"')
    html=re.sub(r'<input type="hidden"[^>]*>','',html)
    script='<script src="filter.js" defer></script>' if file=='poslovi.html' else ''
    html='''<!doctype html><html lang="sr-Latn"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow,noarchive"><meta name="referrer" content="no-referrer">
<title>Demo · '''+escape(title)+'''</title><link rel="stylesheet" href="home.css">'''+script+'''</head>
<body class="rs-home"><a class="skip" href="#main">Pređi na sadržaj</a>
<div class="banner">Privatni demo · Primeri oglasa · Prijave nisu dostupne</div>'''+html+'</body></html>'
    (out/file).write_text(html)

build('index.html','Raspitajse',part('main',home))
listing=part('main',first)
listing=listing.replace(part('nav',listing),'<nav class="pages" aria-label="Stranice"></nav>')
listing=listing.replace(cards(first)[-1],cards(first)[-1]+''.join(cards(second)))
listing=listing.replace('<form ','<noscript>Za filtriranje uključite JavaScript.</noscript><form ')
build('poslovi.html','Poslovi',listing)
for file,(title,city,text,date) in details.items():
    build(file,title,'<main id="main"><section class="intro"><div class="wrap"><h1>'+escape(title)+
        '</h1><h2>'+escape(city)+'</h2>'+date+'</div></section><section class="wrap results"><h2>Opis posla</h2><p>'+
        escape(text)+'</p><a href="'+jobs+'">Svi poslovi</a></section></main>')

for name in ['coast.svg','home.css']:
    (out/name).write_text(Path('/home-module',name).read_text())
with (out/'home.css').open('a') as css:
    css.write('\n.banner {background:#102e50;color:white;text-align:center;padding:8px;font-size:14px}\n')
(out/'filter.js').write_text(Path('/kit/filter.js').read_text())

class Audit(HTMLParser):
    def handle_starttag(self,tag,attrs):
        assert tag in 'html head meta title link script body a div header nav main section h1 h2 h3 form label svg path span input select option button p article time b br noscript'.split(),tag
        for key,val in attrs:
            assert not key.startswith('on') and key not in ('style','srcset','formaction','poster','http-equiv')
            if key in ('src','href','action'):
                assert val in files or val=='#main', val
            if key=='name':
                assert val in ['viewport','robots','referrer','naslov','grad']
        if tag=='script':
            assert dict(attrs).get('src')=='filter.js'

assert files=={p.name for p in out.iterdir()} and len(details)==12
manifest=[]
for name in sorted(files):
    data=(out/name).read_text()
    # SVG XML namespace identifies a vocabulary, never a fetched resource.
    scan=data.replace('xmlns="http://www.w3.org/2000/svg"','') if name=='coast.svg' else data
    assert not re.search(r'https?:|//|localhost|127\.0\.0\.1|\.php|wp-admin|wp-content|nonce|token|password|@import|<\?',scan,re.I),name
    if name.endswith('.html'):
        Audit().feed(data)
        assert '@' not in data and 'page_id' not in data
    if name.endswith('.svg'):
        import xml.etree.ElementTree as ET
        assert not re.search(r'script|foreignObject|\bon\w+\s*=|<!',data,re.I)
        for node in ET.fromstring(data).iter():
            for key,value in node.attrib.items():
                if key.endswith('href'):
                    assert value in ('#house','#tree')
                if 'url(' in value:
                    assert value=='url(#water)'
    if name.endswith('.css'):
        assert re.findall(r'url\((.*?)\)',data)==['coast.svg']
    manifest.append(hashlib.sha256((out/name).read_bytes()).hexdigest()+'  '+name)
Path('/tmp/SHA256SUMS').write_text('\n'.join(manifest)+'\n')
print('PASS static',len(files))
