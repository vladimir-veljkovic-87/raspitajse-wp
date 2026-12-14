module.exports=async function measure(open,list,detail){
    for(const [name,url] of Object.entries({list,detail})){
        const samples=[];
        for(let n=0;n<3;n++){
            const p=await open(390);
            await p.addInitScript(()=>{
                const supported=PerformanceObserver.supportedEntryTypes;
                window.metrics={lcp:null,cls:null};
                if(supported.includes('largest-contentful-paint')){
                    new PerformanceObserver(entries=>{
                        window.metrics.lcp=entries.getEntries().at(-1).startTime;
                    }).observe({type:'largest-contentful-paint',buffered:true});
                }
                if(supported.includes('layout-shift')){
                    window.metrics.cls=0;
                    let start=-Infinity,last=-Infinity,sum=0;
                    new PerformanceObserver(entries=>{
                        for(const e of entries.getEntries()){
                            if(e.hadRecentInput) continue;
                            if(e.startTime-last>=1000||e.startTime-start>=5000){start=e.startTime;sum=0;}
                            last=e.startTime;
                            sum+=e.value;
                            window.metrics.cls=Math.max(window.metrics.cls,sum);
                        }
                    }).observe({type:'layout-shift',buffered:true});
                }
            });
            await p.goto(url);
            await p.waitForTimeout(2500);
            samples.push(await p.evaluate(()=>window.metrics));
            await p.context().close();
        }
        const median=k=>samples.some(x=>x[k]===null)?'NOT_MEASURED':samples.map(x=>x[k]).sort((a,b)=>a-b)[1];
        console.log(name,JSON.stringify(samples),'median',median('lcp'),median('cls'));
    }
};
