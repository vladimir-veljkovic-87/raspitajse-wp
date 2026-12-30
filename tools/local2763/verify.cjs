const {chromium}=require('playwright-core'),assert=require('node:assert/strict'),{execFileSync}=require('child_process');
const base='http://127.0.0.1:8080', mail='http://127.0.0.1:8025';
let step='start';
(async()=>{
const browser=await chromium.launch({channel:'chrome',args:['--disable-background-networking','--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1']});
try{
 const ctx=await browser.newContext({serviceWorkers:'block'});
 await ctx.route('**/*',r=>[base,mail].includes(new URL(r.request().url()).origin)?r.continue():r.abort());
 const p=await ctx.newPage();p.setDefaultTimeout(12000);
 const goto=async path=>{step=path;const r=await p.goto(base+path);console.log(path,r.status());assert(r.ok())};
 await goto('/');
 await p.getByText('Ogledni oglas',{exact:true}).first().click();
 await p.getByText('Projektant u Beogradu',{exact:true}).first().waitFor();
 console.log('PASS job');
 const passwords=JSON.parse(execFileSync('docker',['--context','desktop-linux','exec','rs2763-web-1','cat','/data/accounts'],{encoding:'utf8'}));
 await goto('/wp-login.php');
 await p.fill('#user_login','urednik');await p.fill('#user_pass',passwords[0]);await p.click('#wp-submit');
 step='admin';
 await goto('/wp-admin/');await p.locator('#dashboard-widgets-wrap').waitFor();
 console.log('PASS admin',browser.version());
 if(process.argv[2]==='write'){
  await goto('/wp-admin/post-new.php?post_type=post');
  step='test content';
  const ok=await p.evaluate(async()=>{
    const data=await wp.apiFetch({path:'/wp/v2/posts',method:'POST',data:{title:'Lokalna provera 2763',status:'draft'}});
    const edit=await wp.apiFetch({path:'/wp/v2/posts/'+data.id,method:'POST',data:{title:'Sačuvano 2763'}});
    return edit.title.raw==='Sačuvano 2763';
  }); assert(ok);console.log('PASS edit');
 }
 if(['write','upload'].includes(process.argv[2])){
  await goto('/wp-admin/post-new.php?post_type=post');
  step='upload';
  const upload=await p.evaluate(async()=>{try{
    const form=new FormData();
    const canvas=document.createElement('canvas');
    form.append('file',await new Promise(resolve=>canvas.toBlob(resolve)),'slika2763.png');
    const media=await wp.apiFetch({path:'/wp/v2/media',method:'POST',body:form});
    return media.id>0 && (await fetch(media.source_url)).ok;
  }catch(e){return String(e.code||e.name).slice(0,50)}});console.log("upload",upload);assert.equal(upload,true);
 }
 await goto('/wp-admin/edit.php?post_status=draft');
 await p.getByText('Sačuvano 2763',{exact:true}).first().waitFor();
 await goto('/wp-admin/upload.php?mode=list');
 await p.getByText('lokalno2763',{exact:true}).first().waitFor();
 console.log('PASS saved post and media');
 step='mail';
 await p.goto(mail+'/');await p.getByText('Provera lokalne pošte',{exact:true}).waitFor();
 console.log('PASS WordPress mail');
 for(const [i,name] of [[1,'poslodavac'],[2,'kandidat']]){
  const c=await browser.newContext({serviceWorkers:'block'});
  await c.route('**/*',r=>new URL(r.request().url()).origin===base?r.continue():r.abort());
  const page=await c.newPage();page.setDefaultTimeout(9000);
  step=name;
  await page.goto(base+'/?pagename=pristup');
  const f=page.locator('form.login-form:visible').first();
  await f.locator('[name=username]').fill(name);await f.locator('[name=password]').fill(passwords[i]);
  await f.locator('[type=submit]').click();await page.locator('body.logged-in').waitFor();console.log('PASS',name);
 }
}finally{await browser.close()}
})().catch(e=>{console.error('FAIL',step,e.name,e.stack.match(/verify.cjs:\d+/)?.[0]);process.exitCode=1});
