import { File, Paths } from 'expo-file-system';
export async function downloadAvatar(url:string,token:string,signal:AbortSignal):Promise<File>{
 const response=await fetch(url,{headers:{Authorization:'Bearer '+token,Accept:'image/jpeg,image/png,image/webp'},signal});
 if(!response.ok)throw new Error('Foto indisponível (HTTP '+response.status+').');
 const mime=(response.headers.get('content-type')??'').split(';')[0].trim();
 const extension:Record<string,string>={'image/jpeg':'jpg','image/png':'png','image/webp':'webp'};
 if(!extension[mime])throw new Error('O servidor não retornou uma imagem válida.');
 const bytes=new Uint8Array(await response.arrayBuffer());
 if(signal.aborted)throw new Error('Carregamento interrompido.');
 if(bytes.length===0||bytes.length>5*1024*1024)throw new Error('Tamanho da foto inválido.');
 const file=new File(Paths.cache,'fio-avatar-'+Date.now()+'-'+Math.random().toString(16).slice(2)+'.'+extension[mime]);
 try{file.create();file.write(bytes);return file;}catch(e){try{if(file.exists)file.delete();}catch{}throw e;}
}
