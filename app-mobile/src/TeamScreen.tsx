import { Card } from './components/ui';
import { manipulateAsync, SaveFormat } from 'expo-image-manipulator';
import { Avatar } from './Avatar';
import { useEffect, useRef, useState } from 'react';
import { ActivityIndicator, Pressable, StyleSheet, Text, View } from 'react-native';
import * as ImagePicker from 'expo-image-picker';
import { AccountPage, Action, Feedback, Field } from './AccountScreens';
import { ApiError, getTeam, getTeamAccount, saveTeamAccount, type Team, type TeamAccount, type TeamFilters, type TeamPhoto } from './api';
import { colors, workspaceColors as c } from './theme';
const roles:Record<string,string>={gestor:'Admin',profissional:'Profissional',recepcionista:'Recepção'};
type Props={apiUrl:string;token:string;onExpired:()=>void;onBusyChange:(busy:boolean)=>void};
export function TeamScreen({apiUrl,token,onExpired,onBusyChange}:Props){
 const requestId=useRef(0);
 const [team,setTeam]=useState<Team|null>(null),[filters,setFilters]=useState<TeamFilters>({busca:'',status:'ativos',perfil:''});
 const [query,setQuery]=useState(''),[options,setOptions]=useState<'status'|'perfil'|null>(null),[editing,setEditing]=useState(false),[account,setAccount]=useState<TeamAccount|null>(null);
 const [draft,setDraft]=useState<Record<string,string>>({}),[photo,setPhoto]=useState<TeamPhoto|undefined>(),[busy,setBusy]=useState(false),[loading,setLoading]=useState(true);
 const [error,setError]=useState<string|null>(null),[success,setSuccess]=useState<string|null>(null),[errors,setErrors]=useState<Readonly<Record<string,string>>>({});
 function failed(e:unknown){setError(e instanceof Error?e.message:'Falha de conexão.');if(e instanceof ApiError){setErrors(e.fieldErrors);if(e.status===401)onExpired();}}
 async function load(next=filters){const id=++requestId.current;setLoading(true);try{const value=await getTeam(apiUrl,token,next);if(id===requestId.current){setTeam(value);setError(null);}}catch(e){if(id===requestId.current)failed(e);}finally{if(id===requestId.current)setLoading(false);}}
 useEffect(()=>{void load();return()=>{requestId.current++;};},[apiUrl,token]);
 async function open(id?:number){
  if(busy)return;setBusy(true);onBusyChange(true);setErrors({});setError(null);setSuccess(null);
  try{const a=id?await getTeamAccount(apiUrl,token,id):null;setAccount(a);setDraft({nome:a?.nome??'',email:a?.email??'',telefone:a?.telefone??'',perfil:a?.perfil??'profissional',ativo:a?.ativo===false?'0':'1',profissional_id:a?.profissional_id?String(a.profissional_id):'',senha:'',remover_foto:'0'});setPhoto(undefined);setEditing(true);}
  catch(e){failed(e);}finally{setBusy(false);onBusyChange(false);}
 }
 function apply(next:TeamFilters){setFilters(next);setOptions(null);void load(next);}
 function field(key:string,label:string,kind?:'email'|'new-password'){
  return <Field icon={key==='nome'?'person':key==='telefone'?'phone':kind==='email'?'mail':'lock'} label={label} value={draft[key]??''} onChange={v=>setDraft({...draft,[key]:v})} kind={kind} disabled={busy} error={errors[key]} inWorkspace inputProps={key==='telefone'?{keyboardType:'phone-pad',maxLength:40}:undefined}/>;
 }
 async function pick(){
  if(busy)return;
  setBusy(true);onBusyChange(true);setError(null);setSuccess(null);
  try{
   const result=await ImagePicker.launchImageLibraryAsync({mediaTypes:['images'],allowsEditing:true,aspect:[1,1],quality:1});
   if(!result.canceled){
    const asset=result.assets[0];
    const actions=Math.max(asset.width,asset.height)>1024?[{resize:asset.width>=asset.height?{width:1024}:{height:1024}}]:[];
    const prepared=await manipulateAsync(asset.uri,actions,{compress:.8,format:SaveFormat.JPEG});
    setPhoto({uri:prepared.uri,name:'foto.jpg',type:'image/jpeg'});
    setDraft(v=>({...v,remover_foto:'0'}));
   }
  }catch{setError('Não foi possível preparar a foto. Escolha outra imagem e tente novamente.');}
  finally{setBusy(false);onBusyChange(false);}
 }
 async function save(){
  if(busy)return;setBusy(true);onBusyChange(true);setError(null);setErrors({});
  try{const input={...draft};if(input.perfil!=='profissional'&&!account?.profissional_id)delete input.profissional_id;if(account)delete input.senha;
   await saveTeamAccount(apiUrl,token,input,account?.id,photo);setPhoto(undefined);setEditing(false);setSuccess(account?'Acesso atualizado.':'Acesso criado. A pessoa deve trocar a senha temporária.');await load();}
  catch(e){failed(e);}finally{setBusy(false);onBusyChange(false);}
 }
 const photoUri=photo?.uri??(draft.remover_foto!=='1'?account?.foto_url:null);
 return <AccountPage title={editing?(account?'Editar acesso':'Novo acesso'):'Equipe e acessos'} icon="team" inWorkspace>
 <Feedback error={error} success={success}/>
 {editing?<Card>
 <Text style={s.heading}>Dados pessoais</Text>
 {field('nome','Nome')}{field('email','E-mail','email')}{field('telefone','Celular')}
 <Text style={s.heading}>Foto</Text>
 <Avatar name={draft.nome||'?'} uri={photoUri} apiUrl={apiUrl} token={token} size={80} local={!!photo}/>

 <Text style={s.detail}>JPG, PNG ou WebP, até 5 MB.</Text>
 <Action label="Escolher foto" run={()=>void pick()} secondary inWorkspace disabled={busy}/>
 {(photo||account?.foto_url)&&<Action label="Remover foto" run={()=>{setPhoto(undefined);setDraft({...draft,remover_foto:'1'});}} secondary inWorkspace disabled={busy}/>}
 {!!errors.foto&&<Text style={s.error}>{errors.foto}</Text>}
 <Text style={s.heading}>Acesso ao sistema</Text>
 <Text style={s.label}>Perfil</Text>
 {account?.perfil==='gestor'?<Text style={s.detail}>Admin — perfil e status protegidos</Text>:<>
 <View style={s.options}>{['profissional','recepcionista'].map(role=><Action key={role} label={roles[role]} run={()=>setDraft({...draft,perfil:role})} secondary={draft.perfil!==role} inWorkspace disabled={busy}/>)}</View>
 <Text style={s.label}>Status do acesso</Text><View style={s.options}>{['1','0'].map(v=><Action key={v} label={v==='1'?'Ativo':'Inativo'} run={()=>setDraft({...draft,ativo:v})} secondary={draft.ativo!==v} inWorkspace disabled={busy}/>)}</View><Text style={s.detail}>Desativar bloqueia o login e preserva os atendimentos.</Text>
 </>}
 {!!errors.perfil&&<Text style={s.error}>{errors.perfil}</Text>}{!!errors.ativo&&<Text style={s.error}>{errors.ativo}</Text>}
 {account?.profissional_id?<Text style={s.detail}>O cadastro de atendimento vinculado será preservado.</Text>:draft.perfil==='profissional'&&<>
 <Text style={s.label}>Cadastro de profissional</Text><Action label="Criar novo cadastro" run={()=>setDraft({...draft,profissional_id:''})} secondary={!!draft.profissional_id} inWorkspace disabled={busy}/>
 {team?.profissionais.map(p=><Action key={p.id} label={p.nome} run={()=>setDraft({...draft,profissional_id:String(p.id)})} secondary={draft.profissional_id!==String(p.id)} inWorkspace disabled={busy}/>)}
 {!!errors.profissional_id&&<Text style={s.error}>{errors.profissional_id}</Text>}
 </>}
 {!account&&<>{field('senha','Senha temporária','new-password')}<Text style={s.detail}>A pessoa definirá uma nova senha no primeiro acesso.</Text></>}
 <View style={s.footer}><Action label="Cancelar" run={()=>{setPhoto(undefined);setEditing(false);setErrors({});setError(null);}} secondary inWorkspace disabled={busy}/><Action label={busy?'Salvando…':account?'Salvar alterações':'Criar acesso'} run={()=>void save()} inWorkspace disabled={busy}/></View>
 </Card>:<>
 <Card><Field icon="search" label="Buscar na equipe" value={query} onChange={setQuery} inWorkspace inputProps={{maxLength:255,returnKeyType:'search',onSubmitEditing:()=>apply({...filters,busca:query})}}/>
 <View style={s.options}><Action label={roles[filters.perfil]??'Todos os perfis'} run={()=>setOptions(options==='perfil'?null:'perfil')} secondary inWorkspace disabled={busy}/><Action label={{ativos:'Ativos',inativos:'Inativos',todos:'Todos'}[filters.status]} run={()=>setOptions(options==='status'?null:'status')} secondary inWorkspace disabled={busy}/></View>
 {options==='perfil'&&['','gestor','profissional','recepcionista'].map(v=><Action key={v} label={roles[v]??'Todos os perfis'} run={()=>apply({...filters,perfil:v})} secondary inWorkspace disabled={loading}/>)}
 {options==='status'&&(['ativos','inativos','todos'] as const).map(v=><Action key={v} label={{ativos:'Ativos',inativos:'Inativos',todos:'Todos'}[v]} run={()=>apply({...filters,status:v})} secondary inWorkspace disabled={loading}/>)}
 <Action label="Buscar" run={()=>apply({...filters,busca:query})} secondary inWorkspace disabled={busy||loading}/>
 <Action label="Novo acesso" run={()=>void open()} inWorkspace disabled={busy||loading}/>
 </Card>
 <Card><Text style={s.heading}>Lista da equipe</Text>{loading?<ActivityIndicator color={c.primary}/>:!team?<Action label="Tentar novamente" run={()=>void load()} secondary inWorkspace/>:!team.contas.length?<Text style={s.detail}>Nenhum acesso encontrado para estes filtros.</Text>:team.contas.map(a=><Pressable key={a.id} accessibilityRole="button" accessibilityLabel={'Editar '+a.nome} disabled={busy} style={s.row} onPress={()=>void open(a.id)}>
 <Avatar name={a.nome} uri={a.foto_url} apiUrl={apiUrl} token={token}/>

 <View style={s.identity}><Text style={s.label}>{a.nome}</Text><Text style={s.detail}>{a.email||'Sem e-mail'}</Text>{!!a.telefone&&<Text style={s.detail}>{a.telefone}</Text>}<Text style={s.detail}>{roles[a.perfil]??a.perfil} · {a.ativo?'Ativo':'Inativo'}</Text></View><Text style={s.arrow}>›</Text></Pressable>)}</Card>
 </>}
 </AccountPage>;
}
const s=StyleSheet.create({heading:{fontSize:19,fontWeight:'700',color:colors.ink},label:{fontSize:15,fontWeight:'600',color:colors.ink},detail:{fontSize:13,lineHeight:20,color:colors.secondary},options:{flexDirection:'row',flexWrap:'wrap',gap:8},row:{flexDirection:'row',alignItems:'center',gap:12,borderTopWidth:1,borderColor:c.border,paddingVertical:14},identity:{flex:1,gap:2},arrow:{fontSize:26,color:colors.secondary},footer:{borderTopWidth:1,borderColor:c.border,paddingTop:14,gap:10},error:{fontSize:13,color:colors.danger}
});
