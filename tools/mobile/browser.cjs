const {chromium}=require("playwright-core"), {spawn}=require("node:child_process");
const http=require("node:http"), fs=require("node:fs"), assert=require("node:assert/strict");
const out=process.argv[2], phase=process.argv[3]||'after', base='http://127.0.0.1:18731';
fs.mkdirSync(out,{recursive:true});
const relay=spawn('docker',['exec','-i',process.env.RS_CONTAINER,'python3','tools/mobile/relay.py']);
const pending=new Map();
let seq=0;
require('node:readline').createInterface({input:relay.stdout}).on('line',line=>{
    let [id,status,headers,body]=JSON.parse(line), res=pending.get(id);
    pending.delete(id);
    let bytes=Buffer.from(body,'base64');
    if(phase==='profile' && headers.some(([k,v])=>/^content-type$/i.test(k)&&/text\/|javascript/.test(v))){
        bytes=require('node:zlib').gzipSync(bytes);
        headers=headers.filter(([k])=>!/^content-length$/i.test(k));
        headers.push(['Content-Encoding','gzip']);
    }
    res.writeHead(status,headers.flat());
    res.end(bytes);
});
const server=http.createServer(async(req,res)=>{
    if(req.headers.host!=='127.0.0.1:18731'){res.writeHead(403);res.end();return;}
    if(phase==='profile' && req.url==='/blank'){res.end('<!doctype html><title>Calibration</title>');return;}
    if(phase==='profile' && req.url==='/calibrate'){
        req.resume();
        req.on('end',()=>res.end(Buffer.alloc(req.method==='POST'?1:200000)));
        return;
    }
    const data=[];
    for await(const part of req) data.push(part);
    pending.set(++seq,res);
    relay.stdin.write(JSON.stringify([seq,req.method,req.url,req.headers,Buffer.concat(data).toString('base64')])+'\n');
});
const list=base+'/?post_type=job_listing';
async function run(){
    await new Promise(resolve=>server.listen(18731,'127.0.0.1',resolve));
    const browser=await chromium.launch({channel:'chrome',headless:true,args:['--disable-background-networking','--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1']});
    console.log(browser.version());
    try {
        async function open(width,touch=false){
            const context=await browser.newContext({viewport:{width,height:844},hasTouch:touch,serviceWorkers:'block'});
            await context.route('**/*',r=>new URL(r.request().url()).origin===base?r.continue():r.abort());
            const p=await context.newPage();
            p.setDefaultTimeout(5000);
            p.on('pageerror',e=>console.log('JS',e.name));
            return p;
        }
        if(phase==='profile') return await require('./profile.cjs')(open,base,list,out);
        const p=await open(390);
        await p.goto(list);
        await p.waitForTimeout(700);
        await p.screenshot({path:out+'/'+phase+'-list.png'});
        console.log(await p.evaluate(()=>[document.documentElement.scrollWidth,document.querySelectorAll('.job-title').length,typeof jQuery,Array.from(document.querySelectorAll('[class*=filter]')).filter(e=>e.offsetWidth&&/BUTTON|A/.test(e.tagName)).map(e=>e.className).slice(0,10)]));
        const detail=await p.locator('.job-title a').first().getAttribute('href');
        await p.goto(detail);
        await p.waitForTimeout(700);
        await p.screenshot({path:out+'/'+phase+'-detail.png'});
        console.log(await p.evaluate(()=>[document.documentElement.scrollWidth,document.querySelectorAll('.btn-apply').length,typeof wp_job_board_pro_opts]));
        let candidates;
        if(phase==='after' && process.env.RS_PLAN==='basic') await require('./filter-history.cjs')(open,list,out);
        if(phase==='after'){
            candidates=await require('./flow.cjs')(open,list,base,out,detail);
        }
        if(phase==='after' && process.env.RS_PLAN==='basic') await require('./metrics.cjs')(open,list,detail);
        if(phase==='after' && process.env.RS_PLAN==='basic') await require('./seo.cjs')(open,base,out);
        if(phase==='after') await require('./employer.cjs')(open,base,out,candidates);
    } finally {await browser.close();}
}
run().catch(e=>{console.error(e.name,e.stack.split('\n').filter(l=>l.includes('.cjs:')).slice(-3));process.exitCode=1}).finally(()=>{relay.kill();server.closeAllConnections();server.close()});
