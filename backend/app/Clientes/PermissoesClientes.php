<?php

namespace App\Clientes;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class PermissoesClientes
{
    private const ACOES = ['consultar', 'criar', 'editar', 'desativar'];

    public static function conceder(int $empresa, int $perfil): void
    {
        DB::table('permissoes_perfil')->insert(array_map(fn (string $acao): array => [
            'empresa_id' => $empresa, 'perfil_id' => $perfil,
            'recurso' => 'clientes', 'acao' => $acao, 'alcance' => 'todos',
        ], self::ACOES));
    }

    public function permite(User $usuario, string $acao): bool
    {
        return DB::table('permissoes_perfil')
            ->where('empresa_id', $usuario->empresa_id)->where('perfil_id', $usuario->perfil_id)
            ->where('recurso', 'clientes')->where('acao', $acao)->where('alcance', 'todos')
            ->exists();
    }
}
