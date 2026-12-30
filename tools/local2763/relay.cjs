const http=require('node:http'), {spawn}=require('node:child_process');
const proc=spawn('docker',['--context','desktop-linux','exec','-i','rs2763-gateway-1','python3','/kit/relay.py']);
proc.on('exit',()=>process.exit());
const pending=new Map();
let i=0;
require('node:readline').createInterface({input:proc.stdout}).on('line',line=>{
 const [k,status,headers,body]=JSON.parse(line);
 const res=pending.get(k);pending.delete(k);
 res.writeHead(status,headers.flat());res.end(Buffer.from(body,'base64'));
});
for(const port of [8080,8025]) http.createServer(async(req,res)=>{
 if(req.headers.host!=='127.0.0.1:'+port || !['GET','POST','HEAD'].includes(req.method) || !req.url.startsWith('/') || req.headers['transfer-encoding'] || Number(req.headers['content-length'])>19000000){res.writeHead(403);res.end();return}
 const parts=[];
 try{for await(const buf of req) parts.push(buf)}catch{return}
 pending.set(++i,res);
 proc.stdin.write(JSON.stringify([i,port,req.method,req.url,req.headers,Buffer.concat(parts).toString('base64')])+'\n');
}).listen(port,'127.0.0.1');
