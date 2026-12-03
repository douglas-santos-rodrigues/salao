<?php

use App\Catalogo\PermissoesCatalogo;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('perfis')->whereIn('nome', ['gestor', 'recepcionista', 'profissional'])
            ->chunkById(250, function ($perfis): void {
                foreach ($perfis as $perfil) {
                    PermissoesCatalogo::conceder($perfil->empresa_id, $perfil->id, $perfil->nome);
                }
            });
    }

    public function down(): void
    {
        DB::table('permissoes_perfil')->whereIn('recurso', ['servicos', 'categorias-servicos'])->delete();
    }
};
