const WebSocket=require('../app-mobile/node_modules/ws');
(async()=>{
 const targets=await(await fetch('http://127.0.0.1:8081/json/list')).json();
 if(!targets.length)throw Error('Nenhum runtime conectado');
 const ws=new WebSocket(targets[0].webSocketDebuggerUrl,{origin:'http://127.0.0.1:8081'});
 const timer=setTimeout(()=>{ws.close();process.exitCode=1;},15000);
 ws.on('error',e=>{console.log(e.message);clearTimeout(timer);process.exitCode=1;});
 ws.on('open',()=>ws.send(JSON.stringify({id:10,method:'Runtime.enable'})));
 const evaluate=()=>ws.send(JSON.stringify({id:1,method:'Runtime.evaluate',params:{expression:"(async()=>({api:await fetch('http://10.0.2.2:8000/api/v1/health').then(r=>r.status).catch(e=>e.message),modules:typeof __r!=='undefined'&&typeof __r.getModules==='function'?[...__r.getModules().entries()].filter(([id,m])=>/src[\\/]api|expo-file-system.*index|ImageManipulator/.test(m.verboseName||'')).map(([id,m])=>({id,name:m.verboseName})):[]}))()",awaitPromise:true,returnByValue:true}}));
 ws.on('message',bytes=>{const m=JSON.parse(bytes);if(m.id===10){evaluate();return;}if(m.id===1){console.log(JSON.stringify(m));clearTimeout(timer);ws.close();}});
})().catch(e=>{console.error(e.message);process.exitCode=1});

