const assert=require('node:assert/strict');

module.exports=async function history(open,list,out){
    const native=await open(390,true);
    await native.goto(list+'&fixture-native=1');
    assert.equal(await native.locator('.rs-filter-open,dialog.rs-job-filters').count(),0);
    assert.equal(await native.locator('form.filter-job-form').count(),1);
    await native.locator('.mobile-sidebar-btn').tap();
    const field=native.locator('.sidebar-left.active [name="filter-title"]');
    await field.tap();
    await native.keyboard.type('test');
    assert.equal(await field.inputValue(),'test');
    await native.screenshot({path:out+'/native.png'});
    await native.context().close();
    console.log('PASS native fullwidth sidebar');
    for(const width of [390,1440]){
        const touch=width===390;
        const p=await open(width,touch);
        let requests=0;
        p.on('request',r=>{if(r.isNavigationRequest() && r.frame()===p.mainFrame()) requests++;});
        p.setDefaultTimeout(12000);
        const dialog=p.locator('dialog.rs-job-filters');
        const search=dialog.getByRole('textbox',{name:'Pretraga oglasa'});
        const region=dialog.locator('#filter-location-beograd');
        const activate=async el=>{
            if(touch) return el.tap();
            await el.focus();
            await p.keyboard.press('Enter');
        };
        async function show(){
            await activate(p.locator('.rs-filter-open'));
            await search.waitFor();
            assert(await search.evaluate(e=>document.activeElement===e));
        }
        async function apply(text,beograd){
            const before=requests;
            await show();
            if(touch) await search.fill(text);
            else {
                await p.keyboard.press('Control+a');
                await p.keyboard.insertText(text);
            }
            if(await region.isChecked()!==beograd){
                if(touch) await dialog.locator('label[for="filter-location-beograd"]').first().tap();
                else {
                    await p.keyboard.press('Tab');
                    assert(await region.evaluate(e=>document.activeElement===e));
                    await p.keyboard.press('Space');
                }
                assert.equal(await region.isChecked(),beograd);
            }
            await Promise.all([p.waitForNavigation(),activate(dialog.locator('form button'))]);
            assert.equal(requests,before+1);
            assert.equal(new URL(p.url()).searchParams.get('filter-title'),text);
            assert.equal(await p.locator('.apus-page-loading').count(),0);
        }
        async function expectJobs(ids){
            await p.locator('.rs-filter-open').waitFor();
            const titles=p.locator('.job-title a');
            const actual=await titles.allTextContents();
            const expected=ids.map(i=>(i<2?'Inženjer':'Projektant')+' '+(i%2?'Novi Sad':'Beograd')+' '+i+' '+'Razvoj'.repeat(12));
            assert.deepEqual(actual.map(t=>t.trim()).sort(),expected.sort());
            assert.equal(await p.locator('.job-title a[href]:visible').count(),ids.length);
        }
        await p.goto(list);
        await apply('Inženjer',false);
        await expectJobs([0,1]);
        const both=p.url();
        await apply('Inženjer',true);
        await expectJobs([0]);
        const one=p.url();
        await p.reload();
        await expectJobs([0]);
        await apply('Projektant',true);
        await expectJobs([2,4,6,8]);
        await p.screenshot({path:out+'/location-'+width+'.png'});
        await p.goBack();
        assert.equal(p.url(),one);
        await expectJobs([0]);
        await p.goBack();
        assert.equal(p.url(),both);
        await expectJobs([0,1]);
        await show();
        await Promise.all([p.waitForNavigation(),activate(dialog.getByText('Poništi filtere'))]);
        await expectJobs([0,1,2,3,4,5,6,7,8,9]);
        assert(!new URL(p.url()).search.includes('filter-'));
        await p.goto(one+'&filter-orderby=oldest');
        await expectJobs([0]);
        assert.equal(await p.locator('.jobs-ordering select.orderby').inputValue(),'oldest');
        console.log('PASS filter history',width);
        await p.context().close();
    }
};
