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
    if(location.search.includes('filter-title')) requestAnimationFrame(function visible(){
        const title=document.querySelector('.job-title a');
        const cover=document.querySelector('.apus-page-loading');
        if(!title || !title.checkVisibility() || (cover && cover.checkVisibility({opacityProperty:true}))){
            requestAnimationFrame(visible);
            return;
        }
        requestAnimationFrame(()=>{m.results=performance.timeOrigin+performance.now();});
    });
}
module.exports=async function profile(open,base,list,out){
    const calibrationResult=await calibration(open,base);
    for(const version of ['before','after']){
        execFileSync('docker',['exec',process.env.RS_CONTAINER,'bash','tools/mobile/version.sh',version]);
        const warm=await open(390);
        await warm.goto(list);
        const detail=await warm.locator('.job-title a').first().getAttribute('href');
        await warm.goto(detail);
        await warm.context().close();
        const result={calibrationResult};
        for(const [kind,url] of Object.entries({list,detail})){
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
                        reserved:getComputedStyle(document.querySelector('#main-content')||document.body,'::before').height,
                        preload:!!document.querySelector('link[rel="preload"][href*="candidate-bg-header.jpg"]'),
                        filter:document.querySelector('.rs-filter-open')?.offsetHeight};
                });
                delete stats.results;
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
                    await Promise.all([p.waitForNavigation(),dialog.locator('form button').tap()]);
                    await p.waitForFunction(()=>window.measurement.results>0);
                    assert.equal(await p.locator('.job-title a').count(),1);
                    stats.filterMs=await p.evaluate(()=>Math.round(measurement.results-Number(sessionStorage.started)));
                    assert(stats.filterMs>0);
                    console.log('filter',stats.filterMs);
                }
                if(kind==='list') assert.equal(stats.reserved==='50px',version==='after');
                assert.equal(stats.preload,version==='after' && kind==='detail');
                assert.deepEqual(failures,[]);
                assert.deepEqual(errors,[]);
                samples.push(stats);
                await p.context().close();
            }
            result[kind]=samples;
            fs.writeFileSync(out+'/'+version+'.json',JSON.stringify(result,null,2));
        }
    }
};
