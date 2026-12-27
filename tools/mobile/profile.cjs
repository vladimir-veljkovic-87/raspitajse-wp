const assert=require('node:assert/strict');
const fs=require('node:fs');
const {execFileSync}=require('node:child_process');
const throttle={offline:false,latency:150,downloadThroughput:200000,uploadThroughput:93750,connectionType:'cellular3g'};
const median=a=>a.slice().sort((x,y)=>x-y)[Math.floor(a.length/2)];

async function limit(page){
    const cdp=await page.context().newCDPSession(page);
    await cdp.send('Network.enable');
    await cdp.send('Network.setCacheDisabled',{cacheDisabled:true});
    await cdp.send('Emulation.setCPUThrottlingRate',{rate:4});
    await cdp.send('Network.emulateNetworkConditions',throttle);
    page.setDefaultTimeout(90000);
    return cdp;
}

async function calibration(open,base){
    const p=await open(390);
    const cpu=async()=>p.evaluate(()=>{
        const start=performance.now();
        let x=1;
        for(let i=1;i<3000000;i++) x=Math.sin(x+i);
        window.benchmark=x;
        return performance.now()-start;
    });
    const times=async()=>median([await cpu(),await cpu(),await cpu()]);
    await cpu();
    const normal=await times();
    await limit(p);
    const ratio=await times()/normal;
    await p.goto(base+'/blank');
    const timing=await p.evaluate(async()=>{
        const test=async opts=>{
            const start=performance.now();
            const r=await fetch('/calibrate',opts);
            await r.arrayBuffer();
            return Math.round(performance.now()-start);
        };
        return [await test({method:'POST'}),await test({}),await test({method:'POST',body:new Uint8Array(93750)})];
    });
    console.log('calibration',ratio,timing);
    assert(ratio>2 && timing[0]>=125 && timing[1]>=950 && timing[2]>=950);
    await p.context().close();
    return {cpuRatio:ratio,latencyDownloadUploadMs:timing};
}
function observers(){
    const label=e=>e?.tagName+'.'+String(e?.className||'').split(' ').slice(0,2).join('.').slice(0,60);
    const m=window.measurement={cls:0,shifts:[]};
    new PerformanceObserver(l=>{
        for(const e of l.getEntries()){m.lcp=e.startTime;m.element=label(e.element);}
    }).observe({type:'largest-contentful-paint',buffered:true});
    let start=-Infinity,last=-Infinity,total=0;
    new PerformanceObserver(l=>{
        for(const e of l.getEntries()){
            if(e.hadRecentInput) continue;
            if(e.startTime-last>=1000||e.startTime-start>=5000){start=e.startTime;total=0;}
            last=e.startTime;
            total+=e.value;
            m.cls=Math.max(m.cls,total);
            if(e.value>.001) m.shifts.push([e.value,...e.sources.map(s=>[label(s.node),s.previousRect.y,s.currentRect.y])]);
        }
    }).observe({type:'layout-shift',buffered:true});
    const filtered=new URLSearchParams(location.search).has('filter-title');
    const expected=filtered?'Inženjer Beograd 0 ':'Projektant Novi Sad 9 ';
    const stamp=()=>Math.round(performance.now());
    document.addEventListener('click',e=>{
        if(e.isTrusted && e.target.closest('.rs-filter-open')) m.tap??=stamp();
    },true);
    document.addEventListener('focusin',e=>{
        if(m.tap && e.target.matches('dialog[open] [name="filter-title"]') &&
            e.target.checkVisibility({visibilityProperty:true,opacityProperty:true})) m.open??=stamp();
    });
    document.addEventListener('input',e=>{
        if(e.isTrusted && m.open && e.target.matches('dialog[open] [name="filter-title"]')) m.input??=stamp();
    });
    let previous=false;
    requestAnimationFrame(function visible(){
        const now=Math.round(performance.now());
        const titles=document.querySelectorAll('.job-title a');
        const title=titles[0];
        const cover=document.querySelector('.apus-page-loading');
        const shown=e=>e?.checkVisibility({opacityProperty:true,visibilityProperty:true});
        const covered=shown(cover);
        if(covered) m.cover=true;
        const button=document.querySelector('.rs-filter-open');
        if(button) m.controls??=now;
        if(!covered && shown(button)){
            const b=button.getBoundingClientRect();
            if(button.contains(document.elementFromPoint(b.x+b.width/2,b.y+b.height/2))) m.available??=now;
        }
        let hit=false;
        if(titles.length===(filtered?1:10) && title.textContent.trim().startsWith(expected) && shown(title)){
            const r=title.getClientRects()[0];
            if(r && r.width && r.height && r.top>=0 && r.bottom<=innerHeight){
                m.ready??=now;
                hit=!covered && title.contains(document.elementFromPoint(r.x+r.width/2,r.y+r.height/2));
            }
        }
        if(hit && previous) m.visible??=now;
        previous=hit;
        if(!m.visible || !m.available) requestAnimationFrame(visible);
    });
}
async function interact(open,url,version){
    const p=await open(390,true);
    const errors=[];
    p.on('pageerror',e=>errors.push(e.name));
    await limit(p);
    await p.addInitScript(observers);
    await p.goto(url,{waitUntil:'commit'});
    await p.waitForFunction(()=>measurement.visible && measurement.available);
    await p.getByRole('button',{name:'Filteri',exact:true}).tap();
    const search=p.getByRole('dialog',{name:'Filteri'}).getByRole('textbox',{name:'Pretraga oglasa'});
    assert(await search.evaluate(e=>e===document.activeElement));
    await p.keyboard.press('End');
    await p.keyboard.type('x');
    const value=await search.inputValue();
    assert(value.endsWith('x'));
    await p.waitForLoadState('load');
    await p.waitForFunction(()=>document.querySelector('.jobs-ordering .select2-container'));
    assert.equal(await search.inputValue(),value);
    assert(await search.evaluate(e=>e===document.activeElement));
    const times=await p.evaluate(()=>{
        const {visible,controls,available,tap,open,input}=measurement;
        const nav=performance.getEntriesByType('navigation')[0];
        return {visible,controls,available,tap,open,input,gap:open-visible,dom:Math.round(nav.domContentLoadedEventEnd)};
    });
    console.log('interaction',JSON.stringify(times));
    assert(times.tap>=times.visible && times.open>=times.tap && times.input>=times.open);
    if(version==='after') assert(times.input<times.dom);
    assert.deepEqual(errors,[]);
    await p.context().close();
    return times;
}

module.exports=async function profile(open,base,list,out){
    const calibrationResult=await calibration(open,base);
    for(const version of ['before','after']){
        execFileSync('docker',['exec',process.env.RS_CONTAINER,'bash','tools/mobile/version.sh',version]);
        const warm=await open(390);
        await warm.goto(list);
        await warm.context().close();
        const result={calibrationResult};
        for(const [kind,url] of Object.entries({list})){
            const samples=[];
            for(let i=0;i<5;i++){
                const p=await open(390,true);
                const cdp=await limit(p);
                await p.addInitScript(observers);
                const local=new Map(),failures=[],errors=[];
                cdp.on('Network.responseReceived',e=>{
                    if(e.response.url.startsWith(base+'/')){
                        const path=new URL(e.response.url).pathname;
                        if(e.response.status>=400) failures.push(path.split('/').pop());
                        local.set(e.requestId,{name:path.split('/').pop()||'HTML',type:e.type,bytes:0});
                    }
                });
                cdp.on('Network.loadingFinished',e=>{if(local.has(e.requestId))local.get(e.requestId).bytes=e.encodedDataLength;});
                p.on('requestfailed',r=>{if(r.url().startsWith(base+'/'))failures.push(r.failure().errorText);});
                p.on('pageerror',e=>errors.push(e.name));
                p.on('console',e=>{if(e.type()==='error'&&!e.text().startsWith('Failed to load resource'))errors.push('console');});
                await p.goto(url);
                await p.waitForTimeout(2000);
                const stats=await p.evaluate(()=>{
                    const nav=performance.getEntriesByType('navigation')[0];
                    const resources=performance.getEntriesByType('resource');
                    const img=document.querySelector('.employer-logo img');
                    return {...window.measurement,ttfb:Math.round(nav.responseStart),
                        blocking:resources.filter(e=>e.renderBlockingStatus==='blocking').length,
                        logo:img?[img.naturalWidth,img.width,img.height,img.loading]:null,
                        preload:!!document.querySelector('link[rel="preload"][href*="candidate-bg-header.jpg"]'),
                        filter:document.querySelector('.rs-filter-open')?.offsetHeight};
                });
                stats.cover=await p.locator('.apus-page-loading').count();
                const assets=[...local.values()].sort((a,b)=>b.bytes-a.bytes);
                Object.assign(stats,{requests:assets.length,bytes:assets.reduce((t,r)=>t+r.bytes,0),top:assets.slice(0,8),failures,errors});
                console.log(version,kind,i,JSON.stringify(i? [stats.lcp,stats.cls,stats.ttfb,stats.requests,stats.bytes]:stats));
                assert(stats.lcp>0 && stats.ttfb>=120 && stats.logo?.[0]>0);
                if(!i)await p.screenshot({path:out+'/'+version+'-'+kind+'.png'});
                if(kind==='list'){
                    await p.locator('.rs-filter-open').tap();
                    const dialog=p.locator('dialog.rs-job-filters');
                    await dialog.getByRole('textbox',{name:'Pretraga oglasa'}).fill('Inženjer');
                    await dialog.locator('#filter-location-beograd').press('Space');
                    await p.evaluate(()=>document.querySelector('dialog.rs-job-filters form').addEventListener('submit',()=>{
                        sessionStorage.started=performance.timeOrigin+performance.now();
                    },true));
                    local.clear();
                    await Promise.all([p.waitForNavigation(),dialog.locator('form button').tap()]);
                    await p.waitForFunction(()=>measurement.visible && measurement.controls,null,{timeout:12000});
                    await p.waitForTimeout(2000);
                    assert.equal(await p.locator('.job-title a').count(),1);
                    const f=stats.filtered=await p.evaluate(()=>{
                        const n=performance.getEntriesByType('navigation')[0];
                        const start=Number(sessionStorage.started)-performance.timeOrigin;
                        const ms=Math.round;
                        const resources=performance.getEntriesByType('resource');
                        return {...measurement,filterMs:ms(measurement.visible-start),
                            pre:ms(n.requestStart-start),wait:ms(n.responseStart-n.requestStart),
                            transfer:ms(n.responseEnd-n.responseStart),render:ms(measurement.visible-n.responseEnd),
                            ttfb:ms(n.responseStart),dom:ms(n.domContentLoadedEventEnd),load:ms(n.loadEventEnd),
                            cached:resources.filter(r=>r.transferSize===0 && r.decodedBodySize>0).length};
                    });
                    f.requests=local.size;
                    f.bytes=[...local.values()].reduce((t,r)=>t+r.bytes,0);
                    console.log('filter',JSON.stringify(f));
                    assert(f.filterMs>0 && f.lcp>0 && stats.cover===(version==='before'?1:0));
                    assert(!f.cover);
                    if(!i)await p.screenshot({path:out+'/'+version+'-filtered.png'});
                }
                if(kind==='list') assert.equal(stats.filter,50);
                assert(!stats.preload);
                assert.deepEqual(failures,[]);
                assert.deepEqual(errors,[]);
                const filteredUrl=p.url();
                await p.context().close();
                stats.interaction=await interact(open,list,version);
                stats.filtered.interaction=await interact(open,filteredUrl,version);
                samples.push(stats);
            }
            result[kind]=samples;
            fs.writeFileSync(out+'/'+version+'.json',JSON.stringify(result,null,2));
        }
    }
};
