(() => {
'use strict';
const boot=JSON.parse(document.getElementById('link-settings-data').textContent),$=id=>document.getElementById(id);
const days=['Domingo','Segunda','Terça','Quarta','Quinta','Sexta','Sábado'],copy=v=>JSON.parse(JSON.stringify(v));
function normalize(d){const c=copy(d);c.profissionais.forEach(p=>p.horarios=days.map((_,dia)=>{const h=p.horarios.find(h=>h.dia_semana===dia);return {dia_semana:dia,habilitado:h?.habilitado??false,inicio:h?(h.inicio?.slice(0,5)??''):'08:00',fim:h?(h.fim?.slice(0,5)??''):'18:00',almoco_inicio:h?.almoco_inicio?.slice(0,5)||null,almoco_fim:h?.almoco_fim?.slice(0,5)||null};}));return c;}
const saved=normalize(boot.saved);let cfg=copy(saved),errors=boot.errors||{},opened=null,tab='servicos',submitting=false;
try{const draft=JSON.parse(boot.draft);if(draft&&typeof draft==='object'){for(const k of ['slug','intervalo_minutos','ativo','mostrar_precos','agrupar_categoria'])if(k in draft)cfg[k]=draft[k];cfg.profissionais.forEach(p=>{const old=draft.profissionais?.find(x=>Number(x.id)===p.id);if(old){p.visivel=!!old.visivel;if(Array.isArray(old.servicos))p.servicos=old.servicos;if(Array.isArray(old.horarios))p.horarios=old.horarios;}});cfg=normalize(cfg);}}catch{}
function el(tag,text,cls){const n=document.createElement(tag);if(text!==undefined)n.textContent=text;if(cls)n.className=cls;return n;}
function btn(text,fn,cls='ls-secondary'){const b=el('button',text,cls);b.type='button';b.onclick=fn;return b;}
function error(parent,key){Object.entries(errors).filter(([k])=>k===key||k.startsWith(key+'.')).forEach(([,v])=>parent.append(el('small',v.join(' '),'ls-error')));}
function dirty(){return JSON.stringify(cfg)!==JSON.stringify(saved);}
function changed(){const pending=dirty();$('draft-state').textContent=pending?'Alterações ainda não salvas':'Tudo salvo';$('discard').disabled=!pending;$('save').disabled=!pending;$('link-state').textContent=cfg.ativo?'Link ativo':'Link desativado';$('link-state').classList.toggle('inactive',!cfg.ativo);}
function check(parent,title,value,fn,help){const row=el('div',undefined,'ls-option'),label=el('label'),i=el('input');i.type='checkbox';i.checked=value;i.onchange=()=>{fn(i.checked);changed();};const span=el('span',title);if(help)span.append(el('small',help));label.append(i,span);row.append(label);parent.append(row);return i;}
const firstError=Object.keys(errors).find(k=>k.startsWith('profissionais.'));if(firstError){opened=cfg.profissionais[Number(firstError.split('.')[1])]?.id??null;tab=firstError.includes('.horarios')?'horarios':'servicos';}
function render(){
 $('slug').value=cfg.slug;$('interval').replaceChildren();boot.intervalos.forEach(n=>$('interval').add(new Option(n+' minutos',n)));$('interval').value=cfg.intervalo_minutos;
 for(const label of document.querySelectorAll('[data-error]')){label.textContent=(errors[label.dataset.error]||[]).join(' ');label.previousElementSibling?.setAttribute('aria-invalid',String(!!label.textContent));}
 $('preferences').replaceChildren();
 [['ativo','Aceitar reservas pelo link','Desative para interromper novas reservas online.'],['mostrar_precos','Mostrar preços','Exibe o preço a partir de cada serviço.'],['agrupar_categoria','Agrupar por categoria','Organiza o catálogo em grupos de serviços.']].forEach(([k,t,h])=>check($('preferences'),t,cfg[k],v=>cfg[k]=v,h));
 renderTeam();changed();
}
function renderTeam(){
 $('team').replaceChildren();if(!cfg.profissionais.length)$('team').append(el('p','Nenhum profissional ativo. Cadastre a equipe para configurar a disponibilidade.','ls-help'));
 cfg.profissionais.forEach((p,index)=>{
 const card=el('div',undefined,'ls-person'),head=el('div',undefined,'ls-person-head'),info=el('div',undefined,'ls-person-info');
 info.append(el('strong',p.nome),el('small',(p.visivel?'Visível':'Oculto')+' · '+p.servicos.length+' serviços · '+p.horarios.filter(h=>h.habilitado).length+' dias de atendimento'));
 const toggle=btn(opened===p.id?'Fechar':'Configurar',()=>{opened=opened===p.id?null:p.id;tab='servicos';renderTeam();});toggle.setAttribute('aria-expanded',String(opened===p.id));toggle.setAttribute('aria-controls','editor-'+p.id);
 head.append(el('span',p.nome.split(' ').slice(0,2).map(x=>x[0]).join(''),'ls-initials'),info,toggle);card.append(head);error(card,'profissionais.'+index);
 if(opened===p.id){
 const editor=el('div',undefined,'ls-editor');editor.id='editor-'+p.id;
 check(editor,'Visível para os clientes',p.visivel,v=>{p.visivel=v;refreshSummary();});
 const tabs=el('div',undefined,'ls-tabs');tabs.setAttribute('role','tablist');
 ['servicos','horarios'].forEach(k=>{const b=btn(k==='servicos'?'Serviços':'Horários',()=>{tab=k;renderTeam();},'ls-tab');b.setAttribute('role','tab');b.setAttribute('aria-selected',String(tab===k));tabs.append(b);});editor.append(tabs);
 if(tab==='servicos'){
 const search=el('input');search.type='search';search.placeholder='Buscar serviço';search.setAttribute('aria-label','Buscar serviço de '+p.nome);
 const count=el('p',p.servicos.length+' serviços selecionados','ls-help'),list=el('div',undefined,'ls-service-list');
 const build=()=>{list.replaceChildren();const services=cfg.servicos.filter(s=>s.nome.toLocaleLowerCase().includes(search.value.toLocaleLowerCase()));if(!services.length)list.append(el('p','Nenhum serviço encontrado.','ls-help'));
 services.forEach(s=>{const label=el('label',undefined,'ls-service'),i=el('input');i.type='checkbox';i.checked=p.servicos.includes(s.id);i.onchange=()=>{p.servicos=i.checked?[...p.servicos,s.id]:p.servicos.filter(id=>id!==s.id);count.textContent=p.servicos.length+' serviços selecionados';refreshSummary();changed();};label.append(i,document.createTextNode(s.nome));list.append(label);});};
 search.oninput=build;build();editor.append(search,count,list);
 }else{
 p.horarios.forEach((h,d)=>{
 const day=el('div',undefined,'ls-day'),header=el('div',undefined,'ls-day-head'),label=el('label'),enabled=el('input'),state=el('small',h.habilitado?'Atende':'Fechado','ls-help'),fields=el('div',undefined,'ls-times');enabled.type='checkbox';enabled.checked=h.habilitado;
 label.append(enabled,document.createTextNode(days[d]));header.append(label,state);day.append(header);
 const prefix='profissionais.'+index+'.horarios.'+d;
 const field=(key,title)=>{const l=el('label',title),i=el('input');i.type='time';i.value=h[key]||'';i.oninput=()=>{h[key]=i.value||null;changed();};l.append(i);error(l,prefix+'.'+key);fields.append(l);};
 field('inicio','Início do expediente');field('fim','Fim do expediente');
 const lunch=check(fields,'Intervalo de almoço',!!(h.almoco_inicio||h.almoco_fim),v=>{h.almoco_inicio=v?'12:00':null;h.almoco_fim=v?'13:00':null;renderTeam();});
 if(lunch.checked){field('almoco_inicio','Saída para almoço');field('almoco_fim','Retorno do almoço');}
 fields.hidden=!h.habilitado;enabled.onchange=()=>{h.habilitado=enabled.checked;fields.hidden=!h.habilitado;state.textContent=h.habilitado?'Atende':'Fechado';refreshSummary();changed();};day.append(fields);if(errors[prefix])day.append(el('small',errors[prefix].join(' '),'ls-error'));editor.append(day);
 });
 }
 card.append(editor);
 }
 function refreshSummary(){info.lastChild.textContent=(p.visivel?'Visível':'Oculto')+' · '+p.servicos.length+' serviços · '+p.horarios.filter(h=>h.habilitado).length+' dias de atendimento';}
 $('team').append(card);
 });
}
$('slug').oninput=()=>{cfg.slug=$('slug').value;changed();};$('interval').onchange=()=>{cfg.intervalo_minutos=Number($('interval').value);changed();};
$('discard').onclick=()=>{cfg=copy(saved);errors={};render();};
$('settings').onsubmit=()=>{submitting=true;$('payload').value=JSON.stringify(cfg);$('save').disabled=true;$('save').textContent='Salvando…';};
window.addEventListener('beforeunload',e=>{if(dirty()&&!submitting){e.preventDefault();e.returnValue='';}});
$('copy-link').onclick=async()=>{try{await navigator.clipboard.writeText(saved.url);$('copy-feedback').textContent='Link copiado.';}catch{$('copy-feedback').textContent='Selecione o endereço acima para copiar.';}};
render();
})();
