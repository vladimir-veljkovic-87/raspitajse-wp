const {chromium}=require('playwright-core'),assert=require('node:assert/strict'),{execFileSync}=require('node:child_process');
const base='http://127.0.0.1:8080';
let step='start';
async function main(){
 const browser=await chromium.launch({channel:'chrome',args:['--disable-background-networking','--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1']});
 try {
  console.log(browser.version());
  async function page(){
    const c=await browser.newContext({serviceWorkers:'block'});
    await c.route('**/*',r=>new URL(r.request().url()).origin===base?r.continue():r.abort());
    const p=await c.newPage();
    p.setDefaultTimeout(10000);
    p.on('pageerror',e=>console.log('JS',e.name));
    return p;
  }
  async function go(p,url){
    step=url.split('&id=')[0];
    assert((await p.goto(base+url)).ok());
  }
  const p=await page();
  await go(p,'/');
  console.log('home list links',await p.locator('a[href*="post_type=job_listing"]:not([href*="p="])').count());
  const list='/?post_type=job_listing';
  for(const q of ['','&filter-title=Recepcioner','&filter-location%5B%5D=rs764-split']){
    await go(p,list+q);
    const titles=await p.locator('.job-title a').allInnerTexts();
    console.log(step,titles.length,'search',await p.locator('[name="filter-title"]:visible').count(),'filters',await p.locator('[name*="filter-location"]').count());
    assert(titles.length>0);
    if(q)assert(titles.every(t=>t.includes(q.includes('title')?'Recepcioner':'Split')));
  }
  await go(p,list+'&filter-title=Recepcioner');
  await p.locator('.job-title a').filter({hasText:'Split'}).first().click();
  await p.getByText(/Demonstracioni oglas/).first().waitFor();
  console.log('PASS detail',p.url().replace(base,''));
  async function login(name){
    const a=await page();
    await go(a,'/?pagename=pristup');
    step='login';
    const f=a.locator('form.login-form:visible').first();
    const pw=execFileSync('docker',['--context','desktop-linux','exec','rs2763-web-1','php','-r',
    'echo hash_hmac("sha256",$argv[1],json_decode(file_get_contents("/data/rs764.json"))->key);',name],{encoding:'utf8'});
    await f.locator('[name=username]').fill(name);
    await f.locator('[name=password]').fill(pw);
    await f.locator('[type=submit]').click();
    await a.locator('body.logged-in').waitFor();
    return a;
  }
  const owner=await login('rs764e01'), candidate=await login('rs764c001'), other=await login('rs764e02');
  await go(owner,'/?pagename=prijave');
  await owner.locator('.rs-review-open').first().click();
  await owner.locator('dialog[open] .rs-thread').click();
  await owner.waitForURL(/id=\d+/);
  const mid=new URL(owner.url()).searchParams.get('id');
  console.log('PASS review');
  await go(candidate,'/?pagename=poruke');
  for(const a of [owner,candidate]){
    const l=a.locator('.list-replies');
    await l.getByText(/utorak u deset/).waitFor();
    assert.equal(await l.locator('li').count(),2);
    assert.equal(await a.locator('.message-item[data-id]').filter({hasText:'Dogovor o sezoni 1'}).getAttribute('data-id'),mid);
  }
  console.log('PASS both inboxes');
  await go(other,'/?pagename=prijave&job_id='+process.argv[2]);
  assert(!await other.locator('.rs-review-open').count());
  await go(other,'/?pagename=poruke&id='+mid);
  assert(!(await other.content()).includes('Dogovor o sezoni 1'));
  assert.equal(await other.locator('.reply-message-form [name=parent][value="'+mid+'"]').count(),0);
  console.log('PASS other employer denied');
 }finally{await browser.close()}
}
main().catch(e=>{console.log('FAIL',step,e.name,e.stack.match(/browser.cjs:\d+/)?.[0]);process.exitCode=1});
