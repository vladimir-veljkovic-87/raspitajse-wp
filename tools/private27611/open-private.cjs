const fs=require('node:fs'),cp=require('node:child_process'),crypto=require('node:crypto');
const verify=require('./verify-private.cjs');
const read=f=>fs.readFileSync(__dirname+'/'+f,'utf8').replace(/\r/g,'');
const ssh=['-T','-o','BatchMode=yes','-o','StrictHostKeyChecking=yes','-o','ClearAllForwardings=yes','-o','ConnectTimeout=10','raspitajse-hostinger'];
async function run(){
 const input=JSON.parse(fs.readFileSync(0,'utf8'));
 if(!/^[0-9a-f]{64}$/.test(input.basic)||!/^[0-9a-f]{48}$/.test(input.admin))throw Error();
 const web=read('web-config.inc');
 const program=read('private_gate.py').split("if __name__=='__main__':")[0]+
   '\nEXPECTED_TEMPLATE="'+crypto.createHash('sha256').update(web).digest('hex')+'"\n'+read('open_private.py');
 const shell=Buffer.from(read('access-session.sh')).toString('base64');
 const child=cp.spawn('ssh',[...ssh,'timeout 540 bash --noprofile --norc -c "$(printf %s '+shell+' | base64 -d)"'],{stdio:['pipe','pipe','ignore'],windowsHide:true});
 const done=new Promise(resolve=>child.once('close',resolve));
 child.stdin.on('error',()=>{});
 child.stdin.write(Buffer.from(program).toString('base64')+'\n'+input.basic+'\n'+Buffer.from(web).toString('base64')+'\n');
 let active=false,confirmed=false;
 for await(const line of require('node:readline').createInterface({input:child.stdout})){
  if(/^(HTTP |VERIFIED|PROBE_FAILED |RESTORED|27512_CONFIRMED|BROWSER_READY|RELEASED|GUARD_DENIALS |PRIVATE_ACTIVE )/.test(line))console.log(line);
  if(line==='BROWSER_READY'){
   try{await verify(input.basic,input.admin);confirmed=true}
   catch{console.log('BROWSER_FAILED')}
   child.stdin.end(confirmed?'PASS\n':'STOP\n');
  }
  if(line.startsWith('PRIVATE_ACTIVE '))active=true;
 }
 if((await done)!==0||!active||!confirmed)throw Error();
}
run().catch(()=>{console.log('NOT_ACTIVATED');process.exitCode=1});
