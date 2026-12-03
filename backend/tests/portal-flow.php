<?php
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\CarbonImmutable;
endpoint('GET','/api/v1/link',401);
endpoint('GET','/api/v1/link',403,bearer:$professionalToken);
endpoint('GET','/api/v1/link',403,bearer:$receptionToken);
$config=$json(endpoint('GET','/api/v1/link',200,bearer:$appToken));
$pid=$config['profissionais'][0]['id'];
$cid=DB::table('categorias')->insertGetId(['empresa_id'=>$appCompany,'tipo'=>'servico','nome'=>'Portal teste']);
$sid=DB::table('servicos')->insertGetId(['empresa_id'=>$appCompany,'categoria_id'=>$cid,'nome'=>'Corte público','duracao_minutos'=>25,'preco_base'=>'35.10']);
$day=CarbonImmutable::now('America/Sao_Paulo')->addDays(2);
$config['ativo']=true; $config['slug']='portal-teste';
$config['profissionais']=[['id'=>$pid,'visivel'=>true,'servicos'=>[$sid],'horarios'=>[
 ['dia_semana'=>$day->dayOfWeek,'habilitado'=>true,'inicio'=>'08:00','fim'=>'18:00','almoco_inicio'=>'12:00','almoco_fim'=>'13:00']
]]];
endpoint('PUT','/api/v1/link',200,$config,$appToken);
$secondProfessional=DB::table('profissionais')->insertGetId(['empresa_id'=>$appCompany,'nome'=>'Segundo profissional portal']);
$shared=$config;
$shared['profissionais'][]=['id'=>$secondProfessional,'visivel'=>true,'servicos'=>[$sid],'horarios'=>[]];
endpoint('PUT','/api/v1/link',200,$shared,$appToken);
check(DB::table('profissional_servicos')->where('empresa_id',$appCompany)->where('servico_id',$sid)->whereIn('profissional_id',[$pid,$secondProfessional])->count()===2,
    'Mesmo serviço deve ser permitido para profissionais diferentes.');
$duplicate=$shared;$duplicate['profissionais'][0]['servicos']=[$sid,(string)$sid];
$invalid=$json(endpoint('PUT','/api/v1/link',422,$duplicate,$appToken));
check(isset($invalid['errors']['profissionais.0.servicos']),'Repetição deve ser validada dentro do profissional.');
endpoint('POST','/painel/link',302,openForm('/painel/link',$appBrowser)+['config_json'=>json_encode($shared)],browser:$appBrowser);
check(DB::table('profissional_servicos')->where('empresa_id',$appCompany)->where('servico_id',$sid)->whereIn('profissional_id',[$pid,$secondProfessional])->count()===2,
    'Painel deve salvar serviço compartilhado entre profissionais.');

// A edição inválida precisa voltar ao navegador sem perder o rascunho.
$draft=$shared;$draft['slug']='ENDERECO INVALIDO';
endpoint('POST','/painel/link',302,openForm('/painel/link',$appBrowser)+['config_json'=>json_encode($draft)],browser:$appBrowser);
$html=endpoint('GET','/painel/link',200,browser:$appBrowser)->getContent();
preg_match('~<script id="link-settings-data"[^>]*>(.*?)</script>~s',$html,$match);
$boot=json_decode($match[1],true,flags:JSON_THROW_ON_ERROR);
check(json_decode($boot['draft'],true)['slug']==='ENDERECO INVALIDO','Rascunho enviado deve ser preservado após validação.');
check(isset($boot['errors']['slug'])&&$boot['saved']['slug']==='portal-teste','Erro de campo e último estado salvo independentes.');
$invalidHours=$shared;$invalidHours['profissionais'][0]['horarios'][0]['fim']='07:00';
$result=$json(endpoint('PUT','/api/v1/link',422,$invalidHours,$appToken));
check(isset($result['errors']['profissionais.0.horarios.0']),'Erro de jornada deve apontar profissional e dia.');

$again=$json(endpoint('GET','/api/v1/link',200,bearer:$appToken));
foreach($again['profissionais'] as &$person) foreach($person['horarios'] as &$h) foreach(['inicio','fim','almoco_inicio','almoco_fim'] as $k) $h[$k]=$h[$k]?substr($h[$k],0,5):null;
unset($person,$h);
endpoint('PUT','/api/v1/link',200,$again,$appToken);
endpoint('GET','/painel/link',200,browser:$appBrowser);
endpoint('GET','/agendar/portal-teste',200);
$item=['servico_id'=>$sid,'profissional_id'=>$pid,'data'=>$day->format('Y-m-d'),'hora'=>'08:00'];
$portal=app(\App\Reservas\Portal::class);
$slots=$portal->horarios($portal->empresa('portal-teste'),$item);
check(in_array('08:00',$slots)&&!in_array('12:00',$slots),'Jornada e almoço.');
$booking=['nome'=>'Cliente público','telefone'=>'11987654321','chave'=>(string) Str::uuid(),'itens'=>[$item]];
$portal->reservar('portal-teste',$booking);
$portal->reservar('portal-teste',$booking);
check(DB::table('agendamentos')->where('chave_operacao',$booking['chave'].':0')->count()===1,'Idempotência.');
check(CarbonImmutable::parse(DB::table('agendamentos')->where('chave_operacao',$booking['chave'].':0')->value('inicio'))->setTimezone('America/Sao_Paulo')->format('H:i')==='08:00','Fuso horário preservado na gravação.');
$before=DB::table('clientes')->count();
try {
 $portal->reservar('portal-teste',['telefone'=>'11912345678','chave'=>(string) Str::uuid(),'itens'=>[array_replace($item,['hora'=>'09:00']),$item]]+$booking);
 throw new RuntimeException('Esperava conflito.');
} catch (\Illuminate\Validation\ValidationException $e) {}
check(DB::table('clientes')->count()===$before,'Rollback do cliente.');
$slots=$portal->horarios($portal->empresa('portal-teste'),$item);
check(!in_array('08:00',$slots)&&in_array('08:30',$slots)&&in_array('09:00',$slots),'Disponibilidade e rollback.');
$portal->reservar('portal-teste',['chave'=>(string) Str::uuid(),'itens'=>[array_replace($item,['hora'=>'10:00'])]]+$booking);
check(DB::table('clientes')->count()===$before,'Cadastro único reutilizado.');
$bad=$config; $bad['profissionais'][0]['id']=999999;
endpoint('PUT','/api/v1/link',422,$bad,$appToken);

$e=$portal->empresa('portal-teste');
DB::table('ausencias')->insert(['empresa_id'=>$appCompany,'profissional_id'=>$pid,'inicio'=>$day->setTime(14,0)->toIso8601String(),'fim'=>$day->setTime(15,0)->toIso8601String()]);
check(!in_array('14:00',$portal->horarios($e,$item)),'Ausências bloqueiam horários.');
DB::table('feriados')->insert(['empresa_id'=>$appCompany,'data'=>$day->format('Y-m-d'),'descricao'=>'Teste']);
check($portal->horarios($e,$item)===[],'Feriado bloqueia dia.');
DB::table('feriados')->where('empresa_id',$appCompany)->where('data',$day->format('Y-m-d'))->delete();
DB::table('profissionais_online')->where('empresa_id',$appCompany)->where('profissional_id',$pid)->update(['visivel'=>false]);
check($portal->horarios($e,$item)===[],'Profissional oculto não oferece horários.');
$foreign=$config; $foreign['slug']=DB::table('empresas')->where('id','<>',$appCompany)->value('slug');
endpoint('PUT','/api/v1/link',422,$foreign,$appToken);
$config['ativo']=false;
endpoint('PUT','/api/v1/link',200,$config,$appToken);
endpoint('GET','/agendar/portal-teste',404);
echo "Portal: configuração, permissões, reserva, idempotência e rollback verificados.\n";
