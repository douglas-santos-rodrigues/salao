<?php
namespace App\Reservas;

use App\Accounts\Identity;
use App\Models\User;
use Carbon\CarbonImmutable as Time;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class Portal
{
    public const INTERVALOS = [10,15,20,30,40,45,50,60,90,120,150,180,210,240];
    public function empresa(string $slug): object
    {
        $e = DB::table('empresas')->where('slug', $slug)->where('ativo', true)->first() ?? abort(404);
        abort_unless(DB::table('config_agendamento')->where('empresa_id', $e->id)->value('ativo'), 404, 'Link indisponível.');
        return $e;
    }
    public function configuracao(User $u): array
    {
        app(Identity::class)->requireAdmin($u);
        $e = DB::table('empresas')->find($u->empresa_id);
        $c = DB::table('config_agendamento')->where('empresa_id', $e->id)->first();
        $ps = DB::table('profissionais')->where('empresa_id', $e->id)->where('ativo', true)->orderBy('id')->get();
        foreach ($ps as $p) {
            $p->visivel = (bool) DB::table('profissionais_online')->where('empresa_id',$e->id)->where('profissional_id',$p->id)->value('visivel');
            $p->servicos = DB::table('profissional_servicos')->where('empresa_id',$e->id)->where('profissional_id',$p->id)->pluck('servico_id');
            $p->horarios = DB::table('horarios_profissional')->where('empresa_id',$e->id)->where('profissional_id',$p->id)->orderBy('dia_semana')->get();
        }
        return ['slug'=>$e->slug,'url'=>url('/agendar/'.$e->slug),'ativo'=>$c?->ativo ?? false,
            'intervalo_minutos'=>$c?->intervalo_minutos ?? 30,'mostrar_precos'=>$c?->mostrar_precos ?? true,
            'agrupar_categoria'=>$c?->agrupar_categoria ?? false,'profissionais'=>$ps,
            'servicos'=>DB::table('servicos')->where('empresa_id',$e->id)->where('ativo',true)->orderBy('nome')->get()];
    }
    public function salvar(User $u, array $in): array
    {
        app(Identity::class)->requireAdmin($u);
        $d=Validator::make($in,[
            'slug'=>['required','string','max:100','regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',Rule::unique('empresas','slug')->ignore($u->empresa_id)],
            'ativo'=>'required|boolean','mostrar_precos'=>'required|boolean','agrupar_categoria'=>'required|boolean',
            'intervalo_minutos'=>['required','integer',Rule::in(self::INTERVALOS)],
            'profissionais'=>'present|array','profissionais.*.id'=>'required|integer|distinct',
            'profissionais.*.visivel'=>'required|boolean','profissionais.*.servicos'=>'present|array',
            'profissionais.*.servicos.*'=>'integer','profissionais.*.horarios'=>'present|array|max:7',
            'profissionais.*.horarios.*.dia_semana'=>'required|integer|between:0,6',
            'profissionais.*.horarios.*.habilitado'=>'required|boolean',
            'profissionais.*.horarios.*.inicio'=>'required|date_format:H:i',
            'profissionais.*.horarios.*.fim'=>'required|date_format:H:i',
            'profissionais.*.horarios.*.almoco_inicio'=>'nullable|date_format:H:i',
            'profissionais.*.horarios.*.almoco_fim'=>'nullable|date_format:H:i',
        ], [
            'slug.*' => 'Use um endereço disponível, com letras minúsculas, números e hífens.',
            'profissionais.*.horarios.*.inicio.*' => 'Informe o início no formato HH:mm.',
            'profissionais.*.horarios.*.fim.*' => 'Informe o fim no formato HH:mm.',
            'profissionais.*.horarios.*.almoco_inicio.*' => 'Informe a saída para almoço no formato HH:mm.',
            'profissionais.*.horarios.*.almoco_fim.*' => 'Informe o retorno do almoço no formato HH:mm.',
        ])->validate();
        // O serviço pode pertencer a vários profissionais; a unicidade é por lista.
        foreach ($d['profissionais'] as $indice => $profissional) {
            $ids = array_map('intval', $profissional['servicos']);
            if (count($ids) !== count(array_unique($ids))) {
                throw ValidationException::withMessages([
                    "profissionais.{$indice}.servicos" => 'Selecione cada serviço apenas uma vez para este profissional.',
                ]);
            }
        }
        DB::transaction(function() use($u,$d) {
            DB::select('select pg_advisory_xact_lock(hashtextextended(?, 0))', ['portal-slug:'.$d['slug']]);
            if (DB::table('empresas')->where('slug',$d['slug'])->where('id','<>',$u->empresa_id)->exists()) $this->erro('Esse endereço já está em uso.');
            DB::table('empresas')->where('id',$u->empresa_id)->lockForUpdate()->first();
            $prof=DB::table('profissionais')->where('empresa_id',$u->empresa_id)->orderBy('id')->lockForUpdate()->pluck('id')->all();
            $services=DB::table('servicos')->where('empresa_id',$u->empresa_id)->pluck('id')->all();
            foreach($d['profissionais'] as $indice => $p) {
                if(!in_array($p['id'],$prof) || array_diff($p['servicos'],$services)) $this->erro('Equipe ou serviço inválido.');
                $dias=[];
                foreach($p['horarios'] as $diaIndice => $h) {
                    $a=$h['almoco_inicio']??null; $b=$h['almoco_fim']??null;
                    if(in_array($h['dia_semana'],$dias) || $h['fim'] <= $h['inicio'] || (bool)$a !== (bool)$b ||
                        ($a && ($a<$h['inicio'] || $b>$h['fim'] || $a >= $b))) throw ValidationException::withMessages(["profissionais.{$indice}.horarios.{$diaIndice}" => 'Revise a jornada e o almoço deste dia.']);
                    $dias[]=$h['dia_semana'];
                }
                $key=['empresa_id'=>$u->empresa_id,'profissional_id'=>$p['id']];
                DB::table('profissionais_online')->updateOrInsert($key,['visivel'=>$p['visivel']]);
                DB::table('profissional_servicos')->where($key)->whereNotIn('servico_id',$p['servicos'])->delete();
                foreach($p['servicos'] as $s) DB::table('profissional_servicos')->insertOrIgnore($key+['servico_id'=>$s]);
                DB::table('horarios_profissional')->where($key)->delete();
                foreach($p['horarios'] as $h) DB::table('horarios_profissional')->insert($key+array_intersect_key($h,array_flip(['dia_semana','habilitado','inicio','fim','almoco_inicio','almoco_fim'])));
            }
            DB::table('empresas')->where('id',$u->empresa_id)->update(['slug'=>$d['slug']]);
            DB::table('config_agendamento')->updateOrInsert(['empresa_id'=>$u->empresa_id],array_intersect_key($d,array_flip(['ativo','mostrar_precos','agrupar_categoria','intervalo_minutos'])));
        });
        return $this->configuracao($u);
    }
    public function catalogo(object $e): array
    {
        $config=DB::table('config_agendamento')->where('empresa_id',$e->id)->first();
        $ps=DB::table('profissionais as p')->join('profissionais_online as o',function($j){$j->on('o.profissional_id','=','p.id')->on('o.empresa_id','=','p.empresa_id');})
            ->where('p.empresa_id',$e->id)->where('p.ativo',true)->where('p.realiza_servicos',true)->where('o.visivel',true)->get(['p.id','p.nome']);
        foreach($ps as $p)$p->foto_url=app(\App\Accounts\ProfessionalPhotos::class)->url($e->id,$p->id,$e->slug);
        $ss=DB::table('servicos as s')->join('categorias as c','c.id','=','s.categoria_id')->where('s.empresa_id',$e->id)->where('s.ativo',true)->where('c.tipo','servico')->orderBy('c.nome')->orderBy('s.nome')->get(['s.id','s.nome','s.duracao_minutos','s.preco_base','c.nome as categoria']);
        foreach($ss as $s) {
            $s->profissionais=DB::table('profissional_servicos')->where('empresa_id',$e->id)->where('servico_id',$s->id)->whereIn('profissional_id',$ps->pluck('id'))->pluck('profissional_id');
            if(!$config->mostrar_precos) unset($s->preco_base);
        }
        return ['empresa'=>['nome'=>$e->nome,'fuso'=>$e->fuso],'config'=>$config,'profissionais'=>$ps,'servicos'=>$ss->filter(fn($s)=>$s->profissionais->isNotEmpty())->values()];
    }
    public function horarios(object $e, array $in): array
    {
        $d=Validator::make($in,['servico_id'=>'required|integer','profissional_id'=>'required|integer','data'=>'required|date_format:Y-m-d'])->validate();
        $cat=$this->catalogo($e);
        $s=$cat['servicos']->firstWhere('id',$d['servico_id']);
        if(!$s || !$s->profissionais->contains($d['profissional_id'])) return [];
        $day=Time::parse($d['data'],$e->fuso);
        if($day->isBefore(Time::now($e->fuso)->startOfDay()) || $day->gt(Time::now($e->fuso)->addDays(90))) return [];
        if(DB::table('feriados')->where('empresa_id',$e->id)->where('data',$d['data'])->exists()) return [];
        $h=DB::table('horarios_profissional')->where('empresa_id',$e->id)->where('profissional_id',$d['profissional_id'])->where('dia_semana',$day->dayOfWeek)->where('habilitado',true)->first();
        if(!$h) return [];
        $out=[]; $end=Time::parse($d['data'].' '.$h->fim,$e->fuso);
        for($t=Time::parse($d['data'].' '.$h->inicio,$e->fuso); $t->lt($end); $t=$t->addMinutes($cat['config']->intervalo_minutos)) {
            $fim=$t->addMinutes($s->duracao_minutos);
            if($fim->gt($end) || $t->lte(Time::now($e->fuso))) continue;
            if($h->almoco_inicio && $t->lt(Time::parse($d['data'].' '.$h->almoco_fim,$e->fuso)) && $fim->gt(Time::parse($d['data'].' '.$h->almoco_inicio,$e->fuso))) continue;
            foreach(['ausencias','agendamentos'] as $table) {
                $q=DB::table($table)->where('empresa_id',$e->id)->where('profissional_id',$d['profissional_id'])->where('inicio','<',$fim->toIso8601String())->where('fim','>',$t->toIso8601String());
                if($table==='agendamentos') $q->whereNull('excluido_em')->where('status','<>','cancelado');
                if($q->exists()) continue 2;
            }
            $out[]=$t->format('H:i');
        }
        return $out;
    }
    public function reservar(string $slug,array $in): void
    {
        $d=Validator::make($in,['nome'=>'required|string|max:255','telefone'=>['required','string','regex:/^\+?[0-9 ()-]{10,20}$/'],
            'chave'=>'required|uuid','itens'=>'required|array|min:1|max:20','itens.*.servico_id'=>'required|integer',
            'itens.*.profissional_id'=>'required|integer','itens.*.data'=>'required|date_format:Y-m-d','itens.*.hora'=>'required|date_format:H:i'])->validate();
        DB::transaction(function() use($slug,$d) {
            $e=DB::table('empresas')->where('slug',$slug)->lockForUpdate()->first()??abort(404);
            $e=$this->empresa($slug);
            $ids=array_unique(array_column($d['itens'],'profissional_id')); sort($ids);
            DB::table('profissionais')->where('empresa_id',$e->id)->whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get();
            if(DB::table('agendamentos')->where('empresa_id',$e->id)->where('chave_operacao',$d['chave'].':0')->exists()) return;
            $tel=preg_replace('/\D/','',$d['telefone']);
            if(!str_starts_with($d['telefone'],'+') && in_array(strlen($tel),[10,11])) $tel='55'.$tel;
            if(!preg_match('/^[1-9][0-9]{7,14}$/',$tel)) $this->erro('Informe um celular válido com DDD.');
            $tel='+'.$tel;
            $clientes=DB::table('clientes')->where('empresa_id',$e->id)->where('telefone',$tel)->get(['id','ativo']);
            if($clientes->count()>1 || ($clientes->count()===1 && !$clientes[0]->ativo)) $this->erro('Não foi possível concluir com esse celular. Entre em contato com a barbearia.');
            $cliente=$clientes->count()===1 ? $clientes[0]->id : DB::table('clientes')->insertGetId(['empresa_id'=>$e->id,'nome'=>$d['nome'],'telefone'=>$tel]);
            foreach($d['itens'] as $i=>$item) {
                if(!in_array($item['hora'],$this->horarios($e,$item))) $this->erro('Um horário não está mais disponível. Revise o carrinho.');
                $s=DB::table('servicos')->where('empresa_id',$e->id)->find($item['servico_id']);
                $t=Time::parse($item['data'].' '.$item['hora'],$e->fuso);
                $a=DB::table('agendamentos')->insertGetId(['empresa_id'=>$e->id,'cliente_id'=>$cliente,'profissional_id'=>$item['profissional_id'],'inicio'=>$t->toIso8601String(),'fim'=>$t->addMinutes($s->duracao_minutos)->toIso8601String(),'origem'=>'web','chave_operacao'=>$d['chave'].':'.$i]);
                DB::table('agendamento_servicos')->insert(['empresa_id'=>$e->id,'agendamento_id'=>$a,'servico_id'=>$s->id,'preco_estimado'=>$s->preco_base,'duracao_minutos'=>$s->duracao_minutos]);
            }
        });
    }
    private function erro(string $m): never { throw ValidationException::withMessages(['reserva'=>$m]); }
}
