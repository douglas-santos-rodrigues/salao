<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_tokens', function (Blueprint $table): void {
            $table->char('token_hash', 64)->primary();
            $table->foreignId('empresa_id');
            $table->foreignId('usuario_id');
            $table->timestampTz('expira_em')->index();
            $table->timestampTz('criado_em')->useCurrent();
            $table->foreign(['empresa_id', 'usuario_id'])
                ->references(['empresa_id', 'id'])->on('usuarios')->cascadeOnDelete();
            $table->index(['empresa_id', 'usuario_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_tokens');
    }
};
