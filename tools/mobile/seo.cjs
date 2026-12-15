const assert=require('node:assert/strict');
const cli=op=>require('node:child_process').execFileSync('docker',['exec','-e','RS2715_DISPOSABLE=yes','-e','WP_ENVIRONMENT_TYPE=local',
    '-e','RS2715_DB=rs2715',process.env.RS_CONTAINER,'php','-d','display_errors=0','-d','sendmail_path=/bin/false','tools/mobile/site.php','seo',op],
    {encoding:'utf8',stdio:['ignore','pipe','ignore']});

module.exports=async function(open,base,out){
    const [id,url,title,today]=JSON.parse(cli('enable'));
    assert(url.startsWith(base+'/?job_listing='));
    const p=await open(390), desktop=await open(1440), actor=await open(390), owner=await open(390);
    await actor.goto(base+'/session?actor=5');
    await owner.goto(base+'/session?actor=4');
    await actor.goto(url);
    const nonce=await actor.locator('.job-apply-internal-form input[name=nonce]').first().inputValue();
    const get=async path=> {
        const r=await p.request.get(base+path,{maxRedirects:0});
        assert.equal(r.status(),200);
        return r.text();
    };
    const count=()=>actor.evaluate(async()=> (await (await fetch('/verify')).json()).count);
    assert.equal(await count(),0);
    const parse=async html=>p.evaluate(source=>{
        const doc=new DOMParser().parseFromString(source,'text/html');
        const jobs=[], types=[];
        function walk(v){
            if(!v || typeof v!=='object') return;
            const t=[].concat(v['@type']||[]);
            types.push(...t);
            if(t.includes('JobPosting')) jobs.push(v);
            Object.values(v).forEach(walk);
        }
        const scripts=[...doc.querySelectorAll('script[type="application/ld+json"]')];
        scripts.forEach(s=>walk(JSON.parse(s.textContent)));
        const metadata=scripts.map(s=>s.textContent).join('')+
            [...doc.head.querySelectorAll('meta')].map(m=>m.content).join(' ');
        return {jobs,types,unsafe:/@example\.invalid|_wpnonce|fixture\.pdf|rs_document|utm_source=|token=/i.test(metadata),
            canonical:[...doc.querySelectorAll('link[rel=canonical]')].map(a=>a.href),
            robots:doc.querySelector('meta[name=robots]')?.content||'',
            description:doc.querySelector('meta[name=description]')?.content||'',title:doc.title,
            items:[...doc.querySelectorAll('.job-title a')].map(a=>a.href)};
    },html);
    for(const state of ['active','expired','filled','draft','private','incomplete','active']){
        cli(state);
        console.log('SEO',state);
        const live=['active','incomplete'].includes(state);
        const status=live?200:['expired','filled'].includes(state)?410:404;
        const res=await p.goto(url+'&utm_source=local-test');
        assert.equal(res.status(),status);
        const html=await res.text(), data=await parse(html);
        console.log('detail',status,data.jobs.length,data.canonical.length,data.robots,res.headers()['x-robots-tag']||'',data.unsafe);
        assert(!data.unsafe);
        assert.equal(data.jobs.length,state==='active'?1:0);
        if(live){
            assert.deepEqual(data.canonical,[url]);
            assert(data.title.includes(title) && data.description.includes('Razvoj lokalnih aplikacija'));
            assert(data.types.includes('WebPage'));
            if(state==='active'){
                const j=data.jobs[0];
                assert.equal(j.url,url);
                assert.equal(j.title,title);
                assert.equal(j.hiringOrganization.name,'Studio 0');
                assert.equal(j.jobLocation.address.addressLocality,'Beograd');
                assert.equal(j.jobLocation.address.addressCountry,'RS');
                assert.equal(j.datePosted.slice(0,10),today);
                assert(j.validThrough.startsWith(today+'T23:59:59+'));
                assert(!j.baseSalary && !j.jobLocationType && !j.salaryCurrency);
                await desktop.goto(url);
                for(const [page,w] of [[p,390],[desktop,1440]]){
                    await page.locator('.job-detail-title').waitFor();
                    await page.waitForTimeout(500);
                    assert.equal((await page.locator('.job-detail-title').first().innerText()).trim(),title);
                    const visible=(await page.locator('body').innerText()).replace(/\s+/g,' ');
                    for(const value of ['Studio 0','Beograd',today.split('-').reverse().join('.'),j.description.replace(/\s+/g,' ')]) assert(visible.includes(value));
                    assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
                    await page.screenshot({path:out+'/seo-'+w+'.png'});
                }
            }
        }else{
            assert(!html.includes(title) && !html.includes('btn-apply') && !data.canonical.includes(url));
            assert.match(data.robots+(res.headers()['x-robots-tag']||''),/noindex/i);
            for(const method of ['internal','email']){
                const r=await actor.request.post(base+'/?wjbp-ajax=wp_job_board_pro_ajax_apply_'+method,{form:{nonce,job_id:String(id)}});
                assert.equal(r.status(),403);
                assert.equal((await r.json()).status,false);
            }
            assert.equal(await count(),0);
            if(status===410){
                await owner.goto(base+'/?pagename=prijave&job_id='+id);
                assert.equal(await owner.locator('.rs-review').count(),2);
            }
        }
        const list='/?post_type=job_listing';
        const pages=[];
        for(const path of [list,list+'&paged=2',list+'&filter-title=Inzenjer']){
            const archive=await parse(await get(path));
            assert.equal(archive.jobs.length,0);
            pages.push(archive.items);
        }
        console.log('pages',pages.map(x=>x.length));
        assert.equal(new Set(pages[0].concat(pages[1])).size,live?10:9);
        assert.equal(pages[0].concat(pages[1]).length,live?10:9);
        assert.equal(pages[0].concat(pages[1]).includes(url),live);
        assert.equal(pages[2].length,live?2:1);
        assert.equal(pages[2].includes(url),live);
        const xml=await get('/job_listing-sitemap.xml');
        const links=await p.evaluate(s=>{
            const doc=new DOMParser().parseFromString(s,'application/xml');
            if(doc.querySelector('parsererror')||doc.documentElement.localName!=='urlset') return [];
            return [...doc.querySelectorAll('url > loc')].map(loc=>loc.textContent.trim());
        },xml);
        assert.equal(links.length,live?10:9);
        assert.equal(links.filter(l=>l===url).length,live?1:0);
        console.log('PASS SEO',state,links.length);
    }
    cli('disable');
    for(const page of [p,desktop,actor,owner]) await page.context().close();
};
