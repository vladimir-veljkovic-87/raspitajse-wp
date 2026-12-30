const fs=require('fs'),cp=require('child_process'),crypto=require('crypto'),path=require('path');
const {pipeline}=require('stream/promises');
const [mode,dir,image,tag]=process.argv.slice(2);
const names=['database','site','box'];
const options={windowsHide:true,encoding:'utf8'};
const docker=(...args)=>cp.execFileSync('docker',['--context','desktop-linux',...args],options).trim();
const ps=(s,input)=>cp.execFileSync('powershell.exe',['-NoProfile','-NonInteractive','-Command',
'Add-Type -AssemblyName System.Security; $k=[Convert]::FromBase64String([Console]::ReadLine()); [Convert]::ToBase64String([Security.Cryptography.ProtectedData]::'+s+'($k,$null,[Security.Cryptography.DataProtectionScope]::CurrentUser))'],{...options,input:input+'\n'}).trim();
const file=path.join(dir,'data.enc'),info=path.join(dir,'manifest.json');
async function digest(){
 const h=crypto.createHash('sha256');
 for await(const buf of fs.createReadStream(file))h.update(buf);
 return h.digest('hex');
}
async function main(){
 const save=mode==='save';
 if(!save && !/^rs2763trial[a-f0-9]{32}$/.test(tag))throw Error('trial');
 const prefix=save?'rs2763':tag;
 for(const name of names){
    const v=prefix+'_'+name;
    docker('volume','inspect',v);
    if(docker('ps','-q','--filter','volume='+v))throw Error('busy volume');
 }
 const volumes=names.flatMap(n=>['-v',prefix+'_'+n+':/copy/'+n+(save?':ro':'')]);
 const args=['--context','desktop-linux','run','--rm','--pull=never','--network','none','-i',...volumes];
 const meta=save?{baseline:'4340255ac3909ee3f3f83de864244e881c87f09c',image,wp:'7.1.5',php:'8.3.37',mariadb:'10.11.19',ports:[8080,8025],created:new Date().toISOString()}:JSON.parse(fs.readFileSync(info));
 if(!save && (meta.image!==image||await digest()!==meta.sha256))throw Error('integrity');
 const key=save?crypto.randomBytes(32):Buffer.from(ps('Unprotect',meta.wrapped),'base64');
 if(key.length!==32)throw Error('key');
 if(save){
   meta.wrapped=ps('Protect',key.toString('base64'));
   meta.iv=crypto.randomBytes(12).toString('base64');
   args.push('-v',__dirname+':/copy/kit:ro');
 }
 const cipher=()=>{const c=crypto.createDecipheriv('aes-256-gcm',key,Buffer.from(meta.iv,'base64'));c.setAuthTag(Buffer.from(meta.auth,'base64'));return c};
 if(!save)await pipeline(fs.createReadStream(file),cipher(),new (require('stream').Writable)({write(b,e,cb){cb()}}));
 const task=cp.spawn('docker',[...args,image,'bash','-ec',save?
   'cd /copy; tar czf - database site box kit':
   'cd /copy; test -z "$(ls -A site database box | grep -vE "^$|:$")"; tar xzf - site database box'],{windowsHide:true,stdio:['pipe','pipe','inherit']});
 const done=new Promise(resolve=>task.on('close',resolve));
 if(save){
   task.stdin.end();
   const c=crypto.createCipheriv('aes-256-gcm',key,Buffer.from(meta.iv,'base64'));
   await pipeline(task.stdout,c,fs.createWriteStream(file,{flags:'wx'}));
   meta.auth=c.getAuthTag().toString('base64');
   meta.sha256=await digest();
 }else await pipeline(fs.createReadStream(file),cipher(),task.stdin);
 if(await done!==0)throw Error('tar');
 if(save)fs.writeFileSync(info,JSON.stringify(meta,null,2),{flag:'wx'});
 console.log('PASS',mode,fs.statSync(file).size,'bytes');
}
main().catch(()=>{console.error('Backup/restore stopped');process.exitCode=1});
