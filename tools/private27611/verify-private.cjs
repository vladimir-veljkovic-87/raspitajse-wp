const assert=require('node:assert/strict');
const {chromium}=require('playwright-core');
const origin='https://stage.raspitajse.com';
module.exports=async function verify(password, admin) {
 const browser=await chromium.launch({channel:'chrome',args:['--disable-background-networking','--no-proxy-server','--host-resolver-rules=MAP stage.raspitajse.com 92.113.18.194, MAP * ~NOTFOUND']});
 let step='start', outside=0;
 try{
  for(const width of [1440,390]){
   const ctx=await browser.newContext({viewport:{width,height:890},isMobile:width===390,hasTouch:width===390,
    httpCredentials:{origin,username:'preview',password},serviceWorkers:'block'});
   await ctx.route('**/*',route=>{
    if(new URL(route.request().url()).origin!==origin){outside++;return route.abort()}
    return route.continue();
   });
   const p=await ctx.newPage();
   p.setDefaultTimeout(14500);
   const go=async path=>{
    const r=await p.goto(origin+path,{waitUntil:'domcontentloaded'});
    console.log(step,width,r.status());
    assert.equal(r.status(),200);
    assert.equal(new URL(p.url()).origin,origin);
   };
   step='home';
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
   console.log('SEARCH_DETAIL_50',width);
   step='login';
   await go('/wp-login.php');
   await p.locator('#user_login').fill('operator');
   await p.locator('#user_pass').fill(admin);
   await p.locator('#wp-submit').click();
   step='dashboard';
   await p.locator('#dashboard-widgets').waitFor();
   assert.equal(new URL(p.url()).pathname,'/wp-admin/');
   step='logout';
   const href=await p.locator('#wp-admin-bar-logout a').getAttribute('href');
   assert.equal(new URL(href).origin,origin);
   await p.goto(href);
   await p.locator('#loginform').waitFor();
   await p.goto(origin+'/wp-admin/');
   await p.locator('#loginform').waitFor();
   assert.equal(new URL(p.url()).pathname,'/wp-login.php');
   console.log('ADMIN_LOGIN_DASHBOARD_LOGOUT',width);
   await ctx.close();
  }
  console.log('EXTERNAL_BLOCKED',outside);
  assert.equal(outside,0);
 }catch(e){console.log('FAIL_STAGE',step,e.name);throw e}
 finally{await browser.close()}
};
