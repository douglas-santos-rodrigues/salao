const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict'),ts=require('typescript');
function compile(path,globals={}){
 const exports={};
 vm.runInNewContext(ts.transpileModule(fs.readFileSync(path,'utf8'),{compilerOptions:{module:ts.ModuleKind.CommonJS,target:ts.ScriptTarget.ES2022}}).outputText,{exports,URL,Blob,Uint8Array,TextEncoder,AbortController,...globals});
 return exports;
}
const serializer=compile('node_modules/expo/src/winter/fetch/convertFormData.ts',{require:()=>({blobToArrayBufferAsync:b=>b.arrayBuffer()})});
class Form {constructor(){this.parts=[];} append(k,v){this.parts.push([k,v]);} entries(){return this.parts[Symbol.iterator]();}}
class File {
 constructor(uri){this.uri=uri;this.name='foto.jpg';this.type='image/jpeg';this.exists=uri!=='missing';this.size=uri==='large'?6*1024*1024:4;}
 async bytes(){return new Uint8Array([255,216,255,217]);}
}
let calls=[],timers=[];
const api=compile('src/api.ts',{
 require:name=>{assert.equal(name,'expo-file-system');return {File};},
 FormData:Form,setTimeout:(_,ms)=>{timers.push(ms);return 0;},clearTimeout:()=>{},
 fetch:async(url,init)=>{if(init.body instanceof Form)await serializer.convertFormDataAsync(init.body,'BOUNDARY');calls.push({url,init});return {ok:true,status:204,text:async()=>''};}
});
(async()=>{
 const old=new Form();old.append('foto',{uri:'file:///foto.jpg',name:'foto.jpg',type:'image/jpeg'});
 await assert.rejects(()=>serializer.convertFormDataAsync(old,'BOUNDARY'),/Unsupported FormDataPart/);
 const base='http://10.0.2.2:8000/api/v1';
 await api.saveTeamAccount(base,'test-token',{nome:'Teste'},4);
 assert.equal(calls[0].init.method,'PUT');assert.equal(calls[0].init.headers['Content-Type'],'application/json');
 await api.saveTeamAccount(base,'test-token',{nome:'Teste'},4,{uri:'file:///foto.jpg',name:'foto.jpg',type:'image/jpeg'});
 const upload=calls[1].init;
 assert.equal(upload.method,'POST');assert.equal(upload.headers['Content-Type'],undefined);
 assert.equal(upload.body.parts.find(([k])=>k==='_method')[1],'PUT');
 assert(upload.body.parts.find(([k])=>k==='foto')[1] instanceof File);
 assert.equal(timers.at(-1),60000);
 const body=await serializer.convertFormDataAsync(upload.body,'BOUNDARY');
 assert(body.body.byteLength>4);
 await assert.rejects(()=>api.saveTeamAccount(base,'t',{},4,{uri:'missing'}),/não está mais disponível/);
 await assert.rejects(()=>api.saveTeamAccount(base,'t',{},4,{uri:'large'}),/até 5 MB/);
 assert.equal(calls.length,2);
 console.log('Expo 56: falha antiga reproduzida; upload File serializado; JSON, tamanho e timeout verificados.');
})().catch(e=>{console.error(e);process.exitCode=1;});
