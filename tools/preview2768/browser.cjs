// Run only against a local build. No listening socket, DNS lookup or remote request.
// A Playwright route simulates the pre-application gate for every virtual resource.
const {chromium}=require('playwright-core');
const fs=require('node:fs'), path=require('node:path'), crypto=require('node:crypto');
const assert=require('node:assert/strict');
const dir=process.argv[2];
const sha=data=>crypto.createHash('sha256').update(data).digest('hex');
const manifest=fs.readFileSync(path.join(dir,'SHA256SUMS'),'utf8');
const allowed=['index.html','poslovi.html','coast.svg','home.css','filter.js',
    ...Array.from({length:12},(_,i)=>'oglas-'+(i+1)+'.html')].sort();
const payload=new Map();
const root=path.join(dir,'out');
assert.deepEqual(fs.readdirSync(root).sort(),allowed);
for(const name of allowed) {
    const file=path.join(root,name);
    assert(fs.lstatSync(file).isFile());
    payload.set('/'+name,fs.readFileSync(file));
}
assert.equal(manifest,allowed.map(n=>sha(payload.get('/'+n))+'  '+n+'\n').join(''));
console.log('Manifest',sha(manifest));
const origin='https://preview.invalid';
const mime={html:'text/html; charset=utf-8',css:'text/css',svg:'image/svg+xml',js:'application/javascript'};
let locked=true;
const authorized=new WeakSet();
const failures=[];
async function intercept(route) {
    const request=route.request();
    const url=new URL(request.url());
    if(url.origin!==origin) {
        failures.push('external');
        return route.abort();
    }
    const headers={'Cache-Control':'private, no-store','X-Content-Type-Options':'nosniff',
        'Content-Security-Policy':"default-src 'none'; style-src 'self'; script-src 'self'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'"};
    if(locked || !authorized.has(request.frame().page().context())) {
        return route.fulfill({status:403,headers,body:'Denied'});
    }
    const key=url.pathname==='/'?'/index.html':url.pathname;
    if(!payload.has(key)||request.method()!=='GET') return route.fulfill({status:404,headers,body:'Missing'});
    return route.fulfill({status:200,headers,contentType:mime[key.split('.').pop()],body:payload.get(key)});
}
(async()=>{
 const browser=await chromium.launch({channel:'chrome',args:['--disable-background-networking','--host-resolver-rules=MAP * ~NOTFOUND']});
 try {
    async function session(width,privateAccess) {
        const c=await browser.newContext({viewport:{width,height:900},isMobile:width<800,
            hasTouch:width<800,serviceWorkers:'block'});
        if(privateAccess) authorized.add(c);
        await c.route('**/*',intercept);
        const p=await c.newPage();
        p.setDefaultTimeout(5000);
        p.on('pageerror',()=>failures.push('script'));
        p.on('console',msg=>{if(msg.text().includes('Content Security Policy')) failures.push('CSP')});
        return p;
    }
    async function denied(p) {
        for(const name of ['',...allowed,'poslovi.html?grad=split','not-listed']){
            const r=await p.goto(origin+'/'+name);
            assert.equal(r.status(),403);
            assert.equal((await r.body()).toString(),'Denied');
        }
    }
    const guest=await session(1440,false);
    const member=await session(1440,true);
    await denied(member);
    locked=false;
    await denied(guest);
    for(const name of allowed) {
        const r=await member.goto(origin+'/'+name);
        assert.equal(r.status(),200);
        assert.deepEqual(await r.body(),payload.get('/'+name));
    }
    assert.equal((await member.goto(origin+'/not-listed')).status(),404);
    for(const width of [1440,390,320]) {
        const p=await session(width,true);
        const ids=()=>p.locator('article').evaluateAll(a=>a.map(el=>el.querySelector('a').getAttribute('href')));
        const link=name=>p.getByRole('link',{name,exact:true});
        const fits=async()=>assert(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
        await p.goto(origin+'/');
        await fits();
        const latest=await ids();
        assert.equal(latest.length,6);
        await link('Poslovi').click();
        await fits();
        const first=await ids();
        assert.deepEqual(first.slice(0,6),latest);
        assert.equal(first.length,10);
        await link('Sledeća').click();
        assert.equal(new Set(first.concat(await ids())).size,12);
        await link('Prethodna').click();
        await link('RASPITAJSE').click();
        for(const [q,city,n] of [['Recepcioner','',2],['','split',3],['  čUVar  plaže ','',1],
            ['cuvar','',0],['конобар','',1],['%','',0],['_','',0],['Recepcioner','split',1]]) {
            await p.getByLabel('Naslov oglasa').fill(q);
            await p.getByLabel('Lokacija').selectOption(city);
            await p.getByRole('button',{name:'Pronađite poslove'}).press('Enter');
            assert.equal((await ids()).length,n);
            assert.equal(await p.locator('h2 b').innerText(),String(n));
            if(!city||!q) {
                await link('Obriši filtere').click();
                assert.equal((await ids()).length,10);
                await link('RASPITAJSE').click();
            }
        }
        const previous=p.url();
        await p.locator('article a').click();
        await fits();
        assert.equal(await p.locator('h1').innerText(),'Recepcioner');
        assert.equal(await p.locator('h2').first().innerText(),'Split');
        await p.goBack();
        assert.equal(p.url(),previous);
        assert.equal((await ids()).length,1);
        console.log('PASS private flow',width);
        await p.context().close();
    }
    locked=true;
    await denied(member);
    await denied(guest);
    assert.deepEqual(failures,[]);
    console.log('PASS default deny, guest, rollback, no external attempts, JS');
 } finally {await browser.close()}
})().catch(e=>{console.error(e.name,e.stack.split('\n').find(l=>l.includes('browser.cjs')));process.exitCode=1});
