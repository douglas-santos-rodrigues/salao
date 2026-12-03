const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict'),ts=require('typescript');
const exportsObject={};let saved=[],request,response;
class File{constructor(path,name){this.uri='file://cache/'+name;this.exists=false;}create(){this.exists=true;}write(bytes){assert(this.exists);this.bytes=bytes;saved.push(this);}delete(){this.exists=false;}}
vm.runInNewContext(ts.transpileModule(fs.readFileSync('src/avatarPhoto.ts','utf8'),{compilerOptions:{module:ts.ModuleKind.CommonJS,target:ts.ScriptTarget.ES2022}}).outputText,{exports:exportsObject,require:()=>({File,Paths:{cache:'cache'}}),Uint8Array,fetch:async(url,init)=>{request={url,init};return response;}});
(async()=>{
 const signal=new AbortController().signal;
 response={ok:true,headers:{get:()=> 'image/jpeg'},arrayBuffer:async()=>new Uint8Array([255,216,255,217]).buffer};
 const file=await exportsObject.downloadAvatar('http://10.0.2.2:8000/api/v1/equipe/contas/1/foto?v=abc','test-token',signal);
 assert.equal(request.init.headers.Authorization,'Bearer test-token');assert.equal(request.init.signal,signal);assert(file.exists);assert.equal(file.bytes.length,4);
 response={ok:false,status:403};await assert.rejects(()=>exportsObject.downloadAvatar('url','t',signal),/HTTP 403/);assert.equal(saved.length,1);
 response={ok:true,headers:{get:()=> 'text/html'},arrayBuffer:async()=>new ArrayBuffer(0)};await assert.rejects(()=>exportsObject.downloadAvatar('url','t',signal),/imagem válida/);
 const controller=new AbortController();controller.abort();
 response={ok:true,headers:{get:()=> 'image/png'},arrayBuffer:async()=>new Uint8Array([1]).buffer};await assert.rejects(()=>exportsObject.downloadAvatar('url','t',controller.signal),/interrompido/);
 console.log('Fotos autenticadas: download, arquivo local, bloqueio 403, MIME e cancelamento verificados.');
})().catch(e=>{console.error(e);process.exitCode=1;});
