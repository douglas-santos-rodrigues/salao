<?php

namespace App\Agenda;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class ConsultaDiaria
{
    public function executar(User $usuario, ?string $data, ?int $profissionalId): array
    {
        $empresa = DB::table('empresas')->where('id', $usuario->empresa_id)->where('ativo', true)
            ->first(['id', 'fuso']);
        abort_unless($empresa, 403);

        $perfil = DB::table('perfis')->where('empresa_id', $empresa->id)->where('id', $usuario->perfil_id)
            ->value('nome');
        $alcance = $perfil === 'gestor' ? 'todos' : DB::table('permissoes_perfil')
            ->where('empresa_id', $empresa->id)
            ->where('perfil_id', $usuario->perfil_id)
            ->where('recurso', 'agenda')
            ->where('acao', 'consultar')
            ->value('alcance');
        abort_unless(in_array($alcance, ['proprio', 'todos'], true), 403);

        if ($alcance === 'proprio') {
            $proprio = DB::table('profissionais')->where('empresa_id', $empresa->id)
                ->where('usuario_id', $usuario->id)->where('ativo', true)->value('id');
            abort_unless($proprio && ($profissionalId === null || $profissionalId === (int) $proprio), 403);
            $profissionalId = (int) $proprio;
        } elseif ($profissionalId !== null) {
            abort_unless(DB::table('profissionais')->where('empresa_id', $empresa->id)
                ->where('id', $profissionalId)->exists(), 404);
        }

        $fuso = $empresa->fuso;
        $inicio = $data === null ? CarbonImmutable::today($fuso)
            : CarbonImmutable::createFromFormat('!Y-m-d', $data, $fuso);
        $fim = $inicio->addDay()->startOfDay();

        $agendamentos = DB::table('agendamentos as agenda')
            ->join('profissionais', function (JoinClause $join): void {
                $join->on('profissionais.empresa_id', '=', 'agenda.empresa_id')
                    ->on('profissionais.id', '=', 'agenda.profissional_id');
            })
            ->join('clientes', function (JoinClause $join): void {
                $join->on('clientes.empresa_id', '=', 'agenda.empresa_id')
                    ->on('clientes.id', '=', 'agenda.cliente_id');
            })
            ->where('agenda.empresa_id', $empresa->id)
            ->when($profissionalId !== null, fn ($query) => $query->where('agenda.profissional_id', $profissionalId))
            ->whereNull('agenda.excluido_em')
            ->where('agenda.inicio', '<', $fim->toIso8601String())
            ->where('agenda.fim', '>', $inicio->toIso8601String())
            ->orderBy('agenda.inicio')->orderBy('agenda.id')
            ->get([
                'agenda.id', 'agenda.inicio', 'agenda.fim', 'agenda.status',
                'agenda.cliente_id', 'clientes.nome as cliente_nome',
                'agenda.profissional_id', 'profissionais.nome as profissional_nome',
            ])
            ->map(fn (object $reserva): array => [
                'id' => $reserva->id,
                'inicio' => CarbonImmutable::parse($reserva->inicio)->setTimezone($fuso)->toIso8601String(),
                'fim' => CarbonImmutable::parse($reserva->fim)->setTimezone($fuso)->toIso8601String(),
                'status' => $reserva->status,
                'cliente' => ['id' => $reserva->cliente_id, 'nome' => $reserva->cliente_nome],
                'profissional' => ['id' => $reserva->profissional_id, 'nome' => $reserva->profissional_nome, 'foto_url' => app(\App\Accounts\ProfessionalPhotos::class)->url($empresa->id,$reserva->profissional_id)],
            ])->all();

        return ['data' => $inicio->toDateString(), 'fuso' => $fuso, 'agendamentos' => $agendamentos];
    }
}
