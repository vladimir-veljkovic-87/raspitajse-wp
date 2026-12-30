const {chromium} = require('playwright-core');
const assert = require('node:assert/strict');
const base = 'http://127.0.0.1:8080';
(async () => {
  const browser = await chromium.launch({channel:'chrome',args:['--disable-background-networking','--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1']});
  try {
    for (const [device,width,height] of [['desktop',1440,970],['mobile',390,844]]) {
      const context = await browser.newContext({viewport:{width,height},isMobile:device==='mobile',
        hasTouch:device==='mobile',serviceWorkers:'block'});
      await context.route('**/*', r=>new URL(r.request().url()).origin===base?r.continue():r.abort());
      const p = await context.newPage();
      p.setDefaultTimeout(9000);
      const link = name=>p.getByRole('link',{name,exact:true}).first();
      const ids = ()=>p.locator('article[data-job]').evaluateAll(nodes=>nodes.map(n=>n.dataset.job));
      const submit = async()=> {
        await p.getByRole('button',{name:'Pretraži'}).click();
        await p.waitForLoadState();
        assert(!p.url().includes('strana='));
      };
      await p.goto(base);
      await link('Poslovi').click();
      await p.locator('article[data-job]').first().waitFor();
      console.log(device,p.url());
      const plain = await browser.newContext({javaScriptEnabled:false,viewport:{width,height}});
      await plain.route('**/*',r=>new URL(r.request().url()).origin===base?r.continue():r.abort());
      const nojs = await plain.newPage();
      await nojs.goto(p.url());
      await nojs.getByLabel('Naslov oglasa').fill('a');
      await nojs.getByRole('button',{name:'Pretraži'}).click();
      await nojs.getByText('Sledeća',{exact:true}).click({timeout:5000});
      assert.equal(await nojs.getByLabel('Naslov oglasa').inputValue(),'a');
      assert.equal(new URL(nojs.url()).searchParams.get('strana'),'2');
      await plain.close();
      assert.equal(await p.locator('h2 b').innerText(),'51');
      assert(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
      await p.screenshot({path:__dirname+'/'+device+'.png'});
      const first = await ids();
      assert.equal(first.length,10);
      await link('Sledeća').click();
      assert.equal(new Set(first.concat(await ids())).size,20);
      await p.goBack();
      assert.deepEqual(await ids(),first);
      await link('Sledeća').click();
      const title = p.getByLabel('Naslov oglasa');
      const city = p.getByLabel('Lokacija');
      await title.fill('Recepcioner');
      await submit();
      const reception = await ids();
      assert.equal(reception.length,2);
      await link('Obriši filtere').click();
      assert.equal(await title.inputValue(),'');
      await city.selectOption('rs764-split');
      await submit();
      const split = await ids();
      assert.equal(split.length,3);
      await title.fill('Recepcioner');
      await submit();
      const both = await ids();
      assert.equal(both.length,1);
      assert.deepEqual(both,reception.filter(id=>split.includes(id)));
      const previous = p.url();
      const detail = p.locator('article a').first();
      const name = await detail.locator('h3').innerText();
      await detail.click();
      assert.notEqual(p.url(),previous);
      assert((await p.locator('body').innerText()).includes(name));
      await p.goBack();
      assert.equal(p.url(),previous);
      assert.deepEqual(await ids(),both);
      assert.equal(await title.inputValue(),'Recepcioner');
      assert.equal(await city.inputValue(),'rs764-split');
      await title.fill('Nema2766');
      await submit();
      await p.getByText(/Nema oglasa za ovaj izbor/).waitFor();
      console.log('PASS',device,reception,split,both);
      await context.close();
    }
  } finally {await browser.close();}
})().catch(e=>{console.error(e.message.slice(0,800),e.stack.split('\n').find(l=>l.includes('browser.cjs')));process.exitCode=1});
