<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            INSERT INTO permissoes_perfil (empresa_id, perfil_id, recurso, acao, alcance)
            SELECT perfis.empresa_id, perfis.id, 'clientes', acoes.acao, 'todos'
            FROM perfis CROSS JOIN (VALUES ('consultar'), ('criar'), ('editar'), ('desativar')) AS acoes(acao)
            WHERE perfis.nome IN ('gestor', 'profissional', 'recepcionista')
            ON CONFLICT (empresa_id, perfil_id, recurso, acao) DO UPDATE SET alcance = EXCLUDED.alcance
            SQL);
    }

    public function down(): void
    {
        DB::table('permissoes_perfil')->where('recurso', 'clientes')
            ->whereIn('acao', ['consultar', 'criar', 'editar', 'desativar'])
            ->whereIn('perfil_id', DB::table('perfis')->select('id')
                ->whereIn('nome', ['gestor', 'profissional', 'recepcionista']))
            ->delete();
    }
};
