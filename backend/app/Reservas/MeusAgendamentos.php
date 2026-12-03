<?php
namespace App\Reservas;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class MeusAgendamentos {
 public function __construct(private Portal $portal) {}
 public function acessar(Request $r,string $slug): void {
  $e=$this->portal->empresa($slug);
  $r->session()->forget(['portal_consulta','portal_verificado','portal_desafio']);
  $d=Validator::make($r->all(),['telefone'=>['required','string','max:40','regex:/^\+?[0-9().\s-]+$/D']])->validate();
  $tel=preg_replace('/\D/','',$d['telefone']);
  if(!str_starts_with($d['telefone'],'+') && in_array(strlen($tel),[10,11])) $tel='55'.$tel;
  $valido=str_starts_with($tel,'55') ? preg_match('/^55[1-9][0-9]{9,10}$/D',$tel)
   : str_starts_with($d['telefone'],'+') && preg_match('/^[1-9][0-9]{7,14}$/D',$tel);
  if(!$valido) throw ValidationException::withMessages(['telefone'=>'Informe o celular com DDD ou código do país precedido de +.']);
  $r->session()->migrate(true);
  $r->session()->put('portal_consulta',['empresa_id'=>$e->id,'telefone'=>'+'.$tel,'expira'=>now()->addMinutes(30)->timestamp]);
 }
 private function identidade(Request $r,object $e): string {
  $s=$r->session()->get('portal_consulta',[]);
  abort_unless(($s['empresa_id']??null)===$e->id && ($s['expira']??0)>time(),403,'Informe seu celular para acessar seus agendamentos.');
  return $s['telefone'];
 }
 private function reservas(object $e,string $tel) {
  return DB::table('agendamentos as a')->join('clientes as c','c.id','=','a.cliente_id')
   ->where('a.empresa_id',$e->id)->where('c.empresa_id',$e->id)->where('c.telefone',$tel)->whereNull('a.excluido_em');
 }
 public function listar(Request $r,string $slug): array {
  $e=$this->portal->empresa($slug);$tel=$this->identidade($r,$e);
  $rows=$this->reservas($e,$tel)->join('profissionais as p','p.id','=','a.profissional_id')->orderByDesc('a.inicio')->limit(100)
   ->get(['a.id','a.inicio','a.fim','a.status','p.id as profissional_id','p.nome as profissional']);
  $catalogo=$this->portal->catalogo($e);
  $reservaveis=$catalogo['servicos']->pluck('profissionais')->flatten()->unique();
  $profissionais=$catalogo['profissionais']->whereIn('id',$reservaveis)->keyBy('id');
  $prices=DB::table('config_agendamento')->where('empresa_id',$e->id)->value('mostrar_precos');
  foreach($rows as $a){
   $a->profissional_foto_url=$profissionais->get($a->profissional_id)?->foto_url;
   unset($a->profissional_id);
   $services=DB::table('agendamento_servicos as x')->join('servicos as s','s.id','=','x.servico_id')
    ->where('x.empresa_id',$e->id)->where('x.agendamento_id',$a->id)->get(['s.nome','x.preco_estimado']);
   $a->servicos=$services->pluck('nome');
   if($prices) $a->preco=DB::table('agendamento_servicos')->where('empresa_id',$e->id)->where('agendamento_id',$a->id)->selectRaw('sum(preco_estimado)::text as total')->value('total');
   $a->inicio=CarbonImmutable::parse($a->inicio)->setTimezone($e->fuso)->toIso8601String();
   $a->cancelavel=in_array($a->status,['agendado','confirmado']) && CarbonImmutable::parse($a->inicio)->isFuture()
    && !DB::table('comandas')->where('empresa_id',$e->id)->where('agendamento_id',$a->id)->where('status','<>','cancelada')->exists();
  }
  return ['agendamentos'=>$rows];
 }
 public function cancelar(Request $r,string $slug,int $id): void {
  $e=$this->portal->empresa($slug);$tel=$this->identidade($r,$e);
  DB::transaction(function()use($e,$tel,$id){
   DB::table('empresas')->where('id',$e->id)->lockForUpdate()->first();
   $a=$this->reservas($e,$tel)->where('a.id',$id)->first(['a.id','a.profissional_id'])??abort(404);
   DB::table('profissionais')->where('empresa_id',$e->id)->where('id',$a->profissional_id)->lockForUpdate()->first();
   $a=DB::table('agendamentos')->where('empresa_id',$e->id)->where('id',$id)->lockForUpdate()->first();
   if($a->status==='cancelado')return;
   abort_unless(in_array($a->status,['agendado','confirmado']) && CarbonImmutable::parse($a->inicio)->isFuture(),409,'Este agendamento não pode ser cancelado online.');
   abort_if(DB::table('comandas')->where('empresa_id',$e->id)->where('agendamento_id',$id)->where('status','<>','cancelada')->exists(),409,'Entre em contato com a barbearia para cancelar este agendamento.');
   DB::table('agendamentos')->where('id',$id)->where('empresa_id',$e->id)->update(['status'=>'cancelado']);
  });
 }
}
