<?php

namespace App\Console\Commands;

use App\Catalogo\PermissoesCatalogo;
use App\Clientes\PermissoesClientes;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class SeedPilot extends Command
{
    protected $signature = 'barbearia:demo {--data= : Data dos horários no formato AAAA-MM-DD}';

    protected $description = 'Cria duas barbearias fictícias para testar o login e a agenda';

    private const PHONE = '+5511990000101';

    private const PASSWORD = 'PilotoBarbearia2026!';

    private const TIMEZONE = 'America/Sao_Paulo';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('A carga de demonstração está disponível em ambiente local ou de teste.');

            return self::FAILURE;
        }

        $data = $this->option('data') ?? CarbonImmutable::today(self::TIMEZONE)->toDateString();
        $validation = Validator::make(['data' => $data], [
            'data' => ['required', 'date_format:Y-m-d', 'after_or_equal:0001-01-01'],
        ]);
        if ($validation->fails()) {
            $this->error('Informe a data no formato AAAA-MM-DD.');

            return self::INVALID;
        }
        $dia = CarbonImmutable::createFromFormat('!Y-m-d', $data, self::TIMEZONE);

        $criados = DB::transaction(function () use ($dia): array {
            // Evita duas cargas simultâneas dos mesmos dados de demonstração.
            DB::statement("select pg_advisory_xact_lock(hashtext('barbearia:demo'))");

            return array_filter([
                $this->criarEmpresa('barbearia-demo-centro', 'Barbearia Demo Centro', 'Ana Demo', 'ana.centro@example.com', $dia, true),
                $this->criarEmpresa('barbearia-demo-bairro', 'Barbearia Demo Bairro', 'Bruno Demo', 'bruno.bairro@example.com', $dia, false),
            ]);
        });

        if ($criados === []) {
            $this->info('Empresas de demonstração verificadas; configuração inicial do portal preenchida quando ausente.');
        } else {
            $this->info('Agendamentos fictícios criados em '.$dia->toDateString().' para '.implode(', ', $criados).'.');
        }

        return self::SUCCESS;
    }

    private function criarEmpresa(string $slug, string $nome, string $profissional, string $email, CarbonImmutable $dia, bool $comColega): ?string
    {
        $existente = DB::table('empresas')->where('slug', $slug)->first(['id']);
        if ($existente) {
            if (! DB::table('agendamentos')->where('empresa_id', $existente->id)
                ->where('chave_operacao', 'barbearia:demo:agenda-propria')->exists()) {
                throw new RuntimeException("Já existe uma empresa com o identificador {$slug}.");
            }

            $this->prepararPortal($existente->id);

            return null;
        }

        $empresaId = DB::table('empresas')->insertGetId(['slug' => $slug, 'nome' => $nome, 'fuso' => self::TIMEZONE]);
        DB::table('configuracoes')->insert(['empresa_id' => $empresaId]);
        $perfilId = DB::table('perfis')->insertGetId(['empresa_id' => $empresaId, 'nome' => 'profissional']);
        PermissoesClientes::conceder($empresaId, $perfilId);
        PermissoesCatalogo::conceder($empresaId, $perfilId, 'profissional');
        DB::table('permissoes_perfil')->insert([
            'empresa_id' => $empresaId, 'perfil_id' => $perfilId,
            'recurso' => 'agenda', 'acao' => 'consultar', 'alcance' => 'proprio',
        ]);
        $usuarioId = DB::table('usuarios')->insertGetId([
            'empresa_id' => $empresaId, 'perfil_id' => $perfilId, 'nome' => $profissional,
            'telefone' => self::PHONE, 'email' => $email, 'senha_hash' => Hash::make(self::PASSWORD),
        ]);
        $profissionalId = DB::table('profissionais')->insertGetId([
            'empresa_id' => $empresaId, 'usuario_id' => $usuarioId, 'nome' => $profissional,
        ]);
        $categoriaId = DB::table('categorias')->insertGetId([
            'empresa_id' => $empresaId, 'nome' => 'Cortes Demo', 'tipo' => 'servico',
        ]);
        $servicoId = DB::table('servicos')->insertGetId([
            'empresa_id' => $empresaId, 'categoria_id' => $categoriaId,
            'nome' => 'Corte Demo', 'duracao_minutos' => 30, 'preco_base' => '40.00',
        ]);
        $clienteId = DB::table('clientes')->insertGetId(['empresa_id' => $empresaId, 'nome' => 'Cliente de '.$profissional]);

        $this->criarHorario($empresaId, $profissionalId, $clienteId, $servicoId, $dia->setTime(10, 0), 'barbearia:demo:agenda-propria');

        if ($comColega) {
            $colegaId = DB::table('profissionais')->insertGetId(['empresa_id' => $empresaId, 'nome' => 'Carla Demo']);
            $outroClienteId = DB::table('clientes')->insertGetId(['empresa_id' => $empresaId, 'nome' => 'Cliente de Carla Demo']);
            $this->criarHorario($empresaId, $colegaId, $outroClienteId, $servicoId, $dia->setTime(10, 30), 'barbearia:demo:agenda-colega');
        }

        $this->prepararPortal($empresaId);

        return $slug;
    }

    private function prepararPortal(int $empresaId): void
    {
        DB::table('empresas')->where('id', $empresaId)->lockForUpdate()->first();
        // Não reativa links que o Admin desativou nem substitui ajustes existentes.
        if (DB::table('config_agendamento')->where('empresa_id', $empresaId)->exists()) {
            return;
        }
        DB::table('config_agendamento')->insert(['empresa_id' => $empresaId, 'ativo' => true]);
        $profissionais = DB::table('profissionais')->where('empresa_id', $empresaId)
            ->where('ativo', true)->orderBy('id')->lockForUpdate()->get(['id']);
        $servicos = DB::table('servicos')->where('empresa_id', $empresaId)->where('ativo', true)->pluck('id');
        foreach ($profissionais as $profissional) {
            $chave = ['empresa_id' => $empresaId, 'profissional_id' => $profissional->id];
            DB::table('profissionais_online')->insertOrIgnore($chave + ['visivel' => true]);
            foreach ($servicos as $servicoId) {
                DB::table('profissional_servicos')->insertOrIgnore($chave + ['servico_id' => $servicoId]);
            }
            foreach (range(0, 6) as $dia) {
                DB::table('horarios_profissional')->insertOrIgnore($chave + [
                    'dia_semana' => $dia, 'inicio' => '09:00', 'fim' => '18:00',
                    'almoco_inicio' => '12:00', 'almoco_fim' => '13:00',
                ]);
            }
        }
    }

    private function criarHorario(
        int $empresa,
        int $profissional,
        int $cliente,
        int $servico,
        CarbonImmutable $inicio,
        string $chave,
    ): void
    {
        DB::table('horarios_profissional')->insert([
            'empresa_id' => $empresa, 'profissional_id' => $profissional, 'dia_semana' => $inicio->dayOfWeek,
            'inicio' => '09:00', 'fim' => '18:00', 'almoco_inicio' => '12:00', 'almoco_fim' => '13:00',
        ]);
        DB::table('profissional_servicos')->insert([
            'empresa_id' => $empresa, 'profissional_id' => $profissional, 'servico_id' => $servico,
        ]);
        $agendamento = DB::table('agendamentos')->insertGetId([
            'empresa_id' => $empresa, 'profissional_id' => $profissional, 'cliente_id' => $cliente,
            'inicio' => $inicio->toIso8601String(), 'fim' => $inicio->addMinutes(30)->toIso8601String(),
            'status' => 'confirmado', 'incluir_comanda' => false, 'chave_operacao' => $chave,
        ]);
        DB::table('agendamento_servicos')->insert([
            'empresa_id' => $empresa, 'agendamento_id' => $agendamento, 'servico_id' => $servico,
            'preco_estimado' => '40.00', 'duracao_minutos' => 30,
        ]);
    }
}
