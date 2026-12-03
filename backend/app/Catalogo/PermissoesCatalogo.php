<?php

namespace App\Catalogo;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class PermissoesCatalogo
{
    private const ACOES = [
        'servicos' => ['consultar', 'criar', 'editar', 'desativar'],
        'categorias-servicos' => ['consultar', 'criar', 'editar'],
    ];

    public static function conceder(int $empresa, int $perfil, string $nome): void
    {
        $linhas = [];
        foreach (self::ACOES as $recurso => $acoes) {
            foreach ($nome === 'profissional' ? ['consultar'] : $acoes as $acao) {
                $linhas[] = [
                    'empresa_id' => $empresa, 'perfil_id' => $perfil,
                    'recurso' => $recurso, 'acao' => $acao, 'alcance' => 'todos',
                ];
            }
        }
        DB::table('permissoes_perfil')->insertOrIgnore($linhas);
    }

    public function acoes(User $usuario, string $recurso): array
    {
        $permitidas = DB::table('permissoes_perfil')
            ->where('empresa_id', $usuario->empresa_id)->where('perfil_id', $usuario->perfil_id)
            ->where('recurso', $recurso)->where('alcance', 'todos')->pluck('acao')->all();

        $acoes = [];
        foreach (self::ACOES[$recurso] as $acao) {
            $acoes[$acao] = in_array($acao, $permitidas, true);
        }
        if ($recurso === CadastroCatalogo::SERVICOS && ($acoes['criar'] || $acoes['editar'])
            && ! $this->acoes($usuario, CadastroCatalogo::CATEGORIAS)['consultar']) {
            $acoes['criar'] = $acoes['editar'] = false;
        }

        return $acoes;
    }
}
