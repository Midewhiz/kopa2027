const fs=require('node:fs'),path=require('node:path'),vm=require('node:vm');
const root=path.resolve(__dirname,'../public'),errors=[];let references=0;
for(const file of fs.readdirSync(root).filter(n=>n.endsWith('.html'))){
 const html=fs.readFileSync(path.join(root,file),'utf8');
 for(const match of html.matchAll(/(?:src|href)="([^"]+)"/g)){
  const ref=match[1].split(/[?#]/)[0];if(!ref||/^(?:https?:|data:|mailto:|tel:|\/)/.test(ref))continue;
  references++;if(!fs.existsSync(path.join(root,ref)))errors.push(file+': '+ref);
 }
 if(html.includes('assets/js/data.js'))errors.push(file+': sample catalogue loaded');
}
for(const file of ['app.js','api.js','config.js']){try{new vm.Script(fs.readFileSync(path.join(root,'assets/js',file),'utf8'),{filename:file});}catch(e){errors.push(e.message);}}
for(const file of fs.readdirSync(path.join(root,'assets/css')).filter(n=>n.endsWith('.css'))){const base=path.join(root,'assets/css');const css=fs.readFileSync(path.join(base,file),'utf8');for(const match of css.matchAll(/url\(['"]?([^'"\)]+)['"]?\)/g)){if(/^(?:data:|https?:|\/)/.test(match[1]))continue;references++;if(!fs.existsSync(path.resolve(base,match[1])))errors.push(file+': '+match[1]);}}
if(errors.length){console.error(errors.join('\n'));process.exitCode=1;}else console.log(`Frontend syntax and ${references} local file references passed; sample data is not loaded.`);
