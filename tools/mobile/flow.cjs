const assert=require('node:assert/strict');
const {createHash}=require('node:crypto');
module.exports=async function test(open,list,base,out,detail) {
    const candidates={};
    const widths=process.env.RS_PLAN!=='basic'?[390,1440]:[360,390,768,1440];
    async function fit(p){
        await p.waitForTimeout(400);
        assert(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
    }
    for(const w of widths){
        const p=await open(w,w===390);
        console.log('width',w);
        const actor=w===390?1:w===1440?2:0;
        if(actor) await p.goto(base+'/session?actor='+actor);
        await p.goto(list);
        const button=p.locator('.rs-filter-open'), dialog=p.locator('dialog.rs-job-filters');
        await button.waitFor();
        assert.equal(await p.locator('form.filter-job-form').count(),1);
        assert.equal(await button.count(),1);
        await fit(p);
        await button.focus();
        await p.keyboard.press('Enter');
        await dialog.waitFor();
        const search=dialog.getByRole('textbox',{name:'Pretraga oglasa'});
        assert(await search.evaluate(el=>el===document.activeElement&&getComputedStyle(el).outlineStyle!=='none'));
        assert.equal(await dialog.getByRole('group',{name:'Lokacija'}).count(),1);
        const location=dialog.getByRole('checkbox',{name:/Beograd/});
        await p.keyboard.press('Tab');
        assert(await location.evaluate(el=>el===document.activeElement));
        await p.keyboard.press('Shift+Tab');
        assert(await search.evaluate(el=>el===document.activeElement));
        await p.keyboard.press('Escape');
        assert(await button.evaluate(el=>el===document.activeElement));
        await p.mouse.wheel(0,450);
        await p.waitForTimeout(400);
        assert(await p.evaluate(()=>scrollY>0));
        const submit=async()=>{
            await Promise.all([p.waitForNavigation(),dialog.locator('form button').click()]);
        };
        await button.click();
        await search.fill('ZZnoresults');
        await submit();
        assert.equal(await p.locator('#error-page').count(),0);
        const titles=p.locator('.job-title a');
        assert.equal(await titles.count(),0);
        await button.click();
        await dialog.locator('a').filter({hasText:'Poništi filtere'}).click();
        await p.waitForLoadState();
        assert.equal(await titles.count(),10);
        await button.click();
        await search.fill('Inženjer');
        await p.keyboard.press('Tab');
        const region = dialog.locator('#filter-location-beograd');
        assert(await region.evaluate(el=>el===document.activeElement));
        await p.keyboard.press('Space');
        assert(await region.isChecked());
        await p.waitForTimeout(400);
        if(w===390) await p.screenshot({path:out+'/filters.png'});
        await submit();
        assert.equal(await titles.count(),1);
        assert.match(await titles.first().innerText(),/Inženjer Beograd/);
        await titles.first().focus();
        await p.keyboard.press('Enter');
        await p.locator('.job-detail-title').waitFor();
        await fit(p);
        const slug=new URL(p.url()).searchParams.get('job_listing');
        await p.screenshot({path:out+'/detail-'+w+'.png'});
        if(!actor){
            await p.locator('.btn-apply-job-internal-required').first().click();
            await p.locator('#wp-job-board-pro-popup-message').waitFor();
            assert.equal(await p.locator('.job-apply-internal-form:visible').count(),0);
        }else{
            const apply=p.locator('.btn-apply-job-internal').first();
            await apply.focus();
            await p.keyboard.press('Enter');
            const form=p.locator('.mfp-content form.job-apply-internal-form');
            await form.waitFor();
            await p.keyboard.press('Escape');
            await form.waitFor({state:'hidden'});
            assert(await apply.evaluate(el=>document.activeElement===el));
            await apply.click();
            const file=form.getByLabel('Priloži CV');
            await p.waitForTimeout(500); // Let Magnific Popup finish its opening focus change.
            assert(await file.evaluate(el=>el.getClientRects().length>0));
            await file.focus();
            assert(await file.evaluate(el=>el===document.activeElement &&
                getComputedStyle(el.closest('.upload-file-btn-wrapper')).outlineStyle!=='none'));
            const [chooser]=await Promise.all([p.waitForEvent('filechooser'),file.press('Enter')]);
            await chooser.setFiles({name:'invalid.txt',mimeType:'text/plain',buffer:Buffer.from('invalid')});
            await form.locator('[role=alert]').waitFor();
            assert(await form.locator('[role=alert]').innerText());
            await fit(p);
            await p.screenshot({path:out+'/error-'+w+'.png'});
            const pdf=Buffer.from('%PDF-1.4\n% fixture '+w+'\n%%EOF\n');
            const check=()=>p.evaluate(async url=>(await fetch(url)).json(),'/verify?job='+slug+'&digest='+createHash('sha256').update(pdf).digest('hex'));
            assert.equal((await check()).count,0);
            await file.setInputFiles({name:'fixture.pdf',mimeType:'application/pdf',buffer:pdf});
            await form.getByLabel('Poruka').fill('Test');
            await form.locator('button').click();
            await form.locator('.alert-info').waitFor();
            assert.deepEqual(await check(),{count:1,bound:true});
            await p.screenshot({path:out+'/applied-'+w+'.png'});
        }
        console.log('PASS',w,actor?'candidate':'guest');
        if(actor) candidates[actor]=p; else await p.context().close();
    }
    return candidates;
}
