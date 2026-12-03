import { useEffect, useState } from 'react';
import { Image, Text, View } from 'react-native';
import { apiMediaUrl } from './api';
import { downloadAvatar } from './avatarPhoto';
import type { File } from 'expo-file-system';
export function Avatar({name,uri,apiUrl,token,size=44,local=false}:{name:string;uri?:string|null;apiUrl:string;token:string;size?:number;local?:boolean}){
 const resolved=local?uri:apiMediaUrl(apiUrl,uri);
 const [ready,setReady]=useState<{source:string;value:string}|null>(null);
 const [failed,setFailed]=useState<string|null>(null);
 useEffect(()=>{
  setFailed(null);setReady(null);
  if(local||!resolved)return;
  const controller=new AbortController();let file:File|undefined;
  const timer=setTimeout(()=>controller.abort(),20000);
  void downloadAvatar(resolved,token,controller.signal).then(value=>{
   file=value;
   if(controller.signal.aborted){try{file.delete();}catch{}return;}
   setReady({source:resolved,value:file.uri});
  }).catch(e=>{if(!controller.signal.aborted){setFailed(resolved);if(__DEV__)console.warn('[Foto da equipe]',e instanceof Error?e.message:'Falha ao carregar a imagem.');}}).finally(()=>clearTimeout(timer));
  return()=>{controller.abort();clearTimeout(timer);try{if(file?.exists)file.delete();}catch{}};
 },[resolved,token,local]);
 const image=local?resolved:(ready&&ready.source===resolved?ready.value:null);
 const style={width:size,height:size,borderRadius:size/2};
 return image&&failed!==resolved?<Image accessibilityLabel={'Foto de '+name} key={image} source={{uri:image}} resizeMode="cover" style={style} onError={()=>{setFailed(resolved??null);if(__DEV__)console.warn('[Foto da equipe] Não foi possível exibir o arquivo de imagem.');}}/>:<View style={[style,{backgroundColor:'#E8F2EC',alignItems:'center',justifyContent:'center'}]}><Text style={{fontSize:size*.4,fontWeight:'700',color:'#315E4A'}}>{name.trim().slice(0,1).toUpperCase()||'?'}</Text></View>;
}
