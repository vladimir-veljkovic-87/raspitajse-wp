const {chromium}=require('playwright-core');
const {spawn,execFileSync}=require('node:child_process');
const assert=require('node:assert/strict');
const id=process.argv[2];
assert(/^[a-f0-9]{64}$/.test(id));
assert.equal(execFileSync('docker',['inspect','-f','{{.HostConfig.NetworkMode}}',id],{encoding:'utf8'}).trim(),'none');
const child=spawn('docker',['exec','-i',id,'python3','/kit/client.py'],{stdio:['pipe','pipe','inherit']});
const pending=[];
require('node:readline').createInterface({input:child.stdout}).on('line',line=>pending.shift()(JSON.parse(line)));
function rpc(q){return new Promise(resolve=>{pending.push(resolve);child.stdin.write(JSON.stringify(q)+'\n')})}
const origin='https://stage.raspitajse.com';
let step='deny',outside=0;
async function denied(auth,code){
 const before=await rpc({mode:'count'});
 for(const path of ['/','/?post_type=job_listing&p=8','/wp-admin/','/wp-login.php','/wp-content/plugins/raspitajse-home/home.css','/private/docs/example.txt']){
    assert.equal((await rpc({auth,path})).status,code);
 }
 assert.equal(await rpc({mode:'count'}),before);
}
(async()=>{
 const browser=await chromium.launch({channel:'chrome',args:['--disable-background-networking','--host-resolver-rules=MAP * ~NOTFOUND']});
 try {
    await rpc({mode:'close'});
    await denied(true,403);
    await rpc({mode:'open'});
    await denied(false,401);
    await rpc({mode:'remove_gate'});
    await denied(true,403);
    await rpc({mode:'restore_gate'});
    await rpc({mode:'remove_context'});
    await denied(true,403);
    await rpc({mode:'restore_context'});
    for (const path of ['/wp-content/plugins/raspitajse-home/home.css','/wp-content/plugins/raspitajse-home/coast.svg']) {
        assert.equal((await rpc({auth:true,path})).status,200);
    }
    const before=await rpc({mode:'count'});
    for(const q of [{path:'/',host:'wrong.invalid'},{path:'/private/docs/example.txt'},{path:'/wp-cron.php'},{path:'/wp-content/uploads/example.txt'}]){
        assert.equal((await rpc({...q,auth:true})).status,403);
    }
    assert.equal(await rpc({mode:'count'}),before);
    for(const width of [1440,390]){
      step='home '+width;
      const ctx=await browser.newContext({viewport:{width,height:890},serviceWorkers:'block'});
      await ctx.route('**/*',async route=>{
        const r=route.request(),url=new URL(r.url());
        if(url.origin!==origin){outside++;return route.abort()}
        const h=await r.allHeaders(),headers={};
        for(const name of ['cookie','user-agent','content-type','origin','referer']) if(h[name]) headers[name]=h[name];
        const res=await rpc({auth:true,path:url.pathname+url.search,headers,method:r.method(),body:r.postDataBuffer()?.toString('base64')});
        const out={};
        for(const [k,v] of res.headers){
            const name=k.toLowerCase();
            out[name]=out[name]?out[name]+'\n'+v:v;
        }
        // Chromium can follow a fulfilled 302 outside the interception handler.
        // Reissue only same-origin GET navigation through the isolated bridge.
        if ([301,302,303].includes(res.status) && out.location) {
            const target=new URL(out.location,url);
            assert.equal(target.origin,origin);
            delete out.location;
            out['content-type']='text/html';
            return route.fulfill({status:200,headers:out,body:'<script>location.replace('+JSON.stringify(target.href)+')</script>'});
        }
        await route.fulfill({status:res.status,headers:out,body:Buffer.from(res.body,'base64')});
      });
      const p=await ctx.newPage();
      p.setDefaultTimeout(7000);
      const go=async path=>{
        const r=await p.goto(origin+path);
        console.log(step,r.status(),new URL(p.url()).pathname);
        assert.equal(r.status(),200);
      };
      await go('/');
      const cards=p.locator('article[data-job]');
      assert.equal(await cards.count(),6);
      step='search';
      await p.getByLabel('Naslov oglasa').fill('Recepcioner');
      await p.getByRole('button',{name:'Pronađite poslove'}).click();
      assert.equal(await cards.count(),2);
      await p.getByLabel('Lokacija').selectOption('split');
      await p.getByRole('button',{name:'Pretraži'}).click();
      assert.equal(await cards.count(),1);
      step='detail';
      await cards.locator('a').click();
      assert((await p.locator('main').innerText()).includes('Demonstracioni oglas'));
      await p.goBack();
      assert.equal(await cards.count(),1);
      await p.getByRole('link',{name:'Obriši filtere'}).click();
      assert.equal(await p.locator('h2 b').innerText(),'50');
      console.log('PASS home/search/detail',width);
      if(width===1440 || process.argv[3]==='--mobile-admin'){
        step='wp login';
        await go('/wp-login.php');
        await p.locator('#user_login').fill('operator');
        await p.locator('#user_pass').fill(await rpc({mode:'login'}));
        await p.locator('#wp-submit').click();
        step='dashboard';
        await p.locator('#dashboard-widgets').waitFor();
        assert.equal(new URL(p.url()).pathname,'/wp-admin/');
        step='logout';
        const href=await p.locator('#wp-admin-bar-logout a').getAttribute('href');
        assert.equal(new URL(href).origin,origin);
        await p.goto(href);
        await p.locator('#loginform').waitFor();
        await p.goto(origin+'/wp-admin/');await p.locator('#loginform').waitFor();
        assert.equal(new URL(p.url()).pathname,'/wp-login.php');
        console.log('PASS admin login, dashboard, logout');
      }
      await ctx.close();
    }
    step='final';
    await denied(false,401);
    await rpc({mode:'close'});
    await denied(true,403);
    const proof=await rpc({mode:'verify'});
    console.log('proof',proof,'external attempts blocked',outside);
    assert(outside===0 && proof.as_tables===0 && proof.queue && proof.mail>=1 && proof.http>=1 && !proof.fatal && !proof.warnings);
    console.log('PASS pre-PHP, isolation, rollback');
 }finally{
   await rpc({mode:'close'});
   await browser.close();
 }
})().catch(e=>{console.error(step,e.name,e.stack.split('\n').find(l=>l.includes('browser.cjs')));process.exitCode=1}).finally(()=>child.stdin.end());
