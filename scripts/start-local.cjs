/* Local convenience launcher. Production uses PHP and MySQL directly; Node is not a server dependency. */
const fs=require('node:fs'),path=require('node:path'),net=require('node:net'),{spawn}=require('node:child_process');
const root=path.resolve(__dirname,'..');
const runtimePath=path.join(root,'.local','runtime.json');
const runtime=fs.existsSync(runtimePath)?JSON.parse(fs.readFileSync(runtimePath,'utf8')):{};
const envPath=path.join(root,'.env');
if(!fs.existsSync(envPath)){console.error('Create .env from .env.example and configure MySQL first. See README.md.');process.exit(1);}
const env=Object.fromEntries(fs.readFileSync(envPath,'utf8').split(/\r?\n/).filter(line=>/^[A-Z_]+=/.test(line)).map(line=>{const i=line.indexOf('=');return[line.slice(0,i),line.slice(i+1).replace(/^"|"$/g,'')];}));
function listening(port){return new Promise(resolve=>{const socket=net.connect({host:'127.0.0.1',port:+port});socket.setTimeout(800);socket.once('connect',()=>{socket.destroy();resolve(true);});socket.once('error',()=>resolve(false));socket.once('timeout',()=>{socket.destroy();resolve(false);});});}
(async()=>{
  if(!fs.existsSync(path.join(root,'vendor','autoload.php')))throw Error('Install PHP dependencies with composer install first.');
  if(runtime.mysqlBinary&&['127.0.0.1','localhost'].includes(env.DB_HOST)&&+env.DB_PORT===runtime.mysqlPort&&!await listening(runtime.mysqlPort)){
    const child=spawn(runtime.mysqlBinary,['--defaults-file='+runtime.mysqlConfig],{cwd:root,detached:true,windowsHide:true,stdio:'ignore'});
    child.on('error',()=>{});child.unref();
    let ready=false;for(let n=0;n<60;n++){if(await listening(runtime.mysqlPort)){ready=true;break;}await new Promise(r=>setTimeout(r,250));}
    if(!ready)throw Error('The local MySQL instance did not start. Check its private log and runtime configuration.');
  }
  const port=Number(new URL(env.APP_URL||'http://127.0.0.1:2031').port)||2031;
  if(await listening(port)){console.log(`A server is already listening on http://127.0.0.1:${port}. Stop it before starting a different copy.`);return;}
  console.log(`Kopa website: http://127.0.0.1:${port}/`);
  console.log(`Accounts: http://127.0.0.1:${port}/account.html · Admin: http://127.0.0.1:${port}/admin`);
  console.log('Keep this console open. Press Ctrl+C to stop the website.');
  const php=spawn(runtime.php||process.env.KOPA_PHP||'php',['artisan','serve','--host=127.0.0.1','--port='+port,'--no-reload'],{cwd:root,windowsHide:true,stdio:'inherit',env:{...process.env,PATH:(runtime.php?path.dirname(runtime.php)+path.delimiter:'')+process.env.PATH}});
  php.on('error',()=>{console.error('PHP could not start. Use PHP 8.3+ and check .local/runtime.json or PATH.');process.exitCode=1;});
  php.on('exit',code=>{process.exitCode=code||0;});
})().catch(error=>{console.error(error.message);process.exitCode=1;});
