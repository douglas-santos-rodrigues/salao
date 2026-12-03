const net=require('node:net');
net.createServer(client=>{const upstream=net.connect({host:'::1',port:8081});client.on('error',()=>upstream.destroy());upstream.on('error',()=>client.destroy());client.pipe(upstream);upstream.pipe(client);}).listen(8081,'127.0.0.1',()=>console.log('Metro IPv4 -> IPv6 ativo'));
