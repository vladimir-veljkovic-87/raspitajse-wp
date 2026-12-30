const {chromium} = require('playwright-core');
const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const base='http://127.0.0.1:8080';
let step='launch';
(async()=>{
 const b=await chromium.launch({channel:'chrome',args:['--disable-background-networking','--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1']});
 try {
  async function open(width,js) {
   const ctx=await b.newContext({viewport:{width,height:width===1440?960:844},javaScriptEnabled:js,
    isMobile:width<800,hasTouch:width<800,serviceWorkers:'block'});
   const p=await ctx.newPage();
   p.setDefaultTimeout(9000);
   let errors=0,external=0;
   p.on('pageerror',()=>{if(p.url()===base+'/' || p.url().includes('page_id=')) errors++});
   await ctx.route('**/*',r=>{
    if(new URL(r.request().url()).origin===base)return r.continue();
    external++;
    return r.abort();
   });
   return {p,check:async()=>{
    assert.equal(external,0,'outbound');
    assert.equal(errors,0,'JS');
    assert(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
    assert(!/Fatal error|Warning:|Notice:|Deprecated:/.test(await p.locator('body').innerText()));
   },reset:()=>{errors=external=0}};
  }
  for(const [width,js] of [[1440,true],[390,true],[320,false],[1440,false],[390,false]]) {
   step=width+' '+js;
   const {p,check}=await open(width,js);
   await p.goto(base);
   const link=name=>p.getByRole('link',{name,exact:true});
   const title=p.getByLabel('Naslov oglasa');
   const city=p.getByLabel('Lokacija');
   const cards=p.locator('article[data-job]');
   assert.equal(await cards.count(),6);
   await check();
   if(js)await p.screenshot({path:__dirname+'/home-'+width+'.png',fullPage:true});
   if(width<800) {
    const menu=p.locator('summary');
    await menu.focus();
    await p.keyboard.press('Enter');
    await p.keyboard.press('Tab');
    assert.equal(await p.locator(':focus').innerText(),'Prijavite se');
    await menu.press('Space');
   }
   assert(await link('Poslovi').isVisible());
   const latest=await cards.evaluateAll(a=>a.map(n=>n.dataset.job));
   await link('Svi poslovi').click();
   await check();
   assert.deepEqual(await cards.evaluateAll(a=>a.slice(0,6).map(n=>n.dataset.job)),latest);
   await link('Sledeća').click();
   assert.equal(new URL(p.url()).searchParams.get('strana'),'2');
   await link('Prethodna').click();
   await link('RASPITAJSE').click();
   for(const [q,g,n] of [['Recepcioner','',2],['','rs764-split',3],['Recepcioner','rs764-split',1]]) {
    await title.fill(q);
    await city.selectOption(g);
    await p.getByRole('button',{name:'Pronađite poslove'}).press('Enter');
    assert.equal(await cards.count(),n);
    assert.equal(await title.inputValue(),q);
    assert.equal(await city.inputValue(),g);
    assert(!new URL(p.url()).searchParams.has('strana'));
    await check();
    if(n!==1){
     await link('Obriši filtere').click();
     assert.equal(await cards.count(),10);
     await link('RASPITAJSE').click();
    }
   }
   if(js)await p.screenshot({path:__dirname+'/jobs-'+width+'.png'});
   step+=' detail';
   const previous=p.url(),name=await cards.locator('h3').innerText();
   await cards.locator('a').click();
   assert.notEqual(p.url(),previous);
   assert((await p.locator('body').textContent()).includes(name));
   await p.goBack();
   assert.equal(p.url(),previous);
   assert.equal(await cards.count(),1);
   await check();
   console.log('PASS',step);
   await p.context().close();
  }
  for(const [role,user] of [['employer','rs764e01'],['candidate','rs764c001']]){
   step=role;
   const {p,check,reset}=await open(1440,true);
   await p.goto(base);
   await p.getByRole('link',{name:'Prijavite se'}).click();
   const form=p.locator('form.login-form:visible').first();
   const pw=execFileSync('docker',['--context','desktop-linux','exec','rs2763-web-1','php','-r',
    'echo hash_hmac("sha256",$argv[1],json_decode(file_get_contents("/data/rs764.json"))->key);',user],{encoding:'utf8'});
   await form.locator('[name=username]').fill(user);
   await form.locator('[name=password]').fill(pw);
   await form.locator('[type=submit]').click();
   await p.locator('body.logged-in').waitFor();
   reset();
   await p.goto(base);
   await check();
   const links=p.locator('.account a');
   const names=await links.allInnerTexts();
   console.log(role,names);
   assert.deepEqual(names,[...(role==='employer'?['Objavi oglas','Prijave']:[]),'Poruke','Nalog','Odjava']);
   const routes=await links.evaluateAll(a=>a.map(n=>n.href));
   await p.getByRole('link',{name:'Poslovi',exact:true}).click();
   assert.deepEqual(await links.allInnerTexts(),names);
   await check();
   for(const [idx,route] of routes.entries()){
    step=role+' '+names[idx];
    assert.equal(new URL(route).origin,base);
    const response=await p.goto(route);
    console.log(step,response.status(),new URL(p.url()).pathname);
    assert(response.ok());
    if(names[idx]!=='Odjava')assert.equal(p.url(),route);
   }
   await p.context().close();
  }
 }finally{await b.close()}
})().catch(e=>{console.error(step,e.name,e.stack.split('\n').find(l=>l.includes('browser.cjs')));process.exitCode=1});
