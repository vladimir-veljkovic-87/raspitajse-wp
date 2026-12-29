const {chromium}=require('playwright-core'),assert=require('node:assert/strict');
const {spawn,execFileSync}=require('node:child_process'),fs=require('node:fs');
const out=process.argv[2], base='http://127.0.0.1:18731', id=process.env.RS_CONTAINER;
fs.mkdirSync(out,{recursive:true});
const inside=(...args)=>execFileSync('docker',['exec',id,...args],{encoding:'utf8'}).trim();
assert.equal(inside('ls','/sys/class/net'),'lo');
const pass=inside('cat','/tmp/browser-password');
const relay=spawn('docker',['exec','-i',id,'python3','tools/mobile/relay.py']);
const pending=new Map(),key=require('node:crypto').randomUUID();
let seq=0,stage='launch',errors=0;
require('node:readline').createInterface({input:relay.stdout}).on('line',line=>{
    const [k,status,headers,body]=JSON.parse(line),res=pending.get(k);
    pending.delete(k);
    res.writeHead(status,headers.flat()); res.end(Buffer.from(body,'base64'));
});
const server=require('node:http').createServer(async(req,res)=>{
    if(req.headers.host!=='127.0.0.1:18731'||req.headers['x-local-smoke']!==key){res.writeHead(403);res.end();return;}
    delete req.headers['x-local-smoke'];
    const data=[];
    for await(const part of req) data.push(part);
    pending.set(++seq,res);
    relay.stdin.write(JSON.stringify([seq,req.method,req.url,req.headers,Buffer.concat(data).toString('base64')])+'\n');
});
async function main(){
    await new Promise(resolve=>server.listen(18731,'127.0.0.1',resolve));
    const b=await chromium.launch({channel:'chrome',args:['--disable-background-networking','--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1']});
    console.log(b.version(),process.version,require('playwright-core/package.json').version);
    try{
        const open=async()=>{
            const c=await b.newContext({serviceWorkers:'block',viewport:{width:1280,height:900}});
            await c.route('**/*',r=>new URL(r.request().url()).origin===base?r.continue({headers:{...r.request().headers(),'x-local-smoke':key}}):r.abort());
            const p=await c.newPage();
            p.setDefaultTimeout(6500);
            p.on('pageerror',e=>{errors++;console.log('JS',e.name)});
            p.on('response',r=>{if(r.status()>=400)console.log('status',r.status(),r.request().resourceType())});
            return p;
        };
        const owner=await open(), candidate=await open(), other=await open();
        const goto=(p,slug)=>p.goto(base+'/?pagename='+slug);
        async function shot(p,name){
            await p.waitForLoadState('networkidle');
            await p.waitForTimeout(500);
            assert.equal(await p.locator('input[type=password]:visible').count(),0);
            await p.screenshot({path:out+'/'+name+'.png',animations:'disabled'});
        }
        async function login(p,n,wrong=false){
            stage='login '+n+' '+wrong;
            await goto(p,'login');
            const f=p.locator('form.login-form:visible').first();
            await f.locator('[name=username]').fill('fixture'+n);
            await f.locator('[name=password]').fill(wrong?'invalid-test':pass);
            await f.locator('[type=submit]').click();
            if(wrong){
                await f.getByText(/Wrong username or password/).waitFor();
                assert(!await p.locator('body.logged-in').count());
                await goto(p,'prijave');
                assert.equal(await p.locator('body.logged-in,.rs-review-open').count(),0);
                console.log('PASS wrong password');
            }else{
                await p.locator('body.logged-in').waitFor();
                console.log('PASS login',n);
            }
        }
        await login(owner,0,true);
        await login(owner,0);
        await login(candidate,1);
        await login(other,3);
        stage='compose';
        await goto(owner,'prijave');
        await owner.locator('.rs-review-open').first().click();
        const compose=owner.locator('dialog[open] .rs-compose');
        await compose.locator('summary').click();
        const title='Razgovor 2761',first='Poziv na razgovor 2761',reply='Potvrda termina 2761';
        await compose.locator('[name=subject]').fill(title);
        await compose.locator('textarea').fill(first);
        await shot(owner,'compose');
        await compose.locator('button').click();
        await compose.locator('.alert-info').waitFor();
        console.log('PASS sent');
        stage='candidate inbox';
        await goto(candidate,'poruke');
        const thread=p=>p.locator('.message-item[data-id]').filter({hasText:title});
        await thread(candidate).click();
        const mid=await thread(candidate).getAttribute('data-id');
        assert(/^\d+$/.test(mid));
        const list=p=>p.locator('.list-replies');
        await list(candidate).getByText(first,{exact:true}).waitFor();
        await shot(candidate,'received');
        stage='reply';
        await candidate.locator('.reply-message-form textarea').fill(reply);
        await candidate.locator('.reply-message-btn').click();
        async function check(p,name){
            await list(p).getByText(reply,{exact:true}).waitFor();
            assert.equal(await thread(p).getAttribute('data-id'),mid);
            const lines=await list(p).locator('li').allInnerTexts();
            assert.deepEqual(lines.map(x=>x.includes(first)?1:x.includes(reply)?2:0),[1,2]);
            for(const msg of [first,reply])assert.equal(await list(p).getByText(msg,{exact:true}).count(),1);
            await shot(p,name);
            console.log('PASS',name);
        }
        await check(candidate,'reply');
        stage='owner inbox';
        await goto(owner,'poruke');
        await check(owner,'owner');
        async function denied(p){
            await goto(p,'poruke&id='+mid);
            const response=await p.reload();
            assert.equal(response.status(),200);
            const html=await p.content();
            for(const msg of [title,first,reply])assert(!html.includes(msg));
            assert.equal(await p.locator('.reply-message-form,.message-item[data-id="'+mid+'"]').count(),0);
        }
        stage='foreign employer';
        await goto(other,'prijave');
        assert.equal(await other.locator('.rs-review-open').count(),0);
        await denied(other);
        assert.equal(await other.locator('body.logged-in').count(),1);
        await shot(other,'denied');
        console.log('PASS denied');
        for(const [p,n] of [[owner,0],[candidate,1]]){
            stage='logout '+n;
            await p.getByText('Odjava',{exact:true}).first().click();
            await p.locator('body:not(.logged-in)').waitFor();
            await denied(p);
            assert(!await p.locator('body.logged-in').count());
            console.log('PASS logout',n);
            await login(p,n);
            await goto(p,'poruke');
            await check(p,'reopened-'+n);
        }
        console.log('JS errors',errors);
        assert.equal(errors,0);
    }finally{await b.close()}
}
main().catch(e=>{console.error('FAIL',stage,e.name,e.stack.match(/browser\.cjs:\d+/)?.[0]);process.exitCode=1})
.finally(()=>{relay.stdin.end();server.close()});
