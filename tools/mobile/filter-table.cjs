// Usage: node tools/mobile/filter-table.cjs <run directory> [...]
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const runs=process.argv.slice(2);
assert(runs.length);
for(const [i,dir] of runs.entries()){
    console.log('## Series '+(i+1)+'\n');
    const data=['before','after'].map(v=>JSON.parse(fs.readFileSync(path.join(dir,v+'.json'),'utf8')));
    assert.deepEqual(data[0].calibrationResult,data[1].calibrationResult);
    const c=data[0].calibrationResult;
    console.log('CPU '+c.cpuRatio.toFixed(2)+'×, calibration ms '+c.latencyDownloadUploadMs.join(' / ')+'\n');
    for(const {list} of data){
        assert.equal(list.length,5);
        for(const {filtered:f,errors,failures} of list){
            assert.equal(f.element,'H2.job-title');
            assert(!errors.length && !failures.length && f.visible && f.ready && f.controls);
            const extra=Math.max(0,f.lcp-f.visible);
            f.result=f.filterMs+extra;
            f.display=f.render+extra;
            f.blocked=f.visible-f.ready;
        }
    }
    console.log('| View | Metric | Before | Median | After | Median |');
    console.log('|---|---|---|---:|---|---:|');
    for(const view of ['list','filtered']){
        const keys=['lcp','cls','ttfb','requests','bytes'];
        if(view==='filtered') keys.push('result','filterMs','pre','wait','transfer','display','ready','blocked','dom','controls','load','cached');
        const events=['visible','controls','available','tap','open','input','gap','dom'];
        for(const key of [...keys,...events.map(e=>'touch.'+e)]){
            const cells=data.flatMap(({list})=>{
                const a=list.map(s=>{
                    const row=view==='list'?s:s.filtered;
                    return key.startsWith('touch.')?row.interaction[key.slice(6)]:row[key];
                });
                assert(a.every(Number.isFinite));
                const format=x=>key==='cls'?x.toFixed(7):x;
                return [a.map(format).join(', '),format(a.sort((a,b)=>a-b)[2])];
            });
            console.log('| '+[view,key,...cells].join(' | ')+' |');
        }
    }
    console.log('');
}
