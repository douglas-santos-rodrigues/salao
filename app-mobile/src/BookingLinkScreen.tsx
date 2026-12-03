import { Card, Field, Action } from './components/ui';
import { useEffect, useState } from 'react';
import { ActivityIndicator, KeyboardAvoidingView, Platform, ScrollView, Text, Switch, View, Pressable, Share, Linking, StyleSheet } from 'react-native';
import { ApiError, bookingLink, type BookingLink } from './api';
import { colors, workspaceColors as c } from './theme';
const days=['Domingo','Segunda','Terça','Quarta','Quinta','Sexta','Sábado'];
const clone=<T,>(v:T):T=>JSON.parse(JSON.stringify(v));
function normalize(value:BookingLink):BookingLink {
 const d=clone(value);
 d.profissionais.forEach(p=>p.horarios=days.map((_,dia)=>{const h=p.horarios.find(h=>h.dia_semana===dia);return {dia_semana:dia,habilitado:h?.habilitado??false,inicio:h?.inicio.slice(0,5)||'08:00',fim:h?.fim.slice(0,5)||'18:00',almoco_inicio:h?.almoco_inicio?.slice(0,5)||null,almoco_fim:h?.almoco_fim?.slice(0,5)||null};}));
 return d;
}
type Props={apiUrl:string;token:string;onExpired:()=>void;onBusyChange:(v:boolean)=>void};
export function BookingLinkScreen({apiUrl,token,onExpired,onBusyChange}:Props) {
 const [data,setData]=useState<BookingLink|null>(null),[saved,setSaved]=useState<BookingLink|null>(null);
 const [notice,setNotice]=useState(''),[failed,setFailed]=useState(false),[busy,setBusy]=useState(false),[loading,setLoading]=useState(true);
 const [errors,setErrors]=useState<Readonly<Record<string,string>>>({}),[opened,setOpened]=useState<number|null>(null);
 const [tab,setTab]=useState<'servicos'|'horarios'>('servicos'),[search,setSearch]=useState('');
 function failure(e:unknown){setFailed(true);if(e instanceof ApiError){if(e.status===401)onExpired();setErrors(e.fieldErrors);}setNotice(e instanceof Error?e.message:'Falha de conexão. Tente novamente.');}
 async function load(){setLoading(true);try{const d=normalize(await bookingLink(apiUrl,token));setSaved(clone(d));setData(d);setNotice('');}catch(e){failure(e);}finally{setLoading(false);}}
 useEffect(()=>{void load();},[apiUrl,token]);
 const dirty=!!data&&!!saved&&JSON.stringify(data)!==JSON.stringify(saved);
 const update=()=>{if(data)setData(clone(data));};
 const fieldError=(key:string)=><>{errors[key]&&<Text accessibilityRole="alert" style={s.error}>{errors[key]}</Text>}</>;
 function action(label:string,run:()=>void,secondary=false,disabled=false){return <Action label={label} run={run} secondary={secondary} disabled={busy||disabled}/>;}
 function toggle(label:string,value:boolean,change:(v:boolean)=>void,help?:string){return <View style={s.toggle}><View style={s.toggleText}><Text style={s.label}>{label}</Text>{help&&<Text style={s.help}>{help}</Text>}</View><Switch accessibilityLabel={label} disabled={busy} value={value} onValueChange={change} trackColor={{true:c.primary}}/></View>;}
 async function save(){
  if(!data||busy||!dirty)return;setBusy(true);onBusyChange(true);setErrors({});setNotice('');setFailed(false);
  try{const d=normalize(await bookingLink(apiUrl,token,data));setData(d);setSaved(clone(d));setNotice('Configuração salva.');}
  catch(e){failure(e);if(e instanceof ApiError){const key=Object.keys(e.fieldErrors).find(k=>k.startsWith('profissionais.'));if(key){const index=Number(key.split('.')[1]);setOpened(data.profissionais[index]?.id??null);setTab(key.includes('.horarios')?'horarios':'servicos');}}}
  finally{setBusy(false);onBusyChange(false);}
 }
 if(loading)return <View style={s.loading}><ActivityIndicator color={c.primary}/><Text>Carregando configuração…</Text></View>;
 if(!data||!saved)return <View style={s.loading}><Text accessibilityRole="alert" style={s.error}>{notice}</Text>{action('Tentar novamente',()=>void load())}</View>;
 return <KeyboardAvoidingView style={s.screen} behavior={Platform.OS==='ios'?'padding':undefined}>
 <ScrollView keyboardShouldPersistTaps="handled" contentContainerStyle={s.content}>
 <Text style={s.overline}>AGENDAMENTO ONLINE</Text><Text style={s.title}>Link de agendamento</Text><Text style={s.subtitle}>Organize os serviços e horários que seus clientes podem reservar.</Text>
 {!!notice&&<Text accessibilityRole="alert" style={failed?s.error:s.notice}>{notice}</Text>}
 <Card><Text style={s.badge}>{data.ativo?'● Link ativo':'● Link desativado'}</Text><Text style={s.heading}>Seu link de reservas</Text><Text selectable style={s.url}>{saved.url}</Text><Text style={s.help}>O endereço é atualizado depois de salvar.</Text><View style={s.actions}>{action('Compartilhar',()=>void Share.share({message:saved.url}).catch(failure),true)}{action('Abrir portal',()=>void Linking.openURL(saved.url).catch(failure),true)}</View></Card>
 <Card><Text style={s.heading}>1. Preferências do link</Text>
 <Field label="Endereço do link" icon="home" value={data.slug} disabled={busy} error={errors.slug} inputProps={{autoCapitalize:'none',autoCorrect:false}} onChange={v=>{data.slug=v;update();}}/>
 <Text style={s.label}>Intervalo entre horários</Text><Text style={s.help}>Define o passo dos horários oferecidos, não a duração do serviço.</Text>
 <View style={s.chips}>{[10,15,20,30,40,45,50,60,90,120,150,180,210,240].map(n=><Pressable key={n} accessibilityRole="radio" accessibilityState={{selected:data.intervalo_minutos===n}} accessibilityLabel={n+' minutos'} disabled={busy} onPress={()=>{data.intervalo_minutos=n;update();}} style={[s.chip,data.intervalo_minutos===n&&s.selected]}><Text style={s.chipText}>{n} min</Text></Pressable>)}</View>{fieldError('intervalo_minutos')}
 {toggle('Aceitar reservas pelo link',data.ativo,v=>{data.ativo=v;update();},'Desative para interromper novas reservas online.')}
 {toggle('Mostrar preços',data.mostrar_precos,v=>{data.mostrar_precos=v;update();})}
 {toggle('Agrupar por categoria',data.agrupar_categoria,v=>{data.agrupar_categoria=v;update();})}
 </Card>
 <Card><Text style={s.heading}>2. Profissionais</Text><Text style={s.help}>Abra um profissional para configurar serviços e jornada.</Text>
 {!data.profissionais.length&&<Text style={s.help}>Nenhum profissional ativo. Cadastre sua equipe para configurar os horários.</Text>}
 {data.profissionais.map((p,index)=><View key={p.id} style={s.person}>
 <Pressable accessibilityRole="button" accessibilityState={{expanded:opened===p.id}} disabled={busy} onPress={()=>{setOpened(opened===p.id?null:p.id);setTab('servicos');setSearch('');}} style={s.personHead}><View style={s.initials}><Text style={s.initialsText}>{p.nome.split(' ').slice(0,2).map(v=>v[0]).join('')}</Text></View><View style={s.personInfo}><Text style={s.label}>{p.nome}</Text><Text style={s.help}>{p.visivel?'Visível':'Oculto'} · {p.servicos.length} serviços</Text><Text style={s.help}>{p.horarios.filter(h=>h.habilitado).length} dias de atendimento</Text></View><Text style={s.edit}>{opened===p.id?'Fechar':'Configurar'}</Text></Pressable>
 {fieldError('profissionais.'+index+'.servicos')}
 {opened===p.id&&<View style={s.editor}>
 {toggle('Visível para os clientes',p.visivel,v=>{p.visivel=v;update();})}
 <View style={s.tabs}>{(['servicos','horarios'] as const).map(k=><Pressable key={k} accessibilityRole="tab" accessibilityState={{selected:tab===k}} disabled={busy} onPress={()=>setTab(k)} style={[s.tab,tab===k&&s.selected]}><Text style={s.label}>{k==='servicos'?'Serviços':'Horários'}</Text></Pressable>)}</View>
 {tab==='servicos'?<>
 <Field label="Buscar serviço" icon="search" value={search} onChange={setSearch} disabled={busy}/>
 <Text style={s.help}>{p.servicos.length} serviços selecionados</Text>
 {!data.servicos.some(v=>v.nome.toLocaleLowerCase().includes(search.toLocaleLowerCase()))&&<Text style={s.help}>Nenhum serviço encontrado.</Text>}
 {data.servicos.filter(v=>v.nome.toLocaleLowerCase().includes(search.toLocaleLowerCase())).map(service=><Pressable key={service.id} accessibilityRole="checkbox" accessibilityState={{checked:p.servicos.includes(service.id)}} disabled={busy} onPress={()=>{p.servicos=p.servicos.includes(service.id)?p.servicos.filter(id=>id!==service.id):[...p.servicos,service.id];update();}} style={s.service}><Text style={s.label}>{p.servicos.includes(service.id)?'☑':'☐'}  {service.nome}</Text></Pressable>)}
 </>:p.horarios.map((h,d)=><View key={d} style={s.day}>
 {fieldError('profissionais.'+index+'.horarios.'+d)}
 {toggle(days[d],h.habilitado,v=>{h.habilitado=v;update();},h.habilitado?'Atende neste dia':'Fechado')}
 {h.habilitado&&<>
 <View style={s.timeRow}>{(['inicio','fim'] as const).map((key,i)=><View key={key} style={s.timeField}><Field label={days[d]+(i===0?' início':' fim')} icon="clock" disabled={busy} value={h[key]} inputProps={{placeholder:'HH:mm',maxLength:5}} error={errors['profissionais.'+index+'.horarios.'+d+'.'+key]} onChange={v=>{h[key]=v;update();}}/></View>)}</View>
 {toggle('Intervalo de almoço',!!(h.almoco_inicio||h.almoco_fim),v=>{h.almoco_inicio=v?'12:00':null;h.almoco_fim=v?'13:00':null;update();})}
 {(h.almoco_inicio!==null||h.almoco_fim!==null)&&<View style={s.timeRow}>{(['almoco_inicio','almoco_fim'] as const).map((key,i)=><View key={key} style={s.timeField}><Field label={i===0?'Saída para almoço':'Retorno do almoço'} icon="clock" disabled={busy} value={h[key]||''} inputProps={{placeholder:'HH:mm',maxLength:5}} error={errors['profissionais.'+index+'.horarios.'+d+'.'+key]} onChange={v=>{h[key]=v;update();}}/></View>)}</View>}
 </>}
 </View>)}
 </View>}
 </View>)}
 </Card>
 </ScrollView>
 <View style={s.footer}><Text style={s.help}>{dirty?'Alterações ainda não salvas':'Tudo salvo'}</Text><View style={s.footerActions}>{action('Cancelar',()=>{setData(clone(saved));setErrors({});setNotice('Alterações descartadas.');setFailed(false);},true,!dirty)}{action(busy?'Salvando…':'Salvar',()=>void save(),false,!dirty)}</View></View>
 </KeyboardAvoidingView>;
}
const s=StyleSheet.create({
 screen:{flex:1,backgroundColor:c.background},content:{padding:20,gap:16,paddingBottom:24,width:'100%',maxWidth:640,alignSelf:'center'},loading:{flex:1,alignItems:'center',justifyContent:'center',padding:24,gap:16},
 title:{fontSize:28,fontWeight:'800',color:colors.ink},overline:{fontSize:11,fontWeight:'700',letterSpacing:1.3,color:colors.secondary},subtitle:{fontSize:15,lineHeight:23,color:colors.secondary},heading:{fontSize:19,fontWeight:'700',color:colors.ink},label:{fontSize:15,fontWeight:'600',color:colors.ink},help:{fontSize:13,lineHeight:20,color:colors.secondary},
 badge:{color:c.primary,fontWeight:'700',fontSize:13},url:{fontSize:14,lineHeight:22,color:c.primary},
 actions:{flexDirection:'row',flexWrap:'wrap',gap:8},
 toggle:{flexDirection:'row',alignItems:'center',justifyContent:'space-between',gap:12,paddingVertical:12,borderTopWidth:1,borderColor:c.border},toggleText:{flex:1,gap:3},
 chips:{flexDirection:'row',flexWrap:'wrap',gap:8},chip:{paddingVertical:10,paddingHorizontal:12,borderWidth:1,borderColor:c.border,borderRadius:16,backgroundColor:'white',minHeight:44},chipText:{color:c.primary,fontSize:14},selected:{backgroundColor:c.selected,borderColor:c.primary},
 person:{borderWidth:1,borderColor:c.border,borderRadius:18,overflow:'hidden'},personHead:{padding:12,flexDirection:'row',alignItems:'center',gap:10,flexWrap:'wrap'},personInfo:{flex:1,minWidth:100},initials:{width:40,height:40,borderRadius:20,backgroundColor:c.selected,alignItems:'center',justifyContent:'center'},initialsText:{fontWeight:'700',color:c.primary},edit:{color:c.primary,fontWeight:'700',fontSize:13},editor:{padding:12,gap:12,backgroundColor:'#fbfcfb',borderTopWidth:1,borderColor:c.border},
 tabs:{flexDirection:'row',gap:8},tab:{flex:1,padding:12,borderWidth:1,borderColor:c.border,borderRadius:16,alignItems:'center'},service:{paddingVertical:14,borderBottomWidth:1,borderColor:c.border},day:{padding:12,backgroundColor:'white',borderWidth:1,borderColor:c.border,borderRadius:10},timeRow:{flexDirection:'row',flexWrap:'wrap',gap:10},timeField:{flexGrow:1,flexBasis:130,gap:5,minWidth:130},
 footer:{padding:14,borderTopWidth:1,borderColor:c.border,backgroundColor:'white',gap:8},footerActions:{flexDirection:'row',gap:10,justifyContent:'space-between'},error:{color:'#a73636',fontSize:13,lineHeight:20},notice:{backgroundColor:c.selected,color:c.primary,padding:12,borderRadius:16,lineHeight:21}
});
