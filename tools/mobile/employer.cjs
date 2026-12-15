const assert=require('node:assert/strict');
const fs=require('node:fs');
const hash=b=>require('node:crypto').createHash('sha256').update(b).digest('hex');
module.exports=async function test(open,base,out,candidates) {
    const guest=await open(390), other=await open(390);
    await other.goto(base+'/session?actor=3');
    const nonApplicant=await open(390);
    await nonApplicant.goto(base+'/session?actor=5');
    const counts=async()=> (await guest.request.get(base+'/counts')).json();
    async function check(threads,messages){
        const state=await counts();
        console.log('contact',state.threads,state.messages,state.notices,state.mail,state.quota);
        assert.deepEqual([state.threads,state.messages,state.quota],[threads,messages,0]);
    }
    await check(0,0);
    const owner=await open(390);
    await owner.goto(base+'/session?actor=4');
    await owner.goto(base+'/?pagename=prijave');
    assert.equal(await owner.locator('.rs-review').count(),2);
    assert.equal(await owner.locator('.rs-compose').count(),2);
    await owner.context().close();
    const fixture=op=>require('node:child_process').execFileSync('docker',['exec','-e','RS2715_DISPOSABLE=yes','-e','WP_ENVIRONMENT_TYPE=local',
        '-e','RS2715_DB=rs2715',process.env.RS_CONTAINER,'php','-d','sendmail_path=/bin/false','tools/mobile/site.php',op],{stdio:'ignore'});
    const plan=process.env.RS_PLAN||'basic';
    const extended=['platinum','diamond-extended'].includes(plan);
    fixture(plan);
    let direct;
    const step=plan==='basic'?8:4;
    const recipients={};
    for(const w of [360,768,390,1440]){
        const i=w===1440?2:1, full=w===390||w===1440;
        const p=await open(w,w===390);
        const shot=(name,page=p)=>page.screenshot({path:out+'/'+name+'-'+w+'.png'});
        const fit=async page=>{
            await page.waitForTimeout(450);
            assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
        };
        const go=async el=>{
            await el.waitFor({state:'visible'});
            await el.scrollIntoViewIfNeeded();
            assert(await el.evaluate(e=>e.getBoundingClientRect().left>=0&&e.getBoundingClientRect().right<=innerWidth+1));
            if(w===390) return el.tap();
            await el.focus();
            await el.press('Enter');
        };
        const nav=name=>go(p.locator('nav a[href="/?pagename='+name+'"]'));
        async function download(page,link,expected){
            const url=await link.getAttribute('href');
            assert(url.startsWith(base+'/'));
            const [file]=await Promise.all([page.waitForEvent('download'),go(link)]);
            assert.equal(hash(fs.readFileSync(await file.path())),hash(expected));
            for(const denied of [guest,other]){
                const res=await denied.request.get(url,{maxRedirects:0});
                assert.equal(res.status(),403);
            }
        }
        console.log('employer',w);
        try {
            await p.goto(base+'/session?actor=4');
            await p.goto(base+'/?pagename=user-dashboard');
            await fit(p);
            await nav('prijave');
            await p.waitForURL(base+'/?pagename=prijave',{waitUntil:'load',timeout:15000});
            await fit(p);
            if(w===360){
                for(const index of [1,2]){
                    recipients[index]=await p.locator('.rs-review').filter({hasText:'Kandidat '+index})
                        .locator('input[name=recipient]').inputValue();
                }
                assert(recipients[1]!==recipients[2]);
            }
            const card=p.locator('.rs-review').filter({hasText:'Kandidat '+i});
            const button=card.locator('.rs-review-open');
            if(full){
                const signed=await card.locator('.rs-compose form').evaluate(f=>Object.fromEntries(new FormData(f)));
                signed.subject='Denied';
                signed.message='Denied';
                const ajax=base+'/wp-admin/admin-ajax.php';
                const before=await counts();
                assert.equal((await p.request.post(ajax,{form:{...signed,recipient:String(before.unrelated)}})).status(),403);
                assert.deepEqual(await counts(),before);
            }
            await button.scrollIntoViewIfNeeded();
            await shot('applications');
            await go(button);
            const dialog=card.locator('dialog');
            await dialog.waitFor();
            assert.match(await dialog.innerText(),/Inženjer Beograd 0/);
            assert.match(await dialog.innerText(),/Test\b/);
            assert(await dialog.evaluate(e=>e.scrollWidth<=e.clientWidth));
            await shot('review');
            const compose=dialog.locator('.rs-compose');
            await go(compose.locator('summary'));
            await compose.locator('textarea').waitFor();
            assert(await dialog.evaluate(e=>e.scrollWidth<=e.clientWidth));
            if(full){
                await download(p,dialog.locator('a'),Buffer.from('%PDF-1.4\n% fixture '+w+'\n%%EOF\n'));
                console.log('CV digest and denials PASS');
                const c=candidates[i], outsider=candidates[3-i];
                const first='Pozdrav '+i, reply='Hvala '+i;
                await compose.locator('[name=subject]').fill('Razgovor '+i);
                await compose.locator('textarea').fill(first);
                await compose.locator('button').scrollIntoViewIfNeeded();
                await shot('compose');
                const data=await compose.locator('form').evaluate(f=>Object.fromEntries(new FormData(f)));
                const before=await counts();
                const ajax=base+'/wp-admin/admin-ajax.php';
                direct={...data,recipient:String(before.unrelated)};
                delete direct.rs_application;
                delete direct.rs_binding;
                if(!extended) assert.equal((await p.request.post(ajax,{form:direct})).status(),403);
                for(const field of ['rs_binding','wp-private-message-send-message-nonce']){
                    assert.equal((await p.request.post(ajax,{form:{...data,[field]:'invalid'}})).status(),403);
                }
                fixture('close'+i);
                assert.equal((await p.request.post(ajax,{form:data})).status(),403);
                fixture('restore'+i);
                for(const denied of [guest,other,outsider,nonApplicant,p]){
                    const form=denied===p?{...data,recipient:recipients[3-i]}:data;
                    assert.equal((await denied.request.post(ajax,{form})).status(),403);
                }
                assert.deepEqual(await counts(),before);
                await go(compose.locator('button'));
                await compose.locator('.alert-info').waitFor();
                await check(i,(i-1)*step+1);
                const sent=await counts();
                const replay=await p.request.post(ajax,{form:data});
                assert.equal((await replay.json()).status,false);
                assert.deepEqual(await counts(),sent);
                await c.goto(base+'/?pagename=poruke');
                const replies=c.locator('.list-replies');
                await replies.getByText(first,{exact:true}).waitFor();
                await c.locator('.reply-message-form textarea').fill(reply);
                await go(c.locator('.reply-message-btn'));
                await replies.getByText(reply,{exact:true}).waitFor();
                await shot('answer',c);
                await check(i,(i-1)*step+2);
            } else {
                await compose.locator('textarea').focus();
                assert(await compose.locator('textarea').evaluate(el=>el===document.activeElement));
            }
            if(w===390) await go(dialog.locator('form[method=dialog] button')); else await p.keyboard.press('Escape');
            await dialog.waitFor({state:'hidden'});
            assert(await button.evaluate(e=>e===document.activeElement));
            if(!full) continue;
            const job=await p.locator('.job-applicants').filter({has:card}).locator('.total-applicants').getAttribute('data-job_id');
            assert.match(job,/^\d+$/);
            for(const denied of [guest,other]){
                await denied.goto(base+'/?pagename=prijave&job_id='+job);
                assert.equal(await denied.locator('.rs-review,.job-applicant-wrapper').count(),0);
                assert(!(await denied.content()).includes('Kandidat '+i));
            }
            await p.reload();
            await fit(p);
            await go(button);
            assert.equal(await compose.count(),0);
            await go(dialog.locator('.rs-thread'));
            await p.waitForURL(url=>url.searchParams.has('id'),{waitUntil:'load',timeout:15000});
            await fit(p);
            await p.locator('.list-replies').getByText('Hvala '+i,{exact:true}).waitFor();
            await shot('reopened');
            const toggle=p.locator('.toggle-message-btn');
            if(await toggle.isVisible()) await go(toggle);
            const thread=p.locator('a.message-item').filter({hasText:'Razgovor '+i});
            await go(thread);
            const id=await thread.getAttribute('data-id');
            await p.locator('.list-replies').getByText('Hvala '+i,{exact:true}).waitFor();
            await p.reload();
            await fit(p);
            await p.locator('.list-replies').getByText('Hvala '+i,{exact:true}).waitFor();
            await check(i,(i-1)*step+2);
            const form=p.locator('.reply-message-form');
            await p.locator('.reply-message-form input[name=parent][value="'+id+'"]').waitFor({state:'attached'});
            await p.waitForTimeout(450);
            const file=form.locator('input[type=file]');
            await file.setInputFiles({name:'invalid.txt',mimeType:'text/plain',buffer:Buffer.from('test')});
            await form.locator('[role=alert]').waitFor();
            assert.match(await form.locator('[role=alert]').innerText(),/PDF/i);
            await form.locator('[role=alert]').scrollIntoViewIfNeeded();
            await shot('error');
            const buf=Buffer.from('%PDF-1.4\n% reply '+w+'\n%%EOF\n');
            await file.setInputFiles({name:'reply.pdf',mimeType:'application/pdf',buffer:buf});
            const a='Prilog '+w,b='Odgovor '+w;
            const row=(page,text)=>page.locator('.list-replies li').filter({hasText:text});
            for(const text of [a,b]){
                await form.locator('textarea').fill(text);
                await go(form.locator('button[type=submit]'));
                await row(p,text).waitFor();
                assert.equal(await file.evaluate(e=>e.files.length),0);
                await check(i,(i-1)*step+(text===a?3:4));
            }
            await fit(p);
            const c=candidates[i];
            await c.goto(base+'/?pagename=poruke');
            await fit(c);
            await row(c,b).waitFor();
            for(const text of [a,b]) assert.equal(await row(c,text).count(),1);
            assert.equal(await row(c,b).locator('a').count(),0);
            await row(c,a).scrollIntoViewIfNeeded();
            await shot('received',c);
            await download(c,row(c,a).locator('a'),buf);
            const stable=await counts();
            for(const denied of [guest,other,candidates[3-i],nonApplicant]){
                await denied.goto(base+'/?pagename=poruke&id='+id);
                assert(!(await denied.content()).includes(a));
                assert(!(await denied.content()).includes('Pozdrav '+i));
                assert(!(await denied.content()).includes('Hvala '+i));
                assert.equal(await denied.locator('.message-item[data-id="'+id+'"]').count(),0);
                const res=await denied.request.post(base+'/wp-admin/admin-ajax.php',{form:{action:'wp_private_message_choose_message',message_id:id}});
                assert.equal(res.status(),403);
            }
            assert.deepEqual(await counts(),stable);
            await check(i,(i-1)*step+4);
            let total=(i-1)*step+4;
            for(const kind of (plan==='basic'?['none','job','contact','expired']:[])){
                fixture(kind);
                await p.reload();
                await fit(p);
                const text='Nastavak '+kind+' '+w;
                await form.locator('textarea').fill(text);
                await go(form.locator('button[type=submit]'));
                await row(p,text).waitFor();
                await check(i,++total);
                await c.reload();
                await row(c,text).waitFor();
                console.log('PASS existing reply',kind,w);
            }
            if(plan==='basic') fixture(plan);
            if(i===2){
                const before=await counts();
                const response=await p.request.post(base+'/wp-admin/admin-ajax.php',{form:direct});
                if(extended){
                    assert.equal(response.status(),200);
                    assert.equal((await response.json()).status,true);
                    await check(3,step*2+1);
                    await nonApplicant.goto(base+'/?pagename=poruke');
                    await nonApplicant.locator('.list-replies').getByText(direct.message,{exact:true}).waitFor();
                } else {
                    assert.equal(response.status(),403);
                    assert.deepEqual(await counts(),before);
                }
                console.log('PASS independent contact',plan,extended);
            }
            console.log('PASS messages, attachment digest and denials',w);
        } catch(e){await p.screenshot({path:out+'/debug.png'});throw e;}
        finally {await p.context().close();}
    }
}
