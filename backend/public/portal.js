(() => {
'use strict';
const {dados:data,base,csrf}=JSON.parse(document.querySelector('#portal-data').textContent);
const $=id=>document.getElementById(id);
const avatar='<span class="avatar" aria-hidden="true"><svg viewBox="0 0 48 48"><circle cx="24" cy="16" r="8"/><path d="M8 40c0-16 32-16 32 0"/></svg></span>';
const money=value=>new Intl.NumberFormat('pt-BR',{style:'currency',currency:'BRL'}).format(value);
const iso=d=>d.toISOString().slice(0,10);
const parts=new Intl.DateTimeFormat('en',{timeZone:data.empresa.fuso,year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date());
const dayZero=['year','month','day'].map(k=>parts.find(p=>p.type===k).value).join('-');
const dateOf=value=>new Date(value+'T12:00:00Z');
const shift=(value,n)=>{const d=dateOf(value);d.setUTCDate(d.getUTCDate()+n);return iso(d);};
const maxDate=shift(dayZero,90);
const dateLabel=value=>new Intl.DateTimeFormat('pt-BR',{timeZone:'UTC',day:'2-digit',month:'2-digit',year:'numeric'}).format(dateOf(value));
function uuid(){return globalThis.crypto?.randomUUID?.()||'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g,c=>{const r=Math.random()*16|0;return(c==='x'?r:(r&3|8)).toString(16);});}
let cart=[],key=uuid(),busy=false,selected=null,professional=null,selectedDate=dayZero,weekStart=dayZero,requestNumber=0,currentScreen='catalog';
$('date').min=dayZero;$('date').max=maxDate;$('date').value=selectedDate;
function button(text,cls,action){const b=document.createElement('button');b.type='button';b.className=cls;b.textContent=text;b.onclick=action;return b;}
function element(tag,text,cls){const el=document.createElement(tag);if(text!==undefined)el.textContent=text;if(cls)el.className=cls;return el;}
function professionalAvatar(url){
 const template=element('div');template.innerHTML=avatar;const photo=template.firstElementChild;
 if(url){const fallback=photo.firstElementChild,img=document.createElement('img');img.src=url;img.alt='';img.onerror=()=>photo.replaceChildren(fallback);photo.replaceChildren(img);}
 return photo;
}
function say(text){$('message').textContent=text;}
function screen(name){requestNumber++;appointmentRequest++;currentScreen=name;['catalog','selection','basket','success','appointments'].forEach(id=>$(id).hidden=id!==name);$('welcome').hidden=name==='success';say('');window.scrollTo({top:0,behavior:'smooth'});}
function serviceMeta(s,parent){parent.append(element('p','◷ '+s.duracao_minutos+' min'));if(s.preco_base!==undefined)parent.append(element('p','▣ a partir de '+money(s.preco_base)));}
function catalog(){
 const groups=new Map();
 data.servicos.forEach(s=>{const key=data.config.agrupar_categoria?s.categoria:'Serviços disponíveis';if(!groups.has(key))groups.set(key,[]);groups.get(key).push(s);});
 if(!groups.size)$('services').append(element('p','Nenhum serviço disponível para agendamento no momento.','empty'));
 groups.forEach((services,name)=>{const group=document.createElement('details');group.open=true;const title=element('summary',name);title.append(element('small',services.length+(services.length===1?' serviço':' serviços')));group.append(title);
 services.forEach(s=>{const row=element('div',undefined,'service-row'),info=element('div');info.append(element('h3',s.nome));serviceMeta(s,info);row.append(info,button('▣  Reservar','reserve',()=>choose(s)));group.append(row);});$('services').append(group);});
}
function choose(s){
 if(busy)return;selected=s;screen('selection');$('selected-service').textContent='Serviço selecionado: '+s.nome;
 const available=data.profissionais.filter(p=>s.profissionais.includes(p.id));professional=null;
 $('calendar').hidden=true;$('time-selection').hidden=true;$('professional-prompt').hidden=false;$('times').replaceChildren();
 $('professionals').replaceChildren();
 available.forEach(p=>{const b=button('','professional',()=>{professional=p;$('calendar').hidden=false;$('time-selection').hidden=false;$('professional-prompt').hidden=true;markProfessionals();void loadTimes();});b.dataset.id=p.id;b.append(professionalAvatar(p.foto_url));
 b.append(element('span',p.nome));b.setAttribute('aria-label','Selecionar '+p.nome);$('professionals').append(b);});
 markProfessionals();renderDays();
}
function markProfessionals(){[...$('professionals').children].forEach(b=>b.setAttribute('aria-pressed',String(Number(b.dataset.id)===professional?.id)));}
function renderDays(){
 $('days').replaceChildren();$('month').textContent=new Intl.DateTimeFormat('pt-BR',{timeZone:'UTC',month:'long',year:'numeric'}).format(dateOf(selectedDate));
 for(let i=0;i<7;i++){
  const value=shift(weekStart,i),d=dateOf(value),b=button('','day',()=>{selectedDate=value;$('date').value=value;renderDays();void loadTimes();});
  b.append(element('small',new Intl.DateTimeFormat('pt-BR',{timeZone:'UTC',weekday:'short'}).format(d).replace('.','')),document.createTextNode(d.getUTCDate()));
  b.disabled=value<dayZero||value>maxDate;b.setAttribute('aria-pressed',String(value===selectedDate));b.setAttribute('aria-label',dateLabel(value));$('days').append(b);
 }
 $('previous').disabled=weekStart<=dayZero;$('next').disabled=shift(weekStart,7)>maxDate;
}
async function json(url,options){
 const response=await fetch(url,{...options,headers:{Accept:'application/json',...options?.headers}});
 if(response.status===204)return {};
 let result;try{result=await response.json();}catch{throw Error('Não foi possível consultar o servidor. Recarregue a página e tente novamente.');}
 if(!response.ok){const error=Error(Object.values(result.errors||{}).flat().join(' ')||result.message||'Não foi possível concluir.');error.status=response.status;throw error;}
 return result;
}
async function loadTimes(){
 const seq=++requestNumber;$('times').replaceChildren();say('');
 if(!selected||!professional)return;
 $('times').append(element('p','Buscando horários…','hint'));
 try{
  const query=new URLSearchParams({servico_id:selected.id,profissional_id:professional.id,data:selectedDate});
  const slots=await json(base+'/horarios?'+query);
  if(seq!==requestNumber||currentScreen!=='selection')return;
  $('times').replaceChildren();
  if(!slots.length)$('times').append(element('p','Nenhum horário disponível neste dia. Escolha outra data.','empty'));
  slots.forEach(h=>$('times').append(button(h,'',()=>add(h))));
 }catch(e){if(seq===requestNumber){$('times').replaceChildren();say(e.message);$('times').append(button('Tentar novamente','neutral',()=>void loadTimes()));}}
}
function add(hour){
 if(busy||!selected||!professional)return;
 cart.push({servico_id:selected.id,profissional_id:professional.id,data:selectedDate,hora:hour,service:selected,professional:professional.nome});
 key=uuid();renderCart();showCart(false);$('added').showModal();
}
function renderCart(){
 $('count').textContent=cart.length;$('cart').replaceChildren();
 if(!cart.length)$('cart').append(element('p','Seu carrinho está vazio. Escolha um serviço para começar.','empty'));
 cart.forEach((item,i)=>{
  const card=element('div',undefined,'cart-card');card.append(element('h3',item.service.nome));
  const end=new Date(dateOf(item.data).getTime());end.setUTCHours(Number(item.hora.slice(0,2)),Number(item.hora.slice(3)));end.setUTCMinutes(end.getUTCMinutes()+item.service.duracao_minutos);
  card.append(element('p','◷ '+dateLabel(item.data)+', '+item.hora+' às '+end.toISOString().slice(11,16)));
  if(item.service.preco_base!==undefined)card.append(element('p','▣ a partir de '+money(item.service.preco_base)));
  card.append(element('p','Profissional: '+item.professional));
  const remove=button('×','remove',()=>{if(busy)return;cart.splice(i,1);key=uuid();renderCart();if(!cart.length)showCart(false);});remove.setAttribute('aria-label','Remover '+item.service.nome);remove.disabled=busy;card.append(remove);$('cart').append(card);
 });
 $('continue').disabled=!cart.length||busy;
}
function showCart(checkout){screen('basket');renderCart();$('booking').hidden=!checkout||!cart.length;$('basket-actions').hidden=checkout&&cart.length>0;}
function close(){if($('added').open)$('added').close();}
$('cart-link').onclick=()=>{if(!busy)showCart(false);};
$('back-services').onclick=$('more').onclick=()=>{if(!busy)screen('catalog');};
$('continue').onclick=()=>{showCart(true);$('booking').querySelector('input').focus();};
$('back-cart').onclick=()=>{if(!busy)showCart(false);};
$('previous').onclick=()=>{weekStart=shift(weekStart,-7);if(weekStart<dayZero)weekStart=dayZero;selectedDate=weekStart;$('date').value=selectedDate;renderDays();void loadTimes();};
$('next').onclick=()=>{weekStart=shift(weekStart,7);selectedDate=weekStart;$('date').value=selectedDate;renderDays();void loadTimes();};
$('date').onchange=()=>{if(!$('date').value||!$('date').validity.valid)return;selectedDate=$('date').value;weekStart=selectedDate;renderDays();void loadTimes();};
$('close-dialog').onclick=close;
$('dialog-continue').onclick=()=>{close();showCart(true);$('booking').querySelector('input').focus();};
$('dialog-more').onclick=()=>{close();screen('catalog');};
$('dialog-cart').onclick=()=>{close();showCart(false);};
$('restart').onclick=()=>screen('catalog');
$('booking').onsubmit=async event=>{
 event.preventDefault();if(busy||!cart.length)return;
 busy=true;renderCart();$('finish').disabled=true;$('finish').textContent='Confirmando…';say('Confirmando seu agendamento…');
 try{
  const fields=Object.fromEntries(new FormData(event.target));
  await json(base,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({...fields,chave:key,itens:cart.map(({servico_id,profissional_id,data,hora})=>({servico_id,profissional_id,data,hora}))})});
  $('success-detail').textContent=cart.map(i=>i.service.nome+' com '+i.professional+' em '+dateLabel(i.data)+' às '+i.hora).join(' · ');
  cart=[];key=uuid();renderCart();event.target.reset();screen('success');$('success').setAttribute('tabindex','-1');$('success').focus();
 }catch(e){say(e.message);}
 finally{busy=false;renderCart();$('finish').disabled=false;$('finish').textContent='Finalizar';}
};

let cancelId=null,appointmentBusy=false,appointmentRequest=0;
const postPortal=(path,payload={})=>json(base+path,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(payload)});
function phoneForm(){ say('');$('appointments-list').replaceChildren();$('logout-phone').hidden=true;$('phone-error').textContent='';if(!$('phone-dialog').open)$('phone-dialog').showModal(); }
async function showAppointments(){
 if(busy)return;
 const seq=++appointmentRequest;
 say('Carregando agendamentos…');
 try{
  const result=await json(base+'/meus');if(seq!==appointmentRequest)return;
  screen('appointments');$('appointments-list').replaceChildren();$('logout-phone').hidden=false;
  if(!result.agendamentos.length)$('appointments-list').append(element('p','Nenhum agendamento encontrado para este celular.','empty'));
  result.agendamentos.forEach(a=>{
   const card=element('article',undefined,'appointment-card '+a.status),photo=professionalAvatar(a.profissional_foto_url);
   const info=element('div',undefined,'appointment-info');
   info.append(element('p',a.servicos.join(', ')));
   const localDate=a.inicio.slice(0,10),hour=a.inicio.slice(11,16);
   info.append(element('p',dateLabel(localDate)+' às '+hour),element('p','Profissional: '+a.profissional));
   if(a.preco!==undefined && a.preco!==null)info.append(element('p','▣ a partir de '+money(a.preco)));
   const actions=element('div',undefined,'appointment-actions');actions.append(element('span',a.status,'status-badge'));
   if(a.cancelavel){const remove=button('','remove',()=>{cancelId=a.id;$('cancel-dialog').showModal();});remove.innerHTML='<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 6h18M9 6V4h6v2M5 6l1 14h12l1-14M10 10v6M14 10v6"/></svg>';remove.setAttribute('aria-label','Cancelar '+a.servicos.join(', '));remove.title='Cancelar agendamento';actions.append(remove);}
   card.append(photo,info,actions);$('appointments-list').append(card);
  });
 }catch(e){if(seq!==appointmentRequest)return;if(e.status===403){phoneForm();}else{say(e.message);$('appointments-list').replaceChildren(button('Tentar novamente','neutral',()=>void showAppointments()));}}
}
$('my-link').onclick=$('success-appointments').onclick=()=>void showAppointments();
$('new-appointment').onclick=()=>{if(!appointmentBusy)screen('catalog');};
$('keep-appointment').onclick=()=>{if(!appointmentBusy)$('cancel-dialog').close();};
$('confirm-cancel').onclick=async()=>{
 if(appointmentBusy||cancelId===null)return;appointmentBusy=true;$('confirm-cancel').disabled=true;
 try{await postPortal('/meus/'+cancelId+'/cancelar');$('cancel-dialog').close();await showAppointments();say('Agendamento cancelado.');}
 catch(e){$('cancel-dialog').close();if(e.status===403)phoneForm();say(e.message);}
 finally{appointmentBusy=false;$('confirm-cancel').disabled=false;cancelId=null;}
};

$('phone-form').onsubmit=async event=>{
 event.preventDefault();if(appointmentBusy)return;appointmentBusy=true;const b=event.target.querySelector('button[type=submit]');b.disabled=true;$('phone-error').textContent='';
 try{await postPortal('/acessar',Object.fromEntries(new FormData(event.target)));$('phone-dialog').close();await showAppointments();}
 catch(e){$('phone-error').textContent=e.message;}finally{appointmentBusy=false;b.disabled=false;}
};
function closePhone(){if(!appointmentBusy)$('phone-dialog').close();}
$('close-phone').onclick=$('back-phone').onclick=closePhone;
async function logoutPhone(){if(appointmentBusy)return;try{await postPortal('/sair');appointmentRequest++;$('appointments-list').replaceChildren();screen('catalog');phoneForm();say('');}catch(e){say(e.message);}}
$('logout-phone').onclick=()=>void logoutPhone();
catalog();renderCart();
})();
