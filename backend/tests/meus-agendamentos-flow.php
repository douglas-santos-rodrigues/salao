<?php
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Reservas\MeusAgendamentos;
use Symfony\Component\HttpKernel\Exception\HttpException;
check($console->call('migrate',['--path'=>['database/migrations/2026_12_02_000000_create_portal_challenges.php'],'--force'=>true])===0,$console->output());
DB::table('config_agendamento')->where('empresa_id',$appCompany)->update(['ativo'=>true]);
$service=app(MeusAgendamentos::class);
$session=$app['session']->driver();$session->flush();
$req=Request::create('/','POST');$req->setLaravelSession($session);
try{$service->listar($req,'portal-teste');throw new RuntimeException('Consulta sem sessão.');}catch(HttpException $e){check($e->getStatusCode()===403,'Consulta exige informar celular.');}
$req->merge(['telefone'=>'inválido']);
try{$service->acessar($req,'portal-teste');throw new RuntimeException('Celular inválido aceito.');}catch(\Illuminate\Validation\ValidationException $e){}
$req->merge(['telefone'=>'(11) 98765-4321']);
$service->acessar($req,'portal-teste');
check($session->get('portal_consulta')['telefone']==='+5511987654321','Celular normalizado sem código.');
check(!$session->has('portal_verificado'),'Consulta não indica posse verificada.');
$items=$service->listar($req,'portal-teste')['agendamentos'];
check(count($items)===2,'Listar apenas reservas do celular informado.');
check($items[0]->profissional_foto_url===null,'Profissional sem foto mantém avatar padrão.');
$photoProfessional=DB::table('agendamentos')->where('id',$items[0]->id)->value('profissional_id');
\Illuminate\Support\Facades\Storage::fake('local');
$photoPath='team/'.$appCompany.'/meus-agendamentos.png';
\Illuminate\Support\Facades\Storage::disk('local')->put($photoPath,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl6fN8AAAAASUVORK5CYII='));
DB::table('profissionais')->where('id',$photoProfessional)->update(['foto_url'=>$photoPath]);
$photoItems=$service->listar($req,'portal-teste')['agendamentos'];
check(str_contains($photoItems[0]->profissional_foto_url,'/agendar/portal-teste/profissionais/'.$photoProfessional.'/foto?v=')
 && !str_contains($photoItems[0]->profissional_foto_url,'team/'),'Consulta retorna URL pública versionada sem caminho privado.');
check(is_string($photoItems[0]->profissional),'Nome do profissional preserva contrato existente.');
DB::table('profissionais_online')->where('empresa_id',$appCompany)->where('profissional_id',$photoProfessional)->update(['visivel'=>false]);
check($service->listar($req,'portal-teste')['agendamentos'][0]->profissional_foto_url===null,'Profissional oculto não expõe foto no histórico.');
DB::table('profissionais_online')->where('empresa_id',$appCompany)->where('profissional_id',$photoProfessional)->update(['visivel'=>true]);
$photoLinks=DB::table('profissional_servicos')->where('empresa_id',$appCompany)->where('profissional_id',$photoProfessional)->get(['empresa_id','profissional_id','servico_id','comissao_percentual','criado_em'])->map(fn($row)=>(array)$row)->all();
DB::table('profissional_servicos')->where('empresa_id',$appCompany)->where('profissional_id',$photoProfessional)->delete();
check($service->listar($req,'portal-teste')['agendamentos'][0]->profissional_foto_url===null,'Profissional sem serviço reservável não expõe foto.');
DB::table('profissional_servicos')->insert($photoLinks);
DB::table('profissionais')->where('id',$photoProfessional)->update(['foto_url'=>null]);
\Illuminate\Support\Facades\Storage::disk('local')->delete($photoPath);
$id=$items[0]->id;
$service->cancelar($req,'portal-teste',$id);$service->cancelar($req,'portal-teste',$id);
check(DB::table('agendamentos')->where('id',$id)->value('status')==='cancelado','Cancelamento idempotente preserva reserva.');
try{$service->cancelar($req,'portal-teste',99999999);throw new RuntimeException('Reserva alheia.');}catch(HttpException $e){check($e->getStatusCode()===404,'ID alheio não pode cancelar.');}

$remaining=$items[1]->id;
DB::table('agendamentos')->where('id',$remaining)->update(['status'=>'finalizado']);
try{$service->cancelar($req,'portal-teste',$remaining);throw new RuntimeException('Cancelou finalizado.');}catch(HttpException $e){check($e->getStatusCode()===409,'Finalizados preservados.');}
DB::table('agendamentos')->where('id',$remaining)->update(['status'=>'confirmado']);
$a=DB::table('agendamentos')->find($remaining);
$comanda=DB::table('comandas')->insertGetId(['empresa_id'=>$appCompany,'cliente_id'=>$a->cliente_id,'agendamento_id'=>$remaining,'data_operacao'=>now()->toDateString()]);
try{$service->cancelar($req,'portal-teste',$remaining);throw new RuntimeException('Cancelou com comanda.');}catch(HttpException $e){check($e->getStatusCode()===409,'Comanda preservada.');}
check(DB::table('comandas')->where('id',$comanda)->value('status')==='aberta','Não alterar financeiro.');
$verified=$session->get('portal_consulta');$verified['expira']=time()-1;$session->put('portal_consulta',$verified);
try{$service->listar($req,'portal-teste');throw new RuntimeException('Sessão expirada.');}catch(HttpException $e){check($e->getStatusCode()===403,'Sessão expira.');}

$req->merge(['telefone'=>'11911112222']);$service->acessar($req,'portal-teste');
check(count($service->listar($req,'portal-teste')['agendamentos'])===0,'Trocar telefone não expõe reservas anteriores.');
try{$service->cancelar($req,'portal-teste',$remaining);throw new RuntimeException('Cancelou reserva de outro celular.');}catch(HttpException $e){check($e->getStatusCode()===404,'Cancelamento limitado ao celular informado.');}
$req->merge(['telefone'=>'errado']);
try{$service->acessar($req,'portal-teste');}catch(\Illuminate\Validation\ValidationException $e){}
check(!$session->has('portal_consulta'),'Entrada inválida elimina consulta anterior.');
$session->flush();
echo "Meus agendamentos: celular, sessão, isolamento e cancelamento verificados.\n";
